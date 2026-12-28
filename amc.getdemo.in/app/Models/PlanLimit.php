<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `plan_limits`.
 */
class PlanLimit extends Model
{
    protected $table = 'plan_limits';

    protected $fillable = [
        'plan_id',
        'limit_key',
        'value',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }
}
