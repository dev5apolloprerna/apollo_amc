<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `service_attachments` — tenant-scoped (company_id from TenantContext).
 */
class ServiceAttachment extends Model
{
    use BelongsToCompany;

    protected $table = 'service_attachments';

    protected $fillable = [
        'service_report_id',
        'type',
        'disk',
        'path',
        'mime',
        'size_bytes',
        'caption',
        'uploaded_by',
    ];

    public function serviceReport(): BelongsTo
    {
        return $this->belongsTo(ServiceReport::class, 'service_report_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
