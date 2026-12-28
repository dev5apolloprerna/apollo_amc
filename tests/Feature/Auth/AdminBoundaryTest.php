<?php

namespace Tests\Feature\Auth;

use App\Services\Auth\JwtService;
use Tests\TestCase;

class AdminBoundaryTest extends TestCase
{
    public function test_super_admin_logs_in_on_separate_endpoint(): void
    {
        $login = $this->loginAdmin();
        $this->asBearer($login['token'])->getJson('/api/v1/admin/auth/me')
            ->assertOk()->assertJsonPath('data.home_route', '/admin/dashboard');
    }

    public function test_company_token_is_rejected_by_admin_api(): void
    {
        $m = $this->makeCompany();
        $token = $this->loginCompany($m->user)['token'];

        $this->asBearer($token)->getJson('/api/v1/admin/auth/me')->assertStatus(401);
    }

    public function test_admin_token_is_rejected_by_company_api(): void
    {
        $token = $this->loginAdmin()['token'];

        $this->asBearer($token)->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->asBearer($token)->getJson('/api/v1/roles')->assertStatus(401);
    }

    public function test_company_user_credentials_do_not_work_on_admin_login(): void
    {
        $m = $this->makeCompany();
        $this->postJson('/api/v1/admin/auth/login', ['email' => $m->user->email, 'password' => 'Password@123'])
            ->assertStatus(401);
    }

    public function test_token_with_forged_admin_audience_but_company_secret_fails(): void
    {
        $m = $this->makeCompany();
        $this->loginCompany($m->user);
        $sid = \App\Models\RefreshToken::value('session_id');

        // Sign with the COMPANY secret but claim the ADMIN audience.
        $cfg = config('jwt');
        $cfg['audiences']['admin']['secret'] = $cfg['audiences']['company']['secret'];
        $forged = (new JwtService($cfg))->issue('admin', 1, $sid)['token'];

        $this->asBearer($forged)->getJson('/api/v1/admin/auth/me')->assertStatus(401);
    }

    public function test_company_refresh_token_cannot_refresh_admin_session(): void
    {
        $m = $this->makeCompany();
        $refresh = $this->loginCompany($m->user)['refresh'];

        $this->withHeader('X-Client-Type', 'mobile')
            ->postJson('/api/v1/admin/auth/refresh', ['refresh_token' => $refresh])->assertStatus(401);
    }
}
