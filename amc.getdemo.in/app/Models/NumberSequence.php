<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `number_sequences`.
 */
class NumberSequence extends Model
{
    protected $table = 'number_sequences';

    protected $fillable = [
        'company_id',
        'sequence_key',
        'prefix',
        'financial_year',
        'next_number',
        'padding',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}
