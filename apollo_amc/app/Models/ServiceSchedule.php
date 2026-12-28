<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `service_schedules` — tenant-scoped (company_id from TenantContext).
 */
class ServiceSchedule extends Model
{
    use BelongsToCompany;

    protected $table = 'service_schedules';

    protected $fillable = [
        'amc_contract_id',
        'frequency',
        'first_visit_date',
        'visits_count',
        'custom_dates',
        'default_technician_id',
        'service_type_id',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'first_visit_date' => 'date',
            'custom_dates' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function amcContract(): BelongsTo
    {
        return $this->belongsTo(AmcContract::class, 'amc_contract_id');
    }

    public function defaultTechnician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_technician_id');
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class, 'service_type_id');
    }

    public function serviceVisits(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ServiceVisit::class, 'service_schedule_id');
    }
}
