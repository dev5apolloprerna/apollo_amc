<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `export_jobs`.
 */
class ExportJob extends Model
{
    use HasPublicId;

    protected $table = 'export_jobs';

    protected $fillable = [
        'company_id',
        'requested_by_type',
        'requested_by_id',
        'report_key',
        'filters',
        'format',
        'status',
        'disk',
        'path',
        'row_count',
        'error',
        'expires_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}
