<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `complaint_status_logs` — tenant-scoped (company_id from TenantContext).
 */
class ComplaintStatusLog extends Model
{
    use BelongsToCompany;

    protected $table = 'complaint_status_logs';

    public const UPDATED_AT = null;

    protected $fillable = [
        'complaint_id',
        'from_status',
        'to_status',
        'changed_by',
        'note',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'complaint_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
