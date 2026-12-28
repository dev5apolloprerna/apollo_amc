<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `subscription_invoices` — tenant-scoped (company_id from TenantContext).
 */
class SubscriptionInvoice extends Model
{
    use BelongsToCompany;

    protected $table = 'subscription_invoices';

    protected $fillable = [
        'payment_id',
        'invoice_no',
        'invoice_date',
        'financial_year',
        'billing_name',
        'billing_gstin',
        'billing_address',
        'place_of_supply',
        'supplier_state',
        'taxable_value',
        'cgst',
        'sgst',
        'igst',
        'total_tax',
        'discount',
        'total_amount',
        'payment_status',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'billing_address' => 'array',
            'taxable_value' => 'decimal:2',
            'cgst' => 'decimal:2',
            'sgst' => 'decimal:2',
            'igst' => 'decimal:2',
            'total_tax' => 'decimal:2',
            'discount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPayment::class, 'payment_id');
    }

    public function subscriptionInvoiceItems(): HasMany
    {
        return $this->hasMany(SubscriptionInvoiceItem::class, 'invoice_id');
    }
}
