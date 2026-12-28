<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Table `customer_invoices` — tenant-scoped (company_id from TenantContext).
 */
class CustomerInvoice extends Model
{
    use BelongsToCompany, HasPublicId, SoftDeletes;

    protected $table = 'customer_invoices';

    protected $fillable = [
        'branch_id',
        'invoice_no',
        'customer_id',
        'amc_contract_id',
        'quotation_id',
        'invoice_date',
        'due_date',
        'place_of_supply',
        'subtotal',
        'discount',
        'taxable_amount',
        'cgst',
        'sgst',
        'igst',
        'tax_amount',
        'total_amount',
        'amount_paid',
        'balance',
        'status',
        'notes',
        'pdf_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'cgst' => 'decimal:2',
            'sgst' => 'decimal:2',
            'igst' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'balance' => 'decimal:2',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function amcContract(): BelongsTo
    {
        return $this->belongsTo(AmcContract::class, 'amc_contract_id');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function customerInvoiceItems(): HasMany
    {
        return $this->hasMany(CustomerInvoiceItem::class, 'customer_invoice_id');
    }
}
