<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AmcContract;
use App\Models\CompanySetting;
use App\Services\Amc\AmcContractService;
use App\Services\Billing\InvoicePdfService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** AMC contracts — /api/v1/amc-contracts */
class AmcContractController extends Controller
{
    public const FREQUENCIES = ['weekly', 'monthly', 'bi_monthly', 'quarterly', 'half_yearly', 'yearly', 'custom'];

    public const STATUSES = ['draft', 'active', 'expiring_soon', 'expired', 'renewed', 'cancelled', 'suspended'];

    public function __construct(
        private readonly AmcContractService $contracts,
        private readonly BranchAccess $branches,
        private readonly TenantContext $tenant,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->contracts->refreshStatusesOncePerDay();
        $search = trim((string) $request->input('search'));
        $tz = $this->tenant->company()->timezone;
        $q = $this->branches->scope(AmcContract::query())
            ->with(['customer:id,name,customer_code', 'amcType:id,name', 'serviceManager:id,name'])
            ->withCount('amcContractEquipment as equipment_count')
            ->when($request->filled('status'), fn ($q2) => $request->input('status') === 'current'
                ? $q2->whereIn('status', ['active', 'expiring_soon'])
                : $q2->where('status', $request->input('status')))
            ->when($request->filled('customer_id'), fn ($q2) => $q2->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('amc_type_id'), fn ($q2) => $q2->where('amc_type_id', $request->integer('amc_type_id')))
            ->when($request->filled('branch_id'), fn ($q2) => $q2->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('payment_status'), fn ($q2) => $q2->where('payment_status', $request->input('payment_status')))
            ->when($request->filled('expiring_within'), fn ($q2) => $q2->whereIn('status', ['active', 'expiring_soon'])
                ->whereBetween('end_date', [now($tz)->toDateString(), now($tz)->addDays(max(1, min(365, $request->integer('expiring_within'))))->toDateString()]))
            ->when($request->filled('from'), fn ($q2) => $q2->where('end_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q2) => $q2->where('start_date', '<=', $request->date('to')))
            ->when($search !== '', fn ($q2) => $q2->where(fn ($w) => $w->where('contract_no', 'like', $this->like($search))
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $this->like($search))->orWhere('customer_code', 'like', $this->like($search)))));
        $this->applySort($q, ['end' => 'end_date', 'start' => 'start_date', 'value' => 'total_amount', 'number' => 'contract_no', 'id' => 'id']);

        return ApiResponse::paginated($q->paginate($this->perPage()), fn (AmcContract $c) => $this->row($c));
    }

    public function show(int $id): JsonResponse
    {
        $this->contracts->refreshStatusesOncePerDay();
        $c = $this->find($id)->load(['customer', 'amcType', 'serviceManager:id,name', 'branch:id,name', 'createdBy:id,name',
            'amcContractEquipment.equipment' => fn ($q) => $q->with(['category:id,name', 'location:id,name,city'])]);

        return ApiResponse::ok($this->row($c) + [
            'branch' => $c->branch ? ['id' => $c->branch->id, 'name' => $c->branch->name] : null,
            'customer' => $c->customer->only(['id', 'name', 'customer_code', 'mobile', 'email', 'gstin', 'city', 'state_code']),
            'amc_type' => $c->amcType?->only(['id', 'name', 'code', 'category', 'parts_included']),
            'discount' => $c->discount,
            'gst_treatment' => $c->gst_treatment,
            'tax_rate' => $c->tax_rate,
            'taxable_amount' => $c->taxable_amount,
            'tax_amount' => $c->tax_amount,
            'service_frequency' => $c->service_frequency,
            'preventive_visits' => $c->preventive_visits,
            'breakdown_visits' => $c->breakdown_visits,
            'response_time_hours' => $c->response_time_hours,
            'parts_coverage' => $c->parts_coverage,
            'coverage_terms' => $c->coverage_terms,
            'exclusions' => $c->exclusions,
            'payment_terms' => $c->payment_terms,
            'notes' => $c->notes,
            'amount_paid' => $c->amount_paid,
            'activated_at' => $c->activated_at?->toIso8601String(),
            'cancelled_at' => $c->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $c->cancellation_reason,
            'created_by' => $c->createdBy?->name,
            'equipment' => $c->amcContractEquipment->map(fn ($l) => [
                'equipment_id' => $l->equipment_id,
                'asset_code' => $l->equipment?->asset_code,
                'name' => $l->equipment?->name,
                'brand' => $l->equipment?->brand,
                'model_no' => $l->equipment?->model_no,
                'serial_no' => $l->equipment?->serial_no,
                'category' => $l->equipment?->category?->name,
                'location' => $l->equipment?->location?->name,
                'coverage_notes' => $l->coverage_notes,
                'overlap_approved' => (bool) $l->overlap_approved,
            ])->values(),
        ]);
    }

    public function pricing(Request $request): JsonResponse
    {
        $d = $request->validate([
            'contract_value' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'gst_treatment' => ['required', Rule::in(['exclusive', 'inclusive', 'exempt'])],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:28'],
        ]);

        return ApiResponse::ok($this->contracts->pricing((string) $d['contract_value'], (string) ($d['discount'] ?? 0), $d['gst_treatment'], (string) $d['tax_rate']));
    }

    public function overlaps(Request $request): JsonResponse
    {
        $d = $request->validate(['equipment_ids' => ['required', 'array'], 'equipment_ids.*' => ['integer'], 'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date'], 'ignore_id' => ['nullable', 'integer']]);

        return ApiResponse::ok(array_values($this->contracts->overlaps($d['equipment_ids'], $d['start_date'], $d['end_date'], $d['ignore_id'] ?? null)));
    }

    public function store(Request $request): JsonResponse
    {
        $c = $this->contracts->create($this->validated($request, true));

        return ApiResponse::created(['id' => $c->id, 'contract_no' => $c->contract_no], 'Contract saved as draft.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $c = $this->contracts->update($this->find($id), $this->validated($request, false));

        return ApiResponse::ok(['id' => $c->id], 'Contract saved.');
    }

    public function activate(int $id): JsonResponse
    {
        $c = $this->contracts->activate($this->find($id));

        return ApiResponse::ok(['status' => $c->status], 'Contract activated.');
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $this->contracts->cancel($this->find($id), $d['reason']);

        return ApiResponse::ok(null, 'Contract cancelled.');
    }

    public function suspend(int $id): JsonResponse
    {
        $this->contracts->suspend($this->find($id), true);

        return ApiResponse::ok(null, 'Contract suspended.');
    }

    public function resume(int $id): JsonResponse
    {
        $this->contracts->suspend($this->find($id), false);

        return ApiResponse::ok(null, 'Contract resumed.');
    }

    public function destroy(int $id): JsonResponse
    {
        $this->contracts->delete($this->find($id));

        return ApiResponse::ok(null, 'Draft contract deleted.');
    }

    public function pdf(int $id): Response
    {
        $c = $this->find($id)->load(['customer.customerLocations', 'amcType', 'amcContractEquipment.equipment' => fn ($q) => $q->with(['category:id,name', 'location:id,name,city'])]);
        $company = $this->tenant->company();
        $logo = null;
        if ($company->logo_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($company->logo_path)) {
            $logo = 'data:image/'.pathinfo($company->logo_path, PATHINFO_EXTENSION).';base64,'.base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($company->logo_path));
        }

        return Pdf::loadView('pdf.amc-contract', [
            'c' => $c, 'company' => $company, 'logo' => $logo,
            'settings' => CompanySetting::pluck('value', 'key'),
            'amountInWords' => InvoicePdfService::inWords((float) $c->total_amount),
        ])->setPaper('a4')->download(str_replace('/', '-', $c->contract_no).'.pdf');
    }

    private function find(int $id): AmcContract
    {
        return $this->branches->scope(AmcContract::query())->findOrFail($id);
    }

    private function validated(Request $request, bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'customer_id' => [$req, 'integer'],
            'amc_type_id' => [$req, 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'start_date' => [$req, 'date'],
            'end_date' => [$req, 'date', 'after_or_equal:start_date'],
            'contract_value' => [$req, 'numeric', 'min:0', 'max:999999999'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'gst_treatment' => [$req, Rule::in(['exclusive', 'inclusive', 'exempt'])],
            'tax_rate' => [$req, 'numeric', 'min:0', 'max:28'],
            'service_frequency' => [$req, Rule::in(self::FREQUENCIES)],
            'preventive_visits' => [$req, 'integer', 'min:0', 'max:366'],
            'breakdown_visits' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'response_time_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'parts_coverage' => [$req, Rule::in(['included', 'excluded', 'partial'])],
            'coverage_terms' => ['nullable', 'string', 'max:10000'],
            'exclusions' => ['nullable', 'string', 'max:10000'],
            'payment_terms' => ['nullable', 'string', 'max:2000'],
            'service_manager_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'equipment' => [$req, 'array', 'min:1', 'max:500'],
            'equipment.*.equipment_id' => ['required', 'integer', 'distinct'],
            'equipment.*.coverage_notes' => ['nullable', 'string', 'max:500'],
            'allow_overlap' => ['nullable', 'boolean'],
        ], ['end_date.after_or_equal' => 'The end date must be on or after the start date.']);
    }

    private function row(AmcContract $c): array
    {
        return [
            'id' => $c->id,
            'contract_no' => $c->contract_no,
            'status' => $c->status,
            'payment_status' => $c->payment_status,
            'customer' => $c->customer ? ['id' => $c->customer->id, 'name' => $c->customer->name, 'customer_code' => $c->customer->customer_code] : null,
            'customer_id' => $c->customer_id,
            'amc_type' => $c->amcType ? ['id' => $c->amcType->id, 'name' => $c->amcType->name] : null,
            'amc_type_id' => $c->amc_type_id,
            'service_manager' => $c->serviceManager ? ['id' => $c->serviceManager->id, 'name' => $c->serviceManager->name] : null,
            'service_manager_id' => $c->service_manager_id,
            'start_date' => $c->start_date?->toDateString(),
            'end_date' => $c->end_date?->toDateString(),
            'duration_months' => $c->duration_months,
            'contract_value' => $c->contract_value,
            'total_amount' => $c->total_amount,
            'equipment_count' => $c->equipment_count ?? null,
            'branch_id' => $c->branch_id,
            'created_at' => $c->created_at?->toIso8601String(),
        ];
    }
}
