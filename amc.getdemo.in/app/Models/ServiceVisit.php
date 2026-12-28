<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Table `service_visits` — tenant-scoped (company_id from TenantContext).
 */
class ServiceVisit extends Model
{
    use BelongsToCompany, HasPublicId, SoftDeletes;

    protected $table = 'service_visits';

    protected $fillable = [
        'branch_id',
        'visit_no',
        'kind',
        'service_schedule_id',
        'amc_contract_id',
        'complaint_id',
        'customer_id',
        'location_id',
        'service_type_id',
        'sequence_no',
        'scheduled_date',
        'scheduled_time',
        'status',
        'technician_id',
        'customer_confirmed_at',
        'arrived_at',
        'started_at',
        'completed_at',
        'duration_minutes',
        'follow_up_required',
        'cancellation_reason',
        'idempotency_key',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'customer_confirmed_at' => 'datetime',
            'arrived_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'follow_up_required' => 'boolean',
            'is_sample' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function serviceSchedule(): BelongsTo
    {
        return $this->belongsTo(ServiceSchedule::class, 'service_schedule_id');
    }

    public function amcContract(): BelongsTo
    {
        return $this->belongsTo(AmcContract::class, 'amc_contract_id');
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'complaint_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(CustomerLocation::class, 'location_id');
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class, 'service_type_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function serviceVisitEquipment(): HasMany
    {
        return $this->hasMany(ServiceVisitEquipment::class, 'service_visit_id');
    }

    public function serviceVisitAssignments(): HasMany
    {
        return $this->hasMany(ServiceVisitAssignment::class, 'service_visit_id');
    }

    public function serviceVisitStatusLogs(): HasMany
    {
        return $this->hasMany(ServiceVisitStatusLog::class, 'service_visit_id');
    }

    public function serviceReport(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ServiceReport::class, 'service_visit_id');
    }

    public function equipment(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'service_visit_equipment', 'service_visit_id', 'equipment_id')->withTimestamps();
    }
}
