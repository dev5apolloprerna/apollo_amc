<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * Table `service_types` — tenant-scoped (company_id from TenantContext).
 */
class ServiceType extends Model
{
    use BelongsToCompany;

    protected $table = 'service_types';

    protected $fillable = [
        'name',
        'code',
        'kind',
        'default_duration_minutes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
