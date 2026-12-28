<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `amc_contract_equipment` — tenant-scoped (company_id from TenantContext).
 */
class AmcContractEquipment extends Model
{
    use BelongsToCompany;

    protected $table = 'amc_contract_equipment';

    protected $fillable = [
        'amc_contract_id',
        'equipment_id',
        'location_id',
        'coverage_notes',
        'overlap_approved',
        'overlap_approved_by',
    ];

    protected function casts(): array
    {
        return [
            'overlap_approved' => 'boolean',
        ];
    }

    public function amcContract(): BelongsTo
    {
        return $this->belongsTo(AmcContract::class, 'amc_contract_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(CustomerLocation::class, 'location_id');
    }

    public function overlapApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overlap_approved_by');
    }
}
