<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `notification_preferences` — tenant-scoped (company_id from TenantContext).
 */
class NotificationPreference extends Model
{
    use BelongsToCompany;

    protected $table = 'notification_preferences';

    protected $fillable = [
        'user_id',
        'event_key',
        'channel',
        'enabled',
        'quiet_hours_start',
        'quiet_hours_end',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
