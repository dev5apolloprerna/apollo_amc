<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `equipment_qr_codes` — tenant-scoped (company_id from TenantContext).
 */
class EquipmentQrCode extends Model
{
    use BelongsToCompany, HasPublicId;

    protected $table = 'equipment_qr_codes';

    protected $fillable = [
        'equipment_id',
        'is_active',
        'scan_count',
        'last_scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_scanned_at' => 'datetime',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}
