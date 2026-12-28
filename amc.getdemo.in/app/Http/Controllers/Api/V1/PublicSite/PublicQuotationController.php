<?php

namespace App\Http\Controllers\Api\V1\PublicSite;

use App\Http\Controllers\Api\V1\Company\CompanyController;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Company;
use App\Models\Quotation;
use App\Services\Commercial\CommercialPdf;
use App\Services\Commercial\QuotationService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Customer-facing quotation page (link in the email): view, download, accept or decline. */
class PublicQuotationController extends Controller
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function show(string $publicId): JsonResponse
    {
        [$q, $company] = $this->resolve($publicId);

        return $this->tenant->runAs($company, function () use ($q, $company) {
            if (in_array($q->status, ['sent'], true)) {
                $q->forceFill(['status' => 'viewed', 'viewed_at' => now()])->save();
            }
            $q->load(['customer:id,name,company_name', 'quotationItems' => fn ($i) => $i->orderBy('sort_order')]);
            $expired = $q->valid_until->toDateString() < now($company->timezone)->toDateString();

            return ApiResponse::ok([
                'company' => ['name' => $company->name, 'phone' => $company->phone, 'email' => $company->email, 'gstin' => $company->gstin, 'logo_url' => CompanyController::logoUrl($company)],
                'quotation_no' => $q->quotation_no, 'status' => $expired && in_array($q->status, ['sent', 'viewed'], true) ? 'expired' : $q->status,
                'quotation_date' => $q->quotation_date->toDateString(), 'valid_until' => $q->valid_until->toDateString(), 'customer' => $q->customer?->company_name ?: $q->customer?->name,
                'pricing_mode' => $q->pricing_mode, 'discount' => $q->discount, 'taxable_amount' => $q->taxable_amount, 'cgst' => $q->cgst, 'sgst' => $q->sgst, 'igst' => $q->igst,
                'tax_amount' => $q->tax_amount, 'grand_total' => $q->grand_total, 'terms' => $q->terms,
                'items' => $q->quotationItems->map(fn ($i) => $i->only(['description', 'quantity', 'unit', 'rate', 'discount', 'tax_rate', 'taxable_amount', 'tax_amount', 'total']))->values(),
                'accepted_by_name' => $q->accepted_by_name, 'accepted_at' => $q->accepted_at?->toIso8601String(),
                'can_respond' => ! $expired && in_array($q->status, ['sent', 'viewed'], true),
            ]);
        });
    }

    public function pdf(string $publicId): Response
    {
        [$q, $company] = $this->resolve($publicId);

        return $this->tenant->runAs($company, fn () => CommercialPdf::quotation($q, true));
    }

    public function respond(Request $request, string $publicId): JsonResponse
    {
        $d = $request->validate(['action' => ['required', 'in:accept,reject'], 'name' => ['required_if:action,accept', 'nullable', 'string', 'min:2', 'max:120'],
            'reason' => ['nullable', 'string', 'max:255'], 'agree' => ['required_if:action,accept', 'accepted'], 'website' => ['prohibited']],
            ['agree.accepted' => 'Please confirm you accept the quotation and its terms.', 'name.required_if' => 'Enter your name.']);
        [$q, $company] = $this->resolve($publicId);
        if (! in_array($q->status, ['sent', 'viewed'], true)) {
            return ApiResponse::error('This quotation can no longer be answered online. Please contact '.$company->name.'.', 409);
        }

        return $this->tenant->runAs($company, function () use ($q, $d, $request) {
            $svc = app(QuotationService::class);
            if ($d['action'] === 'accept') {
                $svc->accept($q, $d['name'], $request->ip());

                return ApiResponse::ok(null, 'Thank you — the quotation has been accepted. The team will be in touch.');
            }
            $svc->reject($q, $d['reason'] ?? null);

            return ApiResponse::ok(null, 'Thank you for letting us know.');
        });
    }

    /** @return array{0: Quotation, 1: Company} */
    private function resolve(string $publicId): array
    {
        abort_unless(preg_match('/^[0-9A-Za-z]{26}$/', $publicId) === 1, 404);

        return $this->tenant->withoutTenancy(function () use ($publicId) {
            $q = Quotation::where('public_id', $publicId)->whereNotIn('status', ['draft'])->first();
            abort_unless($q, 404);
            $company = Company::find($q->company_id);
            abort_unless($company && $company->status === 'active', 404);

            return [$q, $company];
        });
    }
}
