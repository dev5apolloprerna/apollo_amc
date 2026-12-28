<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Table `coupons`.
 */
class Coupon extends Model
{
    protected $table = 'coupons';

    protected $fillable = [
        'code',
        'description',
        'discount_type',
        'discount_value',
        'max_redemptions',
        'redeemed_count',
        'valid_from',
        'valid_until',
        'applies_to_plan_ids',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
            'applies_to_plan_ids' => 'array',
        ];
    }
}
