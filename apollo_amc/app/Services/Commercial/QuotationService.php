<?php

namespace App\Services\Commercial;

use App\Exceptions\ApiException;
use App\Models\AmcContract;
use App\Models\AmcContractEquipment;
use App\Models\AmcRenewal;
use App\Models\AmcType;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Services\Amc\AmcContractService;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\NumberSequenceService;
use App\Services\Notifications\NotificationService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Quotations: GST line maths, numbering QT/2026-27/00001, send (email + public
 * link), customer accept/reject online, expiry, and conversion into an AMC
 * contract (new / renewal) or an invoice (chargeable service, parts).
 */
class QuotationService
{
    public const TYPES = ['new_amc', 'amc_renewal', 'chargeable_service', 'equipment_maintenance', 'spare_parts'];

    public const EDITABLE = ['draft', 'sent', 'viewed'];

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly NumberSequenceService $numbers,
        private readonly BranchAccess $branches,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function save(?Quotation $q, array $d): Quotation
    {
        if ($q && ! in_array($q->status, self::EDITABLE, true)) {
            throw ApiException::conflict('Only draft or sent quotations can be edited.');
        }
        $customer = Customer::findOrFail($d['customer_id'] ?? $q?->customer_id);
        $this->branches->assertAllowed($customer->branch_id);
        $contractId = array_key_exists('amc_contract_id', $d) ? $d['amc_contract_id'] : $q?->amc_contract_id;
        if ($contractId && ! AmcContract::where('customer_id', $customer->id)->whereKey($contractId)->exists()) {
            throw ApiException::validation(['amc_contract_id' => ['Select a contract of this customer.']]);
        }
        if (! empty($d['complaint_id']) && ! Complaint::where('customer_id', $customer->id)->whereKey($d['complaint_id'])->exists()) {
            throw ApiException::validation(['complaint_id' => ['Select a complaint of this customer.']]);
        }
        $eqIds = array_filter(array_map(fn ($i) => $i['equipment_id'] ?? null, $d['items']));
        if ($eqIds && Equipment::where('customer_id', $customer->id)->whereIn('id', $eqIds)->count() !== count(array_unique($eqIds))) {
            throw ApiException::validation(['items' => ['Equipment on a line must belong to this customer.']]);
        }
        $tz = $this->tenant->company()->timezone;
        $date = CarbonImmutable::parse($d['quotation_date'] ?? $q?->quotation_date?->toDateString() ?? CarbonImmutable::now($tz)->toDateString());
        $valid = CarbonImmutable::parse($d['valid_until'] ?? $date->addDays(30)->toDateString());
        if ($valid->lt($date)) {
            throw ApiException::validation(['valid_until' => ['Valid-until must be on or after the quotation date.']]);
        }
        $pos = $d['place_of_supply'] ?? $customer->state_code ?? $this->tenant->company()->state_code;
        $calc = LineCalculator::calculate($d['items'], $d['pricing_mode'] ?? 'exclusive', self::intraState($this->tenant->company()->state_code, $pos), $d['discount'] ?? 0);

        $saved = DB::transaction(function () use ($q, $d, $customer, $contractId, $date, $valid, $pos, $calc) {
            $q ??= new Quotation(['status' => 'draft', 'created_by' => $this->tenant->user()?->id]);
            $isNew = ! $q->exists;
            $t = $calc['totals'];
            $q->fill([
                'type' => $d['type'] ?? $q->type ?? 'new_amc', 'customer_id' => $customer->id, 'branch_id' => $customer->branch_id, 'amc_contract_id' => $contractId,
                'complaint_id' => $d['complaint_id'] ?? $q->complaint_id, 'quotation_date' => $date->toDateString(), 'valid_until' => $valid->toDateString(),
                'pricing_mode' => $d['pricing_mode'] ?? 'exclusive', 'place_of_supply' => $pos, 'subtotal' => $t['subtotal'], 'discount' => $t['discount'],
                'taxable_amount' => $t['taxable'], 'cgst' => $t['cgst'], 'sgst' => $t['sgst'], 'igst' => $t['igst'], 'tax_amount' => $t['tax'], 'grand_total' => $t['total'],
                'terms' => $d['terms'] ?? $q->terms, 'notes' => $d['notes'] ?? $q->notes,
            ]);
            if ($isNew) {
                $q->quotation_no = $this->numbers->next($this->tenant->companyId(), 'quotation', 'QT', NumberSequenceService::financialYear($date));
            } elseif ($q->status !== 'draft') {
                $q->status = 'draft'; // changed after sending: must be re-sent
            }
            $q->save();
            QuotationItem::where('quotation_id', $q->id)->delete();
            foreach ($calc['items'] as $it) {
                QuotationItem::create($it + ['quotation_id' => $q->id]);
            }
            $this->audit->record($isNew ? 'quotation.created' : 'quotation.updated', $q, ['new' => ['total' => $q->grand_total]]);

            return $q;
        });
        $this->syncRenewal($saved, 'quotation_draft');

        return $saved;
    }

    /** @return array{emailed: bool, url: string} */
    public function send(Quotation $q): array
    {
        if (! in_array($q->status, ['draft', 'sent', 'viewed'], true)) {
            throw ApiException::conflict('This quotation is '.$q->status.' and cannot be sent.');
        }
        if ($q->valid_until->toDateString() < CarbonImmutable::now($this->tenant->company()->timezone)->toDateString()) {
            throw ApiException::conflict('This quotation has expired. Change the valid-until date first.');
        }
        $q->forceFill(['status' => $q->status === 'viewed' ? 'viewed' : 'sent', 'sent_at' => now()])->save();
        $customer = Customer::find($q->customer_id);
        $url = self::publicUrl($q);
        $to = NotificationService::customer($customer);
        $this->notifications->notify('quotation.sent', $to, [
            'customer_name' => $customer->name, 'quotation_no' => $q->quotation_no, 'amount' => '₹'.number_format((float) $q->grand_total, 2),
            'valid_until' => $q->valid_until->format('d M Y'), 'quotation_url' => $url,
        ], 'quotation:'.$q->id.':'.now()->timestamp, $url);
        $this->syncRenewal($q, 'quotation_sent');
        $this->audit->record('quotation.sent', $q);

        return ['emailed' => (bool) ($to[0]['email'] ?? null), 'url' => $url];
    }

    public function accept(Quotation $q, string $name, ?string $ip = null): Quotation
    {
        if (! in_array($q->status, ['draft', 'sent', 'viewed'], true)) {
            throw ApiException::conflict('This quotation is already '.$q->status.'.');
        }
        $tz = $this->tenant->company()?->timezone ?? 'Asia/Kolkata';
        if ($q->valid_until->toDateString() < CarbonImmutable::now($tz)->toDateString()) {
            $q->forceFill(['status' => 'expired'])->save();
            throw ApiException::conflict('This quotation has expired. Please ask for a new one.');
        }
        $q->forceFill(['status' => 'accepted', 'accepted_at' => now(), 'accepted_by_name' => mb_substr($name, 0, 255), 'accepted_ip' => $ip])->save();
        $this->syncRenewal($q, 'accepted', (string) $q->taxable_amount);
        $this->audit->record('quotation.accepted', $q, ['new' => ['by' => $name]]);

        return $q;
    }

    public function reject(Quotation $q, ?string $reason): Quotation
    {
        if (! in_array($q->status, ['draft', 'sent', 'viewed'], true)) {
            throw ApiException::conflict('This quotation is already '.$q->status.'.');
        }
        $q->forceFill(['status' => 'rejected', 'rejected_at' => now(), 'rejection_reason' => $reason ? mb_substr($reason, 0, 255) : null])->save();
        $this->syncRenewal($q, 'negotiation');
        $this->audit->record('quotation.rejected', $q, ['new' => ['reason' => $reason]]);

        return $q;
    }

    /**
     * Accepted quotation → draft AMC contract (new/renewal) or invoice (everything else).
     *
     * @return array{type:'contract'|'invoice', id:int, number:string}
     */
    public function convert(Quotation $q, array $opt = []): array
    {
        if ($q->status !== 'accepted') {
            throw ApiException::conflict('Only accepted quotations can be converted.');
        }
        $q->loadMissing('quotationItems');
        if (! in_array($q->type, ['new_amc', 'amc_renewal'], true)) {
            $inv = app(InvoiceService::class)->create([
                'customer_id' => $q->customer_id, 'quotation_id' => $q->id, 'amc_contract_id' => $q->amc_contract_id, 'place_of_supply' => $q->place_of_supply,
                'pricing_mode' => $q->pricing_mode, 'notes' => $q->notes,
                'items' => $q->quotationItems->sortBy('sort_order')->map(fn ($i) => $i->only(['equipment_id', 'description', 'hsn_sac', 'quantity', 'unit', 'rate', 'discount', 'tax_rate']))->values()->all(),
                'discount' => $this->headerDiscount($q),
            ]);
            $q->forceFill(['status' => 'converted'])->save();

            return ['type' => 'invoice', 'id' => $inv->id, 'number' => $inv->invoice_no];
        }

        $source = $q->amc_contract_id ? AmcContract::with('amcContractEquipment')->find($q->amc_contract_id) : null;
        $tz = $this->tenant->company()->timezone;
        $start = $opt['start_date'] ?? ($source && $q->type === 'amc_renewal'
            ? max($source->end_date->addDay()->toDateString(), CarbonImmutable::now($tz)->toDateString())
            : CarbonImmutable::now($tz)->toDateString());
        $end = $opt['end_date'] ?? CarbonImmutable::parse($start)->addYear()->subDay()->toDateString();
        $equipment = $q->quotationItems->pluck('equipment_id')->filter()->unique()->values();
        if ($equipment->isEmpty() && $source) {
            $equipment = $source->amcContractEquipment->pluck('equipment_id');
        }
        if ($equipment->isEmpty()) {
            throw ApiException::validation(['items' => ['Link at least one quotation line to equipment, so the contract knows what it covers.']]);
        }
        $typeId = $opt['amc_type_id'] ?? $source?->amc_type_id ?? AmcType::where('is_active', true)->value('id');
        if (! $typeId) {
            throw ApiException::validation(['amc_type_id' => ['Create an AMC type first.']]);
        }
        $rate = (string) ($q->quotationItems->first()?->tax_rate ?? '18');

        $contract = app(AmcContractService::class)->create([
            'customer_id' => $q->customer_id, 'amc_type_id' => $typeId, 'start_date' => $start, 'end_date' => $end,
            'contract_value' => (string) $q->taxable_amount, 'discount' => '0', 'gst_treatment' => 'exclusive', 'tax_rate' => $rate,
            'service_frequency' => $source?->service_frequency ?? 'quarterly', 'preventive_visits' => $source?->preventive_visits ?? 4,
            'breakdown_visits' => $source?->breakdown_visits, 'response_time_hours' => $source?->response_time_hours, 'parts_coverage' => $source?->parts_coverage ?? 'excluded',
            'coverage_terms' => $source?->coverage_terms, 'exclusions' => $source?->exclusions, 'payment_terms' => $source?->payment_terms,
            'service_manager_id' => $source?->service_manager_id, 'notes' => 'Created from quotation '.$q->quotation_no,
            'equipment' => $equipment->map(fn ($id) => ['equipment_id' => $id])->all(), 'allow_overlap' => false,
        ]);
        if ($q->type === 'amc_renewal' && $source) {
            $contract->forceFill(['renewed_from_id' => $source->id])->save();
            AmcRenewal::where('amc_contract_id', $source->id)->update(['renewed_contract_id' => $contract->id, 'status' => 'accepted']);
        }
        $q->forceFill(['status' => 'converted', 'converted_contract_id' => $contract->id])->save();
        $this->audit->record('quotation.converted', $q, ['new' => ['contract' => $contract->contract_no]]);

        return ['type' => 'contract', 'id' => $contract->id, 'number' => $contract->contract_no];
    }

    public function delete(Quotation $q): void
    {
        if (! in_array($q->status, ['draft', 'rejected', 'expired'], true)) {
            throw ApiException::conflict('Only draft, rejected or expired quotations can be deleted.');
        }
        AmcRenewal::where('quotation_id', $q->id)->update(['quotation_id' => null]);
        $q->delete();
    }

    public static function expire(int $companyId, string $tz): int
    {
        return Quotation::withoutGlobalScope('company')->where('company_id', $companyId)->whereIn('status', ['draft', 'sent', 'viewed'])
            ->where('valid_until', '<', CarbonImmutable::now($tz)->toDateString())->update(['status' => 'expired', 'updated_at' => now()]);
    }

    public static function intraState(?string $companyState, ?string $placeOfSupply): bool
    {
        return ! $companyState || ! $placeOfSupply || $companyState === $placeOfSupply;
    }

    public static function publicUrl(Quotation $q): string
    {
        return rtrim((string) config('apollo.frontend_url'), '/').'/quote/'.$q->public_id;
    }

    private function headerDiscount(Quotation $q): string
    {
        $lineDisc = $q->quotationItems->sum(fn ($i) => (float) $i->discount);

        return number_format(max(0, (float) $q->discount - $lineDisc), 2, '.', '');
    }

    /** Keep the renewal pipeline in step with its quotation. */
    private function syncRenewal(Quotation $q, string $status, ?string $value = null): void
    {
        if ($q->type !== 'amc_renewal' || ! $q->amc_contract_id) {
            return;
        }
        $r = AmcRenewal::where('amc_contract_id', $q->amc_contract_id)->first();
        if (! $r || in_array($r->status, ['renewed', 'lost', 'declined'], true)) {
            return;
        }
        $r->forceFill(array_filter(['quotation_id' => $q->id, 'status' => $status, 'proposed_value' => $value ?? (string) $q->taxable_amount], fn ($v) => $v !== null))->save();
    }
}
