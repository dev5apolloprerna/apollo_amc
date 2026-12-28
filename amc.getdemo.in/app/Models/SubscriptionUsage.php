<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * Table `subscription_usage` — tenant-scoped (company_id from TenantContext).
 */
class SubscriptionUsage extends Model
{
    use BelongsToCompany;

    protected $table = 'subscription_usage';

    protected $fillable = [
        'metric',
        'used',
        'period_start',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
        ];
    }
}
