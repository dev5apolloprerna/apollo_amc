<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Table `customer_locations` — tenant-scoped (company_id from TenantContext).
 */
class CustomerLocation extends Model
{
    use BelongsToCompany, SoftDeletes;

    protected $table = 'customer_locations';

    protected $fillable = [
        'customer_id',
        'name',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'state_code',
        'country',
        'pincode',
        'latitude',
        'longitude',
        'contact_person',
        'contact_phone',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_primary' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class, 'location_id');
    }
}
