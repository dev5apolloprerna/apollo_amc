<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AmcContract;
use App\Models\CompanyMembership;
use App\Models\Complaint;
use App\Models\CustomerContact;
use App\Models\ServiceVisit;
use App\Services\Service\ChecklistService;
use App\Services\Service\ServiceReportService;
use App\Services\Service\VisitService;
use App\Services\Service\WorkScope;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Service visits, scheduling and the technician job screen — /api/v1/service-visits */
class ServiceVisitController extends Controller
{
    public const STATUSES = ['scheduled', 'assigned', 'customer_confirmed', 'in_progress', 'completed', 'rescheduled', 'cancelled', 'overdue', 'on_hold'];

    public function __construct(
        private readonly VisitService $visits,
        private readonly WorkScope $scope,
        private readonly TenantContext $tenant,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->visits->refreshOncePerDay();
        $q = $this->filtered($request)->with(['customer:id,name,customer_code', 'location:id,name,city', 'technician:id,name', 'amcContract:id,contract_no', 'complaint:id,complaint_no,priority'])
            ->withCount('serviceVisitEquipment as equipment_count');
        $this->applySort($q, ['date' => 'scheduled_date', 'number' => 'visit_no', 'id' => 'id'], 'date');
        if (in_array($request->input('sort', 'date'), ['date', '-date'], true)) {
            $q->orderBy('scheduled_time')->orderBy('id');
        }

        return ApiResponse::paginated($q->paginate($this->perPage()), fn (ServiceVisit $v) => self::row($v));
    }

    /** Compact list for the calendar (no pagination, max 62 days). */
    public function calendar(Request $request): JsonResponse
    {
        $d = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']]);
        if (CarbonImmutable::parse($d['from'])->diffInDays(CarbonImmutable::parse($d['to'])) > 62) {
            return ApiResponse::error('Choose a range of up to two months.', 422, ['to' => ['Choose a range of up to two months.']]);
        }
        $this->visits->refreshOncePerDay();
        $rows = $this->filtered($request)->whereBetween('scheduled_date', [$d['from'], $d['to']])
            ->with(['customer:id,name', 'technician:id,name', 'location:id,name,city'])->orderBy('scheduled_date')->orderBy('scheduled_time')->limit(2000)->get()
            ->map(fn (ServiceVisit $v) => [
                'id' => $v->id, 'visit_no' => $v->visit_no, 'kind' => $v->kind, 'status' => $v->status, 'date' => $v->scheduled_date->toDateString(),
                'time' => $v->scheduled_time ? substr($v->scheduled_time, 0, 5) : null, 'customer' => $v->customer?->name,
                'location' => $v->location?->city, 'technician' => $v->technician?->name, 'technician_id' => $v->technician_id,
            ]);

        return ApiResponse::ok($rows);
    }

    public function show(int $id): JsonResponse
    {
        $v = $this->find($id)->load([
            'customer:id,name,customer_code,mobile,email', 'location', 'technician:id,name,mobile', 'amcContract:id,contract_no,status,end_date,parts_coverage,response_time_hours',
            'complaint:id,complaint_no,description,priority,status,expected_resolution_at', 'serviceType:id,name,kind', 'createdBy:id,name',
            'equipment' => fn ($q) => $q->with('category:id,name'), 'serviceVisitStatusLogs' => fn ($q) => $q->with('changedBy:id,name')->latest('id'),
            'serviceReport:id,service_visit_id,report_no,status,acknowledgment_method,created_at',
        ]);

        return ApiResponse::ok(self::row($v) + [
            'customer' => $v->customer?->only(['id', 'name', 'customer_code', 'mobile', 'email']),
            'location' => $v->location?->only(['id', 'name', 'address_line1', 'address_line2', 'city', 'pincode', 'contact_person', 'contact_phone', 'latitude', 'longitude']),
            'technician' => $v->technician?->only(['id', 'name', 'mobile']),
            'contract' => $v->amcContract ? ['id' => $v->amcContract->id, 'contract_no' => $v->amcContract->contract_no, 'status' => $v->amcContract->status,
                'end_date' => $v->amcContract->end_date?->toDateString(), 'parts_coverage' => $v->amcContract->parts_coverage] : null,
            'complaint' => $v->complaint ? $v->complaint->only(['id', 'complaint_no', 'description', 'priority', 'status']) + ['expected_resolution_at' => $v->complaint->expected_resolution_at?->toIso8601String()] : null,
            'service_type' => $v->serviceType?->only(['id', 'name', 'kind']),
            'equipment' => $v->equipment->map(fn ($e) => ['id' => $e->id, 'asset_code' => $e->asset_code, 'name' => $e->name, 'brand' => $e->brand,
                'model_no' => $e->model_no, 'serial_no' => $e->serial_no, 'category' => $e->category?->name])->values(),
            'report' => $v->serviceReport ? ['id' => $v->serviceReport->id, 'report_no' => $v->serviceReport->report_no, 'status' => $v->serviceReport->status,
                'signed' => $v->serviceReport->acknowledgment_method === 'signature'] : null,
            'arrived_at' => $v->arrived_at?->toIso8601String(), 'started_at' => $v->started_at?->toIso8601String(), 'completed_at' => $v->completed_at?->toIso8601String(),
            'duration_minutes' => $v->duration_minutes, 'cancellation_reason' => $v->cancellation_reason, 'follow_up_required' => $v->follow_up_required,
            'created_by' => $v->createdBy?->name,
            'history' => $v->serviceVisitStatusLogs->map(fn ($l) => ['from' => $l->from_status, 'to' => $l->to_status, 'old_date' => $l->old_date?->toDateString(),
                'new_date' => $l->new_date?->toDateString(), 'reason' => $l->reason, 'by' => $l->changedBy?->name, 'at' => $l->created_at?->toIso8601String()])->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate([
            'customer_id' => ['required', 'integer'], 'location_id' => ['nullable', 'integer'], 'equipment_ids' => ['nullable', 'array', 'max:200'], 'equipment_ids.*' => ['integer'],
            'kind' => ['required', Rule::in(VisitService::KINDS)], 'amc_contract_id' => ['nullable', 'integer'], 'service_type_id' => ['nullable', 'integer'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:'.CarbonImmutable::now($this->tenant->company()->timezone)->toDateString()],
            'scheduled_time' => ['nullable', 'date_format:H:i'], 'technician_id' => ['nullable', 'integer'], 'note' => ['nullable', 'string', 'max:500'],
        ], ['scheduled_date.after_or_equal' => 'Choose today or a later date.']);
        $v = $this->visits->create($d);

        return ApiResponse::created(['id' => $v->id, 'visit_no' => $v->visit_no], 'Visit scheduled.');
    }

    public function assign(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['technician_id' => ['required', 'integer'], 'note' => ['nullable', 'string', 'max:255']]);
        $this->visits->assign($this->find($id), (int) $d['technician_id'], $d['note'] ?? null);

        return ApiResponse::ok(null, 'Technician assigned.');
    }

    /** Assign many visits at once (planner screen). */
    public function bulkAssign(Request $request): JsonResponse
    {
        $d = $request->validate(['visit_ids' => ['required', 'array', 'max:200'], 'visit_ids.*' => ['integer'], 'technician_id' => ['required', 'integer']]);
        $n = 0;
        foreach ($this->filtered($request, false)->whereIn('id', $d['visit_ids'])->whereIn('status', VisitService::OPEN)->get() as $v) {
            $this->visits->assign($v, (int) $d['technician_id']);
            $n++;
        }

        return ApiResponse::ok(['assigned' => $n], "{$n} visit(s) assigned.");
    }

    public function reschedule(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['scheduled_date' => ['required', 'date'], 'scheduled_time' => ['nullable', 'date_format:H:i'], 'reason' => ['required', 'string', 'min:3', 'max:255']]);
        $this->visits->reschedule($this->find($id), $d['scheduled_date'], $d['scheduled_time'] ?? null, $d['reason']);

        return ApiResponse::ok(null, 'Visit rescheduled.');
    }

    public function confirm(int $id): JsonResponse
    {
        $this->visits->confirm($this->find($id));

        return ApiResponse::ok(null, 'Marked as confirmed by the customer.');
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $this->visits->cancel($this->find($id), $d['reason']);

        return ApiResponse::ok(null, 'Visit cancelled.');
    }

    public function start(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['latitude' => ['nullable', 'numeric', 'between:-90,90'], 'longitude' => ['nullable', 'numeric', 'between:-180,180']]);
        $v = $this->visits->start($this->find($id), isset($d['latitude']) ? (float) $d['latitude'] : null, isset($d['longitude']) ? (float) $d['longitude'] : null);

        return ApiResponse::ok(['status' => $v->status], 'Visit started.');
    }

    /** Everything the technician needs on site, including the checklist to fill. */
    public function job(int $id, ChecklistService $checklists): JsonResponse
    {
        $v = $this->find($id)->load(['equipment:equipment.id,equipment.customer_id,equipment.category_id,equipment.asset_code,equipment.name', 'equipment.category:id,name']);
        $versions = $checklists->forVisit($v);
        $contacts = CustomerContact::where('customer_id', $v->customer_id)->orderByDesc('is_primary')->limit(5)->get(['name', 'designation', 'mobile']);

        return ApiResponse::ok([
            'visit' => $this->show($id)->getData(true)['data'],
            'contacts' => $contacts,
            'can_work' => (int) $v->technician_id === (int) $this->scope->userId() || $this->scope->can('service_visits.assign'),
            'checklists' => $versions->map(fn ($ver) => [
                'version_id' => $ver->id, 'name' => $ver->checklistTemplate?->name, 'version' => $ver->version,
                'questions' => $ver->checklistQuestions->map(fn ($q) => $q->only(['id', 'question', 'type', 'is_required', 'allow_na', 'unit']) + [
                    'options' => ChecklistService::FIXED_OPTIONS[$q->type] ?? $q->options,
                    'min_value' => $q->min_value !== null ? (float) $q->min_value : null, 'max_value' => $q->max_value !== null ? (float) $q->max_value : null,
                ])->values(),
            ])->values(),
        ]);
    }

    /** Multipart: `payload` (JSON) + before[] / after[] photos. */
    public function submitReport(Request $request, int $id, ServiceReportService $reports): JsonResponse
    {
        $request->validate([
            'payload' => ['required', 'json'],
            'before' => ['nullable', 'array', 'max:10'], 'before.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'after' => ['nullable', 'array', 'max:10'], 'after.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ], ['before.*.mimes' => 'Photos must be JPG, PNG or WebP.', 'after.*.mimes' => 'Photos must be JPG, PNG or WebP.', 'before.*.max' => 'Each photo can be up to 6 MB.', 'after.*.max' => 'Each photo can be up to 6 MB.']);
        $payload = json_decode((string) $request->input('payload'), true) ?: [];
        $d = validator($payload, [
            'work_performed' => ['required', 'string', 'min:3', 'max:5000'], 'findings' => ['nullable', 'string', 'max:5000'], 'recommendations' => ['nullable', 'string', 'max:5000'],
            'next_service_date' => ['nullable', 'date'], 'follow_up_required' => ['nullable', 'boolean'],
            'equipment_status' => ['nullable', Rule::in(['active', 'under_repair', 'inactive'])],
            'answers' => ['nullable', 'array', 'max:500'], 'answers.*.question_id' => ['required', 'integer'], 'answers.*.answer' => ['nullable'],
            'answers.*.is_na' => ['nullable', 'boolean'], 'answers.*.remarks' => ['nullable', 'string', 'max:255'],
            'parts' => ['nullable', 'array', 'max:50'], 'parts.*.part_name' => ['required', 'string', 'max:150'], 'parts.*.part_code' => ['nullable', 'string', 'max:60'],
            'parts.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:99999'], 'parts.*.unit' => ['nullable', 'string', 'max:20'],
            'parts.*.is_chargeable' => ['nullable', 'boolean'], 'parts.*.unit_price' => ['nullable', 'numeric', 'min:0'], 'parts.*.equipment_id' => ['nullable', 'integer'],
            'signature' => ['nullable', 'string', 'max:600000'], 'signer_name' => ['nullable', 'string', 'max:120'], 'signer_designation' => ['nullable', 'string', 'max:100'],
            'acknowledgment_method' => ['nullable', Rule::in(['signature', 'verbal', 'none'])],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'], 'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], ['work_performed.required' => 'Describe the work done.'])->validate();

        $r = $reports->submit($this->find($id), $d, $request->file('before', []), $request->file('after', []), $request->ip());

        return ApiResponse::created(['report_id' => $r->id, 'report_no' => $r->report_no], 'Visit completed. Report '.$r->report_no.' saved.');
    }

    /** POST /amc-contracts/{id}/plan-visits */
    public function planContract(Request $request, int $id, BranchAccess $branches): JsonResponse
    {
        $d = $request->validate([
            'first_visit_date' => ['nullable', 'date'], 'technician_id' => ['nullable', 'integer'], 'service_type_id' => ['nullable', 'integer'],
            'visits_count' => ['nullable', 'integer', 'min:1', 'max:366'], 'replace' => ['nullable', 'boolean'],
        ]);
        $c = $branches->scope(AmcContract::query())->findOrFail($id);
        if (isset($d['first_visit_date']) && ($d['first_visit_date'] < $c->start_date->toDateString() || $d['first_visit_date'] > $c->end_date->toDateString())) {
            return ApiResponse::error('The first visit must fall within the contract period.', 422, ['first_visit_date' => ['The first visit must fall within the contract period.']]);
        }
        $r = $this->visits->planContract($c, $d);
        $msg = "{$r['created']} visit(s) planned.".($r['skipped_past'] ? " {$r['skipped_past']} date(s) already in the past were skipped." : '');

        return ApiResponse::ok($r, $msg);
    }

    /** GET /technicians/workload?date= — people who can be assigned, with their load that day. */
    public function workload(Request $request): JsonResponse
    {
        $date = $request->date('date')?->toDateString() ?? CarbonImmutable::now($this->tenant->company()->timezone)->toDateString();
        $members = CompanyMembership::with(['user:id,name,mobile', 'roles:id,slug'])->where('company_id', $this->tenant->companyId())->where('status', 'active')->get()
            ->filter(fn ($m) => $m->roles->contains('slug', 'technician') || $m->roles->contains('slug', 'service_manager'));
        $load = ServiceVisit::where('scheduled_date', $date)->whereNotIn('status', ['cancelled'])->whereIn('technician_id', $members->pluck('user_id'))
            ->selectRaw('technician_id, count(*) as n')->groupBy('technician_id')->pluck('n', 'technician_id');
        $open = Complaint::whereNotIn('status', ['closed', 'cancelled', 'service_completed', 'customer_acknowledged'])->whereIn('assigned_technician_id', $members->pluck('user_id'))
            ->selectRaw('assigned_technician_id, count(*) as n')->groupBy('assigned_technician_id')->pluck('n', 'assigned_technician_id');

        return ApiResponse::ok($members->map(fn ($m) => [
            'user_id' => $m->user_id, 'name' => $m->user?->name, 'mobile' => $m->user?->mobile, 'is_technician' => $m->roles->contains('slug', 'technician'),
            'visits_on_date' => (int) ($load[$m->user_id] ?? 0), 'open_complaints' => (int) ($open[$m->user_id] ?? 0),
        ])->sortBy([['is_technician', 'desc'], ['name', 'asc']])->values());
    }

    // ---------------------------------------------------------------- helpers

    private function filtered(Request $request, bool $filters = true): Builder
    {
        $q = $this->scope->visits(ServiceVisit::query());
        if (! $filters) {
            return $q;
        }
        $tz = $this->tenant->company()->timezone;
        $today = CarbonImmutable::now($tz)->toDateString();
        $status = (string) $request->input('status');
        $search = trim((string) $request->input('search'));

        return $q
            ->when($status === 'open', fn ($w) => $w->whereIn('status', array_merge(VisitService::OPEN, ['in_progress'])))
            ->when($status !== '' && $status !== 'open', fn ($w) => $w->where('status', $status))
            ->when($request->filled('kind'), fn ($w) => $w->where('kind', $request->input('kind')))
            ->when($request->filled('technician_id'), fn ($w) => $w->where('technician_id', $request->integer('technician_id')))
            ->when($request->boolean('unassigned'), fn ($w) => $w->whereNull('technician_id'))
            ->when($request->boolean('mine'), fn ($w) => $w->where('technician_id', $this->scope->userId() ?? 0))
            ->when($request->filled('customer_id'), fn ($w) => $w->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('amc_contract_id'), fn ($w) => $w->where('amc_contract_id', $request->integer('amc_contract_id')))
            ->when($request->filled('complaint_id'), fn ($w) => $w->where('complaint_id', $request->integer('complaint_id')))
            ->when($request->input('date') === 'today', fn ($w) => $w->where('scheduled_date', $today))
            ->when($request->input('date') === 'upcoming', fn ($w) => $w->where('scheduled_date', '>', $today))
            ->when($request->filled('from'), fn ($w) => $w->where('scheduled_date', '>=', $request->date('from')->toDateString()))
            ->when($request->filled('to'), fn ($w) => $w->where('scheduled_date', '<=', $request->date('to')->toDateString()))
            ->when($search !== '', fn ($w) => $w->where(fn ($x) => $x->where('visit_no', 'like', $this->like($search))
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $this->like($search))->orWhere('customer_code', 'like', $this->like($search)))));
    }

    private function find(int $id): ServiceVisit
    {
        return $this->scope->visits(ServiceVisit::query())->findOrFail($id);
    }

    public static function row(ServiceVisit $v): array
    {
        return [
            'id' => $v->id,
            'visit_no' => $v->visit_no,
            'kind' => $v->kind,
            'status' => $v->status,
            'scheduled_date' => $v->scheduled_date?->toDateString(),
            'scheduled_time' => $v->scheduled_time ? substr($v->scheduled_time, 0, 5) : null,
            'sequence_no' => $v->sequence_no,
            'customer_id' => $v->customer_id,
            'customer' => $v->relationLoaded('customer') && $v->customer ? ['id' => $v->customer->id, 'name' => $v->customer->name, 'customer_code' => $v->customer->customer_code] : null,
            'location_name' => $v->relationLoaded('location') ? ($v->location ? trim($v->location->name.($v->location->city ? ', '.$v->location->city : '')) : null) : null,
            'technician_id' => $v->technician_id,
            'technician_name' => $v->relationLoaded('technician') ? $v->technician?->name : null,
            'amc_contract_id' => $v->amc_contract_id,
            'contract_no' => $v->relationLoaded('amcContract') ? $v->amcContract?->contract_no : null,
            'complaint_id' => $v->complaint_id,
            'complaint_no' => $v->relationLoaded('complaint') ? $v->complaint?->complaint_no : null,
            'priority' => $v->relationLoaded('complaint') ? $v->complaint?->priority : null,
            'equipment_count' => $v->equipment_count ?? null,
            'completed_at' => $v->completed_at?->toIso8601String(),
        ];
    }
}
