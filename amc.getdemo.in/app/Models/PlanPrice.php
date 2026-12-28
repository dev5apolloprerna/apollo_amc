<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `plan_prices`.
 */
class PlanPrice extends Model
{
    protected $table = 'plan_prices';

    protected $fillable = [
        'plan_id',
        'cycle',
        'duration_days',
        'inclusive_price',
        'tax_rate',
        'discount_eligible',
        'razorpay_plan_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'inclusive_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'discount_eligible' => 'boolean',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }
}
