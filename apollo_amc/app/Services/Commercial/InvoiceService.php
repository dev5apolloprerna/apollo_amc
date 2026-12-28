<?php

namespace App\Services\Commercial;

use App\Exceptions\ApiException;
use App\Models\AmcContract;
use App\Models\CompanySetting;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceItem;
use App\Models\CustomerPayment;
use App\Models\Equipment;
use App\Models\Quotation;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\NumberSequenceService;
use App\Services\Notifications\NotificationService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * GST tax invoices to customers. Invoices are issued with their number at
 * creation (no gaps in the series) and can be cancelled while unpaid.
 * Paid amount / balance / status always follow the recorded payments.
 */
class InvoiceService
{
    public const DEFAULT_DUE_DAYS = 15;

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly NumberSequenceService $numbers,
        private readonly BranchAccess $branches,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function create(array $d): CustomerInvoice
    {
        $customer = Customer::findOrFail($d['customer_id']);
        $this->branches->assertAllowed($customer->branch_id);
        if (! empty($d['amc_contract_id']) && ! AmcContract::where('customer_id', $customer->id)->whereKey($d['amc_contract_id'])->exists()) {
            throw ApiException::validation(['amc_contract_id' => ['Select a contract of this customer.']]);
        }
        if (! empty($d['quotation_id']) && ! Quotation::where('customer_id', $customer->id)->whereKey($d['quotation_id'])->exists()) {
            throw ApiException::validation(['quotation_id' => ['Select a quotation of this customer.']]);
        }
        $eqIds = array_filter(array_map(fn ($i) => $i['equipment_id'] ?? null, $d['items']));
        if ($eqIds && Equipment::where('customer_id', $customer->id)->whereIn('id', $eqIds)->count() !== count(array_unique($eqIds))) {
            throw ApiException::validation(['items' => ['Equipment on a line must belong to this customer.']]);
        }
        $company = $this->tenant->company();
        $date = CarbonImmutable::parse($d['invoice_date'] ?? CarbonImmutable::now($company->timezone)->toDateString());
        $due = isset($d['due_date']) ? CarbonImmutable::parse($d['due_date']) : $date->addDays(self::DEFAULT_DUE_DAYS);
        if ($due->lt($date)) {
            throw ApiException::validation(['due_date' => ['Due date must be on or after the invoice date.']]);
        }
        $pos = $d['place_of_supply'] ?? $customer->state_code ?? $company->state_code;
        $calc = LineCalculator::calculate($d['items'], $d['pricing_mode'] ?? 'exclusive', QuotationService::intraState($company->state_code, $pos), $d['discount'] ?? 0);
        $prefix = trim((string) (CompanySetting::where('key', 'invoice_prefix')->value('value') ?: 'INV'), '/') ?: 'INV';

        $inv = DB::transaction(function () use ($d, $customer, $date, $due, $pos, $calc, $prefix) {
            $t = $calc['totals'];
            $inv = new CustomerInvoice([
                'customer_id' => $customer->id, 'branch_id' => $customer->branch_id, 'amc_contract_id' => $d['amc_contract_id'] ?? null, 'quotation_id' => $d['quotation_id'] ?? null,
                'invoice_date' => $date->toDateString(), 'due_date' => $due->toDateString(), 'place_of_supply' => $pos, 'subtotal' => $t['subtotal'], 'discount' => $t['discount'],
                'taxable_amount' => $t['taxable'], 'cgst' => $t['cgst'], 'sgst' => $t['sgst'], 'igst' => $t['igst'], 'tax_amount' => $t['tax'], 'total_amount' => $t['total'],
                'amount_paid' => '0.00', 'balance' => $t['total'], 'status' => 'issued', 'notes' => $d['notes'] ?? null, 'created_by' => $this->tenant->user()?->id,
            ]);
            $inv->invoice_no = $this->numbers->next($this->tenant->companyId(), 'customer_invoice', $prefix, NumberSequenceService::financialYear($date));
            $inv->save();
            foreach ($calc['items'] as $it) {
                CustomerInvoiceItem::create($it + ['customer_invoice_id' => $inv->id]);
            }
            $this->audit->record('invoice.issued', $inv, ['new' => ['invoice_no' => $inv->invoice_no, 'total' => $inv->total_amount]]);

            return $inv;
        });

        $this->notifications->notify('invoice.issued', NotificationService::customer($customer), [
            'customer_name' => $customer->name, 'invoice_no' => $inv->invoice_no, 'amount' => '₹'.number_format((float) $inv->total_amount, 2),
            'due_date' => $inv->due_date?->format('d M Y'),
        ], 'invoice:'.$inv->id);

        return $inv;
    }

    /** One-line invoice for an AMC contract's value. */
    public function fromContract(AmcContract $c, array $opt = []): CustomerInvoice
    {
        if (in_array($c->status, ['draft', 'cancelled'], true)) {
            throw ApiException::conflict('Activate the contract before invoicing it.');
        }
        if (empty($opt['force']) && CustomerInvoice::where('amc_contract_id', $c->id)->where('status', '!=', 'cancelled')->exists()) {
            throw ApiException::conflict('This contract already has an invoice. Open it from the invoices list, or confirm to raise another.');
        }
        $count = $c->amcContractEquipment()->count();

        return $this->create([
            'customer_id' => $c->customer_id, 'amc_contract_id' => $c->id, 'invoice_date' => $opt['invoice_date'] ?? null, 'due_date' => $opt['due_date'] ?? null,
            'pricing_mode' => 'exclusive', 'notes' => $opt['notes'] ?? $c->payment_terms,
            'items' => [[
                'description' => "Annual maintenance contract {$c->contract_no} ({$c->start_date->format('d M Y')} – {$c->end_date->format('d M Y')}), {$count} equipment",
                'hsn_sac' => '998719', 'quantity' => 1, 'unit' => 'nos', 'rate' => (string) $c->taxable_amount,
                'tax_rate' => $c->gst_treatment === 'exempt' ? 0 : (string) $c->tax_rate,
            ]],
        ]);
    }

    public function cancel(CustomerInvoice $inv, string $reason): CustomerInvoice
    {
        if ($inv->status === 'cancelled') {
            return $inv;
        }
        if (CustomerPayment::where('customer_invoice_id', $inv->id)->where('status', 'received')->exists()) {
            throw ApiException::conflict('This invoice has payments. Cancel or refund the payments first.');
        }
        $inv->forceFill(['status' => 'cancelled', 'balance' => '0.00', 'notes' => trim(($inv->notes ? $inv->notes."\n" : '').'Cancelled: '.$reason)])->save();
        $this->audit->record('invoice.cancelled', $inv, ['new' => ['reason' => $reason]]);

        return $inv;
    }

    public static function recalc(CustomerInvoice $inv): void
    {
        if ($inv->status === 'cancelled') {
            return;
        }
        $paid = (float) CustomerPayment::where('customer_invoice_id', $inv->id)->where('status', 'received')->sum('amount');
        $total = (float) $inv->total_amount;
        $inv->forceFill([
            'amount_paid' => number_format($paid, 2, '.', ''), 'balance' => number_format(max(0, $total - $paid), 2, '.', ''),
            'status' => $paid <= 0 ? 'issued' : ($paid + 0.004 >= $total ? 'paid' : 'partially_paid'),
        ])->save();
    }

    public static function recalcContract(?int $contractId): void
    {
        if (! $contractId || ! ($c = AmcContract::find($contractId))) {
            return;
        }
        $paid = (float) CustomerPayment::where('amc_contract_id', $c->id)->where('status', 'received')->sum('amount');
        $c->forceFill([
            'amount_paid' => number_format($paid, 2, '.', ''),
            'payment_status' => $paid <= 0 ? 'unpaid' : ($paid + 0.004 >= (float) $c->total_amount ? 'paid' : 'partially_paid'),
        ])->save();
    }
}
