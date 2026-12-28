<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `subscription_items` — tenant-scoped (company_id from TenantContext).
 */
class SubscriptionItem extends Model
{
    use BelongsToCompany;

    protected $table = 'subscription_items';

    protected $fillable = [
        'subscription_id',
        'addon_key',
        'quantity',
        'unit_price',
        'starts_on',
        'ends_on',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }
}
