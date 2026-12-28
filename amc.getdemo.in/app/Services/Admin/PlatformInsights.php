<?php

namespace App\Services\Admin;

use App\Models\Company;
use App\Models\IndustryTemplate;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Billing\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Super Admin metrics. Recurring revenue (MRR/ARR, excl. GST, normalised to 30 days)
 * is kept separate from cash collections (captured payments, incl. GST).
 * Grouping is done in PHP so the same code runs on MySQL and SQLite.
 */
class PlatformInsights
{
    public const TZ = 'Asia/Kolkata';

    public function __construct(private readonly SubscriptionService $subs) {}

    /** @return array{0:CarbonImmutable,1:CarbonImmutable,2:string} */
    public function range(?string $range, ?string $from, ?string $to): array
    {
        $now = CarbonImmutable::now(self::TZ);

        return match ($range) {
            'today' => [$now->startOfDay(), $now->endOfDay(), 'Today'],
            'week' => [$now->startOfWeek(), $now->endOfDay(), 'This week'],
            'last_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth(), 'Last month'],
            'fy' => [CarbonImmutable::create($now->month >= 4 ? $now->year : $now->year - 1, 4, 1, 0, 0, 0, self::TZ), $now->endOfDay(), 'This financial year'],
            'custom' => [CarbonImmutable::parse($from ?: $now->toDateString(), self::TZ)->startOfDay(), CarbonImmutable::parse($to ?: $now->toDateString(), self::TZ)->endOfDay(), 'Custom range'],
            default => [$now->startOfMonth(), $now->endOfDay(), 'This month'],
        };
    }

    /** Latest subscription per company, keyed by company_id. */
    public function latestSubscriptions(): Collection
    {
        $ids = Subscription::withoutGlobalScope('company')->selectRaw('MAX(id) as id')->groupBy('company_id')->pluck('id');

        return Subscription::withoutGlobalScope('company')->with('plan', 'planPrice')->whereIn('id', $ids)->get()->keyBy('company_id');
    }

    /** Company-level state used for filters and badges. */
    public function stateOf(Company $c, ?Subscription $s): string
    {
        if ($c->status === 'suspended') {
            return 'suspended';
        }
        if ($c->status === 'pending_verification') {
            return 'pending_verification';
        }
        if (! $s) {
            return 'no_subscription';
        }
        $st = $this->subs->effectiveStatus($s, $c);

        return $st === 'grace_period' ? 'grace_period' : $st;
    }

    public function monthlyValue(?Subscription $s): float
    {
        $p = $s?->planPrice;
        if (! $p || (int) $p->duration_days <= 0) {
            return 0.0;
        }
        $taxable = (float) $p->inclusive_price / (1 + ((float) $p->tax_rate) / 100);

        return round($taxable * 30 / (int) $p->duration_days, 2);
    }

    public function dashboard(?string $range, ?string $from, ?string $to, ?string $industry = null, ?string $plan = null): array
    {
        [$start, $end, $label] = $this->range($range, $from, $to);
        $subs = $this->latestSubscriptions();
        $companies = Company::query()
            ->when($industry, fn ($q) => $q->where('industry_code', $industry))
            ->get(['id', 'name', 'status', 'industry_code', 'timezone', 'created_at']);
        if ($plan) {
            $companies = $companies->filter(fn ($c) => $subs->get($c->id)?->plan?->code === $plan)->values();
        }
        $ids = $companies->pluck('id');

        $states = $companies->mapWithKeys(fn ($c) => [$c->id => $this->stateOf($c, $subs->get($c->id))]);
        $count = fn (array $st) => $states->filter(fn ($v) => in_array($v, $st, true))->count();
        $paidActive = $companies->filter(fn ($c) => in_array($states[$c->id], ['active', 'expiring_soon'], true));
        $mrr = round($paidActive->sum(fn ($c) => $this->monthlyValue($subs->get($c->id))), 2);

        $payments = SubscriptionPayment::withoutGlobalScope('company')->whereIn('company_id', $ids)
            ->whereBetween('created_at', [$start->utc(), $end->utc()])->get(['company_id', 'amount', 'status', 'created_at', 'captured_at']);
        $everPaid = SubscriptionPayment::withoutGlobalScope('company')->whereIn('company_id', $ids)->where('status', 'captured')->distinct()->count('company_id');
        $everSubscribed = $subs->only($ids->all())->count();
        $today = CarbonImmutable::now(self::TZ);

        $cards = [
            'total_companies' => $companies->count(),
            'active_subscriptions' => $count(['active', 'expiring_soon']),
            'trial_companies' => $count(['trial']),
            'expired_subscriptions' => $count(['expired', 'grace_period']),
            'suspended_companies' => $count(['suspended']),
            'new_registrations_today' => $companies->filter(fn ($c) => $c->created_at->timezone(self::TZ)->isSameDay($today))->count(),
            'mrr' => $mrr,
            'arr' => round($mrr * 12, 2),
            'collections' => round((float) $payments->where('status', 'captured')->sum('amount'), 2),
            'renewals_due' => $paidActive->filter(fn ($c) => $this->subs->daysLeft($subs[$c->id], $c) <= 15)->count(),
            'failed_payments' => $payments->where('status', 'failed')->count(),
            'trial_to_paid_rate' => $everSubscribed ? round($everPaid * 100 / $everSubscribed, 1) : 0.0,
        ];

        return [
            'range' => ['key' => $range ?: 'month', 'label' => $label, 'from' => $start->toDateString(), 'to' => $end->toDateString()],
            'cards' => $cards,
            'charts' => $this->charts($companies, $subs, $states, $ids),
            'filters' => [
                'industries' => IndustryTemplate::orderBy('sort_order')->get(['code', 'name']),
                'plans' => DB::table('plans')->orderBy('sort_order')->get(['code', 'name']),
            ],
        ];
    }

    private function charts(Collection $companies, Collection $subs, Collection $states, Collection $ids): array
    {
        $months = collect(range(11, 0))->map(fn ($i) => CarbonImmutable::now(self::TZ)->startOfMonth()->subMonthsNoOverflow($i));
        $key = fn ($d) => CarbonImmutable::parse($d)->timezone(self::TZ)->format('Y-m');
        $since = $months->first()->utc();

        $payments = SubscriptionPayment::withoutGlobalScope('company')->whereIn('company_id', $ids)
            ->where('created_at', '>=', $since)->get(['amount', 'status', 'created_at']);
        $renewals = DB::table('subscription_renewal_logs')->whereIn('company_id', $ids)->where('action', 'renewed')
            ->where('created_at', '>=', $since)->get(['created_at']);
        $regs = $companies->filter(fn ($c) => $c->created_at >= $since);

        $series = $months->map(function (CarbonImmutable $m) use ($key, $payments, $renewals, $regs) {
            $k = $m->format('Y-m');
            $p = $payments->filter(fn ($x) => $key($x->created_at) === $k);

            return [
                'month' => $m->format('M y'),
                'key' => $k,
                'registrations' => $regs->filter(fn ($c) => $key($c->created_at) === $k)->count(),
                'revenue' => round((float) $p->where('status', 'captured')->sum('amount'), 2),
                'payments_success' => $p->where('status', 'captured')->count(),
                'payments_failed' => $p->where('status', 'failed')->count(),
                'renewals' => $renewals->filter(fn ($r) => $key($r->created_at) === $k)->count(),
            ];
        })->values();

        $planWise = $companies->filter(fn ($c) => in_array($states[$c->id], ['active', 'expiring_soon', 'trial'], true))
            ->groupBy(fn ($c) => $states[$c->id] === 'trial' ? 'Trial' : ($subs->get($c->id)?->plan?->name ?? 'Unknown'))
            ->map(fn ($g, $name) => ['name' => $name, 'value' => $g->count()])->values();

        $industryNames = IndustryTemplate::pluck('name', 'code');
        $industryWise = $companies->groupBy(fn ($c) => $industryNames[$c->industry_code] ?? 'Other')
            ->map(fn ($g, $name) => ['name' => $name, 'value' => $g->count()])->sortByDesc('value')->values();

        $statusBars = collect(['active' => 'Active', 'expiring_soon' => 'Expiring soon', 'trial' => 'Trial', 'grace_period' => 'Grace period', 'expired' => 'Expired', 'suspended' => 'Suspended'])
            ->map(fn ($label, $k) => ['status' => $k, 'name' => $label, 'value' => $states->filter(fn ($v) => $v === $k)->count()])->values();

        $trialEver = $subs->only($ids->all())->count();
        $paid = SubscriptionPayment::withoutGlobalScope('company')->whereIn('company_id', $ids)->where('status', 'captured')->distinct()->count('company_id');

        return [
            'monthly' => $series,
            'plan_wise' => $planWise,
            'industry_wise' => $industryWise,
            'status' => $statusBars,
            'funnel' => [
                ['name' => 'Registered', 'value' => $companies->count()],
                ['name' => 'Verified / trial', 'value' => $trialEver],
                ['name' => 'Paid', 'value' => $paid],
                ['name' => 'Active now', 'value' => $states->filter(fn ($v) => in_array($v, ['active', 'expiring_soon'], true))->count()],
            ],
        ];
    }
}
