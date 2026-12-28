<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `complaint_attachments` — tenant-scoped (company_id from TenantContext).
 */
class ComplaintAttachment extends Model
{
    use BelongsToCompany;

    protected $table = 'complaint_attachments';

    protected $fillable = [
        'complaint_id',
        'disk',
        'path',
        'mime',
        'size_bytes',
        'uploaded_by',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'complaint_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
