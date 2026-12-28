<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `checklist_template_versions` — tenant-scoped (company_id from TenantContext).
 */
class ChecklistTemplateVersion extends Model
{
    use BelongsToCompany;

    protected $table = 'checklist_template_versions';

    protected $fillable = [
        'checklist_template_id',
        'version',
        'published_at',
        'published_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function checklistQuestions(): HasMany
    {
        return $this->hasMany(ChecklistQuestion::class, 'version_id');
    }
}
