<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `notifications`.
 */
class Notification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'company_id',
        'recipient_type',
        'recipient_id',
        'event_key',
        'title',
        'body',
        'data',
        'action_url',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'read_at' => 'datetime',
            'is_sample' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}
