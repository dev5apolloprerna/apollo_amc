<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `import_jobs` — tenant-scoped (company_id from TenantContext).
 */
class ImportJob extends Model
{
    use BelongsToCompany, HasPublicId;

    protected $table = 'import_jobs';

    protected $fillable = [
        'user_id',
        'type',
        'original_filename',
        'disk',
        'path',
        'status',
        'total_rows',
        'valid_rows',
        'invalid_rows',
        'imported_rows',
        'duplicate_strategy',
        'error_report_path',
        'summary',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'summary' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
