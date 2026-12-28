<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `subscription_renewal_logs` — tenant-scoped (company_id from TenantContext).
 */
class SubscriptionRenewalLog extends Model
{
    use BelongsToCompany;

    protected $table = 'subscription_renewal_logs';

    public const UPDATED_AT = null;

    protected $fillable = [
        'subscription_id',
        'action',
        'from_paid_through',
        'to_paid_through',
        'order_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'from_paid_through' => 'date',
            'to_paid_through' => 'date',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(SubscriptionOrder::class, 'order_id');
    }
}
