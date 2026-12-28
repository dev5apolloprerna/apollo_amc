<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `warranty_claims` — tenant-scoped (company_id from TenantContext).
 */
class WarrantyClaim extends Model
{
    use BelongsToCompany;

    protected $table = 'warranty_claims';

    protected $fillable = [
        'warranty_id',
        'complaint_id',
        'claim_no',
        'claim_date',
        'description',
        'status',
        'resolution',
    ];

    protected function casts(): array
    {
        return [
            'claim_date' => 'date',
        ];
    }

    public function warranty(): BelongsTo
    {
        return $this->belongsTo(Warranty::class, 'warranty_id');
    }
}
