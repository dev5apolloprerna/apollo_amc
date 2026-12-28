<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateVersion;
use App\Models\EquipmentCategory;
use App\Models\ServiceType;
use App\Services\Service\ChecklistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Service checklists (versioned) and service types — /api/v1/checklists, /api/v1/service-types */
class ChecklistController extends Controller
{
    public function __construct(private readonly ChecklistService $checklists) {}

    public function index(): JsonResponse
    {
        $defaults = EquipmentCategory::whereNotNull('default_checklist_template_id')->pluck('default_checklist_template_id')->all();
        $rows = ChecklistTemplate::with(['equipmentCategory:id,name', 'serviceType:id,name', 'currentVersion:id,version,published_at'])
            ->orderByDesc('is_active')->orderBy('name')->get();
        $counts = ChecklistQuestion::whereIn('version_id', $rows->pluck('current_version_id')->filter())->selectRaw('version_id, count(*) as n')->groupBy('version_id')->pluck('n', 'version_id');

        return ApiResponse::ok($rows->map(fn ($t) => [
            'id' => $t->id, 'name' => $t->name, 'is_active' => $t->is_active, 'is_default' => in_array($t->id, array_map('intval', $defaults), true),
            'equipment_category' => $t->equipmentCategory?->only(['id', 'name']), 'service_type' => $t->serviceType?->only(['id', 'name']),
            'version' => $t->currentVersion?->version, 'published_at' => $t->currentVersion?->published_at?->toIso8601String(),
            'questions_count' => (int) ($counts[$t->current_version_id] ?? 0),
        ]));
    }

    public function show(int $id): JsonResponse
    {
        $t = ChecklistTemplate::with(['equipmentCategory:id,name,default_checklist_template_id', 'serviceType:id,name'])->findOrFail($id);
        $questions = $t->current_version_id ? ChecklistQuestion::where('version_id', $t->current_version_id)->orderBy('sort_order')->get() : collect();
        $versions = ChecklistTemplateVersion::where('checklist_template_id', $t->id)->with('publishedBy:id,name')->orderByDesc('version')->get();

        return ApiResponse::ok([
            'id' => $t->id, 'name' => $t->name, 'is_active' => $t->is_active, 'equipment_category_id' => $t->equipment_category_id, 'service_type_id' => $t->service_type_id,
            'is_default' => (int) $t->equipmentCategory?->default_checklist_template_id === $t->id,
            'questions' => $questions->map(fn ($q) => $q->only(['id', 'question', 'type', 'options', 'is_required', 'allow_na', 'unit']) + [
                'min_value' => $q->min_value !== null ? (float) $q->min_value : null, 'max_value' => $q->max_value !== null ? (float) $q->max_value : null])->values(),
            'versions' => $versions->map(fn ($v) => ['version' => $v->version, 'published_at' => $v->published_at?->toIso8601String(), 'by' => $v->publishedBy?->name, 'notes' => $v->notes])->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $t = $this->checklists->create($this->validated($request, true));

        return ApiResponse::created(['id' => $t->id], 'Checklist created.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $t = ChecklistTemplate::findOrFail($id);
        $before = $t->current_version_id;
        $t = $this->checklists->update($t, $this->validated($request, false));

        return ApiResponse::ok(['id' => $t->id], $t->current_version_id !== $before ? 'Checklist saved as a new version. Earlier reports keep their old questions.' : 'Checklist saved.');
    }

    public function destroy(int $id): JsonResponse
    {
        $this->checklists->delete(ChecklistTemplate::findOrFail($id));

        return ApiResponse::ok(null, 'Checklist deleted.');
    }

    // ---- service types

    public function serviceTypes(): JsonResponse
    {
        return ApiResponse::ok(ServiceType::orderByDesc('is_active')->orderBy('name')->get(['id', 'name', 'code', 'kind', 'default_duration_minutes', 'is_active']));
    }

    public function storeServiceType(Request $request): JsonResponse
    {
        $t = ServiceType::create($this->serviceTypeRules($request, null));

        return ApiResponse::created(['id' => $t->id], 'Service type created.');
    }

    public function updateServiceType(Request $request, int $id): JsonResponse
    {
        $t = ServiceType::findOrFail($id);
        $t->fill($this->serviceTypeRules($request, $t))->save();

        return ApiResponse::ok(null, 'Service type saved.');
    }

    private function serviceTypeRules(Request $request, ?ServiceType $t): array
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-_]+$/', Rule::unique('service_types', 'code')->where('company_id', app(\App\Support\Tenancy\TenantContext::class)->companyId())->ignore($t?->id)],
            'kind' => ['required', Rule::in(['preventive', 'breakdown', 'installation', 'inspection', 'other'])],
            'default_duration_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $d['code'] = strtoupper($d['code']);

        return $d;
    }

    private function validated(Request $request, bool $create): array
    {
        $req = $create ? 'required' : 'sometimes';

        return $request->validate([
            'name' => [$req, 'string', 'max:150'],
            'equipment_category_id' => ['nullable', 'integer', Rule::exists('equipment_categories', 'id')->where('company_id', app(\App\Support\Tenancy\TenantContext::class)->companyId())],
            'service_type_id' => ['nullable', 'integer', Rule::exists('service_types', 'id')->where('company_id', app(\App\Support\Tenancy\TenantContext::class)->companyId())],
            'is_active' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
            'version_notes' => ['nullable', 'string', 'max:500'],
            'questions' => [$req, 'array', 'min:1', 'max:100'],
            'questions.*.question' => ['required', 'string', 'max:500'],
            'questions.*.type' => ['required', Rule::in(ChecklistService::TYPES)],
            'questions.*.options' => ['nullable', 'array', 'max:20'],
            'questions.*.options.*' => ['string', 'max:100'],
            'questions.*.is_required' => ['nullable', 'boolean'],
            'questions.*.allow_na' => ['nullable', 'boolean'],
            'questions.*.unit' => ['nullable', 'string', 'max:20'],
            'questions.*.min_value' => ['nullable', 'numeric'],
            'questions.*.max_value' => ['nullable', 'numeric'],
        ]);
    }
}
