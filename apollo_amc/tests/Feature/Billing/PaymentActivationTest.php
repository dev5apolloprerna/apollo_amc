<?php

namespace Tests\Feature\Billing;

use App\Models\PlanPrice;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionOrder;
use App\Models\SubscriptionPayment;
use App\Services\Billing\PaymentActivationService;
use App\Services\Billing\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentActivationTest extends TestCase
{
    private function order($membership, string $plan = 'starter', string $cycle = 'monthly', array $extra = []): SubscriptionOrder
    {
        $price = PlanPrice::whereHas('plan', fn ($q) => $q->where('code', $plan))->where('cycle', $cycle)->firstOrFail();

        return app(TenantContext::class)->runAs($membership->company, fn () => SubscriptionOrder::create(array_merge([
            'plan_price_id' => $price->id, 'purpose' => 'new', 'gateway' => 'razorpay', 'currency' => 'INR',
            'list_price' => $price->inclusive_price, 'discount' => '0.00', 'amount' => $price->inclusive_price,
            'taxable_amount' => '677.12', 'tax_amount' => '121.88', 'tax_rate' => '18.00', 'auto_renew' => false,
            'status' => 'attempted', 'idempotency_key' => (string) Str::ulid(), 'gateway_order_id' => 'order_'.Str::random(10),
        ], $extra)));
    }

    public function test_activation_is_idempotent_and_creates_one_gst_invoice(): void
    {
        $m = $this->makeCompany();
        app(SubscriptionService::class)->startTrial($m->company);
        $order = $this->order($m);
        $svc = app(PaymentActivationService::class);

        $first = $svc->activate($order, 'pay_1', 'upi');
        $second = $svc->activate($order, 'pay_1', 'upi');
        $third = $svc->activate($order->fresh(), 'pay_other', 'upi');

        $this->assertFalse($first['duplicate']);
        $this->assertTrue($second['duplicate']);
        $this->assertTrue($third['duplicate']);
        $this->assertSame(1, SubscriptionPayment::withoutGlobalScope('company')->count());
        $invoice = SubscriptionInvoice::withoutGlobalScope('company')->firstOrFail();
        $this->assertSame('799.00', (string) $invoice->total_amount);
        $this->assertSame('677.12', (string) $invoice->taxable_value);
        $this->assertSame('60.94', (string) $invoice->cgst);   // intra-state (Gujarat → Gujarat)
        $this->assertSame('60.94', (string) $invoice->sgst);
        $this->assertSame('0.00', (string) $invoice->igst);
        $this->assertMatchesRegularExpression('#^AI/SAAS/\d{4}-\d{2}/00001$#', $invoice->invoice_no);

        $summary = app(SubscriptionService::class)->summary($m->company);
        $this->assertSame('active', $summary['status']);
        $this->assertSame(500, $summary['limits']['customers']);
        $this->assertSame(30, $summary['days_left']);
    }

    public function test_same_plan_renewal_extends_from_paid_through(): void
    {
        $m = $this->makeCompany();
        $svc = app(PaymentActivationService::class);
        $svc->activate($this->order($m), 'pay_a', 'card');
        $first = app(SubscriptionService::class)->current($m->company)->paid_through->toDateString();

        $res = $svc->activate($this->order($m), 'pay_b', 'card');
        $this->assertSame(\Carbon\Carbon::parse($first)->addDays(30)->toDateString(), $res['paid_through']);
    }

    public function test_inter_state_company_is_charged_igst(): void
    {
        $m = $this->makeCompany();
        $m->company->forceFill(['state_code' => '27'])->save();
        app(PaymentActivationService::class)->activate($this->order($m), 'pay_x', 'upi');
        $invoice = SubscriptionInvoice::withoutGlobalScope('company')->firstOrFail();
        $this->assertSame('121.88', (string) $invoice->igst);
        $this->assertSame('0.00', (string) $invoice->cgst);
    }

    public function test_webhook_requires_signature_and_is_idempotent(): void
    {
        config(['apollo.razorpay.webhook_secret' => 'whsec_test']);
        $m = $this->makeCompany();
        $order = $this->order($m);
        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => [
            'id' => 'pay_wh1', 'order_id' => $order->gateway_order_id, 'amount' => 79900, 'status' => 'captured', 'method' => 'upi',
        ]]]]);
        $sig = hash_hmac('sha256', $body, 'whsec_test');

        $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => 'bad'], $body)->assertStatus(400);
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $sig, 'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_1'];
        $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], $headers, $body)->assertOk()->assertJsonPath('data.result', 'activated');
        $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], $headers, $body)->assertOk()->assertJsonPath('data.result', 'duplicate');

        $this->assertSame(1, SubscriptionPayment::withoutGlobalScope('company')->count());
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_invoices_are_tenant_isolated(): void
    {
        $a = $this->makeCompany('Alpha');
        $b = $this->makeCompany('Beta');
        app(PaymentActivationService::class)->activate($this->order($b), 'pay_b1', 'upi');
        $invoiceB = SubscriptionInvoice::withoutGlobalScope('company')->firstOrFail();

        $tokenA = $this->loginCompany($a->user)['token'];
        $this->asBearer($tokenA)->getJson('/api/v1/billing/invoices')->assertOk()->assertJsonCount(0, 'data');
        $this->asBearer($tokenA)->get("/api/v1/billing/invoices/{$invoiceB->id}/pdf")->assertStatus(404);
    }

    public function test_expired_subscription_is_read_only(): void
    {
        $m = $this->makeCompany();
        $sub = app(SubscriptionService::class)->startTrial($m->company);
        $sub->forceFill(['paid_through' => now()->subDays(3)->toDateString()])->save();

        $summary = app(SubscriptionService::class)->summary($m->company->fresh());
        $this->assertSame('expired', $summary['status']);
        $this->assertTrue($summary['read_only']);
        $this->assertFalse(app(SubscriptionService::class)->isWritable($m->company));
    }
}
