<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Table `equipment` — tenant-scoped (company_id from TenantContext).
 */
class Equipment extends Model
{
    use BelongsToCompany, SoftDeletes;

    protected $table = 'equipment';

    protected $fillable = [
        'branch_id',
        'customer_id',
        'location_id',
        'category_id',
        'asset_code',
        'name',
        'brand',
        'model_no',
        'serial_no',
        'quantity',
        'installation_date',
        'purchase_date',
        'warranty_start',
        'warranty_expiry',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'installation_date' => 'date',
            'purchase_date' => 'date',
            'warranty_start' => 'date',
            'warranty_expiry' => 'date',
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

    public function location(): BelongsTo
    {
        return $this->belongsTo(CustomerLocation::class, 'location_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'category_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function equipmentCustomFieldValues(): HasMany
    {
        return $this->hasMany(EquipmentCustomFieldValue::class, 'equipment_id');
    }

    public function equipmentDocuments(): HasMany
    {
        return $this->hasMany(EquipmentDocument::class, 'equipment_id');
    }

    public function equipmentQrCode(): HasOne
    {
        return $this->hasOne(EquipmentQrCode::class, 'equipment_id');
    }

    public function warranties(): HasMany
    {
        return $this->hasMany(Warranty::class, 'equipment_id');
    }

    public function contractLinks(): HasMany
    {
        return $this->hasMany(AmcContractEquipment::class, 'equipment_id');
    }

    public function amcContracts(): BelongsToMany
    {
        return $this->belongsToMany(AmcContract::class, 'amc_contract_equipment', 'equipment_id', 'amc_contract_id')
            ->withPivot('coverage_notes', 'overlap_approved');
    }
}
