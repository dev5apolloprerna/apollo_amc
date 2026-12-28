<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `tax_settings`.
 */
class TaxSetting extends Model
{
    protected $table = 'tax_settings';

    protected $fillable = [
        'company_id',
        'name',
        'rate',
        'cgst_rate',
        'sgst_rate',
        'igst_rate',
        'sac_code',
        'state_code',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'cgst_rate' => 'decimal:2',
            'sgst_rate' => 'decimal:2',
            'igst_rate' => 'decimal:2',
            'is_default' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}
