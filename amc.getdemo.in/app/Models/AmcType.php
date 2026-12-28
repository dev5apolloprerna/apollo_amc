<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * Table `amc_types` — tenant-scoped (company_id from TenantContext).
 */
class AmcType extends Model
{
    use BelongsToCompany;

    protected $table = 'amc_types';

    protected $fillable = [
        'name',
        'code',
        'category',
        'parts_included',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'parts_included' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
