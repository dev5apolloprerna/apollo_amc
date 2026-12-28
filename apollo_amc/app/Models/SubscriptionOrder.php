<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `subscription_orders` — tenant-scoped (company_id from TenantContext).
 */
class SubscriptionOrder extends Model
{
    use BelongsToCompany, HasPublicId;

    protected $table = 'subscription_orders';

    protected $fillable = [
        'plan_price_id',
        'coupon_id',
        'purpose',
        'gateway',
        'gateway_order_id',
        'currency',
        'list_price',
        'discount',
        'amount',
        'taxable_amount',
        'tax_amount',
        'tax_rate',
        'auto_renew',
        'status',
        'idempotency_key',
        'paid_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'list_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'auto_renew' => 'boolean',
            'paid_at' => 'datetime',
        ];
    }

    public function planPrice(): BelongsTo
    {
        return $this->belongsTo(PlanPrice::class, 'plan_price_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'coupon_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class, 'order_id');
    }
}
