<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `notification_logs`.
 */
class NotificationLog extends Model
{
    protected $table = 'notification_logs';

    protected $fillable = [
        'company_id',
        'notification_id',
        'channel',
        'recipient',
        'status',
        'skip_reason',
        'provider',
        'provider_message_id',
        'attempts',
        'error',
        'dedupe_key',
        'sent_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class, 'notification_id');
    }
}
