<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class RefreshAndLogoutTest extends TestCase
{
    public function test_refresh_rotates_and_old_token_reuse_revokes_session(): void
    {
        $m = $this->makeCompany();
        $login = $this->loginCompany($m->user);

        $r1 = $this->withHeader('X-Client-Type', 'mobile')
            ->postJson('/api/v1/auth/refresh', ['refresh_token' => $login['refresh']])->assertOk();
        $new = $r1->json('data.refresh_token');
        $this->assertNotSame($login['refresh'], $new);

        // Replay of the consumed token ⇒ whole session revoked.
        $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $login['refresh']])->assertStatus(401);
        $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $new])->assertStatus(401);
        $this->flushHeaders();
        $this->asBearer($r1->json('data.access_token'))->getJson('/api/v1/auth/me')->assertStatus(401);

        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.refresh_token_reuse']);
    }

    public function test_logout_revokes_access_and_refresh_immediately(): void
    {
        $m = $this->makeCompany();
        $login = $this->loginCompany($m->user);

        $this->asBearer($login['token'])->postJson('/api/v1/auth/logout')->assertOk();
        $this->asBearer($login['token'])->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->flushHeaders();
        $this->withHeader('X-Client-Type', 'mobile')
            ->postJson('/api/v1/auth/refresh', ['refresh_token' => $login['refresh']])->assertStatus(401);
    }

    public function test_web_refresh_uses_httponly_cookie_and_requires_csrf_header(): void
    {
        $m = $this->makeCompany();
        $res = $this->postJson('/api/v1/auth/login', ['email' => $m->user->email, 'password' => 'Password@123'])->assertOk();

        $this->assertArrayNotHasKey('refresh_token', $res->json('data'));
        $rt = $res->getCookie('amc_rt', false);
        $csrf = $res->getCookie('amc_csrf', false);
        $this->assertTrue($rt->isHttpOnly());
        $this->assertSame('strict', strtolower($rt->getSameSite()));
        $this->assertSame('/api/v1/auth', $rt->getPath());
        $this->assertFalse($csrf->isHttpOnly());

        // postJson() only sends cookies when withCredentials() is on (like a browser fetch with credentials).
        $this->withCredentials()->withUnencryptedCookie('amc_rt', $rt->getValue())->withUnencryptedCookie('amc_csrf', $csrf->getValue())
            ->postJson('/api/v1/auth/refresh')->assertStatus(403);

        $this->withCredentials()->withUnencryptedCookie('amc_rt', $rt->getValue())->withUnencryptedCookie('amc_csrf', $csrf->getValue())
            ->withHeader('X-CSRF-Token', $csrf->getValue())
            ->postJson('/api/v1/auth/refresh')->assertOk()->assertCookie('amc_rt', null, false);
    }

    public function test_password_reset_revokes_all_sessions(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $m = $this->makeCompany();
        $login = $this->loginCompany($m->user);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $m->user->email])->assertOk();
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ghost@example.com'])->assertOk(); // no enumeration

        $token = \Illuminate\Support\Str::random(64);
        \Illuminate\Support\Facades\DB::table('password_reset_tokens')->where('email', $m->user->email)
            ->update(['token_hash' => hash('sha256', $token)]);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $m->user->email, 'token' => $token,
            'password' => 'NewPassword@456', 'password_confirmation' => 'NewPassword@456',
        ])->assertOk();

        $this->asBearer($login['token'])->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->flushHeaders();
        $this->loginCompany($m->user->fresh(), null, 'NewPassword@456');

        // Token is single-use.
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $m->user->email, 'token' => $token,
            'password' => 'Another@789x', 'password_confirmation' => 'Another@789x',
        ])->assertStatus(422);
    }

    public function test_user_can_list_and_revoke_own_sessions_only(): void
    {
        $a = $this->makeCompany('Alpha');
        $b = $this->makeCompany('Beta');
        $la1 = $this->loginCompany($a->user);
        $la2 = $this->loginCompany($a->user);
        $lb = $this->loginCompany($b->user);

        $list = $this->asBearer($la1['token'])->getJson('/api/v1/auth/sessions')->assertOk()->json('data');
        $this->assertCount(2, $list);

        $sidB = \App\Models\RefreshToken::where('subject_id', $b->user->id)->value('session_id');
        $this->asBearer($la1['token'])->deleteJson("/api/v1/auth/sessions/{$sidB}")->assertStatus(404);

        $other = collect($list)->firstWhere('current', false)['session_id'];
        $this->asBearer($la1['token'])->deleteJson("/api/v1/auth/sessions/{$other}")->assertOk();
        $this->asBearer($la2['token'])->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->asBearer($lb['token'])->getJson('/api/v1/auth/me')->assertOk();
    }
}
