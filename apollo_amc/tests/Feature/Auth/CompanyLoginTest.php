<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\TestCase;

class CompanyLoginTest extends TestCase
{
    public function test_company_admin_logs_in_and_lands_on_dashboard(): void
    {
        $m = $this->makeCompany();
        $login = $this->loginCompany($m->user);

        $this->assertNotEmpty($login['token']);
        $this->assertSame('/dashboard', $login['body']['data']['me']['home_route']);
        $this->assertContains('company_admin', $login['body']['data']['me']['roles']);
        $this->assertContains('roles.manage', $login['body']['data']['me']['permissions']);
    }

    public function test_employee_and_technician_use_same_login_url_with_role_based_home(): void
    {
        $m = $this->makeCompany();
        $office = $this->addMember($m, ['office_employee']);
        $tech = $this->addMember($m, ['technician']);

        $this->assertSame('/dashboard', $this->loginCompany($office)['body']['data']['me']['home_route']);
        $techMe = $this->loginCompany($tech)['body']['data']['me'];
        $this->assertSame('/technician/dashboard', $techMe['home_route']);
        $this->assertNotContains('customer_payments.view', $techMe['permissions']);
        $this->assertNotContains('amc_contracts.view_financials', $techMe['permissions']);
    }

    public function test_wrong_password_and_unknown_email_return_the_same_401(): void
    {
        $m = $this->makeCompany();
        $a = $this->postJson('/api/v1/auth/login', ['email' => $m->user->email, 'password' => 'nope'])->assertStatus(401);
        $b = $this->postJson('/api/v1/auth/login', ['email' => 'ghost@example.com', 'password' => 'nope'])->assertStatus(401);
        $this->assertSame($a->json('message'), $b->json('message'));
        $a->assertJsonPath('success', false);
    }

    public function test_validation_errors_use_standard_envelope(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed.')
            ->assertJsonStructure(['errors' => ['email', 'password']]);
    }

    public function test_disabled_user_cannot_log_in(): void
    {
        $m = $this->makeCompany();
        $u = $this->addMember($m, ['office_employee']);
        $u->forceFill(['status' => 'disabled'])->save();

        $this->postJson('/api/v1/auth/login', ['email' => $u->email, 'password' => 'Password@123'])->assertStatus(401);
    }

    public function test_suspended_company_blocks_login_and_existing_tokens(): void
    {
        $m = $this->makeCompany();
        $token = $this->loginCompany($m->user)['token'];

        $m->company->forceFill(['status' => 'suspended'])->save();

        $this->asBearer($token)->getJson('/api/v1/auth/me')->assertStatus(403);
        $this->postJson('/api/v1/auth/login', ['email' => $m->user->email, 'password' => 'Password@123'])->assertStatus(403);
    }

    public function test_user_in_two_companies_must_choose_and_gets_tenant_of_choice(): void
    {
        $a = $this->makeCompany('Alpha');
        $b = $this->makeCompany('Beta');
        app(\App\Services\Tenancy\CompanyProvisioner::class)->addMember($b->company, $a->user, ['office_employee']);

        $res = $this->postJson('/api/v1/auth/login', ['email' => $a->user->email, 'password' => 'Password@123'])->assertOk();
        $res->assertJsonPath('data.requires_company_selection', true);
        $this->assertArrayNotHasKey('access_token', $res->json('data'));

        $login = $this->loginCompany($a->user, $b->company->public_id);
        $this->assertSame('Beta', $login['body']['data']['me']['company']['name']);
        $this->assertSame(['office_employee'], $login['body']['data']['me']['roles']);
    }

    public function test_cannot_pick_a_company_the_user_does_not_belong_to(): void
    {
        $a = $this->makeCompany('Alpha');
        $b = $this->makeCompany('Beta');

        $this->postJson('/api/v1/auth/login', [
            'email' => $a->user->email, 'password' => 'Password@123', 'company_public_id' => $b->company->public_id,
        ])->assertStatus(401);
    }

    public function test_account_lockout_after_repeated_failures(): void
    {
        $m = $this->makeCompany();
        for ($i = 0; $i < 10; $i++) {
            // Vary IP to bypass the per-IP route limiter and hit the per-account lockout.
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
                ->postJson('/api/v1/auth/login', ['email' => $m->user->email, 'password' => 'bad']);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->postJson('/api/v1/auth/login', ['email' => $m->user->email, 'password' => 'Password@123'])
            ->assertStatus(429);
    }

    public function test_login_is_rate_limited_per_email_and_ip(): void
    {
        $m = $this->makeCompany();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => $m->user->email, 'password' => 'bad'])->assertStatus(401);
        }
        $this->postJson('/api/v1/auth/login', ['email' => $m->user->email, 'password' => 'bad'])->assertStatus(429);
    }

    public function test_missing_or_garbage_token_is_401(): void
    {
        $this->getJson('/api/v1/auth/me')->assertStatus(401)->assertJsonPath('success', false);
        $this->asBearer('abc.def.ghi')->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_expired_access_token_is_rejected(): void
    {
        $m = $this->makeCompany();
        $token = $this->loginCompany($m->user)['token'];

        $this->travel(16)->minutes();
        $this->asBearer($token)->getJson('/api/v1/auth/me')
            ->assertStatus(401)->assertJsonPath('message', 'Access token has expired.');
    }

    public function test_user_model_never_exposes_password(): void
    {
        $this->assertArrayNotHasKey('password', User::factory()->make()->toArray());
    }
}
