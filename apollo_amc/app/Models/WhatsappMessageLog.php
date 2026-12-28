<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `whatsapp_message_logs`.
 */
class WhatsappMessageLog extends Model
{
    protected $table = 'whatsapp_message_logs';

    protected $fillable = [
        'company_id',
        'notification_log_id',
        'to_phone',
        'template_name',
        'direction',
        'status',
        'provider_message_id',
        'cost',
        'currency',
        'billable',
        'error',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:4',
            'billable' => 'boolean',
            'payload' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function notificationLog(): BelongsTo
    {
        return $this->belongsTo(NotificationLog::class, 'notification_log_id');
    }
}
