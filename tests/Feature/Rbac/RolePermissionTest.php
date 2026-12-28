<?php

namespace Tests\Feature\Rbac;

use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    public function test_company_admin_creates_custom_role_and_assigned_user_gets_permissions(): void
    {
        $m = $this->makeCompany();
        $token = $this->loginCompany($m->user)['token'];

        $role = $this->asBearer($token)->postJson('/api/v1/roles', [
            'name' => 'Accounts Clerk', 'permissions' => ['customer_payments.view', 'customer_payments.create'],
        ])->assertCreated()->assertJsonPath('data.is_system', false)->json('data');

        $this->assertEqualsCanonicalizing(['customer_payments.view', 'customer_payments.create'], $role['permissions']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'role.created', 'company_id' => $m->company_id]);
    }

    public function test_platform_permissions_can_never_be_granted_to_company_roles(): void
    {
        $m = $this->makeCompany();
        $token = $this->loginCompany($m->user)['token'];

        $this->asBearer($token)->postJson('/api/v1/roles', [
            'name' => 'Escalator', 'permissions' => ['customers.view', 'platform.companies.manage'],
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['permissions']]);

        $keys = collect($this->asBearer($token)->getJson('/api/v1/permissions')->json('data'))
            ->flatMap(fn ($g) => array_column($g['permissions'], 'key'));
        $this->assertTrue($keys->every(fn ($k) => ! str_starts_with($k, 'platform.')));
    }

    public function test_employee_without_permission_gets_403(): void
    {
        $m = $this->makeCompany();
        $tech = $this->addMember($m, ['technician']);
        $token = $this->loginCompany($tech)['token'];

        $this->asBearer($token)->getJson('/api/v1/roles')->assertStatus(403)->assertJsonPath('success', false);
        $this->asBearer($token)->postJson('/api/v1/roles', ['name' => 'X', 'permissions' => ['customers.view']])->assertStatus(403);
    }

    public function test_system_roles_are_protected(): void
    {
        $m = $this->makeCompany();
        $token = $this->loginCompany($m->user)['token'];
        $roles = collect($this->asBearer($token)->getJson('/api/v1/roles')->json('data'))->keyBy('slug');

        $this->asBearer($token)->deleteJson('/api/v1/roles/'.$roles['technician']['id'])->assertStatus(403);
        $this->asBearer($token)->putJson('/api/v1/roles/'.$roles['company_admin']['id'], ['permissions' => ['customers.view']])->assertStatus(403);
    }

    public function test_permission_change_takes_effect_for_assigned_users(): void
    {
        $m = $this->makeCompany();
        $adminToken = $this->loginCompany($m->user)['token'];
        $role = $this->asBearer($adminToken)->postJson('/api/v1/roles', ['name' => 'Role Viewer', 'permissions' => ['roles.view']])->json('data');

        $user = \App\Models\User::factory()->create();
        app(\App\Services\Tenancy\CompanyProvisioner::class)->addMember($m->company, $user, ['role_viewer']);
        $userToken = $this->loginCompany($user)['token'];
        $this->asBearer($userToken)->getJson('/api/v1/roles')->assertOk();

        $this->asBearer($adminToken)->putJson("/api/v1/roles/{$role['id']}", ['permissions' => ['customers.view']])->assertOk();
        $this->asBearer($userToken)->getJson('/api/v1/roles')->assertStatus(403);
        $this->assertDatabaseHas('audit_logs', ['action' => 'role.updated']);
    }

    public function test_role_in_use_cannot_be_deleted(): void
    {
        $m = $this->makeCompany();
        $adminToken = $this->loginCompany($m->user)['token'];
        $role = $this->asBearer($adminToken)->postJson('/api/v1/roles', ['name' => 'Temp Role', 'permissions' => ['customers.view']])->json('data');
        $user = \App\Models\User::factory()->create();
        app(\App\Services\Tenancy\CompanyProvisioner::class)->addMember($m->company, $user, ['temp_role']);

        $this->asBearer($adminToken)->deleteJson("/api/v1/roles/{$role['id']}")->assertStatus(409);
    }
}
