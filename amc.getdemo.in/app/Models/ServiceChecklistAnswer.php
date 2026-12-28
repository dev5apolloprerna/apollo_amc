<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `service_checklist_answers` — tenant-scoped (company_id from TenantContext).
 */
class ServiceChecklistAnswer extends Model
{
    use BelongsToCompany;

    protected $table = 'service_checklist_answers';

    protected $fillable = [
        'service_report_id',
        'question_id',
        'equipment_id',
        'answer_text',
        'answer_numeric',
        'answer_option',
        'is_na',
        'remarks',
        'attachment_path',
    ];

    protected function casts(): array
    {
        return [
            'answer_numeric' => 'decimal:4',
            'is_na' => 'boolean',
        ];
    }

    public function serviceReport(): BelongsTo
    {
        return $this->belongsTo(ServiceReport::class, 'service_report_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ChecklistQuestion::class, 'question_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}
