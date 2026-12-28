<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * Table `company_settings` — tenant-scoped (company_id from TenantContext).
 */
class CompanySetting extends Model
{
    use BelongsToCompany;

    protected $table = 'company_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
