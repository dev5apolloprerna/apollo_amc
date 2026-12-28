<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AmcContract;
use App\Models\CustomerInvoice;
use App\Models\CustomerPayment;
use App\Services\Commercial\CommercialPdf;
use App\Services\Commercial\InvoiceService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Customer tax invoices — /api/v1/invoices */
class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoices, private readonly BranchAccess $branches, private readonly TenantContext $tenant) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));
        $today = CarbonImmutable::now($this->tenant->company()->timezone)->toDateString();
        $status = (string) $request->input('status');
        $q = $this->branches->scope(CustomerInvoice::query())->with(['customer:id,name,customer_code', 'amcContract:id,contract_no'])
            ->when($status === 'unpaid', fn ($w) => $w->whereIn('status', ['issued', 'partially_paid']))
            ->when($status === 'overdue', fn ($w) => $w->whereIn('status', ['issued', 'partially_paid'])->whereDate('due_date', '<', $today))
            ->when(! in_array($status, ['', 'unpaid', 'overdue'], true), fn ($w) => $w->where('status', $status))
            ->when($request->filled('customer_id'), fn ($w) => $w->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('amc_contract_id'), fn ($w) => $w->where('amc_contract_id', $request->integer('amc_contract_id')))
            ->when($request->filled('from'), fn ($w) => $w->whereDate('invoice_date', '>=', $request->date('from')->toDateString()))
            ->when($request->filled('to'), fn ($w) => $w->whereDate('invoice_date', '<=', $request->date('to')->toDateString()))
            ->when($search !== '', fn ($w) => $w->where(fn ($x) => $x->where('invoice_no', 'like', $this->like($search))
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $this->like($search))->orWhere('customer_code', 'like', $this->like($search)))));
        $this->applySort($q, ['date' => 'invoice_date', 'due' => 'due_date', 'total' => 'total_amount', 'balance' => 'balance', 'id' => 'id']);

        return ApiResponse::paginated($q->paginate($this->perPage()), fn (CustomerInvoice $i) => self::row($i, $today));
    }

    public function show(int $id): JsonResponse
    {
        $i = $this->find($id)->load(['customer:id,name,customer_code,mobile,email,gstin,state_code', 'amcContract:id,contract_no', 'quotation:id,quotation_no', 'createdBy:id,name',
            'customerInvoiceItems' => fn ($x) => $x->orderBy('sort_order')->with('equipment:id,asset_code,name')]);
        $today = CarbonImmutable::now($this->tenant->company()->timezone)->toDateString();
        $payments = CustomerPayment::where('customer_invoice_id', $i->id)->orderByDesc('payment_date')->get();

        return ApiResponse::ok(self::row($i, $today) + [
            'customer' => $i->customer?->only(['id', 'name', 'customer_code', 'mobile', 'email', 'gstin', 'state_code']),
            'quotation' => $i->quotation?->only(['id', 'quotation_no']), 'place_of_supply' => $i->place_of_supply,
            'subtotal' => $i->subtotal, 'discount' => $i->discount, 'taxable_amount' => $i->taxable_amount, 'cgst' => $i->cgst, 'sgst' => $i->sgst, 'igst' => $i->igst,
            'tax_amount' => $i->tax_amount, 'notes' => $i->notes, 'created_by' => $i->createdBy?->name,
            'items' => $i->customerInvoiceItems->map(fn ($x) => QuotationController::item($x))->values(),
            'payments' => $payments->map(fn ($p) => PaymentController::row($p))->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate([
            'customer_id' => ['required', 'integer'], 'amc_contract_id' => ['nullable', 'integer'], 'quotation_id' => ['nullable', 'integer'],
            'invoice_date' => ['nullable', 'date'], 'due_date' => ['nullable', 'date'], 'place_of_supply' => ['nullable', 'string', 'size:2'], 'notes' => ['nullable', 'string', 'max:2000'],
        ] + QuotationController::itemRules());
        $i = $this->invoices->create($d);

        return ApiResponse::created(['id' => $i->id, 'invoice_no' => $i->invoice_no], "Invoice {$i->invoice_no} issued.");
    }

    /** POST /amc-contracts/{id}/invoice */
    public function fromContract(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['invoice_date' => ['nullable', 'date'], 'due_date' => ['nullable', 'date'], 'force' => ['nullable', 'boolean'], 'notes' => ['nullable', 'string', 'max:2000']]);
        $i = $this->invoices->fromContract($this->branches->scope(AmcContract::query())->findOrFail($id), $d);

        return ApiResponse::created(['id' => $i->id, 'invoice_no' => $i->invoice_no], "Invoice {$i->invoice_no} issued.");
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $this->invoices->cancel($this->find($id), $d['reason']);

        return ApiResponse::ok(null, 'Invoice cancelled. Its number stays in the series.');
    }

    public function pdf(int $id): Response
    {
        return CommercialPdf::invoice($this->find($id));
    }

    private function find(int $id): CustomerInvoice
    {
        return $this->branches->scope(CustomerInvoice::query())->findOrFail($id);
    }

    public static function row(CustomerInvoice $i, string $today): array
    {
        return [
            'id' => $i->id, 'invoice_no' => $i->invoice_no, 'status' => $i->status, 'invoice_date' => $i->invoice_date?->toDateString(), 'due_date' => $i->due_date?->toDateString(),
            'overdue' => in_array($i->status, ['issued', 'partially_paid'], true) && $i->due_date && $i->due_date->toDateString() < $today,
            'customer_id' => $i->customer_id, 'customer_name' => $i->relationLoaded('customer') ? $i->customer?->name : null,
            'customer_code' => $i->relationLoaded('customer') ? $i->customer?->customer_code : null,
            'amc_contract_id' => $i->amc_contract_id, 'contract_no' => $i->relationLoaded('amcContract') ? $i->amcContract?->contract_no : null,
            'total_amount' => $i->total_amount, 'amount_paid' => $i->amount_paid, 'balance' => $i->balance,
        ];
    }
}
