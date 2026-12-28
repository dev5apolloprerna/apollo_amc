<?php

namespace App\Services\Billing;

use App\Domain\Billing\GstCalculator;
use App\Exceptions\ApiException;
use App\Models\Company;
use App\Models\PaymentWebhookEvent;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\SubscriptionOrder;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Apollo SaaS checkout. Prices are GST-inclusive: tax is extracted, never added.
 * A subscription is activated ONLY by PaymentActivationService after a
 * server-side verification (checkout signature or signed webhook).
 */
class BillingService
{
    public const CYCLE_LABELS = ['monthly' => 'Monthly', 'days_180' => '180 days', 'annual' => 'Annual', 'custom' => 'Custom'];

    public function __construct(
        private readonly RazorpayGateway $gateway,
        private readonly SubscriptionService $subscriptions,
        private readonly PaymentActivationService $activation,
        private readonly TenantContext $tenant,
    ) {}

    public function apolloBilling(): array
    {
        return (array) $this->subscriptions->setting('apollo_billing', ['legal_name' => 'Apollo Infotech', 'state_code' => '24', 'sac_code' => '998314', 'invoice_prefix' => 'AI/SAAS']);
    }

    public function isIntraState(Company $company): bool
    {
        $supplier = (string) ($this->apolloBilling()['state_code'] ?? '24');

        return ($company->state_code ?: $supplier) === $supplier;
    }

    /** Public plan catalogue with GST breakup per price. */
    public function catalogue(?Company $company = null): array
    {
        $intra = $company ? $this->isIntraState($company) : true;

        return Plan::with(['planPrices' => fn ($q) => $q->where('status', 'active')->orderBy('duration_days'), 'planLimits', 'planFeatures'])
            ->where('status', 'active')->where('is_public', true)->orderBy('sort_order')->get()
            ->map(fn (Plan $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'description' => $p->description,
                'is_custom' => (bool) $p->is_custom,
                'prices' => $p->planPrices->map(function (PlanPrice $pp) use ($intra) {
                    $gst = GstCalculator::fromInclusive(GstCalculator::toPaise((string) $pp->inclusive_price), (int) round($pp->tax_rate * 100), $intra);

                    return [
                        'id' => $pp->id,
                        'cycle' => $pp->cycle,
                        'cycle_label' => self::CYCLE_LABELS[$pp->cycle] ?? $pp->cycle,
                        'duration_days' => $pp->duration_days,
                        'price' => GstCalculator::format($gst['inclusive']),
                        'taxable' => GstCalculator::format($gst['taxable']),
                        'gst' => GstCalculator::format($gst['gst']),
                        'tax_rate' => (string) $pp->tax_rate,
                        'per_month' => GstCalculator::format(intdiv($gst['inclusive'] * 30, max(1, (int) $pp->duration_days))),
                    ];
                })->values(),
                'limits' => $p->planLimits->pluck('value', 'limit_key'),
                'features' => $p->planFeatures->pluck('feature_key')->values(),
            ])->values()->all();
    }

    /** Create an order and return what the browser needs to open checkout. */
    public function createOrder(Company $company, User $user, int $planPriceId): array
    {
        $price = PlanPrice::with('plan')->where('status', 'active')->find($planPriceId);
        if (! $price || ! $price->plan || $price->plan->status !== 'active' || $price->plan->is_custom) {
            throw ApiException::validation(['plan_price_id' => ['This plan is not available. Contact us for Enterprise pricing.']]);
        }
        $this->ensurePlanFits($company, $price->plan);

        $intra = $this->isIntraState($company);
        $gst = GstCalculator::fromInclusive(GstCalculator::toPaise((string) $price->inclusive_price), (int) round($price->tax_rate * 100), $intra);
        $current = $this->subscriptions->current($company);
        $purpose = ! $current || $current->status === 'trial' ? 'new'
            : ((int) $current->plan_id === (int) $price->plan_id ? 'renewal' : 'upgrade');

        $order = new SubscriptionOrder([
            'plan_price_id' => $price->id,
            'purpose' => $purpose,
            'gateway' => $this->gateway->configured() ? 'razorpay' : 'simulator',
            'currency' => 'INR',
            'list_price' => GstCalculator::format($gst['inclusive']),
            'discount' => '0.00',
            'amount' => GstCalculator::format($gst['inclusive']),
            'taxable_amount' => GstCalculator::format($gst['taxable']),
            'tax_amount' => GstCalculator::format($gst['gst']),
            'tax_rate' => (string) $price->tax_rate,
            'auto_renew' => false,
            'status' => 'created',
            'idempotency_key' => (string) Str::ulid(),
            'created_by' => $user->id,
        ]);
        $order->save();

        if ($this->gateway->configured()) {
            $rz = $this->gateway->createOrder($gst['inclusive'], $order->public_id, [
                'company' => $company->public_id, 'plan' => $price->plan->code, 'cycle' => $price->cycle,
            ]);
            $order->forceFill(['gateway_order_id' => $rz['id'], 'status' => 'attempted'])->save();
        }

        return [
            'order_id' => $order->public_id,
            'gateway' => $order->gateway,
            'key_id' => $this->gateway->configured() ? $this->gateway->keyId() : null,
            'gateway_order_id' => $order->gateway_order_id,
            'amount_paise' => $gst['inclusive'],
            'amount' => $order->amount,
            'taxable_amount' => $order->taxable_amount,
            'tax_amount' => $order->tax_amount,
            'currency' => 'INR',
            'description' => "Apollo AMC {$price->plan->name} — ".(self::CYCLE_LABELS[$price->cycle] ?? $price->cycle).' (GST incl.)',
            'prefill' => ['name' => $user->name, 'email' => $user->email, 'contact' => $user->mobile],
            'company_name' => $company->name,
        ];
    }

    /** Browser callback after Razorpay checkout. Signature + payment status verified server-side. */
    public function verifyCheckout(Company $company, string $orderPublicId, string $paymentId, string $gatewayOrderId, string $signature): array
    {
        $order = SubscriptionOrder::where('public_id', $orderPublicId)->firstOrFail();
        if ($order->gateway !== 'razorpay' || $order->gateway_order_id !== $gatewayOrderId) {
            throw ApiException::validation(['order_id' => ['Order mismatch.']]);
        }
        if (! $this->gateway->validCheckoutSignature($gatewayOrderId, $paymentId, $signature)) {
            throw ApiException::validation(['signature' => ['Payment signature verification failed.']]);
        }

        $payment = $this->gateway->fetchPayment($paymentId);
        if (($payment['order_id'] ?? null) !== $gatewayOrderId || (int) ($payment['amount'] ?? 0) !== GstCalculator::toPaise((string) $order->amount)) {
            throw ApiException::validation(['payment' => ['Payment does not match this order.']]);
        }
        if (($payment['status'] ?? '') === 'authorized') {
            $payment = $this->gateway->capture($paymentId, (int) $payment['amount']);
        }
        if (($payment['status'] ?? '') !== 'captured') {
            throw new ApiException('Payment is not complete yet. If money was deducted, it will be confirmed automatically within a few minutes.', 409);
        }

        return $this->activation->activate($order, $paymentId, $payment['method'] ?? null, $payment, $signature);
    }

    /** Local development only, when Razorpay keys are not configured. */
    public function simulate(Company $company, string $orderPublicId): array
    {
        if (! app()->environment('local') || $this->gateway->configured()) {
            throw ApiException::forbidden('The payment simulator is only available in local development.');
        }
        $order = SubscriptionOrder::where('public_id', $orderPublicId)->where('gateway', 'simulator')->firstOrFail();

        return $this->activation->activate($order, 'sim_'.Str::lower((string) Str::ulid()), 'simulator', ['simulated' => true]);
    }

    /** Razorpay webhook: signature-verified, idempotent by event id. */
    public function handleWebhook(string $rawBody, string $signature, ?string $eventId): string
    {
        if (! $this->gateway->validWebhookSignature($rawBody, $signature)) {
            throw new ApiException('Invalid webhook signature.', 400);
        }
        $payload = json_decode($rawBody, true) ?: [];
        $eventId = $eventId ?: hash('sha256', $rawBody);

        try {
            $event = PaymentWebhookEvent::create([
                'gateway' => 'razorpay', 'event_id' => $eventId, 'event_type' => (string) ($payload['event'] ?? 'unknown'),
                'payload' => $payload, 'signature_valid' => true,
            ]);
        } catch (Throwable) {
            return 'duplicate';
        }

        try {
            $result = $this->tenant->withoutTenancy(fn () => $this->processEvent($payload));
            $event->forceFill(['processed_at' => now()])->save();

            return $result;
        } catch (Throwable $e) {
            $event->forceFill(['processing_error' => Str::limit($e->getMessage(), 1000)])->save();
            throw $e;
        }
    }

    private function processEvent(array $payload): string
    {
        $type = (string) ($payload['event'] ?? '');
        $payment = $payload['payload']['payment']['entity'] ?? null;
        if (! $payment || empty($payment['order_id'])) {
            return 'ignored';
        }
        $order = SubscriptionOrder::withoutGlobalScope('company')->where('gateway_order_id', $payment['order_id'])->first();
        if (! $order) {
            return 'unknown_order';
        }

        if (in_array($type, ['payment.captured', 'order.paid'], true) && ($payment['status'] ?? '') === 'captured') {
            if ((int) $payment['amount'] !== GstCalculator::toPaise((string) $order->amount)) {
                return 'amount_mismatch';
            }
            $this->activation->activate($order, (string) $payment['id'], $payment['method'] ?? null, $payment);

            return 'activated';
        }
        if ($type === 'payment.failed') {
            $this->activation->recordFailure($order, (string) $payment['id'], $payment);

            return 'failed_recorded';
        }

        return 'ignored';
    }

    /** Downgrades must fit current usage (e.g. 600 customers cannot move to a 500-customer plan). */
    private function ensurePlanFits(Company $company, Plan $plan): void
    {
        $limits = $plan->planLimits()->pluck('value', 'limit_key');
        $usage = $this->subscriptions->usage($company);
        $over = [];
        foreach ($usage as $key => $used) {
            $limit = (int) ($limits[$key] ?? -1);
            if ($limit >= 0 && $used > $limit) {
                $over[] = str_replace('_', ' ', $key)." ({$used} used, plan allows {$limit})";
            }
        }
        if ($over) {
            throw ApiException::validation(['plan_price_id' => ['Your current usage is above this plan\'s limits: '.implode(', ', $over).'.']]);
        }
    }

    public function transaction(callable $fn): mixed
    {
        return DB::transaction($fn);
    }
}
