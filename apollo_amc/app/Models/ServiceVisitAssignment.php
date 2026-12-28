<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `service_visit_assignments` — tenant-scoped (company_id from TenantContext).
 */
class ServiceVisitAssignment extends Model
{
    use BelongsToCompany;

    protected $table = 'service_visit_assignments';

    protected $fillable = [
        'service_visit_id',
        'technician_id',
        'assigned_by',
        'assigned_at',
        'unassigned_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'unassigned_at' => 'datetime',
        ];
    }

    public function serviceVisit(): BelongsTo
    {
        return $this->belongsTo(ServiceVisit::class, 'service_visit_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
