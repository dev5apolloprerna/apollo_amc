<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Table `complaints` — tenant-scoped (company_id from TenantContext).
 */
class Complaint extends Model
{
    use BelongsToCompany, HasPublicId, SoftDeletes;

    protected $table = 'complaints';

    protected $fillable = [
        'branch_id',
        'complaint_no',
        'customer_id',
        'location_id',
        'equipment_id',
        'amc_contract_id',
        'category',
        'description',
        'priority',
        'source',
        'reported_at',
        'amc_coverage',
        'warranty_coverage',
        'is_chargeable',
        'status',
        'assigned_technician_id',
        'expected_resolution_at',
        'resolved_at',
        'closed_at',
        'reporter_name',
        'reporter_phone',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'is_chargeable' => 'boolean',
            'expected_resolution_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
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

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function amcContract(): BelongsTo
    {
        return $this->belongsTo(AmcContract::class, 'amc_contract_id');
    }

    public function assignedTechnician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_technician_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function complaintAssignments(): HasMany
    {
        return $this->hasMany(ComplaintAssignment::class, 'complaint_id');
    }

    public function complaintStatusLogs(): HasMany
    {
        return $this->hasMany(ComplaintStatusLog::class, 'complaint_id');
    }

    public function complaintAttachments(): HasMany
    {
        return $this->hasMany(ComplaintAttachment::class, 'complaint_id');
    }

    public function serviceVisits(): HasMany
    {
        return $this->hasMany(ServiceVisit::class, 'complaint_id');
    }
}
