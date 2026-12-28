<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Rbac\PermissionRegistry;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Company-scope permission catalogue grouped by module, for the role editor.
 * Platform permissions are never exposed to company users.
 */
class PermissionController extends Controller
{
    public function index(): JsonResponse
    {
        $groups = [];
        foreach (PermissionRegistry::all() as $p) {
            if ($p['scope'] !== PermissionRegistry::SCOPE_COMPANY) {
                continue;
            }
            $groups[$p['module']] ??= ['module' => $p['module'], 'label' => $p['label'], 'permissions' => []];
            $groups[$p['module']]['permissions'][] = ['key' => $p['key'], 'action' => $p['action']];
        }

        return ApiResponse::ok(array_values($groups));
    }
}
