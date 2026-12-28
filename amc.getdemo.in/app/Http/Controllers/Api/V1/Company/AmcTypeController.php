<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AmcContract;
use App\Models\AmcType;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** AMC types (Comprehensive, Non-comprehensive, …) — /api/v1/amc-types */
class AmcTypeController extends Controller
{
    public const CATEGORIES = ['comprehensive', 'non_comprehensive', 'preventive', 'on_call', 'custom'];

    public function index(): JsonResponse
    {
        return ApiResponse::ok(AmcType::orderByDesc('is_active')->orderBy('name')->get()
            ->map(fn ($t) => $t->only(['id', 'name', 'code', 'category', 'parts_included', 'description', 'is_active'])));
    }

    public function store(Request $request): JsonResponse
    {
        $t = AmcType::create($this->validated($request));

        return ApiResponse::created($t->only(['id', 'name', 'code']), 'AMC type created.');
    }

    public function update(Request $request, AmcType $amcType): JsonResponse
    {
        $amcType->fill($this->validated($request, $amcType))->save();

        return ApiResponse::ok(null, 'AMC type saved.');
    }

    public function destroy(AmcType $amcType): JsonResponse
    {
        if (AmcContract::where('amc_type_id', $amcType->id)->exists()) {
            throw ApiException::conflict('Contracts use this AMC type. Mark it inactive instead.');
        }
        $amcType->delete();

        return ApiResponse::ok(null, 'AMC type deleted.');
    }

    private function validated(Request $request, ?AmcType $t = null): array
    {
        $cid = app(TenantContext::class)->companyId();
        $d = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-_]+$/', Rule::unique('amc_types', 'code')->where('company_id', $cid)->ignore($t?->id)],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'parts_included' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $d['code'] = strtoupper($d['code']);
        $d['parts_included'] = (bool) ($d['parts_included'] ?? false);
        $d['is_active'] = (bool) ($d['is_active'] ?? true);

        return $d;
    }
}
