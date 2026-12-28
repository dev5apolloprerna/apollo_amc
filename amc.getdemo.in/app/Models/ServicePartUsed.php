<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `service_parts_used` — tenant-scoped (company_id from TenantContext).
 */
class ServicePartUsed extends Model
{
    use BelongsToCompany;

    protected $table = 'service_parts_used';

    protected $fillable = [
        'service_report_id',
        'equipment_id',
        'part_name',
        'part_code',
        'quantity',
        'unit',
        'is_chargeable',
        'unit_price',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'is_chargeable' => 'boolean',
            'unit_price' => 'decimal:2',
        ];
    }

    public function serviceReport(): BelongsTo
    {
        return $this->belongsTo(ServiceReport::class, 'service_report_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}
