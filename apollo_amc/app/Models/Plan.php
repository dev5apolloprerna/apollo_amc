<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `plans`.
 */
class Plan extends Model
{
    protected $table = 'plans';

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_custom',
        'is_public',
        'trial_eligible',
        'sort_order',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_custom' => 'boolean',
            'is_public' => 'boolean',
            'trial_eligible' => 'boolean',
        ];
    }

    public function planPrices(): HasMany
    {
        return $this->hasMany(PlanPrice::class, 'plan_id');
    }

    public function planLimits(): HasMany
    {
        return $this->hasMany(PlanLimit::class, 'plan_id');
    }

    public function planFeatures(): HasMany
    {
        return $this->hasMany(PlanFeature::class, 'plan_id');
    }
}
