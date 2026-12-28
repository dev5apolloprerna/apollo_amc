<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Table `quotations` — tenant-scoped (company_id from TenantContext).
 */
class Quotation extends Model
{
    use BelongsToCompany, HasPublicId, SoftDeletes;

    protected $table = 'quotations';

    protected $fillable = [
        'branch_id',
        'quotation_no',
        'type',
        'customer_id',
        'amc_contract_id',
        'complaint_id',
        'quotation_date',
        'valid_until',
        'pricing_mode',
        'place_of_supply',
        'subtotal',
        'discount',
        'taxable_amount',
        'cgst',
        'sgst',
        'igst',
        'tax_amount',
        'grand_total',
        'terms',
        'notes',
        'status',
        'sent_at',
        'viewed_at',
        'accepted_at',
        'accepted_by_name',
        'accepted_ip',
        'rejected_at',
        'rejection_reason',
        'converted_contract_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quotation_date' => 'date',
            'valid_until' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'cgst' => 'decimal:2',
            'sgst' => 'decimal:2',
            'igst' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'sent_at' => 'datetime',
            'viewed_at' => 'datetime',
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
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

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'complaint_id');
    }

    public function convertedContract(): BelongsTo
    {
        return $this->belongsTo(AmcContract::class, 'converted_contract_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function quotationItems(): HasMany
    {
        return $this->hasMany(QuotationItem::class, 'quotation_id');
    }
}
