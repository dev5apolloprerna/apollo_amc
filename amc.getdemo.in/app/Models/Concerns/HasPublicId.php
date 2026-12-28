<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Non-guessable public identifier (ULID) for records exposed through public
 * links — QR codes, quotation acceptance, report downloads. Internal APIs keep
 * using numeric IDs behind tenant scoping; public URLs never do.
 */
trait HasPublicId
{
    public static function bootHasPublicId(): void
    {
        static::creating(function ($model) {
            if (empty($model->public_id)) {
                $model->public_id = (string) Str::ulid();
            }
        });
    }

    public static function findByPublicId(string $publicId): ?static
    {
        return static::where('public_id', $publicId)->first();
    }
}
