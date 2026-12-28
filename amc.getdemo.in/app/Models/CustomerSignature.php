<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `customer_signatures` — tenant-scoped (company_id from TenantContext).
 */
class CustomerSignature extends Model
{
    use BelongsToCompany;

    protected $table = 'customer_signatures';

    protected $fillable = [
        'service_report_id',
        'signer_name',
        'signer_designation',
        'disk',
        'path',
        'signed_at',
        'ip',
    ];

    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
        ];
    }

    public function serviceReport(): BelongsTo
    {
        return $this->belongsTo(ServiceReport::class, 'service_report_id');
    }
}
