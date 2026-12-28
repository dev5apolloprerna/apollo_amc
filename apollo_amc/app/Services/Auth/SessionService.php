<?php

namespace App\Services\Auth;

use App\Exceptions\ApiException;
use App\Models\RefreshToken;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Refresh-token sessions with rotation and reuse detection.
 *
 *  - A "session" (session_id) is one login on one device; it survives rotations.
 *  - Each refresh consumes the presented token (used_at) and issues a new one.
 *  - Presenting an already-used token means it was stolen or replayed: the whole
 *    session is revoked immediately.
 *  - Access tokens carry `sid`; AuthenticateJwt rejects them once the session is revoked.
 */
class SessionService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @return array{token:string,session_id:string,expires_at:\Carbon\CarbonInterface} */
    public function start(string $subjectType, int $subjectId, ?int $companyId, ?int $membershipId, Request $request): array
    {
        $sessionId = (string) Str::ulid();

        return $this->mint($sessionId, $subjectType, $subjectId, $companyId, $membershipId, $request);
    }

    /**
     * Rotate a refresh token. Returns the new token and the consumed row (for subject lookup).
     *
     * @return array{token:string,session_id:string,expires_at:\Carbon\CarbonInterface,previous:RefreshToken}
     */
    public function rotate(string $plain, string $subjectType, Request $request): array
    {
        $hash = hash('sha256', $plain);

        $outcome = DB::transaction(function () use ($hash, $subjectType, $request) {
            /** @var RefreshToken|null $row */
            $row = RefreshToken::where('token_hash', $hash)->lockForUpdate()->first();

            if (! $row || $row->subject_type !== $subjectType) {
                return ['error' => 'invalid'];
            }
            if ($row->revoked_at) {
                return ['error' => 'invalid'];
            }
            if ($row->used_at) {
                return ['error' => 'reuse', 'row' => $row];
            }
            if ($row->expires_at->isPast()) {
                return ['error' => 'expired'];
            }

            $row->forceFill(['used_at' => now(), 'last_used_at' => now()])->save();
            $new = $this->mint($row->session_id, $row->subject_type, $row->subject_id, $row->company_id, $row->membership_id, $request);

            return $new + ['previous' => $row];
        });

        if (($outcome['error'] ?? null) === 'reuse') {
            $row = $outcome['row'];
            $this->revokeSession($row->session_id, 'reuse_detected');
            $this->audit->record('auth.refresh_token_reuse', null, [
                'company_id' => $row->company_id,
                'actor_type' => $row->subject_type,
                'actor_id' => $row->subject_id,
                'context' => ['session_id' => $row->session_id],
            ]);
            throw ApiException::unauthenticated('Session has been revoked. Please sign in again.');
        }
        if (isset($outcome['error'])) {
            throw ApiException::unauthenticated($outcome['error'] === 'expired'
                ? 'Session has expired. Please sign in again.'
                : 'Invalid refresh token.');
        }

        return $outcome;
    }

    public function isActive(string $sessionId): bool
    {
        return Cache::remember(
            $this->cacheKey($sessionId),
            (int) config('jwt.session_cache_seconds', 60),
            fn () => RefreshToken::where('session_id', $sessionId)->live()->exists()
        );
    }

    public function revokeSession(string $sessionId, string $reason = 'logout'): void
    {
        RefreshToken::where('session_id', $sessionId)->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'revoked_reason' => $reason]);
        Cache::forget($this->cacheKey($sessionId));
    }

    /** Revoke every session of a subject (password reset, account disabled). */
    public function revokeAllFor(string $subjectType, int $subjectId, string $reason, ?string $exceptSessionId = null): void
    {
        $sessionIds = RefreshToken::where('subject_type', $subjectType)->where('subject_id', $subjectId)
            ->whereNull('revoked_at')
            ->when($exceptSessionId, fn ($q) => $q->where('session_id', '!=', $exceptSessionId))
            ->distinct()->pluck('session_id');

        foreach ($sessionIds as $sid) {
            $this->revokeSession($sid, $reason);
        }
    }

    /** Active sessions (one row per session = its current live token). */
    public function listFor(string $subjectType, int $subjectId): Collection
    {
        return RefreshToken::where('subject_type', $subjectType)->where('subject_id', $subjectId)
            ->live()->orderByDesc('last_used_at')->orderByDesc('created_at')
            ->get(['session_id', 'company_id', 'ip', 'user_agent', 'device_name', 'client_type', 'created_at', 'last_used_at', 'expires_at']);
    }

    public function ownsSession(string $subjectType, int $subjectId, string $sessionId): bool
    {
        return RefreshToken::where('session_id', $sessionId)
            ->where('subject_type', $subjectType)->where('subject_id', $subjectId)->exists();
    }

    private function mint(string $sessionId, string $subjectType, int $subjectId, ?int $companyId, ?int $membershipId, Request $request): array
    {
        $plain = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $expiresAt = now()->addDays((int) config('jwt.refresh_ttl_days', 30));
        $isMobile = $request->header('X-Client-Type') === 'mobile';

        RefreshToken::create([
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'company_id' => $companyId,
            'membership_id' => $membershipId,
            'session_id' => $sessionId,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => $expiresAt,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            'device_name' => Str::limit((string) $request->input('device_name', ''), 120, '') ?: null,
            'client_type' => $isMobile ? 'mobile' : 'web',
            'last_used_at' => now(),
        ]);
        Cache::forget($this->cacheKey($sessionId));

        return ['token' => $plain, 'session_id' => $sessionId, 'expires_at' => $expiresAt];
    }

    private function cacheKey(string $sessionId): string
    {
        return "auth:session:{$sessionId}";
    }
}
