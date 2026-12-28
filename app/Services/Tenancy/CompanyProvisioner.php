<?php

namespace App\Services\Tenancy;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Rbac\DefaultRolesProvisioner;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Creates a tenant: company + owner user + owner membership + system roles,
 * atomically. Used by registration (Phase 2), seeders and tests.
 */
class CompanyProvisioner
{
    public function __construct(
        private readonly DefaultRolesProvisioner $roles,
        private readonly TenantContext $tenant,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string,mixed>  $company  fillable company attributes (name required)
     * @param  User  $owner  an existing (saved) user
     */
    public function provision(array $company, User $owner, string $status = 'active'): CompanyMembership
    {
        return DB::transaction(function () use ($company, $owner, $status) {
            $c = new Company($company);
            $c->status = $status;
            $c->save();

            $roles = $this->roles->provision($c);

            $membership = new CompanyMembership([
                'user_id' => $owner->id,
                'is_owner' => true,
                'status' => 'active',
                'joined_at' => now(),
            ]);
            $membership->company_id = $c->id;
            $membership->save();
            $membership->roles()->sync([$roles['company_admin']->id]);

            $this->tenant->runAs($c, fn () => $this->audit->record('company.provisioned', $c, [
                'company_id' => $c->id, 'actor_type' => 'system', 'actor_id' => null,
                'new' => ['name' => $c->name, 'owner_user_id' => $owner->id],
            ]));

            return $membership->load('company');
        });
    }

    /** Add a user to a company with the given role slugs. */
    public function addMember(Company $company, User $user, array $roleSlugs): CompanyMembership
    {
        return DB::transaction(function () use ($company, $user, $roleSlugs) {
            $m = new CompanyMembership(['user_id' => $user->id, 'status' => 'active', 'joined_at' => now()]);
            $m->company_id = $company->id;
            $m->save();

            $roleIds = $this->tenant->runAs($company, fn () => \App\Models\Role::whereIn('slug', $roleSlugs)->pluck('id')->all());
            $m->roles()->sync($roleIds);

            return $m->load('company');
        });
    }
}
