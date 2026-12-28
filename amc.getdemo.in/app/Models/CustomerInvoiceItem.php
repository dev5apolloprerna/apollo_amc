<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `customer_invoice_items` — tenant-scoped (company_id from TenantContext).
 */
class CustomerInvoiceItem extends Model
{
    use BelongsToCompany;

    protected $table = 'customer_invoice_items';

    protected $fillable = [
        'customer_invoice_id',
        'equipment_id',
        'description',
        'hsn_sac',
        'quantity',
        'unit',
        'rate',
        'discount',
        'tax_rate',
        'taxable_amount',
        'tax_amount',
        'total',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'rate' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function customerInvoice(): BelongsTo
    {
        return $this->belongsTo(CustomerInvoice::class, 'customer_invoice_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}
