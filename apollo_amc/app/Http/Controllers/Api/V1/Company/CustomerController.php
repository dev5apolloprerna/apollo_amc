<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\CompanyMembership;
use App\Models\Customer;
use App\Models\CustomerLocation;
use App\Services\Customers\CustomerService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Customers, service locations and contacts — /api/v1/customers */
class CustomerController extends Controller
{
    private const GSTIN = '/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/';

    public function __construct(
        private readonly CustomerService $customers,
        private readonly BranchAccess $branches,
        private readonly TenantContext $tenant,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));
        $q = $this->branches->scope(Customer::query())
            ->with(['branch:id,name', 'assignedUser:id,name'])
            ->withCount(['equipment', 'amcContracts as active_contracts_count' => fn ($c) => $c->whereIn('status', ['active', 'expiring_soon'])])
            ->when($request->filled('status'), fn ($q2) => $q2->where('status', $request->input('status')), fn ($q2) => $q2->where('status', '!=', 'archived'))
            ->when($request->filled('type'), fn ($q2) => $q2->where('type', $request->input('type')))
            ->when($request->filled('branch_id'), fn ($q2) => $q2->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('city'), fn ($q2) => $q2->where('city', 'like', $this->like((string) $request->input('city'))))
            ->when($request->filled('assigned_user_id'), fn ($q2) => $q2->where('assigned_user_id', $request->integer('assigned_user_id')))
            ->when($search !== '', fn ($q2) => $q2->where(fn ($w) => $w->where('name', 'like', $this->like($search))
                ->orWhere('company_name', 'like', $this->like($search))->orWhere('customer_code', 'like', $this->like($search))
                ->orWhere('mobile', 'like', $this->like($search))->orWhere('email', 'like', $this->like($search))
                ->orWhere('gstin', 'like', $this->like($search))));
        $this->applySort($q, ['name' => 'name', 'code' => 'customer_code', 'created' => 'created_at', 'city' => 'city', 'id' => 'id']);

        return ApiResponse::paginated($q->paginate($this->perPage()), fn (Customer $c) => $this->row($c));
    }

    /** Small list for dropdowns. */
    public function options(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));
        $rows = $this->branches->scope(Customer::query())->where('status', '!=', 'archived')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $this->like($search))
                ->orWhere('customer_code', 'like', $this->like($search))->orWhere('mobile', 'like', $this->like($search))))
            ->orderBy('name')->limit(30)->get(['id', 'customer_code', 'name', 'company_name', 'mobile', 'state_code']);

        return ApiResponse::ok($rows);
    }

    public function duplicates(Request $request): JsonResponse
    {
        return ApiResponse::ok($this->customers->duplicates($request->input('mobile'), $request->input('email'), $request->input('gstin'), $request->integer('ignore_id') ?: null));
    }

    public function show(int $id): JsonResponse
    {
        $c = $this->find($id)->load(['branch:id,name', 'assignedUser:id,name', 'customerLocations' => fn ($q) => $q->withCount('equipment'), 'customerContacts']);
        $cid = $this->tenant->companyId();

        return ApiResponse::ok($this->row($c) + [
            'billing_address' => $c->billing_address ?? [],
            'notes' => $c->notes,
            'locations' => $c->customerLocations->sortByDesc('is_primary')->values()->map(fn ($l) => $this->locationRow($l)),
            'contacts' => $c->customerContacts->map(fn ($p) => $p->only(['id', 'name', 'designation', 'mobile', 'email', 'is_primary', 'whatsapp_opt_in', 'email_opt_in'])),
            'stats' => [
                'equipment' => DB::table('equipment')->where('company_id', $cid)->where('customer_id', $c->id)->whereNull('deleted_at')->count(),
                'active_contracts' => DB::table('amc_contracts')->where('company_id', $cid)->where('customer_id', $c->id)->whereNull('deleted_at')->whereIn('status', ['active', 'expiring_soon'])->count(),
                'contract_value' => (float) DB::table('amc_contracts')->where('company_id', $cid)->where('customer_id', $c->id)->whereNull('deleted_at')->whereIn('status', ['active', 'expiring_soon'])->sum('total_amount'),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $c = $this->customers->create($this->validated($request, true), $request->boolean('ignore_duplicates'));

        return ApiResponse::created(['id' => $c->id, 'customer_code' => $c->customer_code], 'Customer created.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $c = $this->customers->update($this->find($id), $this->validated($request, false));

        return ApiResponse::ok(['id' => $c->id], 'Customer saved.');
    }

    public function archive(int $id): JsonResponse
    {
        $this->customers->archive($this->find($id));

        return ApiResponse::ok(null, 'Customer archived. Their history is kept.');
    }

    public function restore(int $id): JsonResponse
    {
        $this->customers->restore($this->find($id));

        return ApiResponse::ok(null, 'Customer restored.');
    }

    public function destroy(int $id): JsonResponse
    {
        $this->customers->delete($this->find($id));

        return ApiResponse::ok(null, 'Customer deleted.');
    }

    // ---------------------------------------------------------- locations

    public function locations(int $id): JsonResponse
    {
        $c = $this->find($id);

        return ApiResponse::ok(CustomerLocation::where('customer_id', $c->id)->withCount('equipment')->orderByDesc('is_primary')->orderBy('name')->get()->map(fn ($l) => $this->locationRow($l)));
    }

    public function storeLocation(Request $request, int $id): JsonResponse
    {
        $loc = $this->customers->saveLocation($this->find($id), $this->locationRules($request));

        return ApiResponse::created($this->locationRow($loc), 'Location added.');
    }

    public function updateLocation(Request $request, int $locationId): JsonResponse
    {
        $loc = CustomerLocation::findOrFail($locationId);
        $c = $this->find($loc->customer_id);
        $loc = $this->customers->saveLocation($c, $this->locationRules($request), $loc);

        return ApiResponse::ok($this->locationRow($loc), 'Location saved.');
    }

    public function destroyLocation(int $locationId): JsonResponse
    {
        $loc = CustomerLocation::withCount('equipment')->findOrFail($locationId);
        $this->find($loc->customer_id);
        if ($loc->equipment_count > 0) {
            throw \App\Exceptions\ApiException::conflict('Move or remove the equipment at this location first.');
        }
        if (CustomerLocation::where('customer_id', $loc->customer_id)->count() <= 1) {
            throw \App\Exceptions\ApiException::conflict('A customer needs at least one location.');
        }
        $loc->delete();

        return ApiResponse::ok(null, 'Location removed.');
    }

    // ---------------------------------------------------------- helpers

    private function find(int $id): Customer
    {
        return $this->branches->scope(Customer::query())->findOrFail($id);
    }

    private function validated(Request $request, bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';
        $memberIds = CompanyMembership::where('company_id', $this->tenant->companyId())->where('status', 'active')->pluck('user_id')->all();
        $request->merge([
            'mobile' => $request->filled('mobile') ? preg_replace('/\D/', '', (string) $request->input('mobile')) : $request->input('mobile'),
            'gstin' => $request->filled('gstin') ? strtoupper(trim((string) $request->input('gstin'))) : null,
        ]);

        return $request->validate([
            'type' => [$req, Rule::in(['individual', 'business'])],
            'name' => [$req, 'string', 'min:2', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'mobile' => [$req, 'regex:/^[6-9]\d{9}$/'],
            'alternate_mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email', 'max:191'],
            'gstin' => ['nullable', 'regex:'.self::GSTIN],
            'billing_address' => ['nullable', 'array'],
            'billing_address.line1' => ['nullable', 'string', 'max:255'],
            'billing_address.line2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'state_code' => ['nullable', 'regex:/^\d{2}$/'],
            'pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],
            'country' => ['nullable', 'string', 'size:2'],
            'branch_id' => ['nullable', 'integer'],
            'assigned_user_id' => ['nullable', 'integer', Rule::in($memberIds)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'notes' => ['nullable', 'string', 'max:5000'],
            'locations' => ['nullable', 'array', 'max:50'],
            'locations.*.name' => ['required', 'string', 'max:150'],
            'locations.*.address_line1' => ['required', 'string', 'max:255'],
            'locations.*.address_line2' => ['nullable', 'string', 'max:255'],
            'locations.*.city' => ['required', 'string', 'max:100'],
            'locations.*.state' => ['nullable', 'string', 'max:100'],
            'locations.*.state_code' => ['nullable', 'regex:/^\d{2}$/'],
            'locations.*.pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],
            'locations.*.contact_person' => ['nullable', 'string', 'max:120'],
            'locations.*.contact_phone' => ['nullable', 'string', 'max:20'],
            'contacts' => ['nullable', 'array', 'max:20'],
            'contacts.*.id' => ['nullable', 'integer'],
            'contacts.*.name' => ['required', 'string', 'max:120'],
            'contacts.*.designation' => ['nullable', 'string', 'max:100'],
            'contacts.*.mobile' => ['nullable', 'string', 'max:20'],
            'contacts.*.email' => ['nullable', 'email', 'max:191'],
            'contacts.*.is_primary' => ['nullable', 'boolean'],
            'contacts.*.whatsapp_opt_in' => ['nullable', 'boolean'],
            'contacts.*.email_opt_in' => ['nullable', 'boolean'],
        ], [
            'mobile.regex' => 'Enter a valid 10-digit mobile number.',
            'alternate_mobile.regex' => 'Enter a valid 10-digit mobile number.',
            'gstin.regex' => 'Enter a valid 15-character GSTIN.',
            'pincode.regex' => 'Enter a valid 6-digit PIN code.',
        ]);
    }

    private function locationRules(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'state_code' => ['nullable', 'regex:/^\d{2}$/'],
            'pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'is_primary' => ['nullable', 'boolean'],
        ]);
    }

    private function row(Customer $c): array
    {
        return [
            'id' => $c->id,
            'customer_code' => $c->customer_code,
            'type' => $c->type,
            'name' => $c->name,
            'company_name' => $c->company_name,
            'contact_person' => $c->contact_person,
            'mobile' => $c->mobile,
            'alternate_mobile' => $c->alternate_mobile,
            'email' => $c->email,
            'gstin' => $c->gstin,
            'city' => $c->city,
            'state' => $c->state,
            'state_code' => $c->state_code,
            'pincode' => $c->pincode,
            'status' => $c->status,
            'branch' => $c->branch ? ['id' => $c->branch->id, 'name' => $c->branch->name] : null,
            'branch_id' => $c->branch_id,
            'assigned_user' => $c->assignedUser ? ['id' => $c->assignedUser->id, 'name' => $c->assignedUser->name] : null,
            'equipment_count' => $c->equipment_count ?? null,
            'active_contracts_count' => $c->active_contracts_count ?? null,
            'created_at' => $c->created_at?->toIso8601String(),
        ];
    }

    private function locationRow(CustomerLocation $l): array
    {
        return $l->only(['id', 'customer_id', 'name', 'address_line1', 'address_line2', 'city', 'state', 'state_code', 'pincode',
            'latitude', 'longitude', 'contact_person', 'contact_phone', 'is_primary']) + ['equipment_count' => $l->equipment_count ?? null];
    }
}
