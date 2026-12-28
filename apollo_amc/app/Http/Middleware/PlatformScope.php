<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Super Admin routes only (after jwt:admin): lets platform code read across
 * companies. Never attach to company routes.
 */
class PlatformScope
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->attributes->get('platform_admin'), 403);

        return $this->tenant->withoutTenancy(fn () => $next($request));
    }
}
