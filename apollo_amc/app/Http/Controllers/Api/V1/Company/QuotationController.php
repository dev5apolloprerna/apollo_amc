<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Quotation;
use App\Services\Commercial\CommercialPdf;
use App\Services\Commercial\LineCalculator;
use App\Services\Commercial\QuotationService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Quotations — /api/v1/quotations */
class QuotationController extends Controller
{
    public const STATUSES = ['draft', 'sent', 'viewed', 'accepted', 'rejected', 'expired', 'converted'];

    public function __construct(private readonly QuotationService $quotes, private readonly BranchAccess $branches, private readonly TenantContext $tenant) {}

    public function index(Request $request): JsonResponse
    {
        QuotationService::expire($this->tenant->companyId(), $this->tenant->company()->timezone);
        $search = trim((string) $request->input('search'));
        $q = $this->branches->scope(Quotation::query())->with(['customer:id,name,customer_code', 'createdBy:id,name'])
            ->when($request->input('status') === 'open', fn ($w) => $w->whereIn('status', ['draft', 'sent', 'viewed']))
            ->when($request->filled('status') && $request->input('status') !== 'open', fn ($w) => $w->where('status', $request->input('status')))
            ->when($request->filled('type'), fn ($w) => $w->where('type', $request->input('type')))
            ->when($request->filled('customer_id'), fn ($w) => $w->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('amc_contract_id'), fn ($w) => $w->where('amc_contract_id', $request->integer('amc_contract_id')))
            ->when($request->filled('from'), fn ($w) => $w->whereDate('quotation_date', '>=', $request->date('from')->toDateString()))
            ->when($request->filled('to'), fn ($w) => $w->whereDate('quotation_date', '<=', $request->date('to')->toDateString()))
            ->when($search !== '', fn ($w) => $w->where(fn ($x) => $x->where('quotation_no', 'like', $this->like($search))
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $this->like($search))->orWhere('customer_code', 'like', $this->like($search)))));
        $this->applySort($q, ['date' => 'quotation_date', 'total' => 'grand_total', 'id' => 'id']);

        return ApiResponse::paginated($q->paginate($this->perPage()), fn (Quotation $x) => self::row($x));
    }

    public function show(int $id): JsonResponse
    {
        $q = $this->find($id)->load(['customer:id,name,customer_code,mobile,email,gstin,state_code', 'amcContract:id,contract_no,end_date',
            'complaint:id,complaint_no', 'convertedContract:id,contract_no', 'createdBy:id,name', 'quotationItems' => fn ($i) => $i->orderBy('sort_order')->with('equipment:id,asset_code,name')]);
        $invoice = \App\Models\CustomerInvoice::where('quotation_id', $q->id)->where('status', '!=', 'cancelled')->first(['id', 'invoice_no']);

        return ApiResponse::ok(self::row($q) + [
            'customer' => $q->customer?->only(['id', 'name', 'customer_code', 'mobile', 'email', 'gstin', 'state_code']),
            'amc_contract' => $q->amcContract?->only(['id', 'contract_no']), 'complaint' => $q->complaint?->only(['id', 'complaint_no']),
            'converted_contract' => $q->convertedContract?->only(['id', 'contract_no']), 'invoice' => $invoice?->only(['id', 'invoice_no']),
            'pricing_mode' => $q->pricing_mode, 'place_of_supply' => $q->place_of_supply, 'subtotal' => $q->subtotal, 'discount' => $q->discount,
            'taxable_amount' => $q->taxable_amount, 'cgst' => $q->cgst, 'sgst' => $q->sgst, 'igst' => $q->igst, 'tax_amount' => $q->tax_amount,
            'terms' => $q->terms, 'notes' => $q->notes, 'sent_at' => $q->sent_at?->toIso8601String(), 'viewed_at' => $q->viewed_at?->toIso8601String(),
            'accepted_at' => $q->accepted_at?->toIso8601String(), 'accepted_by_name' => $q->accepted_by_name, 'rejected_at' => $q->rejected_at?->toIso8601String(),
            'rejection_reason' => $q->rejection_reason, 'public_url' => QuotationService::publicUrl($q), 'created_by' => $q->createdBy?->name,
            'items' => $q->quotationItems->map(fn ($i) => self::item($i))->values(),
        ]);
    }

    /** Live totals while editing (nothing saved). */
    public function calculate(Request $request): JsonResponse
    {
        $d = $request->validate(self::itemRules(false) + ['customer_id' => ['nullable', 'integer'], 'place_of_supply' => ['nullable', 'string', 'size:2']]);
        $pos = $d['place_of_supply'] ?? (isset($d['customer_id']) ? \App\Models\Customer::whereKey($d['customer_id'])->value('state_code') : null);
        $r = LineCalculator::calculate($d['items'], $d['pricing_mode'] ?? 'exclusive', QuotationService::intraState($this->tenant->company()->state_code, $pos), $d['discount'] ?? 0);

        return ApiResponse::ok($r + ['intra_state' => QuotationService::intraState($this->tenant->company()->state_code, $pos)]);
    }

    public function store(Request $request): JsonResponse
    {
        $q = $this->quotes->save(null, $request->validate($this->rules(true)));

        return ApiResponse::created(['id' => $q->id, 'quotation_no' => $q->quotation_no], "Quotation {$q->quotation_no} saved as draft.");
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $q = $this->quotes->save($this->find($id), $request->validate($this->rules(false)));

        return ApiResponse::ok(['id' => $q->id], 'Quotation saved.'.($q->status === 'draft' && $q->sent_at ? ' Send it again so the customer sees the changes.' : ''));
    }

    public function destroy(int $id): JsonResponse
    {
        $this->quotes->delete($this->find($id));

        return ApiResponse::ok(null, 'Quotation deleted.');
    }

    public function send(int $id): JsonResponse
    {
        $r = $this->quotes->send($this->find($id));

        return ApiResponse::ok($r, $r['emailed'] ? 'Quotation emailed to the customer.' : 'Quotation marked as sent. The customer has no email — share the link instead.');
    }

    public function accept(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['accepted_by_name' => ['required', 'string', 'max:120']]);
        $this->quotes->accept($this->find($id), $d['accepted_by_name'], $request->ip());

        return ApiResponse::ok(null, 'Quotation marked as accepted.');
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $this->quotes->reject($this->find($id), $d['reason'] ?? null);

        return ApiResponse::ok(null, 'Quotation marked as rejected.');
    }

    public function convert(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['amc_type_id' => ['nullable', 'integer'], 'start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after:start_date']]);
        $r = $this->quotes->convert($this->find($id), $d);

        return ApiResponse::ok($r, $r['type'] === 'contract' ? "Draft contract {$r['number']} created. Review and activate it." : "Invoice {$r['number']} issued.");
    }

    public function pdf(int $id): Response
    {
        return CommercialPdf::quotation($this->find($id));
    }

    private function find(int $id): Quotation
    {
        return $this->branches->scope(Quotation::query())->findOrFail($id);
    }

    private function rules(bool $create): array
    {
        $req = $create ? 'required' : 'sometimes';

        return [
            'type' => [$req, Rule::in(QuotationService::TYPES)],
            'customer_id' => [$req, 'integer'],
            'amc_contract_id' => ['nullable', 'integer'],
            'complaint_id' => ['nullable', 'integer'],
            'quotation_date' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date'],
            'place_of_supply' => ['nullable', 'string', 'size:2'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ] + self::itemRules($create);
    }

    public static function itemRules(bool $create = true): array
    {
        return [
            'pricing_mode' => ['nullable', Rule::in(['exclusive', 'inclusive'])],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'items' => [$create ? 'required' : 'required', 'array', 'min:1', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.equipment_id' => ['nullable', 'integer'],
            'items.*.hsn_sac' => ['nullable', 'string', 'max:10'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.rate' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['required', 'numeric', 'min:0', 'max:28'],
        ];
    }

    public static function row(Quotation $q): array
    {
        return [
            'id' => $q->id, 'quotation_no' => $q->quotation_no, 'type' => $q->type, 'status' => $q->status,
            'quotation_date' => $q->quotation_date?->toDateString(), 'valid_until' => $q->valid_until?->toDateString(),
            'customer_id' => $q->customer_id, 'customer_name' => $q->relationLoaded('customer') ? $q->customer?->name : null,
            'customer_code' => $q->relationLoaded('customer') ? $q->customer?->customer_code : null,
            'amc_contract_id' => $q->amc_contract_id, 'grand_total' => $q->grand_total, 'taxable_amount' => $q->taxable_amount,
            'converted_contract_id' => $q->converted_contract_id,
        ];
    }

    public static function item($i): array
    {
        return ['id' => $i->id, 'equipment_id' => $i->equipment_id, 'equipment' => $i->relationLoaded('equipment') && $i->equipment ? $i->equipment->asset_code.' · '.$i->equipment->name : null,
            'description' => $i->description, 'hsn_sac' => $i->hsn_sac, 'quantity' => $i->quantity, 'unit' => $i->unit, 'rate' => $i->rate, 'discount' => $i->discount,
            'tax_rate' => $i->tax_rate, 'taxable_amount' => $i->taxable_amount, 'tax_amount' => $i->tax_amount, 'total' => $i->total];
    }
}
