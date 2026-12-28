<?php

namespace App\Http\Middleware;

use App\Domain\Rbac\PermissionRegistry;
use App\Exceptions\ApiException;
use App\Services\Rbac\PermissionService;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('perm:roles.view') — every listed key is required.
 * Must run after `jwt:*`.
 */
class RequirePermission
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly TenantContext $tenant,
    ) {}

    public function handle(Request $request, Closure $next, string ...$keys): Response
    {
        if ($request->attributes->get('platform_admin')) {
            // Platform admins hold platform permissions only; never company module permissions.
            if (array_diff($keys, PermissionRegistry::platformKeys()) !== []) {
                throw ApiException::forbidden();
            }

            return $next($request);
        }

        $membership = $this->tenant->membership();
        if (! $membership || ! $this->permissions->membershipHas($membership, ...$keys)) {
            throw ApiException::forbidden();
        }

        return $next($request);
    }
}
