<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `amc_contract_documents` — tenant-scoped (company_id from TenantContext).
 */
class AmcContractDocument extends Model
{
    use BelongsToCompany;

    protected $table = 'amc_contract_documents';

    protected $fillable = [
        'amc_contract_id',
        'title',
        'disk',
        'path',
        'mime',
        'size_bytes',
        'uploaded_by',
    ];

    public function amcContract(): BelongsTo
    {
        return $this->belongsTo(AmcContract::class, 'amc_contract_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
