<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `equipment_custom_field_values` — tenant-scoped (company_id from TenantContext).
 */
class EquipmentCustomFieldValue extends Model
{
    use BelongsToCompany;

    protected $table = 'equipment_custom_field_values';

    protected $fillable = [
        'equipment_id',
        'custom_field_id',
        'value',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function customField(): BelongsTo
    {
        return $this->belongsTo(EquipmentCustomField::class, 'custom_field_id');
    }
}
