<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `renewal_followups` — tenant-scoped (company_id from TenantContext).
 */
class RenewalFollowup extends Model
{
    use BelongsToCompany;

    protected $table = 'renewal_followups';

    protected $fillable = [
        'amc_renewal_id',
        'followup_date',
        'channel',
        'outcome',
        'next_followup_date',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'followup_date' => 'date',
            'next_followup_date' => 'date',
        ];
    }

    public function amcRenewal(): BelongsTo
    {
        return $this->belongsTo(AmcRenewal::class, 'amc_renewal_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
