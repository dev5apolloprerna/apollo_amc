<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `service_report_versions` — tenant-scoped (company_id from TenantContext).
 */
class ServiceReportVersion extends Model
{
    use BelongsToCompany;

    protected $table = 'service_report_versions';

    public const UPDATED_AT = null;

    protected $fillable = [
        'service_report_id',
        'revision',
        'snapshot',
        'reason',
        'revised_by',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
        ];
    }

    public function serviceReport(): BelongsTo
    {
        return $this->belongsTo(ServiceReport::class, 'service_report_id');
    }

    public function revisedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revised_by');
    }
}
