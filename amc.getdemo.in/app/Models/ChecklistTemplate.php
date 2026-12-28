<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `checklist_templates` — tenant-scoped (company_id from TenantContext).
 */
class ChecklistTemplate extends Model
{
    use BelongsToCompany;

    protected $table = 'checklist_templates';

    protected $fillable = [
        'name',
        'equipment_category_id',
        'service_type_id',
        'current_version_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function equipmentCategory(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'equipment_category_id');
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class, 'service_type_id');
    }

    public function checklistTemplateVersions(): HasMany
    {
        return $this->hasMany(ChecklistTemplateVersion::class, 'checklist_template_id');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplateVersion::class, 'current_version_id');
    }
}
