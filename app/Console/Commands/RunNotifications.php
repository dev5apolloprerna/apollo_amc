<?php

namespace App\Console\Commands;

use App\Models\AmcContract;
use App\Models\AmcRenewal;
use App\Models\Company;
use App\Models\Complaint;
use App\Models\CustomerInvoice;
use App\Models\ServiceVisit;
use App\Models\User;
use App\Services\Billing\SubscriptionService;
use App\Services\Commercial\QuotationService;
use App\Services\Commercial\RenewalService;
use App\Services\Notifications\NotificationService;
use App\Services\Service\ComplaintService;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Hourly: housekeeping (quotation expiry, renewal pipeline) and reminders.
 * Every reminder has a de-duplication key, so running it often is safe.
 * Customer emails go out only between 08:00 and 20:00 company time.
 */
class RunNotifications extends Command
{
    protected $signature = 'apollo:notifications:run {--company= : Only this company id} {--force-hours : Ignore the 08:00–20:00 window}';

    protected $description = 'Send due reminders and update renewal/quotation pipelines';

    public function handle(TenantContext $tenant, NotificationService $n, SubscriptionService $subs): int
    {
        $q = Company::where('status', 'active')->when($this->option('company'), fn ($w) => $w->whereKey($this->option('company')));
        $total = 0;
        foreach ($q->cursor() as $company) {
            if (! $subs->isWritable($company)) {
                continue;
            }
            $total += $tenant->runAs($company, fn () => $this->forCompany($company, $n));
        }
        $this->info("Reminders processed: {$total}");

        return self::SUCCESS;
    }

    private function forCompany(Company $co, NotificationService $n): int
    {
        $tz = $co->timezone ?: 'Asia/Kolkata';
        $now = CarbonImmutable::now($tz);
        $today = $now->toDateString();
        $customerHours = $this->option('force-hours') || ($now->hour >= 8 && $now->hour < 20);
        $count = 0;
        $web = rtrim((string) config('apollo.frontend_url'), '/');

        QuotationService::expire($co->id, $tz);
        RenewalService::sync($co->id, $tz);

        if ($customerHours) {
            // Visit reminder the day before.
            $tomorrow = $now->addDay()->toDateString();
            foreach (ServiceVisit::whereDate('scheduled_date', $tomorrow)->whereIn('status', ['scheduled', 'assigned', 'customer_confirmed'])->with('customer')->limit(500)->get() as $v) {
                if ($v->customer) {
                    $n->notify('service.upcoming', NotificationService::customer($v->customer), ['customer_name' => $v->customer->name, 'scheduled_date' => $v->scheduled_date->format('d M Y'),
                        'visit_no' => $v->visit_no], "upcoming:{$v->id}:{$tomorrow}");
                    $count++;
                }
            }
            // AMC expiring: 30 and 7 days before; expired: once.
            foreach (AmcContract::whereIn('status', ['active', 'expiring_soon'])->whereDate('end_date', '>=', $today)->whereDate('end_date', '<=', $now->addDays(30)->toDateString())
                ->whereDoesntHave('renewalContracts', fn ($w) => $w->whereNotIn('status', ['draft', 'cancelled']))->with('customer')->limit(500)->get() as $c) {
                $days = (int) $now->startOfDay()->diffInDays(CarbonImmutable::parse($c->end_date->toDateString(), $tz));
                $milestone = $days <= 7 ? 7 : 30;
                if ($c->customer) {
                    $n->notify('amc.expiring', NotificationService::customer($c->customer), ['customer_name' => $c->customer->name, 'contract_no' => $c->contract_no,
                        'end_date' => $c->end_date->format('d M Y')], "expiring:{$c->id}:{$milestone}");
                    $count++;
                }
            }
            foreach (AmcContract::where('status', 'expired')->whereDate('end_date', '>=', $now->subDays(3)->toDateString())->with('customer')->limit(500)->get() as $c) {
                if ($c->customer) {
                    $n->notify('amc.expired', NotificationService::customer($c->customer), ['customer_name' => $c->customer->name, 'contract_no' => $c->contract_no,
                        'end_date' => $c->end_date->format('d M Y')], "expired:{$c->id}");
                    $count++;
                }
            }
            // Overdue invoices: one reminder per week overdue.
            foreach (CustomerInvoice::whereIn('status', ['issued', 'partially_paid'])->whereDate('due_date', '<', $today)->with('customer')->limit(500)->get() as $inv) {
                $week = intdiv((int) CarbonImmutable::parse($inv->due_date->toDateString(), $tz)->diffInDays($now->startOfDay()), 7);
                if ($inv->customer && $week < 8) {
                    $n->notify('payment.reminder', NotificationService::customer($inv->customer), ['customer_name' => $inv->customer->name,
                        'amount' => '₹'.number_format((float) $inv->balance, 2), 'reference' => 'invoice '.$inv->invoice_no], "reminder:{$inv->id}:{$week}");
                    $count++;
                }
            }
        }

        // Staff: renewal follow-ups due, overdue visits, complaints past deadline.
        foreach (AmcRenewal::whereNotIn('status', RenewalService::CLOSED)->whereNotNull('assigned_user_id')->whereDate('next_follow_up_date', '<=', $today)
            ->with(['assignedUser:id,name,email,mobile', 'amcContract' => fn ($q) => $q->with('customer:id,name')])->limit(500)->get() as $r) {
            $n->notify('renewal.followup_due', NotificationService::users([$r->assignedUser]), ['customer_name' => $r->amcContract?->customer?->name,
                'contract_no' => $r->amcContract?->contract_no, 'end_date' => $r->amcContract?->end_date?->format('d M Y')], "followup:{$r->id}:{$today}", $web.'/renewals/'.$r->id);
            $count++;
        }
        foreach (ServiceVisit::where('status', 'overdue')->whereNotNull('technician_id')->with(['technician:id,name,email,mobile', 'customer:id,name'])->limit(500)->get() as $v) {
            $n->notify('service.overdue', NotificationService::users([$v->technician]), ['visit_no' => $v->visit_no, 'customer_name' => $v->customer?->name,
                'scheduled_date' => $v->scheduled_date->format('d M Y')], "overdue:{$v->id}:{$v->scheduled_date->toDateString()}", $web.'/technician/jobs/'.$v->id);
            $count++;
        }
        $breached = Complaint::whereIn('status', ComplaintService::OPEN)->where('expected_resolution_at', '<', now())->with('customer:id,name')->limit(200)->get();
        if ($breached->isNotEmpty()) {
            $managers = NotificationService::usersWithPermission($co->id, 'complaints.assign');
            foreach ($breached as $c) {
                $n->notify('complaint.escalated', $managers, ['complaint_no' => $c->complaint_no, 'priority' => $c->priority, 'customer_name' => $c->customer?->name],
                    "escalated:{$c->id}:".$c->expected_resolution_at?->timestamp, $web.'/complaints/'.$c->id);
                $count++;
            }
        }

        return $count;
    }
}
