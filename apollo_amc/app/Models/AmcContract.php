<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Table `amc_contracts` — tenant-scoped (company_id from TenantContext).
 */
class AmcContract extends Model
{
    use BelongsToCompany, HasPublicId, SoftDeletes;

    protected $table = 'amc_contracts';

    protected $fillable = [
        'branch_id',
        'contract_no',
        'customer_id',
        'amc_type_id',
        'renewed_from_id',
        'start_date',
        'end_date',
        'duration_months',
        'contract_value',
        'discount',
        'gst_treatment',
        'tax_rate',
        'taxable_amount',
        'tax_amount',
        'total_amount',
        'service_frequency',
        'preventive_visits',
        'breakdown_visits',
        'response_time_hours',
        'parts_coverage',
        'coverage_terms',
        'exclusions',
        'payment_terms',
        'status',
        'payment_status',
        'amount_paid',
        'service_manager_id',
        'activated_at',
        'cancelled_at',
        'cancellation_reason',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'contract_value' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'activated_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_sample' => 'boolean',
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

    public function amcType(): BelongsTo
    {
        return $this->belongsTo(AmcType::class, 'amc_type_id');
    }

    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(AmcContract::class, 'renewed_from_id');
    }

    public function serviceManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'service_manager_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function amcContractEquipment(): HasMany
    {
        return $this->hasMany(AmcContractEquipment::class, 'amc_contract_id');
    }

    public function amcContractDocuments(): HasMany
    {
        return $this->hasMany(AmcContractDocument::class, 'amc_contract_id');
    }

    public function serviceSchedules(): HasMany
    {
        return $this->hasMany(ServiceSchedule::class, 'amc_contract_id');
    }

    public function amcRenewal(): HasOne
    {
        return $this->hasOne(AmcRenewal::class, 'amc_contract_id');
    }

    /** Read-only convenience; links are written through AmcContractEquipment (tenant-stamped). */
    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'amc_contract_equipment', 'amc_contract_id', 'equipment_id')
            ->withPivot('location_id', 'coverage_notes', 'overlap_approved');
    }

    public function serviceVisits(): HasMany
    {
        return $this->hasMany(ServiceVisit::class, 'amc_contract_id');
    }

    /** Renewal record (at most one) of this contract. */
    public function renewals(): HasMany
    {
        return $this->hasMany(AmcRenewal::class, 'amc_contract_id');
    }

    public function renewalContracts(): HasMany
    {
        return $this->hasMany(AmcContract::class, 'renewed_from_id');
    }
}
