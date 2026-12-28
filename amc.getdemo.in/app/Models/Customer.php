<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Table `customers` — tenant-scoped (company_id from TenantContext).
 */
class Customer extends Model
{
    use BelongsToCompany, SoftDeletes;

    protected $table = 'customers';

    protected $fillable = [
        'branch_id',
        'customer_code',
        'type',
        'name',
        'company_name',
        'contact_person',
        'mobile',
        'alternate_mobile',
        'email',
        'gstin',
        'billing_address',
        'country',
        'state',
        'state_code',
        'city',
        'pincode',
        'assigned_user_id',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'billing_address' => 'array',
            'is_sample' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function customerLocations(): HasMany
    {
        return $this->hasMany(CustomerLocation::class, 'customer_id');
    }

    public function customerContacts(): HasMany
    {
        return $this->hasMany(CustomerContact::class, 'customer_id');
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class, 'customer_id');
    }

    public function amcContracts(): HasMany
    {
        return $this->hasMany(AmcContract::class, 'customer_id');
    }
}
