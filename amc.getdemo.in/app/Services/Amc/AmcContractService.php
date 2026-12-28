<?php

namespace App\Services\Amc;

use App\Domain\Billing\GstCalculator;
use App\Exceptions\ApiException;
use App\Models\AmcContract;
use App\Models\AmcContractEquipment;
use App\Models\AmcType;
use App\Models\CompanyMembership;
use App\Models\Customer;
use App\Models\Equipment;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\NumberSequenceService;
use App\Services\Billing\SubscriptionService;
use App\Services\Rbac\PermissionService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * AMC contract rules (docs/08 §A 11–13):
 *  - end date ≥ start date; equipment must belong to the contract's customer;
 *  - overlapping active coverage on the same asset is blocked unless explicitly
 *    approved (amc_contracts.approve) with coverage notes;
 *  - only draft contracts can change customer, dates, equipment or price;
 *  - activation checks the plan's active-AMC limit.
 */
class AmcContractService
{
    public const EXPIRING_SOON_DAYS = 30;

    public const EDITABLE_WHEN_ACTIVE = ['service_manager_id', 'notes', 'payment_terms', 'coverage_terms', 'exclusions', 'response_time_hours'];

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly SubscriptionService $subs,
        private readonly NumberSequenceService $numbers,
        private readonly PermissionService $permissions,
        private readonly BranchAccess $branches,
        private readonly AuditLogger $audit,
    ) {}

    /** Price breakdown in rupees (strings), shared by create/update and the preview endpoint. */
    public function pricing(string $value, string $discount, string $treatment, string $rate): array
    {
        $base = GstCalculator::toPaise($this->money($value)) - GstCalculator::toPaise($this->money($discount));
        if ($base < 0) {
            throw ApiException::validation(['discount' => ['Discount cannot be more than the contract value.']]);
        }
        $bp = (int) round(((float) $rate) * 100);
        $r = match ($treatment) {
            'inclusive' => GstCalculator::fromInclusive($base, $bp, true),
            'exempt' => ['taxable' => $base, 'gst' => 0, 'inclusive' => $base],
            default => GstCalculator::fromExclusive($base, $bp, true),
        };

        return [
            'taxable_amount' => GstCalculator::format($r['taxable']),
            'tax_amount' => GstCalculator::format($r['gst']),
            'total_amount' => GstCalculator::format($r['inclusive']),
        ];
    }

    public function create(array $d): AmcContract
    {
        $customer = $this->customer((int) $d['customer_id']);
        $this->branches->assertAllowed($d['branch_id'] ?? $customer->branch_id);
        $this->assertType((int) $d['amc_type_id']);
        $this->assertManager($d['service_manager_id'] ?? null);
        $items = $this->equipmentItems($customer, $d['equipment']);
        $overlaps = $this->overlaps(array_keys($items), $d['start_date'], $d['end_date']);
        $this->handleOverlaps($overlaps, $items, (bool) ($d['allow_overlap'] ?? false));

        return DB::transaction(function () use ($d, $customer, $items, $overlaps) {
            $c = new AmcContract($this->contractFields($d));
            $c->customer_id = $customer->id;
            $c->branch_id = $d['branch_id'] ?? $customer->branch_id;
            $c->contract_no = $this->numbers->next($this->tenant->companyId(), 'amc_contract', 'AMC',
                NumberSequenceService::financialYear(CarbonImmutable::parse($d['start_date'])));
            $c->fill($this->pricing((string) $d['contract_value'], (string) ($d['discount'] ?? '0'), $d['gst_treatment'], (string) $d['tax_rate']));
            $c->duration_months = $this->months($d['start_date'], $d['end_date']);
            $c->status = 'draft';
            $c->payment_status = 'unpaid';
            $c->amount_paid = '0.00';
            $c->created_by = $this->tenant->user()?->id;
            $c->save();
            $this->syncEquipment($c, $items, $overlaps);
            $this->audit->record('amc.created', $c, ['new' => ['contract_no' => $c->contract_no, 'customer' => $customer->customer_code, 'total' => $c->total_amount]]);

            return $c;
        });
    }

    public function update(AmcContract $c, array $d): AmcContract
    {
        if ($c->status !== 'draft') {
            $blocked = array_diff(array_keys($d), self::EDITABLE_WHEN_ACTIVE, ['allow_overlap']);
            if ($blocked !== []) {
                throw ApiException::conflict('Only draft contracts can change customer, dates, equipment or price. Renew or cancel this contract instead.');
            }
            $this->assertManager($d['service_manager_id'] ?? null);
            $c->fill(array_intersect_key($d, array_flip(self::EDITABLE_WHEN_ACTIVE)))->save();
            $this->audit->record('amc.updated', $c);

            return $c->fresh();
        }

        $merged = array_merge($this->current($c), $d);
        $customer = $this->customer((int) $merged['customer_id']);
        $this->assertType((int) $merged['amc_type_id']);
        $this->assertManager($merged['service_manager_id'] ?? null);
        $items = isset($d['equipment']) ? $this->equipmentItems($customer, $d['equipment'])
            : $this->equipmentItems($customer, AmcContractEquipment::where('amc_contract_id', $c->id)->get(['equipment_id', 'coverage_notes'])->toArray());
        $overlaps = $this->overlaps(array_keys($items), $merged['start_date'], $merged['end_date'], $c->id);
        $this->handleOverlaps($overlaps, $items, (bool) ($d['allow_overlap'] ?? false));

        DB::transaction(function () use ($c, $merged, $customer, $items, $overlaps) {
            $c->fill($this->contractFields($merged));
            $c->customer_id = $customer->id;
            $c->fill($this->pricing((string) $merged['contract_value'], (string) ($merged['discount'] ?? '0'), $merged['gst_treatment'], (string) $merged['tax_rate']));
            $c->duration_months = $this->months($merged['start_date'], $merged['end_date']);
            $c->save();
            $this->syncEquipment($c, $items, $overlaps);
        });
        $this->audit->record('amc.updated', $c);

        return $c->fresh();
    }

    public function activate(AmcContract $c): AmcContract
    {
        if ($c->status !== 'draft') {
            throw ApiException::conflict('Only draft contracts can be activated.');
        }
        $tz = $this->tenant->company()->timezone;
        if (CarbonImmutable::parse($c->end_date->toDateString(), $tz)->lt(CarbonImmutable::now($tz)->startOfDay())) {
            throw ApiException::validation(['end_date' => ['This contract has already ended. Change the dates before activating.']]);
        }
        $this->subs->ensureWithinLimit($this->tenant->company(), 'active_amcs');
        $links = AmcContractEquipment::where('amc_contract_id', $c->id)->get();
        if ($links->isEmpty()) {
            throw ApiException::validation(['equipment' => ['Add at least one equipment before activating.']]);
        }
        $overlaps = $this->overlaps($links->pluck('equipment_id')->all(), $c->start_date->toDateString(), $c->end_date->toDateString(), $c->id);
        $unapproved = array_filter($overlaps, fn ($o, $eid) => ! $links->firstWhere('equipment_id', $eid)?->overlap_approved, ARRAY_FILTER_USE_BOTH);
        if ($unapproved) {
            throw new ApiException('Some equipment is already covered by another active contract for these dates.', 409, ['overlaps' => array_values($unapproved)]);
        }

        $c->forceFill(['status' => $this->dateStatus($c), 'activated_at' => now()])->save();
        $this->audit->record('amc.activated', $c);

        // A renewal contract closes the renewal of the contract it replaces.
        if ($c->renewed_from_id) {
            \App\Models\AmcRenewal::where('amc_contract_id', $c->renewed_from_id)->update(['status' => 'renewed', 'renewed_contract_id' => $c->id, 'closed_at' => now()]);
            AmcContract::whereKey($c->renewed_from_id)->where('status', 'expired')->update(['status' => 'renewed']);
        }

        // Plan the preventive visits straight away (managers can re-plan later).
        if ($c->preventive_visits > 0 && in_array($c->status, ['active', 'expiring_soon'], true)) {
            try {
                app(\App\Services\Service\VisitService::class)->planContract($c);
            } catch (ApiException) {
                // e.g. already planned — activation still succeeds
            }
        }

        return $c;
    }

    public function cancel(AmcContract $c, string $reason): void
    {
        if (in_array($c->status, ['cancelled', 'renewed', 'expired'], true)) {
            throw ApiException::conflict('This contract can no longer be cancelled.');
        }
        $c->forceFill(['status' => 'cancelled', 'cancelled_at' => now(), 'cancellation_reason' => $reason])->save();
        app(\App\Services\Service\VisitService::class)->onContractStatus($c, 'cancelled', 'Contract cancelled: '.$reason);
        $this->audit->record('amc.cancelled', $c, ['new' => ['reason' => $reason]]);
    }

    public function suspend(AmcContract $c, bool $suspend): void
    {
        if ($suspend && ! in_array($c->status, ['active', 'expiring_soon'], true)) {
            throw ApiException::conflict('Only active contracts can be suspended.');
        }
        if (! $suspend && $c->status !== 'suspended') {
            throw ApiException::conflict('This contract is not suspended.');
        }
        $c->forceFill(['status' => $suspend ? 'suspended' : $this->dateStatus($c)])->save();
        app(\App\Services\Service\VisitService::class)->onContractStatus($c, $suspend ? 'suspended' : 'resumed');
        $this->audit->record($suspend ? 'amc.suspended' : 'amc.resumed', $c);
    }

    public function delete(AmcContract $c): void
    {
        if ($c->status !== 'draft') {
            throw ApiException::conflict('Only draft contracts can be deleted. Cancel active contracts instead.');
        }
        DB::transaction(function () use ($c) {
            AmcContractEquipment::where('amc_contract_id', $c->id)->delete();
            $c->delete();
        });
        $this->audit->record('amc.deleted', $c, ['old' => ['contract_no' => $c->contract_no]]);
    }

    /**
     * Date-driven status refresh for one company (used by the daily sweep and,
     * once a day per company, lazily when contracts are listed — so statuses stay
     * right even where the scheduler is not running, e.g. local Windows setups).
     */
    public static function refreshStatuses(int $companyId, ?string $tz): int
    {
        $tz = $tz ?: 'Asia/Kolkata';
        $today = CarbonImmutable::now($tz)->toDateString();
        $soon = CarbonImmutable::now($tz)->addDays(self::EXPIRING_SOON_DAYS)->toDateString();
        $base = fn () => DB::table('amc_contracts')->where('company_id', $companyId)->whereNull('deleted_at');
        $changed = 0;
        // Ended contracts that already have an activated renewal become "renewed", the rest "expired".
        $changed += $base()->whereIn('status', ['active', 'expiring_soon'])->where('end_date', '<', $today)
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('amc_contracts as n')->whereColumn('n.renewed_from_id', 'amc_contracts.id')
                ->whereIn('n.status', ['active', 'expiring_soon', 'expired', 'renewed'])->whereNull('n.deleted_at'))
            ->update(['status' => 'renewed', 'updated_at' => now()]);
        $changed += $base()->whereIn('status', ['active', 'expiring_soon'])->where('end_date', '<', $today)->update(['status' => 'expired', 'updated_at' => now()]);
        $changed += $base()->where('status', 'active')->whereBetween('end_date', [$today, $soon])->update(['status' => 'expiring_soon', 'updated_at' => now()]);
        $changed += $base()->where('status', 'expiring_soon')->where('end_date', '>', $soon)->update(['status' => 'active', 'updated_at' => now()]);

        $w = fn () => DB::table('warranties')->where('company_id', $companyId)->whereNull('deleted_at')->where('status', '!=', 'void');
        $w()->where('expiry_date', '<', $today)->update(['status' => 'expired']);
        $w()->whereBetween('expiry_date', [$today, $soon])->update(['status' => 'expiring']);
        $w()->where('expiry_date', '>', $soon)->update(['status' => 'active']);

        return $changed;
    }

    public function refreshStatusesOncePerDay(): void
    {
        $co = $this->tenant->company();
        $key = 'amc-status:'.$co->id.':'.CarbonImmutable::now($co->timezone ?: 'Asia/Kolkata')->toDateString();
        if (\Illuminate\Support\Facades\Cache::add($key, 1, 86400)) {
            self::refreshStatuses($co->id, $co->timezone);
        }
    }

    /** active / expiring_soon / expired from today's date. */
    public function dateStatus(AmcContract $c): string
    {
        $tz = $this->tenant->company()?->timezone ?? 'Asia/Kolkata';
        $today = CarbonImmutable::now($tz)->startOfDay();
        $end = CarbonImmutable::parse($c->end_date->toDateString(), $tz);
        if ($end->lt($today)) {
            return 'expired';
        }

        return $today->diffInDays($end) <= self::EXPIRING_SOON_DAYS ? 'expiring_soon' : 'active';
    }

    /**
     * Other active contracts covering any of these assets in the same period.
     *
     * @return array<int, array{equipment_id:int,equipment:string,contract_id:int,contract_no:string,start_date:string,end_date:string}>
     */
    public function overlaps(array $equipmentIds, string $start, string $end, ?int $ignoreContractId = null): array
    {
        if ($equipmentIds === []) {
            return [];
        }
        $rows = DB::table('amc_contract_equipment as ce')
            ->join('amc_contracts as c', 'c.id', '=', 'ce.amc_contract_id')
            ->join('equipment as e', 'e.id', '=', 'ce.equipment_id')
            ->where('c.company_id', $this->tenant->companyId())
            ->whereIn('ce.equipment_id', $equipmentIds)
            ->whereIn('c.status', ['active', 'expiring_soon', 'suspended'])
            ->whereNull('c.deleted_at')
            ->when($ignoreContractId, fn ($q) => $q->where('c.id', '!=', $ignoreContractId))
            ->where('c.start_date', '<=', $end)->where('c.end_date', '>=', $start)
            ->get(['ce.equipment_id', 'e.name', 'e.asset_code', 'c.id', 'c.contract_no', 'c.start_date', 'c.end_date']);

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->equipment_id] = [
                'equipment_id' => (int) $r->equipment_id, 'equipment' => "{$r->asset_code} · {$r->name}",
                'contract_id' => (int) $r->id, 'contract_no' => $r->contract_no,
                'start_date' => substr((string) $r->start_date, 0, 10), 'end_date' => substr((string) $r->end_date, 0, 10),
            ];
        }

        return $out;
    }

    // ---------------------------------------------------------------- internals

    private function handleOverlaps(array $overlaps, array $items, bool $allow): void
    {
        if ($overlaps === []) {
            return;
        }
        if (! $allow) {
            throw new ApiException('Some equipment is already covered by another active contract for these dates.', 409, ['overlaps' => array_values($overlaps)]);
        }
        $membership = $this->tenant->membership();
        if (! $membership || ! $this->permissions->membershipHas($membership, 'amc_contracts.approve')) {
            throw ApiException::forbidden('Approving overlapping coverage needs the "AMC contracts → approve" permission.');
        }
        foreach (array_keys($overlaps) as $eid) {
            if (trim((string) ($items[$eid]['coverage_notes'] ?? '')) === '') {
                throw ApiException::validation(['equipment' => ['Explain the different coverage in the notes for each overlapping equipment.']]);
            }
        }
    }

    /** @return array<int, array{equipment_id:int,coverage_notes:?string,location_id:?int}> keyed by equipment id */
    private function equipmentItems(Customer $customer, array $input): array
    {
        $ids = array_values(array_unique(array_map(fn ($i) => (int) ($i['equipment_id'] ?? 0), $input)));
        if ($ids === []) {
            throw ApiException::validation(['equipment' => ['Select at least one equipment.']]);
        }
        $found = Equipment::whereIn('id', $ids)->get(['id', 'customer_id', 'location_id', 'status'])->keyBy('id');
        $errors = [];
        foreach ($ids as $id) {
            $e = $found->get($id);
            if (! $e || (int) $e->customer_id !== (int) $customer->id) {
                $errors[] = "Equipment #{$id} does not belong to this customer.";
            } elseif ($e->status === 'scrapped') {
                $errors[] = "Equipment #{$id} is scrapped.";
            }
        }
        if ($errors) {
            throw ApiException::validation(['equipment' => $errors]);
        }
        $out = [];
        foreach ($input as $i) {
            $id = (int) $i['equipment_id'];
            $out[$id] = ['equipment_id' => $id, 'coverage_notes' => $i['coverage_notes'] ?? null, 'location_id' => $found[$id]->location_id];
        }

        return $out;
    }

    private function syncEquipment(AmcContract $c, array $items, array $overlaps): void
    {
        AmcContractEquipment::where('amc_contract_id', $c->id)->whereNotIn('equipment_id', array_keys($items))->delete();
        foreach ($items as $eid => $i) {
            $link = AmcContractEquipment::firstOrNew(['amc_contract_id' => $c->id, 'equipment_id' => $eid]);
            $approved = isset($overlaps[$eid]);
            $link->fill([
                'location_id' => $i['location_id'],
                'coverage_notes' => $i['coverage_notes'],
                'overlap_approved' => $approved,
                'overlap_approved_by' => $approved ? $this->tenant->user()?->id : null,
            ])->save();
        }
    }

    private function customer(int $id): Customer
    {
        $c = $this->branches->scope(Customer::query())->find($id);
        if (! $c) {
            throw ApiException::validation(['customer_id' => ['Select a valid customer.']]);
        }
        if ($c->status === 'archived') {
            throw ApiException::validation(['customer_id' => ['This customer is archived.']]);
        }

        return $c;
    }

    private function assertType(int $id): void
    {
        if (! AmcType::whereKey($id)->where('is_active', true)->exists()) {
            throw ApiException::validation(['amc_type_id' => ['Select a valid AMC type.']]);
        }
    }

    private function assertManager(?int $userId): void
    {
        if ($userId && ! CompanyMembership::where('company_id', $this->tenant->companyId())->where('user_id', $userId)->where('status', 'active')->exists()) {
            throw ApiException::validation(['service_manager_id' => ['Select an active employee.']]);
        }
    }

    private function current(AmcContract $c): array
    {
        return [
            'customer_id' => $c->customer_id, 'amc_type_id' => $c->amc_type_id, 'start_date' => $c->start_date->toDateString(),
            'end_date' => $c->end_date->toDateString(), 'contract_value' => (string) $c->contract_value, 'discount' => (string) $c->discount,
            'gst_treatment' => $c->gst_treatment, 'tax_rate' => (string) $c->tax_rate, 'service_manager_id' => $c->service_manager_id,
        ];
    }

    private function contractFields(array $d): array
    {
        return collect($d)->only(['amc_type_id', 'start_date', 'end_date', 'contract_value', 'discount', 'gst_treatment', 'tax_rate',
            'service_frequency', 'preventive_visits', 'breakdown_visits', 'response_time_hours', 'parts_coverage', 'coverage_terms',
            'exclusions', 'payment_terms', 'service_manager_id', 'notes'])->map(fn ($v, $k) => in_array($k, ['contract_value', 'discount'], true) ? $this->money((string) ($v ?? '0')) : $v)->all();
    }

    private function months(string $start, string $end): int
    {
        $s = CarbonImmutable::parse($start);
        $e = CarbonImmutable::parse($end)->addDay();

        return max(1, (int) round($s->diffInMonths($e)));
    }

    private function money(string $v): string
    {
        return number_format((float) $v, 2, '.', '');
    }
}
