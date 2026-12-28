<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `service_visit_equipment` — tenant-scoped (company_id from TenantContext).
 */
class ServiceVisitEquipment extends Model
{
    use BelongsToCompany;

    protected $table = 'service_visit_equipment';

    protected $fillable = [
        'service_visit_id',
        'equipment_id',
    ];

    public function serviceVisit(): BelongsTo
    {
        return $this->belongsTo(ServiceVisit::class, 'service_visit_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}
