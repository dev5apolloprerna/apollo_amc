<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\CustomerPayment;
use App\Services\Commercial\CommercialPdf;
use App\Services\Commercial\PaymentService;
use App\Services\Tenancy\BranchAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Customer payments / receipts — /api/v1/payments */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments, private readonly BranchAccess $branches) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));
        $q = $this->branches->scope(CustomerPayment::query())->with(['customer:id,name,customer_code', 'customerInvoice:id,invoice_no', 'amcContract:id,contract_no'])
            ->when($request->filled('status'), fn ($w) => $w->where('status', $request->input('status')))
            ->when($request->filled('mode'), fn ($w) => $w->where('mode', $request->input('mode')))
            ->when($request->filled('customer_id'), fn ($w) => $w->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('amc_contract_id'), fn ($w) => $w->where('amc_contract_id', $request->integer('amc_contract_id')))
            ->when($request->filled('from'), fn ($w) => $w->whereDate('payment_date', '>=', $request->date('from')->toDateString()))
            ->when($request->filled('to'), fn ($w) => $w->whereDate('payment_date', '<=', $request->date('to')->toDateString()))
            ->when($search !== '', fn ($w) => $w->where(fn ($x) => $x->where('receipt_no', 'like', $this->like($search))->orWhere('transaction_reference', 'like', $this->like($search))
                ->orWhere('cheque_no', 'like', $this->like($search))
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $this->like($search))->orWhere('customer_code', 'like', $this->like($search)))));
        $this->applySort($q, ['date' => 'payment_date', 'amount' => 'amount', 'id' => 'id']);
        $total = (clone $q)->where('status', 'received')->reorder()->sum('amount');

        return ApiResponse::paginated($q->paginate($this->perPage()), fn (CustomerPayment $p) => self::row($p), 'OK', ['total_received' => round((float) $total, 2)]);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate([
            'customer_id' => ['required', 'integer'], 'customer_invoice_id' => ['nullable', 'integer'], 'amc_contract_id' => ['nullable', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'], 'payment_date' => ['nullable', 'date'], 'mode' => ['required', Rule::in(PaymentService::MODES)],
            'transaction_reference' => ['nullable', 'string', 'max:100'], 'cheque_no' => ['nullable', 'string', 'max:30'], 'cheque_date' => ['nullable', 'date'],
            'bank_name' => ['nullable', 'string', 'max:100'], 'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $p = $this->payments->record($d);

        return ApiResponse::created(['id' => $p->id, 'receipt_no' => $p->receipt_no], "Payment recorded. Receipt {$p->receipt_no}.");
    }

    public function status(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['status' => ['required', Rule::in(['bounced', 'refunded', 'cancelled'])], 'note' => ['nullable', 'string', 'max:255']]);
        $this->payments->setStatus($this->find($id), $d['status'], $d['note'] ?? null);

        return ApiResponse::ok(null, 'Payment marked as '.$d['status'].'.');
    }

    public function receipt(int $id): Response
    {
        return CommercialPdf::receipt($this->find($id));
    }

    private function find(int $id): CustomerPayment
    {
        return $this->branches->scope(CustomerPayment::query())->findOrFail($id);
    }

    public static function row(CustomerPayment $p): array
    {
        return [
            'id' => $p->id, 'receipt_no' => $p->receipt_no, 'payment_date' => $p->payment_date?->toDateString(), 'amount' => $p->amount, 'mode' => $p->mode,
            'transaction_reference' => $p->transaction_reference, 'cheque_no' => $p->cheque_no, 'bank_name' => $p->bank_name, 'status' => $p->status, 'notes' => $p->notes,
            'customer_id' => $p->customer_id, 'customer_name' => $p->relationLoaded('customer') ? $p->customer?->name : null,
            'customer_invoice_id' => $p->customer_invoice_id, 'invoice_no' => $p->relationLoaded('customerInvoice') ? $p->customerInvoice?->invoice_no : null,
            'amc_contract_id' => $p->amc_contract_id, 'contract_no' => $p->relationLoaded('amcContract') ? $p->amcContract?->contract_no : null,
        ];
    }
}
