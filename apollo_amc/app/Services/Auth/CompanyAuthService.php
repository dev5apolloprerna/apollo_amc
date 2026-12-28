<?php

namespace App\Services\Auth;

use App\Domain\Rbac\PermissionRegistry;
use App\Exceptions\ApiException;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\LoginLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\SubscriptionService;
use App\Services\Rbac\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Company Admin / Employee / Technician authentication (one login URL).
 */
class CompanyAuthService
{
    /** Pre-computed bcrypt hash used to equalise timing for unknown emails. */
    private const DUMMY_HASH = '$2y$12$GBim0K9j9I5v1/Iy/GXtyeGf1h2pAQAULVPQ/KrDn1K.MUoPXdyG.';

    public function __construct(
        private readonly JwtService $jwt,
        private readonly SessionService $sessions,
        private readonly PermissionService $permissions,
        private readonly LoginThrottle $throttle,
        private readonly AuditLogger $audit,
        private readonly SubscriptionService $subscriptions,
    ) {}

    /**
     * @return array{requires_company_selection:true,companies:list<array>}
     *       | array{access:array,refresh:array,me:array}
     */
    public function login(string $email, string $password, ?string $companyPublicId, Request $request): array
    {
        $email = Str::lower(trim($email));
        $this->throttle->ensureNotLocked(JwtService::AUD_COMPANY, $email);

        $user = User::where('email', $email)->first();
        $passwordOk = Hash::check($password, $user?->password ?? self::DUMMY_HASH);

        if (! $user || ! $passwordOk) {
            $this->fail($email, $user?->id, null, 'invalid_credentials', $request);
        }
        if (! $user->isActive()) {
            $this->fail($email, $user->id, null, 'user_disabled', $request, 'Your account has been disabled. Contact your administrator.');
        }

        $memberships = CompanyMembership::with('company')
            ->where('user_id', $user->id)->where('status', 'active')
            ->get()
            ->filter(fn ($m) => $m->company && ! $m->company->trashed());

        if ($memberships->isEmpty()) {
            $this->fail($email, $user->id, null, 'no_membership', $request, 'Your account is not linked to any active company.');
        }

        if ($companyPublicId !== null) {
            $membership = $memberships->first(fn ($m) => $m->company->public_id === $companyPublicId);
            if (! $membership) {
                $this->fail($email, $user->id, null, 'company_not_member', $request);
            }
        } elseif ($memberships->count() > 1) {
            return [
                'requires_company_selection' => true,
                'companies' => $memberships->map(fn ($m) => [
                    'public_id' => $m->company->public_id,
                    'name' => $m->company->name,
                    'status' => $m->company->status,
                ])->values()->all(),
            ];
        } else {
            $membership = $memberships->first();
        }

        if ($membership->company->isSuspended()) {
            $this->fail($email, $user->id, $membership->company_id, 'company_suspended', $request,
                'This company account is suspended. Please contact Apollo Infotech support.', 403);
        }

        if ($membership->company->status === 'pending_verification') {
            $this->log($email, $user->id, $membership->company_id, false, 'email_not_verified', $request);
            throw new ApiException(
                'Please verify your email address to activate your account. Check your inbox or request a new link.',
                403,
                ['email_verification' => ['required']],
            );
        }

        $this->throttle->clear(JwtService::AUD_COMPANY, $email);
        $user->forceFill(['last_login_at' => now()])->save();

        $refresh = $this->sessions->start('user', $user->id, $membership->company_id, $membership->id, $request);
        $access = $this->issueAccess($user, $membership, $refresh['session_id']);

        $this->log($email, $user->id, $membership->company_id, true, null, $request);
        $this->audit->record('auth.login', $user, [
            'company_id' => $membership->company_id, 'actor_type' => 'user', 'actor_id' => $user->id,
            'context' => ['session_id' => $refresh['session_id'], 'client' => $request->header('X-Client-Type', 'web')],
        ]);

        return ['access' => $access, 'refresh' => $refresh, 'me' => $this->me($user, $membership)];
    }

    /** @return array{access:array,refresh:array,me:array} */
    public function refresh(string $plainRefresh, Request $request): array
    {
        $rotated = $this->sessions->rotate($plainRefresh, 'user', $request);
        $prev = $rotated['previous'];

        $user = User::find($prev->subject_id);
        $membership = CompanyMembership::with('company')->find($prev->membership_id);

        if (! $user || ! $user->isActive() || ! $membership || ! $membership->isActive()
            || (int) $membership->user_id !== (int) $user->id || (int) $membership->company_id !== (int) $prev->company_id
            || ! $membership->company || $membership->company->isSuspended()) {
            $this->sessions->revokeSession($rotated['session_id'], 'account_inactive');
            throw ApiException::unauthenticated('Your access has been revoked. Please sign in again.');
        }

        return [
            'access' => $this->issueAccess($user, $membership, $rotated['session_id']),
            'refresh' => $rotated,
            'me' => $this->me($user, $membership),
        ];
    }

    public function logout(string $sessionId, User $user): void
    {
        $this->sessions->revokeSession($sessionId, 'logout');
        $this->audit->record('auth.logout', $user, ['context' => ['session_id' => $sessionId]]);
    }

    public function me(User $user, CompanyMembership $membership): array
    {
        $company = $membership->company;
        $roles = $this->permissions->roleSlugs($membership);

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'mobile' => $user->mobile,
                'email_verified' => $user->hasVerifiedEmail(),
            ],
            'company' => [
                'public_id' => $company->public_id,
                'name' => $company->name,
                'status' => $company->status,
                'timezone' => $company->timezone,
                'currency' => $company->currency,
                'date_format' => $company->date_format,
                'logo_url' => \App\Http\Controllers\Api\V1\Company\CompanyController::logoUrl($company),
            ],
            'membership' => [
                'id' => $membership->id,
                'is_owner' => $membership->is_owner,
                'branch_ids' => $membership->branch_ids,
            ],
            'roles' => $roles,
            'permissions' => $this->permissions->forMembership($membership),
            'home_route' => PermissionRegistry::homeRoute($roles),
            'subscription' => $this->subscriptionSummary($company),
        ];
    }

    /** Companies created before Phase 2 (or by hand) get their trial on first sign-in. */
    private function subscriptionSummary(\App\Models\Company $company): ?array
    {
        if ($company->status === 'active' && ! $this->subscriptions->current($company)) {
            $this->subscriptions->startTrial($company);
        }

        return $this->subscriptions->summary($company);
    }

    private function issueAccess(User $user, CompanyMembership $membership, string $sessionId): array
    {
        return $this->jwt->issue(JwtService::AUD_COMPANY, $user->id, $sessionId, [
            'cid' => $membership->company_id,
            'mid' => $membership->id,
            'tv' => $user->token_version,
        ]);
    }

    private function fail(string $email, ?int $userId, ?int $companyId, string $reason, Request $request,
        string $message = 'These credentials do not match our records.', int $status = 401): never
    {
        $this->throttle->hit(JwtService::AUD_COMPANY, $email);
        $this->log($email, $userId, $companyId, false, $reason, $request);

        throw new ApiException($message, $status);
    }

    private function log(string $email, ?int $userId, ?int $companyId, bool $ok, ?string $reason, Request $request): void
    {
        LoginLog::create([
            'audience' => 'company',
            'email' => $email,
            'subject_id' => $userId,
            'company_id' => $companyId,
            'success' => $ok,
            'failure_reason' => $reason,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
        ]);
    }

    /** Resolve company for display (used by controllers for login picker validation). */
    public function companyByPublicId(string $publicId): ?Company
    {
        return Company::where('public_id', $publicId)->first();
    }
}
