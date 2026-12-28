<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `checklist_questions` — tenant-scoped (company_id from TenantContext).
 */
class ChecklistQuestion extends Model
{
    use BelongsToCompany;

    protected $table = 'checklist_questions';

    protected $fillable = [
        'version_id',
        'question',
        'type',
        'options',
        'is_required',
        'allow_na',
        'unit',
        'min_value',
        'max_value',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
            'allow_na' => 'boolean',
            'min_value' => 'decimal:4',
            'max_value' => 'decimal:4',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplateVersion::class, 'version_id');
    }
}
