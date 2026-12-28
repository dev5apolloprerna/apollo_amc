<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Table `system_settings`.
 */
class SystemSetting extends Model
{
    protected $table = 'system_settings';

    protected $fillable = [
        'key',
        'value',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
