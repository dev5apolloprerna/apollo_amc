<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Support\Setup\HealthChecks;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/v1/health — used by the web app's login pages to tell users when the
 * API is misconfigured. Details (fix hints) only when APP_DEBUG=true.
 */
class HealthController extends Controller
{
    public function __invoke(HealthChecks $checks): JsonResponse
    {
        $results = array_merge([$checks->appKey(), $checks->jwt(), $checks->cache()], $checks->database());
        $failed = array_values(array_filter($results, fn ($r) => $r[0] === 'fail'));
        $debug = (bool) config('app.debug');

        $data = [
            'app' => config('app.name'),
            'api_version' => 'v1',
            'status' => $failed ? 'degraded' : 'ok',
            'time' => now()->toIso8601String(),
            'checks' => array_map(fn ($r) => array_filter([
                'name' => $r[1],
                'status' => $r[0],
                'detail' => $debug ? $r[2] : null,
            ], fn ($v) => $v !== null), $results),
        ];

        return $failed
            ? response()->json(['success' => false, 'message' => 'API is running but not fully configured. Run: php artisan apollo:doctor', 'data' => $data], 503)
            : ApiResponse::ok($data, 'API is running.');
    }
}
