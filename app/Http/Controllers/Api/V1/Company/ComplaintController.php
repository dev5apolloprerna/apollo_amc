<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use App\Models\Equipment;
use App\Services\Service\ComplaintService;
use App\Services\Service\WorkScope;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Complaints / breakdown calls — /api/v1/complaints */
class ComplaintController extends Controller
{
    public const STATUSES = ['received', 'coverage_checked', 'technician_assigned', 'visit_scheduled', 'in_progress', 'service_completed', 'customer_acknowledged',
        'closed', 'waiting_for_parts', 'waiting_for_customer', 'rescheduled', 'reopened', 'cancelled'];

    public function __construct(
        private readonly ComplaintService $complaints,
        private readonly WorkScope $scope,
        private readonly TenantContext $tenant,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));
        $status = (string) $request->input('status');
        $q = $this->scope->complaints(Complaint::query())
            ->with(['customer:id,name,customer_code', 'equipment:id,asset_code,name', 'assignedTechnician:id,name', 'location:id,name,city'])
            ->when($status === 'open', fn ($w) => $w->whereIn('status', ComplaintService::OPEN))
            ->when($status === 'resolved', fn ($w) => $w->whereIn('status', ['service_completed', 'customer_acknowledged']))
            ->when(! in_array($status, ['', 'open', 'resolved'], true), fn ($w) => $w->where('status', $status))
            ->when($request->filled('priority'), fn ($w) => $w->where('priority', $request->input('priority')))
            ->when($request->filled('source'), fn ($w) => $w->where('source', $request->input('source')))
            ->when($request->input('sla') === 'breached', fn ($w) => $w->whereIn('status', ComplaintService::OPEN)->where('expected_resolution_at', '<', now()))
            ->when($request->boolean('unassigned'), fn ($w) => $w->whereNull('assigned_technician_id')->whereIn('status', ComplaintService::OPEN))
            ->when($request->filled('technician_id'), fn ($w) => $w->where('assigned_technician_id', $request->integer('technician_id')))
            ->when($request->filled('customer_id'), fn ($w) => $w->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('equipment_id'), fn ($w) => $w->where('equipment_id', $request->integer('equipment_id')))
            ->when($request->filled('coverage'), fn ($w) => $w->where('amc_coverage', $request->input('coverage')))
            ->when($request->filled('from'), fn ($w) => $w->where('reported_at', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn ($w) => $w->where('reported_at', '<=', $request->date('to')->endOfDay()))
            ->when($search !== '', fn ($w) => $w->where(fn ($x) => $x->where('complaint_no', 'like', $this->like($search))->orWhere('description', 'like', $this->like($search))
                ->orWhere('reporter_phone', 'like', $this->like($search))
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $this->like($search))->orWhere('customer_code', 'like', $this->like($search)))));
        $sort = (string) $request->input('sort', 'priority');
        if ($sort === 'priority') {
            $q->orderByRaw("CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")->orderBy('expected_resolution_at');
        } else {
            $this->applySort($q, ['reported' => 'reported_at', 'due' => 'expected_resolution_at', 'number' => 'complaint_no', 'id' => 'id']);
        }

        return ApiResponse::paginated($q->paginate($this->perPage()), fn (Complaint $c) => $this->row($c));
    }

    /** Coverage preview while filling the form. */
    public function coverage(Request $request): JsonResponse
    {
        $d = $request->validate(['equipment_id' => ['required', 'integer']]);
        $e = app(\App\Services\Tenancy\BranchAccess::class)->scope(Equipment::query())->findOrFail($d['equipment_id']);
        $cov = $this->complaints->coverage($e, CarbonImmutable::now($this->tenant->company()->timezone));

        return ApiResponse::ok([
            'amc_coverage' => $cov['amc'], 'warranty_coverage' => $cov['warranty'], 'is_chargeable' => $cov['chargeable'], 'note' => $cov['note'],
            'contract' => $cov['contract'] ? ['id' => $cov['contract']->id, 'contract_no' => $cov['contract']->contract_no, 'response_time_hours' => $cov['contract']->response_time_hours,
                'end_date' => $cov['contract']->end_date?->toDateString()] : null,
            'location_id' => $e->location_id,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $c = $this->find($id)->load([
            'customer:id,name,customer_code,mobile,email', 'location', 'equipment' => fn ($q) => $q->with('category:id,name'), 'amcContract:id,contract_no,status,end_date,parts_coverage,response_time_hours,breakdown_visits',
            'assignedTechnician:id,name,mobile', 'createdBy:id,name', 'complaintStatusLogs' => fn ($q) => $q->with('changedBy:id,name')->latest('id'),
            'complaintAttachments', 'serviceVisits' => fn ($q) => $q->with(['technician:id,name', 'serviceReport:id,service_visit_id,report_no'])->latest('id'),
        ]);

        return ApiResponse::ok($this->row($c) + [
            'customer' => $c->customer?->only(['id', 'name', 'customer_code', 'mobile', 'email']),
            'location' => $c->location?->only(['id', 'name', 'address_line1', 'city', 'pincode', 'contact_person', 'contact_phone']),
            'equipment' => $c->equipment ? ['id' => $c->equipment->id, 'asset_code' => $c->equipment->asset_code, 'name' => $c->equipment->name, 'brand' => $c->equipment->brand,
                'model_no' => $c->equipment->model_no, 'serial_no' => $c->equipment->serial_no, 'category' => $c->equipment->category?->name,
                'warranty_expiry' => $c->equipment->warranty_expiry?->toDateString()] : null,
            'contract' => $c->amcContract ? ['id' => $c->amcContract->id, 'contract_no' => $c->amcContract->contract_no, 'status' => $c->amcContract->status,
                'end_date' => $c->amcContract->end_date?->toDateString(), 'parts_coverage' => $c->amcContract->parts_coverage, 'response_time_hours' => $c->amcContract->response_time_hours] : null,
            'technician' => $c->assignedTechnician?->only(['id', 'name', 'mobile']),
            'notes' => $c->notes, 'created_by' => $c->createdBy?->name, 'resolved_at' => $c->resolved_at?->toIso8601String(), 'closed_at' => $c->closed_at?->toIso8601String(),
            'visits' => $c->serviceVisits->map(fn ($v) => ['id' => $v->id, 'visit_no' => $v->visit_no, 'status' => $v->status, 'scheduled_date' => $v->scheduled_date?->toDateString(),
                'scheduled_time' => $v->scheduled_time ? substr($v->scheduled_time, 0, 5) : null, 'technician' => $v->technician?->name,
                'report_id' => $v->serviceReport?->id, 'report_no' => $v->serviceReport?->report_no])->values(),
            'attachments' => $c->complaintAttachments->map(fn ($a) => ['id' => $a->id, 'mime' => $a->mime, 'size_bytes' => $a->size_bytes, 'created_at' => $a->created_at?->toIso8601String()])->values(),
            'history' => $c->complaintStatusLogs->map(fn ($l) => ['from' => $l->from_status, 'to' => $l->to_status, 'note' => $l->note, 'by' => $l->changedBy?->name, 'at' => $l->created_at?->toIso8601String()])->values(),
            'allowed_statuses' => ComplaintService::MANUAL,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate($this->rules(true));
        $c = $this->complaints->create($d);
        if (! empty($d['technician_id']) && $this->scope->can('complaints.assign')) {
            $this->complaints->assign($c, (int) $d['technician_id'], $d['scheduled_date'] ?? CarbonImmutable::now($this->tenant->company()->timezone)->toDateString(), $d['scheduled_time'] ?? null, null);
        }

        return ApiResponse::created(['id' => $c->id, 'complaint_no' => $c->complaint_no], "Complaint {$c->complaint_no} registered.");
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $this->complaints->update($this->find($id), $request->validate($this->rules(false)));

        return ApiResponse::ok(null, 'Complaint updated.');
    }

    public function assign(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['technician_id' => ['required', 'integer'], 'scheduled_date' => ['required', 'date'], 'scheduled_time' => ['nullable', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:255']]);
        $v = $this->complaints->assign($this->find($id), (int) $d['technician_id'], $d['scheduled_date'], $d['scheduled_time'] ?? null, $d['note'] ?? null);

        return ApiResponse::ok(['visit_id' => $v->id, 'visit_no' => $v->visit_no], "Technician assigned. Visit {$v->visit_no} scheduled.");
    }

    public function status(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['status' => ['required', Rule::in(ComplaintService::MANUAL)], 'note' => ['nullable', 'string', 'max:1000']]);
        $c = $this->find($id);
        if ($this->scope->ownOnly() && ! in_array($d['status'], ['waiting_for_parts', 'waiting_for_customer'], true)) {
            return ApiResponse::error('Technicians can only mark a complaint as waiting for parts or for the customer.', 403);
        }
        $this->complaints->setStatus($c, $d['status'], $d['note'] ?? null);

        return ApiResponse::ok(['status' => $c->status], 'Status updated.');
    }

    public function upload(Request $request, int $id): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:6144']], ['file.mimes' => 'Upload a photo (JPG/PNG/WebP) or a PDF.']);
        $a = $this->complaints->addAttachment($this->find($id), $request->file('file'));

        return ApiResponse::created(['id' => $a->id], 'File attached.');
    }

    public function attachment(int $id, int $attachmentId): StreamedResponse
    {
        $c = $this->find($id);
        $a = ComplaintAttachment::where('complaint_id', $c->id)->findOrFail($attachmentId);
        abort_unless(Storage::disk('local')->exists($a->path), 404);

        return Storage::disk('local')->response($a->path, basename($a->path), ['Content-Type' => $a->mime, 'Cache-Control' => 'private, max-age=3600']);
    }

    private function rules(bool $create): array
    {
        $req = $create ? 'required' : 'sometimes';

        return [
            'customer_id' => [$create ? 'required' : 'prohibited', 'integer'],
            'location_id' => [$create ? 'nullable' : 'prohibited', 'integer'],
            'equipment_id' => [$create ? 'nullable' : 'prohibited', 'integer'],
            'description' => [$req, 'string', 'min:5', 'max:5000'],
            'category' => ['nullable', 'string', 'max:100'],
            'priority' => [$req, Rule::in(ComplaintService::PRIORITIES)],
            'source' => [$create ? 'nullable' : 'prohibited', Rule::in(ComplaintService::SOURCES)],
            'reported_at' => [$create ? 'nullable' : 'prohibited', 'date'],
            'is_chargeable' => ['nullable', 'boolean'],
            'reporter_name' => ['nullable', 'string', 'max:120'],
            'reporter_phone' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'technician_id' => [$create ? 'nullable' : 'prohibited', 'integer'],
            'scheduled_date' => ['nullable', 'date'],
            'scheduled_time' => ['nullable', 'date_format:H:i'],
        ];
    }

    private function find(int $id): Complaint
    {
        return $this->scope->complaints(Complaint::query())->findOrFail($id);
    }

    private function row(Complaint $c): array
    {
        return [
            'id' => $c->id,
            'complaint_no' => $c->complaint_no,
            'status' => $c->status,
            'priority' => $c->priority,
            'source' => $c->source,
            'category' => $c->category,
            'description' => $c->description,
            'customer_id' => $c->customer_id,
            'customer_name' => $c->customer?->name,
            'customer_code' => $c->customer?->customer_code,
            'equipment_id' => $c->equipment_id,
            'equipment_name' => $c->equipment ? $c->equipment->asset_code.' · '.$c->equipment->name : null,
            'location_name' => $c->location ? trim($c->location->name.($c->location->city ? ', '.$c->location->city : '')) : null,
            'amc_contract_id' => $c->amc_contract_id,
            'amc_coverage' => $c->amc_coverage,
            'warranty_coverage' => $c->warranty_coverage,
            'is_chargeable' => $c->is_chargeable,
            'technician_id' => $c->assigned_technician_id,
            'technician_name' => $c->assignedTechnician?->name,
            'reported_at' => $c->reported_at?->toIso8601String(),
            'expected_resolution_at' => $c->expected_resolution_at?->toIso8601String(),
            'sla' => ComplaintService::slaState($c),
            'reporter_name' => $c->reporter_name,
            'reporter_phone' => $c->reporter_phone,
        ];
    }
}
