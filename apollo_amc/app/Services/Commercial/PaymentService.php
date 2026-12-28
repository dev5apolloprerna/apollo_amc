<?php

namespace App\Services\Commercial;

use App\Exceptions\ApiException;
use App\Models\AmcContract;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\CustomerPayment;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\NumberSequenceService;
use App\Services\Notifications\NotificationService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Money received from customers, with receipts RCPT/2026-27/00001. */
class PaymentService
{
    public const MODES = ['cash', 'upi', 'bank_transfer', 'cheque', 'card', 'other'];

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly NumberSequenceService $numbers,
        private readonly BranchAccess $branches,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function record(array $d): CustomerPayment
    {
        $customer = Customer::findOrFail($d['customer_id']);
        $this->branches->assertAllowed($customer->branch_id);
        $amount = LineCalculator::paise($d['amount']);
        if ($amount <= 0) {
            throw ApiException::validation(['amount' => ['Enter an amount above zero.']]);
        }
        $invoice = null;
        if (! empty($d['customer_invoice_id'])) {
            $invoice = CustomerInvoice::where('customer_id', $customer->id)->find($d['customer_invoice_id']);
            if (! $invoice || $invoice->status === 'cancelled') {
                throw ApiException::validation(['customer_invoice_id' => ['Select an open invoice of this customer.']]);
            }
            if ($amount > LineCalculator::paise((string) $invoice->balance)) {
                throw ApiException::validation(['amount' => ['The amount is more than the balance due (₹'.number_format((float) $invoice->balance, 2).') on this invoice.']]);
            }
        }
        $contractId = $invoice?->amc_contract_id ?? ($d['amc_contract_id'] ?? null);
        if ($contractId && ! AmcContract::where('customer_id', $customer->id)->whereKey($contractId)->exists()) {
            throw ApiException::validation(['amc_contract_id' => ['Select a contract of this customer.']]);
        }
        if (($d['mode'] ?? null) === 'cheque' && empty($d['cheque_no'])) {
            throw ApiException::validation(['cheque_no' => ['Enter the cheque number.']]);
        }
        $tz = $this->tenant->company()->timezone;
        $date = CarbonImmutable::parse($d['payment_date'] ?? CarbonImmutable::now($tz)->toDateString());
        if ($date->toDateString() > CarbonImmutable::now($tz)->toDateString()) {
            throw ApiException::validation(['payment_date' => ['The payment date cannot be in the future.']]);
        }

        $p = DB::transaction(function () use ($d, $customer, $invoice, $contractId, $date, $amount) {
            if ($invoice) {
                CustomerInvoice::whereKey($invoice->id)->lockForUpdate()->first();
            }
            $p = new CustomerPayment([
                'customer_id' => $customer->id, 'branch_id' => $customer->branch_id, 'amc_contract_id' => $contractId, 'customer_invoice_id' => $invoice?->id,
                'quotation_id' => $d['quotation_id'] ?? null, 'amount' => \App\Domain\Billing\GstCalculator::format($amount), 'payment_date' => $date->toDateString(),
                'mode' => $d['mode'], 'transaction_reference' => $d['transaction_reference'] ?? null, 'cheque_no' => $d['cheque_no'] ?? null,
                'cheque_date' => $d['cheque_date'] ?? null, 'bank_name' => $d['bank_name'] ?? null, 'notes' => $d['notes'] ?? null, 'status' => 'received',
                'created_by' => $this->tenant->user()?->id,
            ]);
            $p->receipt_no = $this->numbers->next($this->tenant->companyId(), 'customer_payment', 'RCPT', NumberSequenceService::financialYear($date));
            $p->save();
            if ($invoice) {
                InvoiceService::recalc($invoice->fresh());
            }
            InvoiceService::recalcContract($contractId);
            $this->audit->record('payment.received', $p, ['new' => ['amount' => $p->amount, 'receipt_no' => $p->receipt_no]]);

            return $p;
        });

        $this->notifications->notify('payment.received', NotificationService::customer($customer), [
            'customer_name' => $customer->name, 'receipt_no' => $p->receipt_no, 'amount' => '₹'.number_format((float) $p->amount, 2),
            'payment_date' => $p->payment_date->format('d M Y'), 'reference' => $invoice ? 'invoice '.$invoice->invoice_no : 'receipt '.$p->receipt_no,
        ], 'payment:'.$p->id);

        return $p;
    }

    /** Bounced cheque, refund or mistake: the payment stops counting. */
    public function setStatus(CustomerPayment $p, string $status, ?string $note): CustomerPayment
    {
        if ($p->status !== 'received') {
            throw ApiException::conflict('This payment is already '.$p->status.'.');
        }
        DB::transaction(function () use ($p, $status, $note) {
            $p->forceFill(['status' => $status, 'notes' => trim(($p->notes ? $p->notes."\n" : '').ucfirst($status).($note ? ': '.$note : ''))])->save();
            if ($p->customer_invoice_id && ($inv = CustomerInvoice::find($p->customer_invoice_id))) {
                InvoiceService::recalc($inv);
            }
            InvoiceService::recalcContract($p->amc_contract_id);
        });
        $this->audit->record('payment.'.$status, $p, ['new' => ['note' => $note]]);

        return $p;
    }
}
