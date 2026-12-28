<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionOrder;
use App\Services\Billing\BillingService;
use App\Services\Billing\InvoicePdfService;
use App\Services\Billing\RazorpayGateway;
use App\Services\Billing\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BillingController extends Controller
{
    public function __construct(
        private readonly BillingService $billing,
        private readonly SubscriptionService $subscriptions,
        private readonly TenantContext $tenant,
    ) {}

    /** GET /api/v1/plans — public, GST-inclusive prices from the database. */
    public function plans(): JsonResponse
    {
        return ApiResponse::ok($this->billing->catalogue());
    }

    /** GET /api/v1/subscriptions/current */
    public function current(RazorpayGateway $gateway): JsonResponse
    {
        $company = $this->tenant->company();

        return ApiResponse::ok([
            'subscription' => $this->subscriptions->summary($company),
            'plans' => $this->billing->catalogue($company),
            'payment_mode' => $gateway->configured() ? 'razorpay' : (app()->environment('local') ? 'simulator' : 'unavailable'),
            'gst_note' => 'All prices include GST. GST is shown separately on your invoice.',
        ]);
    }

    /** POST /api/v1/billing/create-order */
    public function createOrder(Request $request): JsonResponse
    {
        $data = $request->validate(['plan_price_id' => ['required', 'integer']]);

        return ApiResponse::created(
            $this->billing->createOrder($this->tenant->company(), $this->tenant->user(), (int) $data['plan_price_id']),
            'Order created.',
        );
    }

    /** POST /api/v1/billing/verify-payment — Razorpay checkout callback. */
    public function verifyPayment(Request $request): JsonResponse
    {
        $d = $request->validate([
            'order_id' => ['required', 'string', 'size:26'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);
        $result = $this->billing->verifyCheckout($this->tenant->company(), $d['order_id'], $d['razorpay_payment_id'], $d['razorpay_order_id'], $d['razorpay_signature']);

        return ApiResponse::ok($result + ['subscription' => $this->subscriptions->summary($this->tenant->company())], 'Payment successful. Your subscription is active.');
    }

    /** POST /api/v1/billing/simulate-payment — local development only. */
    public function simulatePayment(Request $request): JsonResponse
    {
        $d = $request->validate(['order_id' => ['required', 'string', 'size:26']]);
        $result = $this->billing->simulate($this->tenant->company(), $d['order_id']);

        return ApiResponse::ok($result + ['subscription' => $this->subscriptions->summary($this->tenant->company())], 'Test payment recorded. Your subscription is active.');
    }

    /** GET /api/v1/billing/invoices */
    public function invoices(): JsonResponse
    {
        $page = SubscriptionInvoice::with('subscriptionInvoiceItems')->latest('id')->paginate($this->perPage());

        return ApiResponse::paginated($page, fn (SubscriptionInvoice $i) => [
            'id' => $i->id,
            'invoice_no' => $i->invoice_no,
            'invoice_date' => $i->invoice_date?->toDateString(),
            'description' => $i->subscriptionInvoiceItems->first()?->description,
            'taxable_value' => $i->taxable_value,
            'total_tax' => $i->total_tax,
            'total_amount' => $i->total_amount,
            'payment_status' => $i->payment_status,
        ]);
    }

    /** GET /api/v1/billing/invoices/{invoice}/pdf */
    public function invoicePdf(SubscriptionInvoice $invoice, InvoicePdfService $pdf): Response
    {
        return $pdf->download($invoice);
    }

    /** GET /api/v1/billing/orders/{publicId} — lets the UI poll an order after checkout. */
    public function order(string $publicId): JsonResponse
    {
        $o = SubscriptionOrder::where('public_id', $publicId)->firstOrFail();

        return ApiResponse::ok(['order_id' => $o->public_id, 'status' => $o->status, 'amount' => $o->amount, 'paid_at' => $o->paid_at?->toIso8601String()]);
    }
}
