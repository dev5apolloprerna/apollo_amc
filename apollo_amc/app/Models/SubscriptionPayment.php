<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `subscription_payments` — tenant-scoped (company_id from TenantContext).
 */
class SubscriptionPayment extends Model
{
    use BelongsToCompany;

    protected $table = 'subscription_payments';

    protected $fillable = [
        'order_id',
        'gateway_payment_id',
        'gateway_signature',
        'method',
        'amount',
        'currency',
        'status',
        'failure_reason',
        'captured_at',
        'raw',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'captured_at' => 'datetime',
            'raw' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(SubscriptionOrder::class, 'order_id');
    }
}
