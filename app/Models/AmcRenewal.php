<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table `amc_renewals` — tenant-scoped (company_id from TenantContext).
 */
class AmcRenewal extends Model
{
    use BelongsToCompany;

    protected $table = 'amc_renewals';

    protected $fillable = [
        'amc_contract_id',
        'assigned_user_id',
        'status',
        'current_value',
        'proposed_value',
        'next_follow_up_date',
        'quotation_id',
        'renewed_contract_id',
        'lost_reason',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'current_value' => 'decimal:2',
            'proposed_value' => 'decimal:2',
            'next_follow_up_date' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function amcContract(): BelongsTo
    {
        return $this->belongsTo(AmcContract::class, 'amc_contract_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function renewedContract(): BelongsTo
    {
        return $this->belongsTo(AmcContract::class, 'renewed_contract_id');
    }

    public function renewalFollowups(): HasMany
    {
        return $this->hasMany(RenewalFollowup::class, 'amc_renewal_id');
    }
}
