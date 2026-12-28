<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ChecklistQuestion;
use App\Models\CompanySetting;
use App\Models\ServiceReport;
use App\Models\ServiceVisit;
use App\Services\Service\ChecklistService;
use App\Services\Service\ServiceReportService;
use App\Services\Service\WorkScope;
use App\Support\Tenancy\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Service reports (completed visits) — /api/v1/service-reports */
class ServiceReportController extends Controller
{
    public function __construct(private readonly WorkScope $scope, private readonly TenantContext $tenant) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));
        $q = $this->query()->with(['serviceVisit' => fn ($v) => $v->with(['customer:id,name,customer_code']), 'technician:id,name'])
            ->when($request->filled('status'), fn ($w) => $w->where('status', $request->input('status')))
            ->when($request->filled('technician_id'), fn ($w) => $w->where('technician_id', $request->integer('technician_id')))
            ->when($request->filled('customer_id'), fn ($w) => $w->whereHas('serviceVisit', fn ($v) => $v->where('customer_id', $request->integer('customer_id'))))
            ->when($request->filled('from'), fn ($w) => $w->where('created_at', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn ($w) => $w->where('created_at', '<=', $request->date('to')->endOfDay()))
            ->when($search !== '', fn ($w) => $w->where(fn ($x) => $x->where('report_no', 'like', $this->like($search))
                ->orWhereHas('serviceVisit', fn ($v) => $v->where('visit_no', 'like', $this->like($search))
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $this->like($search))))));
        $this->applySort($q, ['created' => 'created_at', 'number' => 'report_no', 'id' => 'id']);

        return ApiResponse::paginated($q->paginate($this->perPage()), fn (ServiceReport $r) => [
            'id' => $r->id, 'report_no' => $r->report_no, 'status' => $r->status, 'created_at' => $r->created_at?->toIso8601String(),
            'visit_id' => $r->service_visit_id, 'visit_no' => $r->serviceVisit?->visit_no, 'kind' => $r->serviceVisit?->kind,
            'customer' => $r->serviceVisit?->customer?->only(['id', 'name', 'customer_code']), 'technician' => $r->technician?->name,
            'signed' => $r->acknowledgment_method === 'signature', 'follow_up_required' => (bool) $r->serviceVisit?->follow_up_required,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::ok($this->payload($this->find($id)));
    }

    public function approve(int $id, ServiceReportService $reports): JsonResponse
    {
        $reports->approve($this->find($id));

        return ApiResponse::ok(null, 'Report approved.');
    }

    public function pdf(int $id): Response
    {
        $r = $this->find($id);
        $data = $this->payload($r);
        $company = $this->tenant->company();
        $img = function (?string $path, int $maxBytes = 2_500_000): ?string {
            if (! $path || ! Storage::disk('local')->exists($path) || Storage::disk('local')->size($path) > $maxBytes) {
                return null;
            }
            $mime = Storage::disk('local')->mimeType($path) ?: 'image/jpeg';

            return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('local')->get($path));
        };
        $photos = $r->serviceAttachments->take(8)->map(fn ($a) => ['type' => $a->type, 'src' => $img($a->path)])->filter(fn ($p) => $p['src'])->values();

        return Pdf::loadView('pdf.service-report', [
            'r' => $data, 'company' => $company, 'logo' => $img($company->logo_path, 1_000_000), 'photos' => $photos,
            'signature' => $img($r->customerSignature?->path, 600_000), 'settings' => CompanySetting::pluck('value', 'key'),
        ])->setPaper('a4')->download(str_replace('/', '-', $r->report_no).'.pdf');
    }

    /** Photo or signature image (authenticated). */
    public function file(int $id, string $kind, int $fileId = 0): StreamedResponse
    {
        $r = $this->find($id);
        $path = $kind === 'signature' ? $r->customerSignature?->path : $r->serviceAttachments->firstWhere('id', $fileId)?->path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path), ['Cache-Control' => 'private, max-age=3600']);
    }

    private function query()
    {
        $visitIds = $this->scope->visits(ServiceVisit::query())->select('id');

        return ServiceReport::query()->whereIn('service_visit_id', $visitIds);
    }

    private function find(int $id): ServiceReport
    {
        return $this->query()->with([
            'serviceVisit' => fn ($v) => $v->with(['customer:id,name,customer_code,mobile,email,gstin', 'location', 'amcContract:id,contract_no,end_date',
                'complaint:id,complaint_no,description', 'equipment' => fn ($e) => $e->with('category:id,name')]),
            'technician:id,name,mobile', 'approvedBy:id,name', 'serviceChecklistAnswers', 'servicePartsUsed', 'serviceAttachments', 'customerSignature',
        ])->findOrFail($id);
    }

    private function payload(ServiceReport $r): array
    {
        $v = $r->serviceVisit;
        $questions = ChecklistQuestion::whereIn('id', $r->serviceChecklistAnswers->pluck('question_id'))
            ->with(['version' => fn ($q) => $q->with('checklistTemplate:id,name')])->get()->keyBy('id');
        $answers = $r->serviceChecklistAnswers->map(function ($a) use ($questions) {
            $q = $questions->get($a->question_id);
            $num = $a->answer_numeric !== null ? rtrim(rtrim((string) $a->answer_numeric, '0'), '.') : null;

            return [
                'checklist' => $q?->version?->checklistTemplate?->name ?? 'Checklist', 'question' => $q?->question, 'type' => $q?->type, 'sort' => $q?->sort_order ?? 0,
                'answer' => $a->is_na ? 'N/A' : ($a->answer_option ?? $num ?? $a->answer_text), 'unit' => $q?->unit, 'remarks' => $a->remarks,
                'flag' => $q && (ChecklistService::isNegative($a->answer_option) || ChecklistService::outOfRange($q, $a->answer_numeric !== null ? (string) $a->answer_numeric : null)),
            ];
        })->sortBy([['checklist', 'asc'], ['sort', 'asc']])->values();

        return [
            'id' => $r->id, 'report_no' => $r->report_no, 'status' => $r->status, 'revision' => $r->revision,
            'created_at' => $r->created_at?->toIso8601String(), 'approved_at' => $r->approved_at?->toIso8601String(), 'approved_by' => $r->approvedBy?->name,
            'findings' => $r->findings, 'work_performed' => $r->work_performed, 'recommendations' => $r->recommendations,
            'next_service_date' => $r->next_service_date?->toDateString(), 'technician' => $r->technician?->only(['id', 'name', 'mobile']),
            'acknowledgment_method' => $r->acknowledgment_method, 'acknowledged_by_name' => $r->acknowledged_by_name, 'acknowledged_at' => $r->acknowledged_at?->toIso8601String(),
            'signature' => $r->customerSignature ? ['name' => $r->customerSignature->signer_name, 'designation' => $r->customerSignature->signer_designation,
                'signed_at' => $r->customerSignature->signed_at?->toIso8601String()] : null,
            'visit' => [
                'id' => $v?->id, 'visit_no' => $v?->visit_no, 'kind' => $v?->kind, 'scheduled_date' => $v?->scheduled_date?->toDateString(),
                'started_at' => $v?->started_at?->toIso8601String(), 'completed_at' => $v?->completed_at?->toIso8601String(), 'duration_minutes' => $v?->duration_minutes,
                'follow_up_required' => (bool) $v?->follow_up_required,
                'customer' => $v?->customer?->only(['id', 'name', 'customer_code', 'mobile', 'email', 'gstin']),
                'location' => $v?->location ? implode(', ', array_filter([$v->location->name, $v->location->address_line1, $v->location->city, $v->location->pincode])) : null,
                'contract_no' => $v?->amcContract?->contract_no, 'complaint' => $v?->complaint?->only(['id', 'complaint_no', 'description']),
                'equipment' => $v ? $v->equipment->map(fn ($e) => ['id' => $e->id, 'asset_code' => $e->asset_code, 'name' => $e->name, 'brand' => $e->brand,
                    'model_no' => $e->model_no, 'serial_no' => $e->serial_no, 'category' => $e->category?->name])->values() : [],
            ],
            'answers' => $answers,
            'parts' => $r->servicePartsUsed->map(fn ($p) => ['part_name' => $p->part_name, 'part_code' => $p->part_code, 'quantity' => (float) $p->quantity, 'unit' => $p->unit,
                'is_chargeable' => (bool) $p->is_chargeable, 'unit_price' => $p->unit_price !== null ? (float) $p->unit_price : null, 'notes' => $p->notes])->values(),
            'photos' => $r->serviceAttachments->map(fn ($a) => ['id' => $a->id, 'type' => $a->type, 'caption' => $a->caption])->values(),
        ];
    }
}
