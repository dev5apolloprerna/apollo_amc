<?php

namespace Tests\Feature\Admin;

use Tests\TestCase;

class PlatformAdminTest extends TestCase
{
    public function test_admin_sees_companies_and_dashboard(): void
    {
        $this->makeCompany('Alpha');
        $this->makeCompany('Beta');
        $token = $this->loginAdmin()['token'];

        $this->asBearer($token)->getJson('/api/v1/admin/companies')->assertOk()->assertJsonPath('meta.pagination.total', 2);
        $this->asBearer($token)->getJson('/api/v1/admin/dashboard?range=month')->assertOk()
            ->assertJsonPath('data.cards.total_companies', 2)
            ->assertJsonStructure(['data' => ['cards' => ['mrr', 'arr', 'collections', 'trial_to_paid_rate'], 'charts' => ['monthly', 'plan_wise', 'industry_wise', 'status', 'funnel']]]);
        $this->asBearer($token)->getJson('/api/v1/admin/plans')->assertOk()->assertJsonCount(4, 'data.plans');
    }

    public function test_company_users_cannot_call_admin_apis(): void
    {
        $m = $this->makeCompany();
        $token = $this->loginCompany($m->user)['token'];
        $this->asBearer($token)->getJson('/api/v1/admin/companies')->assertStatus(401);
        $this->asBearer($token)->getJson('/api/v1/admin/dashboard')->assertStatus(401);
    }

    public function test_suspend_signs_out_company_users_and_activate_restores(): void
    {
        $m = $this->makeCompany();
        $companyToken = $this->loginCompany($m->user)['token'];
        $admin = $this->loginAdmin()['token'];

        $this->asBearer($admin)->postJson("/api/v1/admin/companies/{$m->company->public_id}/suspend", ['reason' => 'Unpaid dues'])->assertOk();
        $this->asBearer($companyToken)->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->postJson('/api/v1/auth/login', ['email' => $m->user->email, 'password' => 'Password@123'])->assertStatus(403);

        $this->asBearer($admin)->postJson("/api/v1/admin/companies/{$m->company->public_id}/activate")->assertOk();
        $this->flushHeaders();
        $this->loginCompany($m->user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'platform.company_suspended']);
    }

    public function test_admin_can_edit_plan_price(): void
    {
        $admin = $this->loginAdmin()['token'];
        $plan = collect($this->asBearer($admin)->getJson('/api/v1/admin/plans')->json('data.plans'))->firstWhere('code', 'starter');

        $this->asBearer($admin)->putJson("/api/v1/admin/plans/{$plan['id']}", [
            'prices' => [['cycle' => 'monthly', 'duration_days' => 30, 'inclusive_price' => 899]],
        ])->assertOk();
        $this->flushHeaders();
        $monthly = collect(collect($this->getJson('/api/v1/plans')->json('data'))->firstWhere('code', 'starter')['prices'])->firstWhere('cycle', 'monthly');
        $this->assertSame('899.00', $monthly['price']);
    }
}
