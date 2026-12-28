<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Branch;
use App\Models\CompanyMembership;
use App\Services\Company\EmployeeService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Employees (company memberships) — /api/v1/employees */
class EmployeeController extends Controller
{
    public function __construct(private readonly EmployeeService $employees, private readonly TenantContext $tenant) {}

    public function index(Request $request): JsonResponse
    {
        $cid = $this->tenant->companyId();
        $search = trim((string) $request->input('search'));
        $page = CompanyMembership::with(['user:id,name,email,mobile,last_login_at,email_verified_at', 'roles:id,name,slug'])
            ->where('company_id', $cid)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('role'), fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('roles.slug', $request->input('role'))))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->whereHas('user', fn ($u) => $u->where('name', 'like', $this->like($search))
                ->orWhere('email', 'like', $this->like($search))->orWhere('mobile', 'like', $this->like($search)))
                ->orWhere('employee_code', 'like', $this->like($search))))
            ->orderByDesc('is_owner')->orderBy('id')
            ->paginate($this->perPage());

        return ApiResponse::paginated($page, fn (CompanyMembership $m) => $this->row($m));
    }

    /** Lightweight list for dropdowns (assign employee / technician / manager). */
    public function options(Request $request): JsonResponse
    {
        $rows = CompanyMembership::with(['user:id,name', 'roles:id,slug'])->where('company_id', $this->tenant->companyId())
            ->where('status', 'active')->get()
            ->filter(fn ($m) => ! $request->filled('role') || $m->roles->contains('slug', $request->input('role')))
            ->map(fn ($m) => ['user_id' => $m->user_id, 'name' => $m->user?->name, 'roles' => $m->roles->pluck('slug')])
            ->sortBy('name')->values();

        return ApiResponse::ok($rows);
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::ok($this->row($this->find($id)));
    }

    public function store(Request $request): JsonResponse
    {
        $m = $this->employees->create($this->validated($request, true));

        return ApiResponse::created($this->row($m->fresh(['user', 'roles'])), 'Employee added.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $m = $this->employees->update($this->find($id), $this->validated($request, false));

        return ApiResponse::ok($this->row($m), 'Employee saved.');
    }

    public function deactivate(int $id): JsonResponse
    {
        $this->employees->setStatus($this->find($id), 'disabled');

        return ApiResponse::ok(null, 'Employee deactivated and signed out.');
    }

    public function activate(int $id): JsonResponse
    {
        $this->employees->setStatus($this->find($id), 'active');

        return ApiResponse::ok(null, 'Employee activated.');
    }

    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['password' => ['required', 'string', 'confirmed', 'max:200', Password::defaults()]]);
        $this->employees->resetPassword($this->find($id), $d['password']);

        return ApiResponse::ok(null, 'Password changed. The employee has been signed out of all devices.');
    }

    private function find(int $id): CompanyMembership
    {
        return CompanyMembership::with(['user', 'roles'])->where('company_id', $this->tenant->companyId())->findOrFail($id);
    }

    private function validated(Request $request, bool $creating): array
    {
        $branchIds = Branch::pluck('id')->all();

        return $request->validate([
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'min:2', 'max:100'],
            'email' => [$creating ? 'required' : 'prohibited', 'email:rfc', 'max:191'],
            'mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'password' => ['nullable', 'string', 'max:200', Password::defaults()],
            'role_ids' => [$creating ? 'required' : 'sometimes', 'array', 'min:1'],
            'role_ids.*' => ['integer'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer', Rule::in($branchIds)],
            'designation' => ['nullable', 'string', 'max:100'],
            'employee_code' => ['nullable', 'string', 'max:30'],
        ], ['mobile.regex' => 'Enter a valid 10-digit mobile number.', 'email.prohibited' => 'Email cannot be changed.']);
    }

    private function row(CompanyMembership $m): array
    {
        return [
            'id' => $m->id,
            'user_id' => $m->user_id,
            'name' => $m->user?->name,
            'email' => $m->user?->email,
            'mobile' => $m->user?->mobile,
            'designation' => $m->designation,
            'employee_code' => $m->employee_code,
            'is_owner' => $m->is_owner,
            'is_me' => $m->id === $this->tenant->membership()?->id,
            'status' => $m->status,
            'branch_ids' => $m->branch_ids,
            'roles' => $m->roles->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'slug' => $r->slug])->values(),
            'last_login_at' => $m->user?->last_login_at?->toIso8601String(),
            'joined_at' => $m->joined_at?->toIso8601String(),
        ];
    }
}
