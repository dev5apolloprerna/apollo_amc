<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Services\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** Company profile, branding and preferences — /api/v1/company */
class CompanyController extends Controller
{
    public const DATE_FORMATS = ['d/m/Y', 'd-m-Y', 'Y-m-d', 'm/d/Y', 'd M Y'];

    public function __construct(private readonly TenantContext $tenant, private readonly AuditLogger $audit) {}

    public function show(): JsonResponse
    {
        return ApiResponse::ok($this->payload($this->tenant->company()->fresh()));
    }

    public function update(Request $request): JsonResponse
    {
        $company = $this->tenant->company();
        $d = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:20'],
            'website' => ['nullable', 'url', 'max:255'],
            'gstin' => ['nullable', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', Rule::unique('companies', 'gstin')->ignore($company->id)],
            'industry_code' => ['nullable', Rule::exists('industry_templates', 'code')],
            'address' => ['nullable', 'array'],
            'address.line1' => ['nullable', 'string', 'max:255'],
            'address.line2' => ['nullable', 'string', 'max:255'],
            'address.city' => ['nullable', 'string', 'max:100'],
            'address.state' => ['nullable', 'string', 'max:100'],
            'address.pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],
            'state_code' => ['nullable', 'regex:/^\d{2}$/'],
            'timezone' => ['required', 'timezone:all'],
            'currency' => ['required', Rule::in(['INR'])],
            'fy_start_month' => ['required', 'integer', 'min:1', 'max:12'],
            'date_format' => ['required', Rule::in(self::DATE_FORMATS)],
            'notification_channels' => ['nullable', 'array'],
            'notification_channels.*' => [Rule::in(['email', 'whatsapp', 'sms'])],
            'settings' => ['nullable', 'array'],
            'settings.invoice_prefix' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-\/]*$/'],
            'settings.invoice_terms' => ['nullable', 'string', 'max:2000'],
            'settings.bank_details' => ['nullable', 'string', 'max:1000'],
            'settings.pdf_footer' => ['nullable', 'string', 'max:500'],
            'settings.default_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
        ], ['gstin.regex' => 'Enter a valid 15-character GSTIN.']);

        $before = $company->only(['name', 'gstin', 'state_code', 'timezone']);
        $company->fill(collect($d)->except('settings')->all())->save();
        foreach ($d['settings'] ?? [] as $key => $value) {
            CompanySetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->audit->record('company.updated', $company, ['old' => $before, 'new' => $company->only(array_keys($before))]);

        return ApiResponse::ok($this->payload($company->fresh()), 'Company profile saved.');
    }

    public function uploadLogo(Request $request): JsonResponse
    {
        $request->validate(['logo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000']]);
        $company = $this->tenant->company();
        if ($company->logo_path) {
            Storage::disk('local')->delete($company->logo_path);
        }
        $path = $request->file('logo')->storeAs('logos', $company->public_id.'-'.time().'.'.$request->file('logo')->extension(), 'local');
        $company->forceFill(['logo_path' => $path])->save();

        return ApiResponse::ok(['logo_url' => self::logoUrl($company)], 'Logo updated.');
    }

    /** Public: GET /api/v1/public/company-logo/{publicId} (logos appear on PDFs and the login screen). */
    public function logo(string $publicId): Response
    {
        $company = Company::where('public_id', $publicId)->first();
        abort_unless($company && $company->logo_path && Storage::disk('local')->exists($company->logo_path), 404);

        return Storage::disk('local')->response($company->logo_path, null, ['Cache-Control' => 'public, max-age=86400']);
    }

    public static function logoUrl(Company $company): ?string
    {
        return $company->logo_path ? url('/api/v1/public/company-logo/'.$company->public_id).'?v='.$company->updated_at?->timestamp : null;
    }

    private function payload(Company $c): array
    {
        return [
            'public_id' => $c->public_id,
            'name' => $c->name,
            'email' => $c->email,
            'phone' => $c->phone,
            'website' => $c->website,
            'gstin' => $c->gstin,
            'industry_code' => $c->industry_code,
            'address' => $c->address ?? [],
            'state_code' => $c->state_code,
            'timezone' => $c->timezone,
            'currency' => $c->currency,
            'fy_start_month' => $c->fy_start_month,
            'date_format' => $c->date_format,
            'notification_channels' => $c->notification_channels ?? ['email'],
            'logo_url' => self::logoUrl($c),
            'settings' => CompanySetting::pluck('value', 'key'),
            'date_formats' => self::DATE_FORMATS,
        ];
    }
}
