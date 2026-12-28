<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Services\Billing\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('subscribed') on routes that create or change operational
 * records. After expiry the company keeps read-only access and exports;
 * writes are refused with 403 until the subscription is renewed.
 */
class EnsureSubscriptionWritable
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly TenantContext $tenant,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe() && $this->tenant->has() && ! $this->subscriptions->isWritable($this->tenant->company())) {
            throw new ApiException(
                'Your subscription has expired, so your account is read-only. Renew your plan to continue.',
                403,
                ['subscription' => ['read_only']],
            );
        }

        return $next($request);
    }
}
