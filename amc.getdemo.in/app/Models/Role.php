<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use BelongsToCompany;

    public const COMPANY_ADMIN = 'company_admin';

    protected $fillable = ['name', 'slug', 'description'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    public function memberships(): BelongsToMany
    {
        return $this->belongsToMany(CompanyMembership::class, 'membership_roles', 'role_id', 'membership_id');
    }
}
