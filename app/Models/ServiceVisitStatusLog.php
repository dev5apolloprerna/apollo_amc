<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `service_visit_status_logs` — tenant-scoped (company_id from TenantContext).
 */
class ServiceVisitStatusLog extends Model
{
    use BelongsToCompany;

    protected $table = 'service_visit_status_logs';

    public const UPDATED_AT = null;

    protected $fillable = [
        'service_visit_id',
        'from_status',
        'to_status',
        'old_date',
        'new_date',
        'reason',
        'changed_by',
    ];

    protected function casts(): array
    {
        return [
            'old_date' => 'date',
            'new_date' => 'date',
        ];
    }

    public function serviceVisit(): BelongsTo
    {
        return $this->belongsTo(ServiceVisit::class, 'service_visit_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
