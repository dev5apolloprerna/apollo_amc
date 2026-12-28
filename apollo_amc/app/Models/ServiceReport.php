<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Table `service_reports` — tenant-scoped (company_id from TenantContext).
 */
class ServiceReport extends Model
{
    use BelongsToCompany, HasPublicId;

    protected $table = 'service_reports';

    protected $fillable = [
        'service_visit_id',
        'report_no',
        'checklist_version_id',
        'technician_id',
        'findings',
        'work_performed',
        'recommendations',
        'next_service_date',
        'acknowledgment_method',
        'acknowledged_by_name',
        'acknowledged_at',
        'latitude',
        'longitude',
        'revision',
        'status',
        'approved_by',
        'approved_at',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'next_service_date' => 'date',
            'acknowledged_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'approved_at' => 'datetime',
        ];
    }

    public function serviceVisit(): BelongsTo
    {
        return $this->belongsTo(ServiceVisit::class, 'service_visit_id');
    }

    public function checklistVersion(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplateVersion::class, 'checklist_version_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function serviceReportVersions(): HasMany
    {
        return $this->hasMany(ServiceReportVersion::class, 'service_report_id');
    }

    public function serviceChecklistAnswers(): HasMany
    {
        return $this->hasMany(ServiceChecklistAnswer::class, 'service_report_id');
    }

    public function serviceAttachments(): HasMany
    {
        return $this->hasMany(ServiceAttachment::class, 'service_report_id');
    }

    public function servicePartsUsed(): HasMany
    {
        return $this->hasMany(ServicePartUsed::class, 'service_report_id');
    }

    public function customerSignature(): HasOne
    {
        return $this->hasOne(CustomerSignature::class, 'service_report_id');
    }
}
