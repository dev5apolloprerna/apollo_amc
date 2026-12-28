<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AmcContract;
use App\Models\Complaint;
use App\Models\Equipment;
use App\Models\EquipmentQrCode;
use App\Models\ServiceVisit;
use App\Services\Service\ComplaintService;
use App\Services\Service\VisitService;
use App\Services\Service\WorkScope;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/** Operations dashboard, technician home summary and equipment QR labels. */
class OperationsController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly WorkScope $scope,
        private readonly VisitService $visits,
    ) {}

    /** GET /dashboard/operations */
    public function dashboard(BranchAccess $branches): JsonResponse
    {
        $this->visits->refreshOncePerDay();
        $tz = $this->tenant->company()->timezone;
        $today = CarbonImmutable::now($tz)->toDateString();
        $in30 = CarbonImmutable::now($tz)->addDays(30)->toDateString();
        $v = fn () => $this->scope->visits(ServiceVisit::query());
        $c = fn () => $this->scope->complaints(Complaint::query());

        $todayVisits = $v()->where('scheduled_date', $today)->where('status', '!=', 'cancelled')
            ->with(['customer:id,name', 'technician:id,name', 'location:id,name,city'])->orderBy('scheduled_time')->orderBy('id')->limit(12)->get();
        $urgent = $c()->whereIn('status', ComplaintService::OPEN)->with(['customer:id,name', 'assignedTechnician:id,name'])
            ->orderByRaw("CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")->orderBy('expected_resolution_at')->limit(8)->get();

        return ApiResponse::ok([
            'kpis' => [
                'visits_today' => $v()->where('scheduled_date', $today)->where('status', '!=', 'cancelled')->count(),
                'visits_done_today' => $v()->where('scheduled_date', $today)->where('status', 'completed')->count(),
                'visits_overdue' => $v()->where('status', 'overdue')->count(),
                'visits_unassigned' => $v()->whereNull('technician_id')->whereIn('status', VisitService::OPEN)->where('scheduled_date', '<=', CarbonImmutable::now($tz)->addDays(7)->toDateString())->count(),
                'complaints_open' => $c()->whereIn('status', ComplaintService::OPEN)->count(),
                'complaints_unassigned' => $c()->whereIn('status', ComplaintService::OPEN)->whereNull('assigned_technician_id')->count(),
                'complaints_breached' => $c()->whereIn('status', ComplaintService::OPEN)->where('expected_resolution_at', '<', now())->count(),
                'contracts_active' => $branches->scope(AmcContract::query())->whereIn('status', ['active', 'expiring_soon'])->count(),
                'contracts_expiring_30' => $branches->scope(AmcContract::query())->whereIn('status', ['active', 'expiring_soon'])->whereBetween('end_date', [$today, $in30])->count(),
                'equipment_total' => $branches->scope(Equipment::query())->count(),
            ],
            'today' => $todayVisits->map(fn ($x) => ServiceVisitController::row($x))->values(),
            'urgent_complaints' => $urgent->map(fn ($x) => ['id' => $x->id, 'complaint_no' => $x->complaint_no, 'priority' => $x->priority, 'status' => $x->status,
                'customer' => $x->customer?->name, 'technician' => $x->assignedTechnician?->name, 'description' => mb_strimwidth($x->description, 0, 90, '…'),
                'expected_resolution_at' => $x->expected_resolution_at?->toIso8601String(), 'sla' => ComplaintService::slaState($x)])->values(),
        ]);
    }

    /** GET /technician/summary — the technician's own counts. */
    public function technician(): JsonResponse
    {
        $this->visits->refreshOncePerDay();
        $uid = $this->scope->userId() ?? 0;
        $tz = $this->tenant->company()->timezone;
        $today = CarbonImmutable::now($tz)->toDateString();
        $mine = fn () => ServiceVisit::where('technician_id', $uid);

        return ApiResponse::ok([
            'today' => $mine()->where('scheduled_date', $today)->whereNotIn('status', ['cancelled'])->count(),
            'today_done' => $mine()->where('scheduled_date', $today)->where('status', 'completed')->count(),
            'in_progress' => $mine()->where('status', 'in_progress')->count(),
            'overdue' => $mine()->where('status', 'overdue')->count(),
            'upcoming_7' => $mine()->whereIn('status', VisitService::OPEN)->whereBetween('scheduled_date', [CarbonImmutable::now($tz)->addDay()->toDateString(), CarbonImmutable::now($tz)->addDays(7)->toDateString()])->count(),
            'completed_month' => $mine()->where('status', 'completed')->where('completed_at', '>=', CarbonImmutable::now($tz)->startOfMonth()->utc())->count(),
        ]);
    }

    /** GET /equipment/{id}/qr — SVG QR code pointing at the public equipment page. */
    public function qr(int $id, BranchAccess $branches): Response
    {
        $e = $branches->scope(Equipment::query())->findOrFail($id);
        $code = EquipmentQrCode::firstOrCreate(['equipment_id' => $e->id], ['is_active' => true, 'scan_count' => 0]);
        $svg = QrCode::format('svg')->size(320)->margin(1)->errorCorrection('M')->generate(self::qrUrl($code->public_id));

        return response((string) $svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, max-age=86400']);
    }

    public static function qrUrl(string $publicId): string
    {
        return config('apollo.frontend_url').'/q/'.$publicId;
    }
}
