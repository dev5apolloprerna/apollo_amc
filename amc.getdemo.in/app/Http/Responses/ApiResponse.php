<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Single place that shapes every API response:
 *   success: { success: true,  message, data, meta }
 *   error:   { success: false, message, errors? }
 */
final class ApiResponse
{
    public static function ok(mixed $data = null, string $message = 'OK', array $meta = [], int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data ?? (object) [],
            'meta' => (object) $meta,
        ], $status);
    }

    public static function created(mixed $data = null, string $message = 'Record created successfully.'): JsonResponse
    {
        return self::ok($data, $message, [], 201);
    }

    /**
     * @param  callable|null  $transform  maps each item (e.g. fn($m) => new RoleResource($m))
     */
    public static function paginated(LengthAwarePaginator $page, ?callable $transform = null, string $message = 'OK', array $extraMeta = []): JsonResponse
    {
        $items = $transform ? array_map($transform, $page->items()) : $page->items();

        return self::ok($items, $message, [
            'pagination' => [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ] + $extraMeta);
    }

    public static function error(string $message, int $status, array $errors = []): JsonResponse
    {
        $body = ['success' => false, 'message' => $message];
        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status);
    }
}
