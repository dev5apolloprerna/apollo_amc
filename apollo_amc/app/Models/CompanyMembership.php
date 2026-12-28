<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * user ⟷ company link carrying roles and optional branch restriction.
 * Queried explicitly by (company_id, user_id); never resolved from client input.
 */
class CompanyMembership extends Model
{
    protected $fillable = ['user_id', 'is_owner', 'status', 'branch_ids', 'employee_code', 'designation', 'joined_at'];

    protected function casts(): array
    {
        return [
            'is_owner' => 'boolean',
            'branch_ids' => 'array',
            'joined_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'membership_roles', 'membership_id', 'role_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
