<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `subscriptions` — tenant-scoped (company_id from TenantContext).
 */
class Subscription extends Model
{
    use BelongsToCompany;

    protected $table = 'subscriptions';

    protected $fillable = [
        'plan_id',
        'plan_price_id',
        'status',
        'starts_on',
        'paid_through',
        'grace_until',
        'auto_renew',
        'cancelled_at',
        'limits_snapshot',
        'features_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'paid_through' => 'date',
            'grace_until' => 'date',
            'auto_renew' => 'boolean',
            'cancelled_at' => 'datetime',
            'limits_snapshot' => 'array',
            'features_snapshot' => 'array',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function planPrice(): BelongsTo
    {
        return $this->belongsTo(PlanPrice::class, 'plan_price_id');
    }

    public function subscriptionItems(): HasMany
    {
        return $this->hasMany(SubscriptionItem::class, 'subscription_id');
    }

    public function paymentMandates(): HasMany
    {
        return $this->hasMany(PaymentMandate::class, 'subscription_id');
    }

    public function subscriptionRenewalLogs(): HasMany
    {
        return $this->hasMany(SubscriptionRenewalLog::class, 'subscription_id');
    }
}
