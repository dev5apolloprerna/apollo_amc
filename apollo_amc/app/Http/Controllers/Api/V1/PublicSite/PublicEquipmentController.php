<?php

namespace App\Http\Controllers\Api\V1\PublicSite;

use App\Http\Controllers\Api\V1\Company\CompanyController;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AmcContract;
use App\Models\Company;
use App\Models\Complaint;
use App\Models\Equipment;
use App\Models\EquipmentQrCode;
use App\Models\ServiceVisit;
use App\Services\Billing\SubscriptionService;
use App\Services\Service\ComplaintService;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public QR page for a piece of equipment: anyone who scans the sticker sees
 * which company services it and whether it is under AMC/warranty, and can
 * raise a breakdown request. No customer contact data is exposed.
 */
class PublicEquipmentController extends Controller
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function show(string $publicId): JsonResponse
    {
        [$code, $company, $e] = $this->resolve($publicId);

        return $this->tenant->runAs($company, function () use ($code, $company, $e) {
            $code->forceFill(['scan_count' => $code->scan_count + 1, 'last_scanned_at' => now()])->save();
            $today = CarbonImmutable::now($company->timezone)->toDateString();
            $contract = AmcContract::whereIn('status', ['active', 'expiring_soon'])->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)
                ->whereHas('amcContractEquipment', fn ($q) => $q->where('equipment_id', $e->id))->orderByDesc('end_date')->first(['id', 'end_date']);
            $last = ServiceVisit::where('status', 'completed')->whereHas('serviceVisitEquipment', fn ($q) => $q->where('equipment_id', $e->id))
                ->latest('completed_at')->value('completed_at');
            $open = Complaint::where('equipment_id', $e->id)->whereIn('status', ComplaintService::OPEN)->latest('id')->first(['complaint_no', 'status', 'reported_at']);

            return ApiResponse::ok([
                'company' => ['name' => $company->name, 'phone' => $company->phone, 'email' => $company->email, 'logo_url' => CompanyController::logoUrl($company)],
                'equipment' => ['asset_code' => $e->asset_code, 'name' => $e->name, 'brand' => $e->brand, 'model_no' => $e->model_no,
                    'serial_no' => $e->serial_no ? str_repeat('•', max(0, mb_strlen($e->serial_no) - 4)).mb_substr($e->serial_no, -4) : null, 'category' => $e->category?->name],
                'amc' => $contract ? ['covered' => true, 'until' => $contract->end_date->toDateString()] : ['covered' => false, 'until' => null],
                'warranty' => $e->warranty_expiry ? ['covered' => $e->warranty_expiry->toDateString() >= $today, 'until' => $e->warranty_expiry->toDateString()] : null,
                'last_service_at' => $last ? CarbonImmutable::parse($last)->toIso8601String() : null,
                'open_request' => $open ? ['complaint_no' => $open->complaint_no, 'status' => $open->status, 'reported_at' => $open->reported_at?->toIso8601String()] : null,
                'accepting_requests' => app(SubscriptionService::class)->isWritable($company),
            ]);
        });
    }

    public function complaint(Request $request, string $publicId): JsonResponse
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'priority' => ['nullable', 'in:low,medium,high'],
            'website' => ['prohibited'], // honeypot
        ], ['mobile.regex' => 'Enter a valid 10-digit mobile number.']);
        [, $company, $e] = $this->resolve($publicId);
        if (! app(SubscriptionService::class)->isWritable($company)) {
            return ApiResponse::error('This service provider is not accepting online requests right now. Please call them.', 409);
        }

        return $this->tenant->runAs($company, function () use ($d, $e) {
            $existing = Complaint::where('equipment_id', $e->id)->whereIn('status', ComplaintService::OPEN)->where('source', 'qr_code')
                ->where('reported_at', '>=', now()->subHours(12))->first();
            if ($existing) {
                return ApiResponse::ok(['complaint_no' => $existing->complaint_no, 'duplicate' => true], "A request for this equipment is already open ({$existing->complaint_no}). The team will contact you.");
            }
            $c = app(ComplaintService::class)->create([
                'customer_id' => $e->customer_id, 'equipment_id' => $e->id, 'location_id' => $e->location_id, 'description' => $d['description'],
                'priority' => $d['priority'] ?? 'medium', 'source' => 'qr_code', 'reporter_name' => $d['name'], 'reporter_phone' => $d['mobile'],
            ]);

            return ApiResponse::created(['complaint_no' => $c->complaint_no, 'duplicate' => false], "Request {$c->complaint_no} received. The service team will contact you soon.");
        });
    }

    /** @return array{0: EquipmentQrCode, 1: Company, 2: Equipment} */
    private function resolve(string $publicId): array
    {
        abort_unless(preg_match('/^[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}$/', $publicId) === 1, 404);

        return $this->tenant->withoutTenancy(function () use ($publicId) {
            $code = EquipmentQrCode::where('public_id', $publicId)->where('is_active', true)->first();
            abort_unless($code, 404);
            $company = Company::find($code->company_id);
            abort_unless($company && $company->status === 'active', 404);
            $e = Equipment::with('category:id,name')->find($code->equipment_id);
            abort_unless($e && $e->status !== 'scrapped', 404);

            return [$code, $company, $e];
        });
    }
}
