<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\CompanyMembership;
use App\Models\PlatformAdmin;
use App\Models\User;
use App\Services\Auth\JwtService;
use App\Services\Auth\SessionService;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('jwt:company') or ->middleware('jwt:admin').
 *
 * Company requests: verifies the token for the company audience, the session is
 * still live, the user is active and on the same token_version, and the membership
 * named in the token is active, belongs to that user AND that company, and the
 * company is not suspended. Only then is the TenantContext populated.
 *
 * Implements AuthenticatesRequests so Laravel's middleware priority runs it BEFORE
 * SubstituteBindings — route-model binding must see the tenant scope.
 */
class AuthenticateJwt implements AuthenticatesRequests
{
    public function __construct(
        private readonly JwtService $jwt,
        private readonly SessionService $sessions,
        private readonly TenantContext $tenant,
    ) {}

    public function handle(Request $request, Closure $next, string $audience = JwtService::AUD_COMPANY): Response
    {
        $token = $request->bearerToken();
        if (! $token) {
            throw ApiException::unauthenticated();
        }

        $claims = $this->jwt->verify($token, $audience);

        if (! $this->sessions->isActive((string) $claims['sid'])) {
            throw ApiException::unauthenticated('Session has been revoked. Please sign in again.');
        }

        $request->attributes->set('jwt_claims', $claims);
        $request->attributes->set('session_id', (string) $claims['sid']);

        $audience === JwtService::AUD_ADMIN
            ? $this->authenticateAdmin($request, $claims)
            : $this->authenticateCompanyUser($request, $claims);

        try {
            return $next($request);
        } finally {
            $this->tenant->clear();
        }
    }

    private function authenticateAdmin(Request $request, array $claims): void
    {
        $admin = PlatformAdmin::find((int) $claims['sub']);
        if (! $admin || ! $admin->isActive()) {
            throw ApiException::unauthenticated();
        }
        $this->tenant->clear();
        $request->attributes->set('platform_admin', $admin);
        $request->setUserResolver(fn () => $admin);
    }

    private function authenticateCompanyUser(Request $request, array $claims): void
    {
        $user = User::find((int) $claims['sub']);
        if (! $user || ! $user->isActive() || (int) ($claims['tv'] ?? 0) !== $user->token_version) {
            throw ApiException::unauthenticated();
        }

        $membership = CompanyMembership::with('company')->find((int) ($claims['mid'] ?? 0));
        if (! $membership
            || (int) $membership->user_id !== (int) $user->id
            || (int) $membership->company_id !== (int) ($claims['cid'] ?? 0)
            || ! $membership->isActive()
            || ! $membership->company
            || $membership->company->trashed()) {
            throw ApiException::unauthenticated();
        }
        if ($membership->company->isSuspended()) {
            throw ApiException::forbidden('This company account is suspended. Please contact Apollo Infotech support.');
        }

        $this->tenant->set($membership->company, $membership, $user);
        $request->setUserResolver(fn () => $user);
    }
}
