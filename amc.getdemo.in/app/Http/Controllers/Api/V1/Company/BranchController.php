<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Branch;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function __construct(private readonly TenantContext $tenant, private readonly AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $rows = Branch::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $this->like((string) $request->input('search')))->orWhere('code', 'like', $this->like((string) $request->input('search')))))
            ->orderBy('name')->get();
        $cid = $this->tenant->companyId();
        $counts = fn (string $table) => DB::table($table)->where('company_id', $cid)->whereNull('deleted_at')->whereNotNull('branch_id')->groupBy('branch_id')->pluck(DB::raw('count(*)'), 'branch_id');
        $customers = $counts('customers');
        $equipment = $counts('equipment');

        return ApiResponse::ok($rows->map(fn (Branch $b) => $this->row($b) + [
            'customers_count' => (int) ($customers[$b->id] ?? 0),
            'equipment_count' => (int) ($equipment[$b->id] ?? 0),
        ]));
    }

    public function store(Request $request, SubscriptionService $subs): JsonResponse
    {
        $subs->ensureWithinLimit($this->tenant->company(), 'branches');
        $b = Branch::create($this->validated($request));
        $this->audit->record('branch.created', $b, ['new' => $b->only(['name', 'code'])]);

        return ApiResponse::created($this->row($b), 'Branch created.');
    }

    public function update(Request $request, Branch $branch): JsonResponse
    {
        $branch->fill($this->validated($request, $branch))->save();

        return ApiResponse::ok($this->row($branch), 'Branch saved.');
    }

    public function destroy(Branch $branch): JsonResponse
    {
        $cid = $this->tenant->companyId();
        foreach (['customers', 'equipment', 'amc_contracts'] as $t) {
            if (DB::table($t)->where('company_id', $cid)->where('branch_id', $branch->id)->whereNull('deleted_at')->exists()) {
                throw ApiException::conflict('This branch has customers, equipment or contracts. Mark it inactive instead of deleting it.');
            }
        }
        $branch->delete();
        $this->audit->record('branch.deleted', $branch, ['old' => $branch->only(['name', 'code'])]);

        return ApiResponse::ok(null, 'Branch deleted.');
    }

    private function validated(Request $request, ?Branch $branch = null): array
    {
        $cid = $this->tenant->companyId();
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/',
                Rule::unique('branches', 'code')->where('company_id', $cid)->whereNull('deleted_at')->ignore($branch?->id)],
            'address' => ['nullable', 'array'],
            'address.line1' => ['nullable', 'string', 'max:255'],
            'address.city' => ['nullable', 'string', 'max:100'],
            'address.state' => ['nullable', 'string', 'max:100'],
            'address.pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:191'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $d['code'] = strtoupper($d['code']);
        $d['status'] ??= 'active';

        return $d;
    }

    private function row(Branch $b): array
    {
        return $b->only(['id', 'name', 'code', 'address', 'contact_person', 'phone', 'email', 'status']);
    }
}
