<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Equipment;
use App\Models\EquipmentCustomField;
use App\Models\Warranty;
use App\Services\Equipment\EquipmentService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Equipment / assets — /api/v1/equipment */
class EquipmentController extends Controller
{
    public const STATUSES = ['active', 'under_repair', 'inactive', 'scrapped'];

    public function __construct(
        private readonly EquipmentService $equipment,
        private readonly BranchAccess $branches,
        private readonly TenantContext $tenant,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));
        $today = now($this->tenant->company()->timezone)->toDateString();
        $soon = now($this->tenant->company()->timezone)->addDays(EquipmentService::WARRANTY_EXPIRING_DAYS)->toDateString();

        $q = $this->branches->scope(Equipment::query())
            ->with(['customer:id,name,customer_code', 'location:id,name,city', 'category:id,name'])
            ->when($request->filled('customer_id'), fn ($q2) => $q2->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('location_id'), fn ($q2) => $q2->where('location_id', $request->integer('location_id')))
            ->when($request->filled('category_id'), fn ($q2) => $q2->where('category_id', $request->integer('category_id')))
            ->when($request->filled('status'), fn ($q2) => $q2->where('status', $request->input('status')))
            ->when($request->filled('branch_id'), fn ($q2) => $q2->where('branch_id', $request->integer('branch_id')))
            ->when($request->input('warranty') === 'active', fn ($q2) => $q2->where('warranty_expiry', '>', $soon))
            ->when($request->input('warranty') === 'expiring', fn ($q2) => $q2->whereBetween('warranty_expiry', [$today, $soon]))
            ->when($request->input('warranty') === 'expired', fn ($q2) => $q2->where('warranty_expiry', '<', $today))
            ->when($request->input('warranty') === 'none', fn ($q2) => $q2->whereNull('warranty_expiry'))
            ->when($request->input('amc') === 'covered', fn ($q2) => $q2->whereHas('amcContracts', fn ($c) => $c->whereIn('amc_contracts.status', ['active', 'expiring_soon'])))
            ->when($request->input('amc') === 'not_covered', fn ($q2) => $q2->whereDoesntHave('amcContracts', fn ($c) => $c->whereIn('amc_contracts.status', ['active', 'expiring_soon'])))
            ->when($search !== '', fn ($q2) => $q2->where(fn ($w) => $w->where('name', 'like', $this->like($search))
                ->orWhere('asset_code', 'like', $this->like($search))->orWhere('serial_no', 'like', $this->like($search))
                ->orWhere('brand', 'like', $this->like($search))->orWhere('model_no', 'like', $this->like($search))));
        $this->applySort($q, ['name' => 'name', 'asset' => 'asset_code', 'warranty' => 'warranty_expiry', 'installed' => 'installation_date', 'id' => 'id']);

        return ApiResponse::paginated($q->paginate($this->perPage()), fn (Equipment $e) => $this->row($e));
    }

    public function show(int $id): JsonResponse
    {
        $e = $this->find($id)->load([
            'customer:id,name,customer_code,mobile', 'location', 'category:id,name', 'branch:id,name',
            'equipmentCustomFieldValues', 'equipmentQrCode', 'warranties' => fn ($q) => $q->orderByDesc('expiry_date'),
            'amcContracts' => fn ($q) => $q->orderByDesc('end_date'),
        ]);
        $fields = $e->category_id ? EquipmentCustomField::where('category_id', $e->category_id)->orderBy('sort_order')->get() : collect();
        $values = $e->equipmentCustomFieldValues->pluck('value', 'custom_field_id');
        $tz = $this->tenant->company()->timezone;

        return ApiResponse::ok($this->row($e) + [
            'location' => $e->location ? $e->location->only(['id', 'name', 'address_line1', 'city', 'state', 'pincode', 'contact_person', 'contact_phone']) : null,
            'branch' => $e->branch ? ['id' => $e->branch->id, 'name' => $e->branch->name] : null,
            'purchase_date' => $e->purchase_date?->toDateString(),
            'warranty_start' => $e->warranty_start?->toDateString(),
            'notes' => $e->notes,
            'quantity' => $e->quantity,
            'qr_public_id' => $e->equipmentQrCode?->public_id,
            'custom_fields' => $fields->map(fn ($f) => [
                'field_key' => $f->field_key, 'label' => $f->label, 'field_type' => $f->field_type, 'unit' => $f->unit,
                'options' => $f->options, 'is_required' => $f->is_required, 'value' => $values[$f->id] ?? null,
            ])->values(),
            'warranties' => $e->warranties->map(fn (Warranty $w) => $w->only(['id', 'provider', 'terms']) + [
                'start_date' => $w->start_date?->toDateString(), 'expiry_date' => $w->expiry_date?->toDateString(),
                'status' => EquipmentService::warrantyStatus($w->start_date?->toDateString(), $w->expiry_date?->toDateString(), $tz),
            ])->values(),
            'contracts' => $e->amcContracts->map(fn ($c) => [
                'id' => $c->id, 'contract_no' => $c->contract_no, 'status' => $c->status, 'start_date' => $c->start_date?->toDateString(),
                'end_date' => $c->end_date?->toDateString(), 'coverage_notes' => $c->pivot->coverage_notes,
            ])->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $e = $this->equipment->create($this->validated($request, true));

        return ApiResponse::created(['id' => $e->id, 'asset_code' => $e->asset_code], 'Equipment registered.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $e = $this->equipment->update($this->find($id), $this->validated($request, false));

        return ApiResponse::ok(['id' => $e->id], 'Equipment saved.');
    }

    public function destroy(int $id): JsonResponse
    {
        $this->equipment->delete($this->find($id));

        return ApiResponse::ok(null, 'Equipment deleted.');
    }

    // ---------------------------------------------------------- warranties

    public function warranties(Request $request): JsonResponse
    {
        $tz = $this->tenant->company()->timezone;
        $today = now($tz)->toDateString();
        $days = max(1, min(365, $request->integer('days', 30)));
        $q = Warranty::with(['equipment' => fn ($e) => $e->with('customer:id,name,customer_code')])
            ->whereHas('equipment', fn ($e) => $this->branches->scope($e))
            ->when($request->input('status') === 'expiring', fn ($q2) => $q2->whereBetween('expiry_date', [$today, now($tz)->addDays($days)->toDateString()]))
            ->when($request->input('status') === 'expired', fn ($q2) => $q2->where('expiry_date', '<', $today))
            ->when($request->input('status') === 'active', fn ($q2) => $q2->where('expiry_date', '>=', $today))
            ->orderBy('expiry_date');

        return ApiResponse::paginated($q->paginate($this->perPage()), fn (Warranty $w) => [
            'id' => $w->id, 'provider' => $w->provider,
            'start_date' => $w->start_date?->toDateString(), 'expiry_date' => $w->expiry_date?->toDateString(),
            'status' => EquipmentService::warrantyStatus(null, $w->expiry_date?->toDateString(), $tz),
            'equipment' => $w->equipment ? ['id' => $w->equipment->id, 'name' => $w->equipment->name, 'asset_code' => $w->equipment->asset_code, 'serial_no' => $w->equipment->serial_no] : null,
            'customer' => $w->equipment?->customer ? ['id' => $w->equipment->customer->id, 'name' => $w->equipment->customer->name] : null,
        ]);
    }

    public function storeWarranty(Request $request, int $id): JsonResponse
    {
        $e = $this->find($id);
        $d = $this->warrantyRules($request);
        $w = Warranty::create($d + ['equipment_id' => $e->id, 'status' => EquipmentService::warrantyStatus($d['start_date'], $d['expiry_date']) ?? 'active']);
        $this->syncEquipmentWarranty($e);

        return ApiResponse::created(['id' => $w->id], 'Warranty added.');
    }

    public function updateWarranty(Request $request, int $warrantyId): JsonResponse
    {
        $w = Warranty::findOrFail($warrantyId);
        $e = $this->find($w->equipment_id);
        $d = $this->warrantyRules($request);
        $w->fill($d + ['status' => EquipmentService::warrantyStatus($d['start_date'], $d['expiry_date']) ?? 'active'])->save();
        $this->syncEquipmentWarranty($e);

        return ApiResponse::ok(null, 'Warranty saved.');
    }

    public function destroyWarranty(int $warrantyId): JsonResponse
    {
        $w = Warranty::findOrFail($warrantyId);
        $e = $this->find($w->equipment_id);
        $w->delete();
        $this->syncEquipmentWarranty($e);

        return ApiResponse::ok(null, 'Warranty removed.');
    }

    // ---------------------------------------------------------- helpers

    private function syncEquipmentWarranty(Equipment $e): void
    {
        $latest = Warranty::where('equipment_id', $e->id)->orderByDesc('expiry_date')->first();
        $e->forceFill(['warranty_start' => $latest?->start_date, 'warranty_expiry' => $latest?->expiry_date])->save();
    }

    private function warrantyRules(Request $request): array
    {
        return $request->validate([
            'provider' => ['nullable', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after_or_equal:start_date'],
            'terms' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    private function find(int $id): Equipment
    {
        return $this->branches->scope(Equipment::query())->findOrFail($id);
    }

    private function validated(Request $request, bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'customer_id' => [$req, 'integer'],
            'location_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'name' => [$req, 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model_no' => ['nullable', 'string', 'max:100'],
            'serial_no' => ['nullable', 'string', 'max:100'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'installation_date' => ['nullable', 'date', 'before_or_equal:today'],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'warranty_start' => ['nullable', 'date'],
            'warranty_expiry' => ['nullable', 'date', 'after_or_equal:warranty_start'],
            'warranty_provider' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'notes' => ['nullable', 'string', 'max:5000'],
            'custom_fields' => ['nullable', 'array'],
        ]);
    }

    private function row(Equipment $e): array
    {
        $tz = $this->tenant->company()->timezone;

        return [
            'id' => $e->id,
            'asset_code' => $e->asset_code,
            'name' => $e->name,
            'brand' => $e->brand,
            'model_no' => $e->model_no,
            'serial_no' => $e->serial_no,
            'status' => $e->status,
            'category' => $e->category ? ['id' => $e->category->id, 'name' => $e->category->name] : null,
            'category_id' => $e->category_id,
            'customer' => $e->customer ? ['id' => $e->customer->id, 'name' => $e->customer->name, 'customer_code' => $e->customer->customer_code] : null,
            'customer_id' => $e->customer_id,
            'location_id' => $e->location_id,
            'location_name' => $e->location?->name,
            'installation_date' => $e->installation_date?->toDateString(),
            'warranty_expiry' => $e->warranty_expiry?->toDateString(),
            'warranty_status' => EquipmentService::warrantyStatus(null, $e->warranty_expiry?->toDateString(), $tz),
        ];
    }
}
