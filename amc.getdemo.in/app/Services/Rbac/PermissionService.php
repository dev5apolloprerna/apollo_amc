<?php

namespace App\Services\Rbac;

use App\Models\CompanyMembership;
use App\Models\Permission;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Effective permissions of a membership = union of its roles' company-scope permissions.
 * Cached per membership; RoleService busts the cache on every change.
 * Platform-scope permissions are filtered out here as a second line of defence.
 */
class PermissionService
{
    /** @return list<string> */
    public function forMembership(CompanyMembership $membership): array
    {
        return Cache::remember($this->key($membership->id), 300, function () use ($membership) {
            return DB::table('membership_roles')
                ->join('role_permissions', 'role_permissions.role_id', '=', 'membership_roles.role_id')
                ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                ->join('roles', 'roles.id', '=', 'membership_roles.role_id')
                ->where('membership_roles.membership_id', $membership->id)
                ->where('roles.company_id', $membership->company_id)
                ->where('permissions.scope', 'company')
                ->distinct()
                ->orderBy('permissions.key')
                ->pluck('permissions.key')
                ->all();
        });
    }

    public function membershipHas(CompanyMembership $membership, string ...$keys): bool
    {
        $granted = $this->forMembership($membership);

        return array_diff($keys, $granted) === [];
    }

    /** @return list<string> role slugs of the membership */
    public function roleSlugs(CompanyMembership $membership): array
    {
        // Called during login/refresh, before the tenant context is set, so the
        // Role tenant scope is bypassed and the membership's company is used instead.
        return $membership->roles()
            ->withoutGlobalScope('company')
            ->where('roles.company_id', $membership->company_id)
            ->orderBy('roles.slug')
            ->pluck('roles.slug')
            ->all();
    }

    public function forget(int $membershipId): void
    {
        Cache::forget($this->key($membershipId));
    }

    /** @param iterable<int> $membershipIds */
    public function forgetMany(iterable $membershipIds): void
    {
        foreach ($membershipIds as $id) {
            $this->forget((int) $id);
        }
    }

    /** @param list<string> $keys  @return array<int> permission ids */
    public function idsForCompanyKeys(array $keys): array
    {
        return Permission::companyScope()->whereIn('key', $keys)->pluck('id')->all();
    }

    private function key(int $membershipId): string
    {
        return "rbac:membership:{$membershipId}";
    }
}
