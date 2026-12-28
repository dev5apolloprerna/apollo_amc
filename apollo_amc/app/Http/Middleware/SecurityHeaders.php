<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Correlation id for support: shown in the X-Request-Id header and attached to every log line.
        $rid = preg_match('/^[A-Za-z0-9\-]{8,64}$/', (string) $request->header('X-Request-Id')) ? (string) $request->header('X-Request-Id') : (string) \Illuminate\Support\Str::uuid();
        \Illuminate\Support\Facades\Log::withContext(['request_id' => $rid]);

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('X-Request-Id', $rid);
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if (str_contains((string) $response->headers->get('Content-Type'), 'json')) {
            $response->headers->set('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Cache-Control', 'no-store, private');
        if (app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
