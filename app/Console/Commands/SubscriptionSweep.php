<?php

namespace App\Console\Commands;

use App\Mail\SubscriptionReminderMail;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Subscription;
use App\Models\SubscriptionRenewalLog;
use App\Services\Billing\SubscriptionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Daily: store each company's effective subscription status and send the
 * 15/7/3/1/0-day renewal reminders (once per day-mark). Sample companies
 * never receive real emails.
 */
class SubscriptionSweep extends Command
{
    protected $signature = 'apollo:subscriptions:sweep';

    protected $description = 'Update subscription statuses and send renewal reminders';

    public function handle(SubscriptionService $subs): int
    {
        $reminderDays = array_map('intval', (array) $subs->setting('subscription_reminder_days', [15, 7, 3, 1, 0]));
        $latestIds = Subscription::withoutGlobalScope('company')->selectRaw('MAX(id) as id')->groupBy('company_id')->pluck('id');
        $updated = $reminded = 0;

        Subscription::withoutGlobalScope('company')->with('plan')->whereIn('id', $latestIds)
            ->chunkById(200, function ($rows) use ($subs, $reminderDays, &$updated, &$reminded) {
                foreach ($rows as $sub) {
                    $company = Company::find($sub->company_id);
                    if (! $company) {
                        continue;
                    }
                    $status = $subs->effectiveStatus($sub, $company);
                    if (! in_array($sub->status, ['suspended', 'cancelled'], true) && $sub->status !== $status
                        && ! ($sub->status === 'trial' && $status === 'trial')) {
                        $sub->forceFill(['status' => $status === 'trial' ? 'trial' : $status])->save();
                        $updated++;
                    }

                    $daysLeft = (int) round($subs->today($company)->diffInDays($subs->dateIn($sub->paid_through, $company), false));
                    if ($company->is_sample || ! in_array($daysLeft, $reminderDays, true) || $company->status !== 'active') {
                        continue;
                    }
                    $marker = 'reminder:'.$sub->paid_through->format('Y-m-d').':'.$daysLeft;
                    $already = SubscriptionRenewalLog::withoutGlobalScope('company')
                        ->where('subscription_id', $sub->id)->where('notes', $marker)->exists();
                    if ($already) {
                        continue;
                    }
                    $owner = CompanyMembership::with('user')->where('company_id', $company->id)->where('is_owner', true)->first()?->user;
                    if (! $owner) {
                        continue;
                    }
                    try {
                        Mail::to($owner->email)->send(new SubscriptionReminderMail(
                            $owner->name, $company->name, $sub->plan?->name ?? 'Apollo AMC', $sub->paid_through->format('d M Y'),
                            max(0, $daysLeft), $sub->status === 'trial', config('apollo.frontend_url').'/subscription',
                        ));
                        $log = new SubscriptionRenewalLog([
                            'subscription_id' => $sub->id, 'action' => 'reminder_sent', 'from_paid_through' => $sub->paid_through, 'notes' => $marker,
                        ]);
                        $log->company_id = $company->id;
                        $log->save();
                        $reminded++;
                    } catch (Throwable $e) {
                        report($e);
                    }
                }
            });

        $this->info("Statuses updated: {$updated}. Reminders sent: {$reminded}.");

        return self::SUCCESS;
    }
}
