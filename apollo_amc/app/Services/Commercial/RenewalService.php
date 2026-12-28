<?php

namespace App\Services\Commercial;

use App\Exceptions\ApiException;
use App\Models\AmcContract;
use App\Models\AmcRenewal;
use App\Models\CompanyMembership;
use App\Models\Customer;
use App\Models\RenewalFollowup;
use App\Services\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Renewal pipeline: every active contract ending within the renewal window
 * gets a renewal record (owner, status, follow-ups, proposed value) that ends
 * as renewed (new contract activated), declined or lost.
 */
class RenewalService
{
    public const WINDOW_DAYS = 90;

    public const STATUSES = ['not_contacted', 'follow_up_pending', 'customer_contacted', 'quotation_draft', 'quotation_sent', 'negotiation', 'accepted', 'renewed', 'declined', 'lost'];

    public const CLOSED = ['renewed', 'declined', 'lost'];

    public function __construct(private readonly TenantContext $tenant, private readonly AuditLogger $audit) {}

    /** Create missing renewal records for contracts ending within the window. */
    public static function sync(int $companyId, string $tz, int $windowDays = self::WINDOW_DAYS): int
    {
        $until = CarbonImmutable::now($tz)->addDays($windowDays)->toDateString();
        $from = CarbonImmutable::now($tz)->subDays(30)->toDateString();
        $contracts = AmcContract::withoutGlobalScope('company')->where('company_id', $companyId)
            ->whereIn('status', ['active', 'expiring_soon', 'expired'])->whereBetween('end_date', [$from, $until])
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('amc_renewals')->whereColumn('amc_renewals.amc_contract_id', 'amc_contracts.id'))
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('amc_contracts as n')->whereColumn('n.renewed_from_id', 'amc_contracts.id')->whereNull('n.deleted_at'))
            ->with('customer:id,assigned_user_id')->get();
        foreach ($contracts as $c) {
            DB::table('amc_renewals')->insertOrIgnore([
                'company_id' => $companyId, 'amc_contract_id' => $c->id, 'assigned_user_id' => $c->service_manager_id ?? $c->customer?->assigned_user_id,
                'status' => 'not_contacted', 'current_value' => $c->contract_value, 'next_follow_up_date' => CarbonImmutable::now($tz)->toDateString(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $contracts->count();
    }

    public function syncOncePerDay(): void
    {
        $co = $this->tenant->company();
        if (Cache::add('renewal-sync:'.$co->id.':'.CarbonImmutable::now($co->timezone)->toDateString(), 1, 86400)) {
            self::sync($co->id, $co->timezone);
        }
    }

    /** Start a renewal by hand (e.g. a contract far from its end date). */
    public function start(AmcContract $c): AmcRenewal
    {
        if (! in_array($c->status, ['active', 'expiring_soon', 'expired'], true)) {
            throw ApiException::conflict('Only active or recently expired contracts can be renewed.');
        }
        $c->loadMissing('customer:id,assigned_user_id');

        return AmcRenewal::firstOrCreate(['amc_contract_id' => $c->id], [
            'assigned_user_id' => $c->service_manager_id ?? $c->customer?->assigned_user_id, 'status' => 'not_contacted', 'current_value' => $c->contract_value,
            'next_follow_up_date' => CarbonImmutable::now($this->tenant->company()->timezone)->toDateString(),
        ]);
    }

    public function update(AmcRenewal $r, array $d): AmcRenewal
    {
        if (in_array($r->status, self::CLOSED, true) && ! isset($d['status'])) {
            throw ApiException::conflict('This renewal is closed.');
        }
        if (array_key_exists('assigned_user_id', $d) && $d['assigned_user_id']
            && ! CompanyMembership::where('company_id', $this->tenant->companyId())->where('user_id', $d['assigned_user_id'])->where('status', 'active')->exists()) {
            throw ApiException::validation(['assigned_user_id' => ['Select an active employee.']]);
        }
        if (isset($d['status'])) {
            if ($d['status'] === 'renewed') {
                throw ApiException::validation(['status' => ['A renewal becomes "renewed" when the new contract is activated.']]);
            }
            if (in_array($d['status'], ['lost', 'declined'], true) && trim((string) ($d['lost_reason'] ?? '')) === '') {
                throw ApiException::validation(['lost_reason' => ['Give the reason.']]);
            }
            if ($r->status === 'renewed') {
                throw ApiException::conflict('This contract has already been renewed.');
            }
        }
        $r->fill(array_intersect_key($d, array_flip(['assigned_user_id', 'status', 'proposed_value', 'next_follow_up_date', 'lost_reason'])));
        if ($r->isDirty('status')) {
            $r->closed_at = in_array($r->status, self::CLOSED, true) ? now() : null;
            if (! in_array($r->status, ['lost', 'declined'], true)) {
                $r->lost_reason = null;
            }
        }
        $r->save();
        $this->audit->record('renewal.updated', $r, ['new' => array_intersect_key($d, array_flip(['status', 'assigned_user_id', 'proposed_value']))]);

        return $r;
    }

    public function followUp(AmcRenewal $r, array $d): RenewalFollowup
    {
        if (in_array($r->status, self::CLOSED, true)) {
            throw ApiException::conflict('This renewal is closed.');
        }

        return DB::transaction(function () use ($r, $d) {
            $f = RenewalFollowup::create([
                'amc_renewal_id' => $r->id, 'followup_date' => $d['followup_date'], 'channel' => $d['channel'], 'outcome' => $d['outcome'] ?? null,
                'next_followup_date' => $d['next_followup_date'] ?? null, 'user_id' => $this->tenant->user()?->id,
            ]);
            $r->next_follow_up_date = $d['next_followup_date'] ?? null;
            if (in_array($r->status, ['not_contacted', 'follow_up_pending'], true)) {
                $r->status = 'customer_contacted';
            }
            $r->save();

            return $f;
        });
    }

    /** Pre-filled renewal quotation (one line per covered equipment, split by current value). */
    public function quotation(AmcRenewal $r): \App\Models\Quotation
    {
        if (in_array($r->status, self::CLOSED, true)) {
            throw ApiException::conflict('This renewal is closed.');
        }
        if ($r->quotation_id && ($q = \App\Models\Quotation::find($r->quotation_id)) && in_array($q->status, ['draft', 'sent', 'viewed', 'accepted'], true)) {
            return $q;
        }
        $c = AmcContract::with(['amcContractEquipment.equipment:id,name,asset_code,serial_no'])->findOrFail($r->amc_contract_id);
        $tz = $this->tenant->company()->timezone;
        $start = max($c->end_date->addDay()->toDateString(), CarbonImmutable::now($tz)->toDateString());
        $end = CarbonImmutable::parse($start)->addYear()->subDay();
        $value = (string) ($r->proposed_value ?? $c->contract_value);
        $rate = $c->gst_treatment === 'exempt' ? '0' : (string) $c->tax_rate;

        return app(QuotationService::class)->save(null, [
            'type' => 'amc_renewal', 'customer_id' => $c->customer_id, 'amc_contract_id' => $c->id, 'pricing_mode' => 'exclusive',
            'terms' => $c->coverage_terms, 'notes' => 'Renewal of '.$c->contract_no,
            'items' => [[
                'description' => "AMC renewal of {$c->contract_no} for ".CarbonImmutable::parse($start)->format('d M Y').' – '.$end->format('d M Y')
                    .' covering '.$c->amcContractEquipment->count().' equipment ('.$c->amcContractEquipment->take(5)->map(fn ($l) => $l->equipment?->asset_code)->filter()->implode(', ')
                    .($c->amcContractEquipment->count() > 5 ? '…' : '').')',
                'hsn_sac' => '998719', 'quantity' => 1, 'unit' => 'year', 'rate' => $value, 'tax_rate' => $rate,
                'equipment_id' => $c->amcContractEquipment->count() === 1 ? $c->amcContractEquipment->first()->equipment_id : null,
            ]],
        ]);
    }

    /**
     * Skip the quotation: copy the contract into a draft renewal contract
     * starting the day after it ends (activate it to complete the renewal).
     */
    public function renewDirect(AmcRenewal $r, array $opt = []): AmcContract
    {
        if (in_array($r->status, self::CLOSED, true)) {
            throw ApiException::conflict('This renewal is closed.');
        }
        if ($r->renewed_contract_id && AmcContract::whereKey($r->renewed_contract_id)->whereNotIn('status', ['cancelled'])->exists()) {
            throw ApiException::conflict('A renewal contract already exists. Open it from the contract page.');
        }
        $c = AmcContract::with('amcContractEquipment')->findOrFail($r->amc_contract_id);
        $tz = $this->tenant->company()->timezone;
        $start = $opt['start_date'] ?? max($c->end_date->addDay()->toDateString(), CarbonImmutable::now($tz)->toDateString());
        $end = $opt['end_date'] ?? CarbonImmutable::parse($start)->addYear()->subDay()->toDateString();
        $new = app(\App\Services\Amc\AmcContractService::class)->create([
            'customer_id' => $c->customer_id, 'amc_type_id' => $c->amc_type_id, 'start_date' => $start, 'end_date' => $end,
            'contract_value' => (string) ($opt['contract_value'] ?? $r->proposed_value ?? $c->contract_value), 'discount' => '0', 'gst_treatment' => $c->gst_treatment,
            'tax_rate' => (string) $c->tax_rate, 'service_frequency' => $c->service_frequency, 'preventive_visits' => $c->preventive_visits,
            'breakdown_visits' => $c->breakdown_visits, 'response_time_hours' => $c->response_time_hours, 'parts_coverage' => $c->parts_coverage,
            'coverage_terms' => $c->coverage_terms, 'exclusions' => $c->exclusions, 'payment_terms' => $c->payment_terms, 'service_manager_id' => $c->service_manager_id,
            'notes' => 'Renewal of '.$c->contract_no, 'equipment' => $c->amcContractEquipment->map(fn ($l) => ['equipment_id' => $l->equipment_id, 'coverage_notes' => $l->coverage_notes])->all(),
        ]);
        $new->forceFill(['renewed_from_id' => $c->id])->save();
        $r->forceFill(['renewed_contract_id' => $new->id, 'status' => 'accepted'])->save();
        $this->audit->record('renewal.contract_created', $r, ['new' => ['contract' => $new->contract_no]]);

        return $new;
    }

    public static function customerOf(AmcRenewal $r): ?Customer
    {
        return Customer::find(AmcContract::whereKey($r->amc_contract_id)->value('customer_id'));
    }
}
