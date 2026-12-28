<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Table `warranties` — tenant-scoped (company_id from TenantContext).
 */
class Warranty extends Model
{
    use BelongsToCompany, SoftDeletes;

    protected $table = 'warranties';

    protected $fillable = [
        'equipment_id',
        'provider',
        'start_date',
        'expiry_date',
        'terms',
        'document_path',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function warrantyClaims(): HasMany
    {
        return $this->hasMany(WarrantyClaim::class, 'warranty_id');
    }
}
