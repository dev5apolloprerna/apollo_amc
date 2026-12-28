<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `notification_templates`.
 */
class NotificationTemplate extends Model
{
    protected $table = 'notification_templates';

    protected $fillable = [
        'company_id',
        'event_key',
        'channel',
        'name',
        'subject',
        'body',
        'whatsapp_template_name',
        'variables',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}
