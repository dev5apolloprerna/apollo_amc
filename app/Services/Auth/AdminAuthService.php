<?php

namespace App\Services\Auth;

use App\Domain\Rbac\PermissionRegistry;
use App\Exceptions\ApiException;
use App\Models\LoginLog;
use App\Models\PlatformAdmin;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Super Admin authentication. Separate table, audience, secret and cookie from company auth.
 */
class AdminAuthService
{
    private const DUMMY_HASH = '$2y$12$GBim0K9j9I5v1/Iy/GXtyeGf1h2pAQAULVPQ/KrDn1K.MUoPXdyG.';

    public function __construct(
        private readonly JwtService $jwt,
        private readonly SessionService $sessions,
        private readonly LoginThrottle $throttle,
        private readonly AuditLogger $audit,
    ) {}

    public function login(string $email, string $password, Request $request): array
    {
        $email = Str::lower(trim($email));
        $this->throttle->ensureNotLocked(JwtService::AUD_ADMIN, $email);

        $admin = PlatformAdmin::where('email', $email)->first();
        $ok = Hash::check($password, $admin?->password ?? self::DUMMY_HASH);

        if (! $admin || ! $ok || ! $admin->isActive()) {
            $this->throttle->hit(JwtService::AUD_ADMIN, $email);
            $this->log($email, $admin?->id, false, ! $admin || ! $ok ? 'invalid_credentials' : 'disabled', $request);
            throw ApiException::unauthenticated('These credentials do not match our records.');
        }

        $this->throttle->clear(JwtService::AUD_ADMIN, $email);
        $admin->forceFill(['last_login_at' => now()])->save();

        $refresh = $this->sessions->start('admin', $admin->id, null, null, $request);
        $access = $this->jwt->issue(JwtService::AUD_ADMIN, $admin->id, $refresh['session_id']);

        $this->log($email, $admin->id, true, null, $request);
        $this->audit->record('admin.login', $admin, [
            'company_id' => null, 'actor_type' => 'admin', 'actor_id' => $admin->id,
            'context' => ['session_id' => $refresh['session_id']],
        ]);

        return ['access' => $access, 'refresh' => $refresh, 'me' => $this->me($admin)];
    }

    public function refresh(string $plain, Request $request): array
    {
        $rotated = $this->sessions->rotate($plain, 'admin', $request);
        $admin = PlatformAdmin::find($rotated['previous']->subject_id);

        if (! $admin || ! $admin->isActive()) {
            $this->sessions->revokeSession($rotated['session_id'], 'account_inactive');
            throw ApiException::unauthenticated('Your access has been revoked.');
        }

        return [
            'access' => $this->jwt->issue(JwtService::AUD_ADMIN, $admin->id, $rotated['session_id']),
            'refresh' => $rotated,
            'me' => $this->me($admin),
        ];
    }

    public function logout(string $sessionId, PlatformAdmin $admin): void
    {
        $this->sessions->revokeSession($sessionId, 'logout');
        $this->audit->record('admin.logout', $admin, [
            'company_id' => null, 'actor_type' => 'admin', 'actor_id' => $admin->id,
            'context' => ['session_id' => $sessionId],
        ]);
    }

    public function me(PlatformAdmin $admin): array
    {
        return [
            'admin' => ['id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email],
            // All platform admins currently hold every platform permission (single Super Admin role).
            'permissions' => PermissionRegistry::platformKeys(),
            'home_route' => '/admin/dashboard',
        ];
    }

    private function log(string $email, ?int $id, bool $ok, ?string $reason, Request $request): void
    {
        LoginLog::create([
            'audience' => 'admin', 'email' => $email, 'subject_id' => $id, 'success' => $ok,
            'failure_reason' => $reason, 'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
        ]);
    }
}
