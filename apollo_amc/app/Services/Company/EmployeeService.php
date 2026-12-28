<?php

namespace App\Services\Company;

use App\Exceptions\ApiException;
use App\Mail\EmployeeWelcomeMail;
use App\Models\CompanyMembership;
use App\Models\RefreshToken;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\SessionService;
use App\Services\Billing\SubscriptionService;
use App\Services\Rbac\PermissionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Employees = company memberships. A person with an existing Apollo AMC login
 * (another company) is attached instead of duplicated; their password is theirs.
 */
class EmployeeService
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly SubscriptionService $subs,
        private readonly PermissionService $permissions,
        private readonly SessionService $sessions,
        private readonly AuditLogger $audit,
    ) {}

    public function create(array $d): CompanyMembership
    {
        $company = $this->tenant->company();
        $this->subs->ensureWithinLimit($company, 'staff');
        $email = Str::lower(trim($d['email']));
        $roleIds = $this->roleIds($d['role_ids']);

        [$membership, $existing] = DB::transaction(function () use ($d, $email, $roleIds, $company) {
            $user = User::where('email', $email)->first();
            $existing = (bool) $user;
            if ($user && CompanyMembership::where('company_id', $company->id)->where('user_id', $user->id)->exists()) {
                throw ApiException::validation(['email' => ['This person is already an employee of your company.']]);
            }
            if (! $user) {
                if (empty($d['password'])) {
                    throw ApiException::validation(['password' => ['Set a temporary password for the new employee.']]);
                }
                $user = User::forceCreate([
                    'name' => $d['name'], 'email' => $email, 'mobile' => $d['mobile'] ?? null,
                    'password' => $d['password'], 'email_verified_at' => null,
                ]);
            }

            $m = new CompanyMembership([
                'user_id' => $user->id, 'is_owner' => false, 'status' => 'active',
                'branch_ids' => $d['branch_ids'] ?? null, 'employee_code' => $d['employee_code'] ?? null,
                'designation' => $d['designation'] ?? null, 'joined_at' => now(),
            ]);
            $m->company_id = $company->id;
            $m->save();
            $m->roles()->sync($roleIds);

            return [$m, $existing];
        });

        $user = $membership->user;
        try {
            Mail::to($user->email)->send(new EmployeeWelcomeMail($user->name, $company->name, $user->email, config('apollo.frontend_url').'/login', $existing));
        } catch (Throwable $e) {
            report($e);
        }
        $this->audit->record('employee.created', $membership, ['new' => ['email' => $user->email, 'roles' => $roleIds, 'existing_account' => $existing]]);

        return $membership;
    }

    public function update(CompanyMembership $m, array $d): CompanyMembership
    {
        $this->guardSelfAndOwner($m, $d);
        $before = ['roles' => $m->roles()->pluck('roles.id')->all(), 'branch_ids' => $m->branch_ids, 'status' => $m->status];

        DB::transaction(function () use ($m, $d) {
            $m->fill(array_intersect_key($d, array_flip(['designation', 'employee_code', 'branch_ids'])))->save();
            if (array_key_exists('name', $d) || array_key_exists('mobile', $d)) {
                // Only edit the person's profile when they belong to this company alone.
                if (CompanyMembership::where('user_id', $m->user_id)->count() === 1) {
                    $m->user->forceFill(array_filter(['name' => $d['name'] ?? null, 'mobile' => $d['mobile'] ?? null], fn ($v) => $v !== null))->save();
                }
            }
            if (isset($d['role_ids'])) {
                $m->roles()->sync($this->roleIds($d['role_ids']));
            }
        });
        $this->permissions->forget($m->id);
        $this->audit->record('employee.updated', $m, ['old' => $before, 'new' => ['roles' => $m->roles()->pluck('roles.id')->all(), 'branch_ids' => $m->branch_ids]]);

        return $m->fresh(['user', 'roles']);
    }

    public function setStatus(CompanyMembership $m, string $status): void
    {
        if ($status === 'disabled') {
            if ($m->is_owner) {
                throw ApiException::forbidden('The company owner cannot be deactivated.');
            }
            if ($m->id === $this->tenant->membership()?->id) {
                throw ApiException::forbidden('You cannot deactivate yourself.');
            }
            $this->assertNotLastAdmin($m);
        } else {
            $this->subs->ensureWithinLimit($this->tenant->company(), 'staff');
        }
        $m->forceFill(['status' => $status])->save();
        if ($status === 'disabled') {
            RefreshToken::where('membership_id', $m->id)->whereNull('revoked_at')->distinct()->pluck('session_id')
                ->each(fn ($sid) => $this->sessions->revokeSession($sid, 'employee_deactivated'));
        }
        $this->permissions->forget($m->id);
        $this->audit->record($status === 'disabled' ? 'employee.deactivated' : 'employee.activated', $m);
    }

    public function resetPassword(CompanyMembership $m, string $password): void
    {
        if (CompanyMembership::where('user_id', $m->user_id)->count() > 1) {
            throw ApiException::forbidden('This person also works with another company, so only they can change their password (Forgot password).');
        }
        if ($m->is_owner && $m->id !== $this->tenant->membership()?->id) {
            throw ApiException::forbidden("Only the owner can change the owner's password.");
        }
        $user = $m->user;
        $user->password = $password;
        $user->token_version = $user->token_version + 1;
        $user->save();
        $this->sessions->revokeAllFor('user', $user->id, 'password_reset_by_admin');
        $this->audit->record('employee.password_reset', $m);
    }

    /** @return list<int> */
    private function roleIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $found = Role::whereIn('id', $ids)->pluck('id')->all();
        if ($ids === [] || count($found) !== count($ids)) {
            throw ApiException::validation(['role_ids' => ['Select at least one valid role.']]);
        }

        return $found;
    }

    private function guardSelfAndOwner(CompanyMembership $m, array $d): void
    {
        if (! isset($d['role_ids'])) {
            return;
        }
        $adminRoleId = Role::where('slug', Role::COMPANY_ADMIN)->value('id');
        $keepsAdmin = in_array((int) $adminRoleId, array_map('intval', $d['role_ids']), true);
        $hadAdmin = $m->roles()->whereKey($adminRoleId)->exists();

        if ($m->is_owner && ! $keepsAdmin) {
            throw ApiException::forbidden('The company owner must keep the Company Admin role.');
        }
        if ($m->id === $this->tenant->membership()?->id) {
            throw ApiException::forbidden('You cannot change your own roles.');
        }
        if ($hadAdmin && ! $keepsAdmin) {
            $this->assertNotLastAdmin($m);
        }
    }

    private function assertNotLastAdmin(CompanyMembership $m): void
    {
        $adminRoleId = Role::where('slug', Role::COMPANY_ADMIN)->value('id');
        $others = DB::table('membership_roles')->join('company_memberships', 'company_memberships.id', '=', 'membership_roles.membership_id')
            ->where('membership_roles.role_id', $adminRoleId)->where('company_memberships.status', 'active')
            ->where('company_memberships.id', '!=', $m->id)->count();
        if ($others === 0 && $m->roles()->whereKey($adminRoleId)->exists()) {
            throw ApiException::forbidden('At least one active Company Admin is required.');
        }
    }
}
