<?php

namespace App\Services\Billing;

use App\Exceptions\ApiException;
use App\Models\Company;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SystemSetting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Subscription rules for a company: trial start, effective status, limits,
 * usage and read-only mode. Dates are compared in the company's timezone.
 *
 * Effective status (derived from dates, so it is always correct even if the
 * daily sweep has not run yet):
 *   suspended/cancelled (stored)   → as stored
 *   today <= paid_through           → trial | active | expiring_soon (≤ 7 days left, paid plans)
 *   today <= grace_until            → grace_period  (read-only)
 *   otherwise                       → expired       (read-only)
 */
class SubscriptionService
{
    public const EXPIRING_SOON_DAYS = 7;

    public const WRITABLE = ['trial', 'active', 'expiring_soon'];

    public function setting(string $key, mixed $default = null): mixed
    {
        $row = SystemSetting::where('key', $key)->first();

        return $row ? $row->value : $default;
    }

    public function trialSettings(): array
    {
        return (array) $this->setting('trial', [
            'days' => 7, 'plan_code' => 'starter',
            'limits' => ['customers' => 25, 'active_amcs' => 50, 'equipment' => 50, 'staff' => 2, 'technicians' => -1, 'branches' => 1, 'storage_mb' => 512],
            'features' => [],
        ]);
    }

    public function graceDays(): int
    {
        return (int) $this->setting('subscription_grace_period_days', 7);
    }

    /** Latest subscription row of a company (works with or without tenant context). */
    public function current(Company $company): ?Subscription
    {
        return Subscription::withoutGlobalScope('company')
            ->with('plan', 'planPrice')
            ->where('company_id', $company->id)
            ->latest('id')
            ->first();
    }

    /** Idempotent: returns the existing subscription if the company already has one. */
    public function startTrial(Company $company): Subscription
    {
        if ($existing = $this->current($company)) {
            return $existing;
        }

        $trial = $this->trialSettings();
        $plan = Plan::where('code', $trial['plan_code'] ?? 'starter')->first() ?? Plan::orderBy('sort_order')->firstOrFail();
        $today = $this->today($company);
        $days = max(1, (int) ($trial['days'] ?? 7));

        $sub = new Subscription([
            'plan_id' => $plan->id,
            'status' => 'trial',
            'starts_on' => $today->toDateString(),
            'paid_through' => $today->addDays($days - 1)->toDateString(),
            'grace_until' => null,
            'auto_renew' => false,
            'limits_snapshot' => $trial['limits'] ?? [],
            'features_snapshot' => $trial['features'] ?? [],
        ]);
        $sub->company_id = $company->id;
        $sub->save();

        return $sub;
    }

    public function effectiveStatus(Subscription $sub, ?Company $company = null): string
    {
        if (in_array($sub->status, ['suspended', 'cancelled'], true)) {
            return $sub->status;
        }
        $company ??= $sub->company()->withoutGlobalScopes()->first();
        $today = $this->today($company);
        $paidThrough = $this->dateIn($sub->paid_through, $company);

        if ($today->lte($paidThrough)) {
            if ($sub->status === 'trial') {
                return 'trial';
            }

            return (int) round($today->diffInDays($paidThrough, false)) < self::EXPIRING_SOON_DAYS ? 'expiring_soon' : 'active';
        }
        if ($sub->status !== 'trial' && $sub->grace_until && $today->lte($this->dateIn($sub->grace_until, $company))) {
            return 'grace_period';
        }

        return 'expired';
    }

    public function daysLeft(Subscription $sub, Company $company): int
    {
        $diff = (int) round($this->today($company)->diffInDays($this->dateIn($sub->paid_through, $company), false));

        return max(0, $diff + 1);
    }

    public function isWritable(Company $company): bool
    {
        $sub = $this->current($company);

        return $sub !== null && in_array($this->effectiveStatus($sub, $company), self::WRITABLE, true);
    }

    /** Plan feature switch (e.g. "whatsapp"). Trials can try every feature. */
    public function hasFeature(Company $company, string $feature): bool
    {
        $sub = $this->current($company);
        if (! $sub) {
            return false;
        }

        return $sub->status === 'trial' || in_array($feature, (array) ($sub->features_snapshot ?? []), true);
    }

    /** @return array<string,int> -1 = unlimited */
    public function limits(?Subscription $sub): array
    {
        return array_map('intval', (array) ($sub?->limits_snapshot ?? []));
    }

    /** @return array<string,int> */
    public function usage(Company $company): array
    {
        $count = fn (string $table, ?callable $where = null) => (int) DB::table($table)
            ->where('company_id', $company->id)
            ->when(in_array($table, ['customers', 'equipment', 'amc_contracts', 'branches'], true), fn ($q) => $q->whereNull('deleted_at'))
            ->when($where, $where)
            ->count();

        return [
            'customers' => $count('customers', fn ($q) => $q->where('status', '!=', 'archived')),
            'active_amcs' => $count('amc_contracts', fn ($q) => $q->whereIn('status', ['active', 'expiring_soon'])),
            'equipment' => $count('equipment'),
            'staff' => $count('company_memberships', fn ($q) => $q->where('status', 'active')->where('is_owner', false)),
            'branches' => $count('branches'),
        ];
    }

    /** Throws 403 when adding $adding more of $key would exceed the plan limit. */
    public function ensureWithinLimit(Company $company, string $key, int $adding = 1): void
    {
        $sub = $this->current($company);
        $limit = $this->limits($sub)[$key] ?? -1;
        if ($limit < 0) {
            return;
        }
        $used = $this->usage($company)[$key] ?? 0;
        if ($used + $adding > $limit) {
            throw new ApiException("Your plan allows {$limit} {$this->label($key)}. Upgrade your plan to add more.", 403, ['plan_limit' => [$key]]);
        }
    }

    /** Payload used by /auth/me and the subscription page. */
    public function summary(Company $company): ?array
    {
        $sub = $this->current($company);
        if (! $sub) {
            return null;
        }
        $status = $this->effectiveStatus($sub, $company);

        return [
            'status' => $status,
            'is_trial' => $sub->status === 'trial',
            'read_only' => ! in_array($status, self::WRITABLE, true),
            'plan' => $sub->plan ? ['id' => $sub->plan->id, 'code' => $sub->plan->code, 'name' => $sub->plan->name] : null,
            'cycle' => $sub->planPrice?->cycle,
            'starts_on' => $sub->starts_on?->toDateString(),
            'paid_through' => $sub->paid_through?->toDateString(),
            'grace_until' => $sub->grace_until?->toDateString(),
            'days_left' => $this->daysLeft($sub, $company),
            'auto_renew' => (bool) $sub->auto_renew,
            'limits' => $this->limits($sub),
            'usage' => $this->usage($company),
            'features' => array_values((array) ($sub->features_snapshot ?? [])),
            'data_retention_days' => (int) $this->setting('data_retention_days_after_expiry', 180),
        ];
    }

    public function today(?Company $company): CarbonImmutable
    {
        return CarbonImmutable::now($company?->timezone ?: 'Asia/Kolkata')->startOfDay();
    }

    /** A DATE column interpreted as midnight in the company's timezone. */
    public function dateIn(\DateTimeInterface|string $date, ?Company $company): CarbonImmutable
    {
        $d = $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : substr($date, 0, 10);

        return CarbonImmutable::parse($d, $company?->timezone ?: 'Asia/Kolkata')->startOfDay();
    }

    private function label(string $key): string
    {
        return ['active_amcs' => 'active AMC contracts', 'staff' => 'staff accounts'][$key] ?? str_replace('_', ' ', $key);
    }
}
