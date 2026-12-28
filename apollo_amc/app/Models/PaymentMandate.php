<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `payment_mandates` — tenant-scoped (company_id from TenantContext).
 */
class PaymentMandate extends Model
{
    use BelongsToCompany;

    protected $table = 'payment_mandates';

    protected $fillable = [
        'subscription_id',
        'gateway_subscription_id',
        'gateway_plan_id',
        'status',
        'current_start',
        'current_end',
        'next_charge_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'current_start' => 'datetime',
            'current_end' => 'datetime',
            'next_charge_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }
}
