<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\AuthenticateJwt;
use App\Http\Middleware\EnsureSubscriptionWritable;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\PlatformScope;
use App\Http\Middleware\RequirePermission;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->api(prepend: [ForceJsonResponse::class, SecurityHeaders::class]);
        // Cookies we set are already opaque random values; do not encrypt them so the
        // web client can read the CSRF cookie (double-submit pattern).
        $middleware->encryptCookies(except: ['amc_rt', 'amc_admin_rt', 'amc_csrf', 'amc_admin_csrf']);
        $middleware->alias([
            'jwt' => AuthenticateJwt::class,
            'perm' => RequirePermission::class,
            'subscribed' => EnsureSubscriptionWritable::class,
            'platform' => PlatformScope::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Expected client errors are not application failures; keep logs clean.
        $exceptions->dontReport([ApiException::class]);

        $exceptions->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*') || $r->expectsJson());

        $exceptions->render(function (ApiException $e) {
            return ApiResponse::error($e->getMessage(), $e->status, $e->errors);
        });
        $exceptions->render(function (ValidationException $e) {
            return ApiResponse::error('Validation failed.', 422, $e->errors());
        });
        $exceptions->render(function (AuthenticationException $e) {
            return ApiResponse::error('Unauthenticated.', 401);
        });
        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e) {
            return ApiResponse::error('You are not authorised to perform this action.', 403);
        });
        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e) {
            return ApiResponse::error('Record not found.', 404);
        });
        $exceptions->render(function (ThrottleRequestsException $e) {
            return ApiResponse::error('Too many requests. Please try again later.', 429)
                ->withHeaders($e->getHeaders());
        });
        $exceptions->render(function (HttpExceptionInterface $e, Request $r) {
            if (! $r->is('api/*')) {
                return null;
            }
            $status = $e->getStatusCode();
            $message = $status >= 500 ? 'Internal server error.' : ($e->getMessage() ?: 'Request failed.');

            return ApiResponse::error($message, $status)->withHeaders($e->getHeaders());
        });
        $exceptions->render(function (Throwable $e, Request $r) {
            if (! $r->is('api/*')) {
                return null;
            }
            // Never leak internals in production.
            $message = config('app.debug') ? $e->getMessage() : 'Internal server error.';

            return ApiResponse::error($message, 500);
        });
    })
    ->create();
