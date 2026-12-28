<?php

namespace App\Services\Rbac;

use App\Domain\Rbac\PermissionRegistry;
use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Tenancy\TenantContext;

/**
 * Creates (or tops up) the four system roles for a company. Idempotent:
 * safe to run on registration and again after new permissions are added.
 */
class DefaultRolesProvisioner
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly PermissionService $permissions,
    ) {}

    /** @return array<string, Role> keyed by slug */
    public function provision(Company $company): array
    {
        return $this->tenant->runAs($company, function () {
            $ids = Permission::companyScope()->pluck('id', 'key');
            $roles = [];

            foreach (PermissionRegistry::defaultRoles() as $slug => $def) {
                $role = Role::firstOrNew(['slug' => $slug]);
                if (! $role->exists) {
                    $role->fill(['name' => $def['name'], 'description' => $def['description']]);
                    $role->is_system = true;
                    $role->save();
                    $role->permissions()->sync($ids->only($def['permissions'])->values()->all());
                } elseif ($slug === Role::COMPANY_ADMIN) {
                    // Company Admin always has every company permission, including newly added ones.
                    $role->permissions()->sync($ids->values()->all());
                    $this->permissions->forgetMany($role->memberships()->pluck('company_memberships.id'));
                }
                $roles[$slug] = $role;
            }

            return $roles;
        });
    }
}
