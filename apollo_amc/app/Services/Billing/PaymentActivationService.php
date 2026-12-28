<?php

namespace App\Services\Billing;

use App\Domain\Billing\GstCalculator;
use App\Models\Company;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionInvoiceItem;
use App\Models\SubscriptionOrder;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionRenewalLog;
use App\Services\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The ONLY place a paid subscription is activated or extended.
 * Idempotent: the order row is locked and a second call for the same order or
 * payment returns the first result (duplicate webhooks, double clicks, retries).
 *
 * Validity rules (docs/08 business rule 8):
 *  - same plan, still active  → extend from the current paid-through date
 *  - different plan, active   → switch now; unused value of the old plan is
 *                               credited as extra days on the new plan
 *  - trial / expired / grace  → new period starts today
 */
class PaymentActivationService
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly NumberSequenceService $numbers,
        private readonly TenantContext $tenant,
        private readonly AuditLogger $audit,
    ) {}

    /** @return array{payment_id:int,invoice_id:?int,invoice_no:?string,paid_through:string,duplicate:bool} */
    public function activate(SubscriptionOrder $order, string $gatewayPaymentId, ?string $method, array $raw = [], ?string $signature = null): array
    {
        $company = Company::findOrFail($order->company_id);

        return $this->tenant->runAs($company, fn () => DB::transaction(function () use ($order, $company, $gatewayPaymentId, $method, $raw, $signature) {
            $order = SubscriptionOrder::withoutGlobalScope('company')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $existing = SubscriptionPayment::withoutGlobalScope('company')
                ->where(fn ($q) => $q->where('gateway_payment_id', $gatewayPaymentId)
                    ->orWhere(fn ($q2) => $q2->where('order_id', $order->id)->where('status', 'captured')))
                ->first();
            if ($order->status === 'paid' || $existing) {
                $invoice = $existing ? SubscriptionInvoice::withoutGlobalScope('company')->where('payment_id', $existing->id)->first() : null;
                $sub = $this->subscriptions->current($company);

                return [
                    'payment_id' => $existing?->id, 'invoice_id' => $invoice?->id, 'invoice_no' => $invoice?->invoice_no,
                    'paid_through' => $sub?->paid_through?->toDateString(), 'duplicate' => true,
                ];
            }

            $payment = new SubscriptionPayment([
                'order_id' => $order->id, 'gateway_payment_id' => $gatewayPaymentId, 'gateway_signature' => $signature,
                'method' => $method, 'amount' => $order->amount, 'currency' => $order->currency, 'status' => 'captured',
                'captured_at' => now(), 'raw' => $raw,
            ]);
            $payment->company_id = $company->id;
            $payment->save();
            $order->forceFill(['status' => 'paid', 'paid_at' => now()])->save();

            $price = PlanPrice::with('plan.planLimits', 'plan.planFeatures')->findOrFail($order->plan_price_id);
            [$sub, $from, $to] = $this->extend($company, $price);

            $invoice = $this->invoice($company, $order, $payment, $price, $from, $to);

            $log = new SubscriptionRenewalLog([
                'subscription_id' => $sub->id, 'action' => 'renewed', 'from_paid_through' => $from->subDay()->toDateString(),
                'to_paid_through' => $to->toDateString(), 'order_id' => $order->id, 'notes' => $order->purpose.' via '.$order->gateway,
            ]);
            $log->company_id = $company->id;
            $log->save();

            $this->audit->record('subscription.payment_captured', $payment, [
                'company_id' => $company->id, 'actor_type' => 'system', 'actor_id' => null,
                'new' => ['plan' => $price->plan->code, 'cycle' => $price->cycle, 'amount' => $order->amount, 'paid_through' => $to->toDateString(), 'invoice' => $invoice->invoice_no],
            ]);

            return [
                'payment_id' => $payment->id, 'invoice_id' => $invoice->id, 'invoice_no' => $invoice->invoice_no,
                'paid_through' => $to->toDateString(), 'duplicate' => false,
            ];
        }));
    }

    public function recordFailure(SubscriptionOrder $order, string $gatewayPaymentId, array $raw): void
    {
        if (SubscriptionPayment::withoutGlobalScope('company')->where('gateway_payment_id', $gatewayPaymentId)->exists()) {
            return;
        }
        $p = new SubscriptionPayment([
            'order_id' => $order->id, 'gateway_payment_id' => $gatewayPaymentId, 'method' => $raw['method'] ?? null,
            'amount' => $order->amount, 'currency' => $order->currency, 'status' => 'failed',
            'failure_reason' => substr((string) ($raw['error_description'] ?? 'Payment failed'), 0, 255), 'raw' => $raw,
        ]);
        $p->company_id = $order->company_id;
        $p->save();
        if ($order->status !== 'paid') {
            $order->forceFill(['status' => 'failed'])->save();
        }
    }

    /** @return array{0:Subscription,1:CarbonImmutable,2:CarbonImmutable} */
    private function extend(Company $company, PlanPrice $price): array
    {
        $today = $this->subscriptions->today($company);
        $sub = $this->subscriptions->current($company);
        $status = $sub ? $this->subscriptions->effectiveStatus($sub, $company) : null;
        $paidActive = $sub && in_array($status, ['active', 'expiring_soon'], true);
        $days = max(1, (int) $price->duration_days);

        if ($paidActive && (int) $sub->plan_id === (int) $price->plan_id) {
            $from = $this->subscriptions->dateIn($sub->paid_through, $company)->addDay();
            $bonus = 0;
        } else {
            $from = $today;
            $bonus = $paidActive ? $this->creditDays($company, $sub, $price, $today) : 0;
        }
        $to = $from->addDays($days + $bonus - 1);

        $sub ??= tap(new Subscription(), fn ($s) => $s->company_id = $company->id);
        $sub->fill([
            'plan_id' => $price->plan_id,
            'plan_price_id' => $price->id,
            'status' => 'active',
            'starts_on' => ($paidActive && (int) $sub->plan_id === (int) $price->plan_id ? $sub->starts_on : $from)->format('Y-m-d'),
            'paid_through' => $to->toDateString(),
            'grace_until' => $to->addDays($this->subscriptions->graceDays())->toDateString(),
            'limits_snapshot' => $price->plan->planLimits->pluck('value', 'limit_key')->map(fn ($v) => (int) $v)->all(),
            'features_snapshot' => $price->plan->planFeatures->pluck('feature_key')->values()->all(),
        ]);
        $sub->save();

        return [$sub, $from, $to];
    }

    /** Unused days of the old plan converted at daily price into days of the new plan. */
    private function creditDays(Company $company, Subscription $sub, PlanPrice $newPrice, CarbonImmutable $today): int
    {
        $old = $sub->planPrice;
        if (! $old) {
            return 0;
        }
        $remaining = (int) round($today->diffInDays($this->subscriptions->dateIn($sub->paid_through, $company), false)) + 1;
        if ($remaining <= 0) {
            return 0;
        }
        $oldDaily = GstCalculator::toPaise((string) $old->inclusive_price) / max(1, (int) $old->duration_days);
        $newDaily = GstCalculator::toPaise((string) $newPrice->inclusive_price) / max(1, (int) $newPrice->duration_days);

        return $newDaily > 0 ? (int) floor($remaining * $oldDaily / $newDaily) : 0;
    }

    private function invoice(Company $company, SubscriptionOrder $order, SubscriptionPayment $payment, PlanPrice $price, CarbonImmutable $from, CarbonImmutable $to): SubscriptionInvoice
    {
        $billing = (array) $this->subscriptions->setting('apollo_billing', []);
        $supplierState = (string) ($billing['state_code'] ?? '24');
        $pos = $company->state_code ?: $supplierState;
        $intra = $pos === $supplierState;
        $gst = GstCalculator::fromInclusive(GstCalculator::toPaise((string) $order->amount), (int) round(((float) $order->tax_rate) * 100), $intra);
        $today = $this->subscriptions->today($company);
        $fy = NumberSequenceService::financialYear($today);
        $no = $this->numbers->next(null, 'saas_invoice', (string) ($billing['invoice_prefix'] ?? 'AI/SAAS'), $fy);

        $invoice = new SubscriptionInvoice([
            'payment_id' => $payment->id,
            'invoice_no' => $no,
            'invoice_date' => $today->toDateString(),
            'financial_year' => $fy,
            'billing_name' => $company->name,
            'billing_gstin' => $company->gstin,
            'billing_address' => $company->address,
            'place_of_supply' => $pos,
            'supplier_state' => $supplierState,
            'taxable_value' => GstCalculator::format($gst['taxable']),
            'cgst' => GstCalculator::format($gst['cgst']),
            'sgst' => GstCalculator::format($gst['sgst']),
            'igst' => GstCalculator::format($gst['igst']),
            'total_tax' => GstCalculator::format($gst['gst']),
            'discount' => (string) $order->discount,
            'total_amount' => GstCalculator::format($gst['inclusive']),
            'payment_status' => 'paid',
        ]);
        $invoice->company_id = $company->id;
        $invoice->save();

        $item = new SubscriptionInvoiceItem([
            'invoice_id' => $invoice->id,
            'description' => sprintf('Apollo AMC %s plan — %s subscription (%s to %s)', $price->plan->name,
                BillingService::CYCLE_LABELS[$price->cycle] ?? $price->cycle, $from->format('d M Y'), $to->format('d M Y')),
            'sac_code' => $billing['sac_code'] ?? '998314',
            'quantity' => 1,
            'taxable_value' => GstCalculator::format($gst['taxable']),
            'tax_rate' => (string) $order->tax_rate,
            'tax_amount' => GstCalculator::format($gst['gst']),
            'total' => GstCalculator::format($gst['inclusive']),
        ]);
        $item->save();

        return $invoice;
    }
}
