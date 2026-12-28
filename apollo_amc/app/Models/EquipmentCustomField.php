<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `equipment_custom_fields` — tenant-scoped (company_id from TenantContext).
 */
class EquipmentCustomField extends Model
{
    use BelongsToCompany;

    protected $table = 'equipment_custom_fields';

    protected $fillable = [
        'category_id',
        'label',
        'field_key',
        'field_type',
        'options',
        'unit',
        'is_required',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'category_id');
    }

    public function equipmentCustomFieldValues(): HasMany
    {
        return $this->hasMany(EquipmentCustomFieldValue::class, 'custom_field_id');
    }
}
