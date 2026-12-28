<?php

namespace App\Services\Rbac;

use App\Domain\Rbac\PermissionRegistry;
use App\Exceptions\ApiException;
use App\Models\Role;
use App\Services\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Custom-role management for Company Admins.
 *  - Only company-scope permission keys may be attached (platform keys → 422).
 *  - System roles cannot be deleted; Company Admin's permissions cannot be edited.
 *  - A user cannot change the permissions of a role they themselves hold.
 */
class RoleService
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly AuditLogger $audit,
        private readonly TenantContext $tenant,
    ) {}

    /** @param array{name:string,description?:?string,permissions:list<string>} $data */
    public function create(array $data): Role
    {
        $ids = $this->resolvePermissionIds($data['permissions']);

        return DB::transaction(function () use ($data, $ids) {
            $role = new Role([
                'name' => $data['name'],
                'slug' => $this->uniqueSlug($data['name']),
                'description' => $data['description'] ?? null,
            ]);
            $role->is_system = false;
            $role->save();
            $role->permissions()->sync($ids);

            $this->audit->record('role.created', $role, ['new' => ['name' => $role->name, 'permissions' => $data['permissions']]]);

            return $role->load('permissions');
        });
    }

    /** @param array{name?:string,description?:?string,permissions?:list<string>} $data */
    public function update(Role $role, array $data): Role
    {
        if ($role->slug === Role::COMPANY_ADMIN) {
            throw ApiException::forbidden('The Company Admin role cannot be modified.');
        }
        if (isset($data['permissions']) && $this->currentUserHolds($role)) {
            throw ApiException::forbidden('You cannot change the permissions of a role assigned to yourself.');
        }
        $ids = isset($data['permissions']) ? $this->resolvePermissionIds($data['permissions']) : null;

        return DB::transaction(function () use ($role, $data, $ids) {
            $before = ['name' => $role->name, 'description' => $role->description, 'permissions' => $role->permissions()->pluck('key')->all()];

            if (isset($data['name']) && ! $role->is_system) {
                $role->name = $data['name'];
            }
            if (array_key_exists('description', $data)) {
                $role->description = $data['description'];
            }
            $role->save();

            if ($ids !== null) {
                $role->permissions()->sync($ids);
                $this->permissions->forgetMany($role->memberships()->pluck('company_memberships.id'));
            }

            $after = ['name' => $role->name, 'description' => $role->description, 'permissions' => $role->permissions()->pluck('key')->all()];
            $this->audit->record('role.updated', $role, ['old' => $before, 'new' => $after]);

            return $role->load('permissions');
        });
    }

    public function delete(Role $role): void
    {
        if ($role->is_system) {
            throw ApiException::forbidden('System roles cannot be deleted.');
        }
        if ($role->memberships()->exists()) {
            throw ApiException::conflict('This role is assigned to employees. Reassign them before deleting it.');
        }

        DB::transaction(function () use ($role) {
            $this->audit->record('role.deleted', $role, ['old' => ['name' => $role->name]]);
            $role->delete();
        });
    }

    /** @param list<string> $keys @return list<int> */
    private function resolvePermissionIds(array $keys): array
    {
        $keys = array_values(array_unique($keys));
        $invalid = array_values(array_filter($keys, fn ($k) => ! PermissionRegistry::isCompanyKey($k)));
        if ($invalid !== []) {
            throw ApiException::validation(['permissions' => ['These permissions cannot be assigned to a company role: '.implode(', ', $invalid)]]);
        }
        $ids = $this->permissions->idsForCompanyKeys($keys);
        if (count($ids) !== count($keys)) {
            throw ApiException::validation(['permissions' => ['Permission catalogue is out of date. Run the permission seeder.']]);
        }

        return $ids;
    }

    private function currentUserHolds(Role $role): bool
    {
        $membership = $this->tenant->membership();

        return $membership !== null && $membership->roles()->whereKey($role->id)->exists();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'role';
        $slug = $base;
        $i = 2;
        while (Role::where('slug', $slug)->exists()) {
            $slug = $base.'_'.$i++;
        }

        return $slug;
    }
}
