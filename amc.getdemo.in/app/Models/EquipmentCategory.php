<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `equipment_categories` — tenant-scoped (company_id from TenantContext).
 */
class EquipmentCategory extends Model
{
    use BelongsToCompany;

    protected $table = 'equipment_categories';

    protected $fillable = [
        'parent_id',
        'name',
        'code',
        'description',
        'default_checklist_template_id',
        'status',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'parent_id');
    }

    public function equipmentCustomFields(): HasMany
    {
        return $this->hasMany(EquipmentCustomField::class, 'category_id');
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class, 'category_id');
    }

    public function defaultChecklistTemplate(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'default_checklist_template_id');
    }
}
