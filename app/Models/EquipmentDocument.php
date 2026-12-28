<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `equipment_documents` — tenant-scoped (company_id from TenantContext).
 */
class EquipmentDocument extends Model
{
    use BelongsToCompany;

    protected $table = 'equipment_documents';

    protected $fillable = [
        'equipment_id',
        'type',
        'title',
        'disk',
        'path',
        'mime',
        'size_bytes',
        'uploaded_by',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
