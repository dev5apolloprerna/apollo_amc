<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\EquipmentCategory;
use App\Models\EquipmentCustomField;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Equipment types and their custom fields — /api/v1/equipment-categories */
class EquipmentCategoryController extends Controller
{
    public const FIELD_TYPES = ['text', 'number', 'date', 'select', 'boolean', 'textarea'];

    public function index(): JsonResponse
    {
        $rows = EquipmentCategory::with(['equipmentCustomFields' => fn ($q) => $q->orderBy('sort_order')])->withCount('equipment')->orderBy('name')->get();

        return ApiResponse::ok($rows->map(fn ($c) => $this->row($c)));
    }

    public function store(Request $request): JsonResponse
    {
        $d = $this->validated($request);
        $cat = DB::transaction(function () use ($d) {
            $cat = EquipmentCategory::create(['name' => $d['name'], 'code' => $d['code'] ?? null, 'description' => $d['description'] ?? null, 'status' => $d['status'] ?? 'active']);
            $this->syncFields($cat, $d['fields'] ?? []);

            return $cat;
        });

        return ApiResponse::created($this->row($cat->load('equipmentCustomFields')->loadCount('equipment')), 'Equipment type created.');
    }

    public function update(Request $request, EquipmentCategory $category): JsonResponse
    {
        $d = $this->validated($request, $category);
        DB::transaction(function () use ($category, $d) {
            $category->fill(collect($d)->only(['name', 'code', 'description', 'status'])->all())->save();
            if (array_key_exists('fields', $d)) {
                $this->syncFields($category, $d['fields'] ?? []);
            }
        });

        return ApiResponse::ok($this->row($category->fresh(['equipmentCustomFields'])->loadCount('equipment')), 'Equipment type saved.');
    }

    public function destroy(EquipmentCategory $category): JsonResponse
    {
        if ($category->equipment()->exists()) {
            throw ApiException::conflict('This type is used by equipment. Mark it inactive instead.');
        }
        $category->delete();

        return ApiResponse::ok(null, 'Equipment type deleted.');
    }

    private function syncFields(EquipmentCategory $cat, array $fields): void
    {
        $keep = [];
        foreach (array_values($fields) as $i => $f) {
            $key = $f['field_key'] ?? Str::slug($f['label'], '_');
            $field = EquipmentCustomField::firstOrNew(['category_id' => $cat->id, 'field_key' => $key]);
            $field->fill([
                'label' => $f['label'],
                'field_type' => $f['field_type'],
                'options' => $f['field_type'] === 'select' ? array_values(array_filter(array_map('trim', (array) ($f['options'] ?? [])))) : null,
                'unit' => $f['unit'] ?? null,
                'is_required' => (bool) ($f['is_required'] ?? false),
                'sort_order' => $i,
            ])->save();
            $keep[] = $field->id;
        }
        // Removing a field keeps existing values in history tables; only the definition is removed.
        EquipmentCustomField::where('category_id', $cat->id)->whereNotIn('id', $keep)->delete();
    }

    private function validated(Request $request, ?EquipmentCategory $cat = null): array
    {
        $cid = app(\App\Support\Tenancy\TenantContext::class)->companyId();

        return $request->validate([
            'name' => [$cat ? 'sometimes' : 'required', 'string', 'max:100', Rule::unique('equipment_categories', 'name')->where('company_id', $cid)->ignore($cat?->id)],
            'code' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'fields' => ['sometimes', 'array', 'max:40'],
            'fields.*.label' => ['required', 'string', 'max:100'],
            'fields.*.field_key' => ['nullable', 'string', 'max:60', 'regex:/^[a-z][a-z0-9_]*$/'],
            'fields.*.field_type' => ['required', Rule::in(self::FIELD_TYPES)],
            'fields.*.options' => ['nullable', 'array', 'max:50'],
            'fields.*.options.*' => ['string', 'max:100'],
            'fields.*.unit' => ['nullable', 'string', 'max:20'],
            'fields.*.is_required' => ['nullable', 'boolean'],
        ]);
    }

    private function row(EquipmentCategory $c): array
    {
        return [
            'id' => $c->id,
            'name' => $c->name,
            'code' => $c->code,
            'description' => $c->description,
            'status' => $c->status,
            'equipment_count' => $c->equipment_count ?? 0,
            'fields' => $c->equipmentCustomFields->map(fn ($f) => $f->only(['id', 'label', 'field_key', 'field_type', 'options', 'unit', 'is_required']))->values(),
        ];
    }
}
