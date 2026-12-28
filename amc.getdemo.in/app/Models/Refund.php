<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `refunds` — tenant-scoped (company_id from TenantContext).
 */
class Refund extends Model
{
    use BelongsToCompany;

    protected $table = 'refunds';

    protected $fillable = [
        'payment_id',
        'gateway_refund_id',
        'amount',
        'reason',
        'status',
        'processed_at',
        'created_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPayment::class, 'payment_id');
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(PlatformAdmin::class, 'created_by_admin_id');
    }
}
