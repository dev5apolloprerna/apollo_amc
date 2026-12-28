<?php

namespace Tests\Feature\Tenancy;

use App\Models\Role;
use App\Support\Tenancy\TenantContext;
use Tests\TestCase;

/**
 * A company must never read or change another company's records by changing an
 * ID, and request-supplied company identifiers must be ignored.
 * Every module added in later phases must add its resource to this suite.
 */
class CrossTenantIsolationTest extends TestCase
{
    private function foreignCustomRole(): array
    {
        $a = $this->makeCompany('Alpha');
        $b = $this->makeCompany('Beta');
        $tokenA = $this->loginCompany($a->user)['token'];
        $tokenB = $this->loginCompany($b->user)['token'];

        $roleB = $this->asBearer($tokenB)->postJson('/api/v1/roles', [
            'name' => 'Beta Dispatcher', 'permissions' => ['complaints.view'],
        ])->assertCreated()->json('data');

        return [$a, $b, $tokenA, $tokenB, $roleB];
    }

    public function test_list_only_returns_own_company_records(): void
    {
        [, , $tokenA, , $roleB] = $this->foreignCustomRole();

        $names = collect($this->asBearer($tokenA)->getJson('/api/v1/roles?per_page=100')->assertOk()->json('data'))->pluck('name');
        $this->assertNotContains($roleB['name'], $names);
        $this->assertCount(4, $names); // only Alpha's system roles
    }

    public function test_show_update_delete_foreign_id_return_404(): void
    {
        [, , $tokenA, , $roleB] = $this->foreignCustomRole();
        $id = $roleB['id'];

        $this->asBearer($tokenA)->getJson("/api/v1/roles/{$id}")->assertStatus(404);
        $this->asBearer($tokenA)->putJson("/api/v1/roles/{$id}", ['name' => 'Hijacked'])->assertStatus(404);
        $this->asBearer($tokenA)->deleteJson("/api/v1/roles/{$id}")->assertStatus(404);

        $this->assertDatabaseHas('roles', ['id' => $id, 'name' => 'Beta Dispatcher']);
    }

    public function test_request_supplied_company_id_is_ignored(): void
    {
        [$a, $b, $tokenA] = $this->foreignCustomRole();

        $created = $this->asBearer($tokenA)->postJson('/api/v1/roles', [
            'name' => 'Sneaky', 'permissions' => ['customers.view'],
            'company_id' => $b->company_id, 'company_public_id' => $b->company->public_id,
        ])->assertCreated()->json('data');

        $this->assertDatabaseHas('roles', ['id' => $created['id'], 'company_id' => $a->company_id]);
    }

    public function test_role_name_uniqueness_is_per_company(): void
    {
        [, , $tokenA] = $this->foreignCustomRole();

        // Beta already has "Beta Dispatcher"; Alpha may use the same name.
        $this->asBearer($tokenA)->postJson('/api/v1/roles', ['name' => 'Beta Dispatcher', 'permissions' => ['customers.view']])
            ->assertCreated();
    }

    public function test_tenant_scope_fails_closed_without_context(): void
    {
        $this->foreignCustomRole();
        app(TenantContext::class)->clear();

        $this->assertSame(0, Role::count());
        $this->assertGreaterThan(0, app(TenantContext::class)->withoutTenancy(fn () => Role::count()));
    }

    public function test_token_cannot_be_replayed_against_another_membership(): void
    {
        $a = $this->makeCompany('Alpha');
        $b = $this->makeCompany('Beta');
        $this->loginCompany($a->user);
        $sid = \App\Models\RefreshToken::value('session_id');

        // Validly signed token for user A but naming Beta's company/membership.
        $forged = app(\App\Services\Auth\JwtService::class)->issue('company', $a->user->id, $sid, [
            'cid' => $b->company_id, 'mid' => $b->id, 'tv' => 1,
        ])['token'];

        $this->asBearer($forged)->getJson('/api/v1/roles')->assertStatus(401);
    }
}
