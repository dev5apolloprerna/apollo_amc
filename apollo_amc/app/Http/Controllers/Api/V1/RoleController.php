<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rbac\RoleRequest;
use App\Http\Resources\RoleResource;
use App\Http\Responses\ApiResponse;
use App\Models\Role;
use App\Services\Rbac\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function __construct(private readonly RoleService $roles) {}

    public function index(Request $request): JsonResponse
    {
        $page = Role::query()
            ->withCount('memberships')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.addcslashes((string) $request->input('search'), '%_\\').'%'))
            ->orderByDesc('is_system')->orderBy('name')
            ->paginate($this->perPage());

        return ApiResponse::paginated($page, fn ($r) => new RoleResource($r));
    }

    public function show(Role $role): JsonResponse
    {
        return ApiResponse::ok(new RoleResource($role->load('permissions')->loadCount('memberships')));
    }

    public function store(RoleRequest $request): JsonResponse
    {
        return ApiResponse::created(new RoleResource($this->roles->create($request->validated())), 'Role created successfully.');
    }

    public function update(RoleRequest $request, Role $role): JsonResponse
    {
        return ApiResponse::ok(new RoleResource($this->roles->update($role, $request->validated())), 'Role updated successfully.');
    }

    public function destroy(Role $role): JsonResponse
    {
        $this->roles->delete($role);

        return ApiResponse::ok(null, 'Role deleted successfully.');
    }
}
