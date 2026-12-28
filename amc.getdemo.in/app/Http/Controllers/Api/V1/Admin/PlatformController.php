<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\IndustryTemplate;
use App\Models\Plan;
use App\Models\RefreshToken;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SystemSetting;
use App\Services\Admin\PlatformInsights;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\SessionService;
use App\Services\Billing\BillingService;
use App\Services\Billing\InvoicePdfService;
use App\Services\Billing\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Super Admin platform APIs. Runs under jwt:admin + platform (cross-company read).
 */
class PlatformController extends Controller
{
    public function __construct(
        private readonly PlatformInsights $insights,
        private readonly SubscriptionService $subs,
        private readonly AuditLogger $audit,
    ) {}

    // ------------------------------------------------------------ dashboard

    public function dashboard(Request $request): JsonResponse
    {
        $request->validate([
            'range' => ['nullable', Rule::in(['today', 'week', 'month', 'last_month', 'fy', 'custom'])],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'],
            'industry' => ['nullable', 'string', 'max:50'], 'plan' => ['nullable', 'string', 'max:50'],
        ]);

        return ApiResponse::ok($this->insights->dashboard(
            $request->input('range'), $request->input('from'), $request->input('to'),
            $request->input('industry'), $request->input('plan'),
        ));
    }

    // ------------------------------------------------------------ companies

    public function companies(Request $request): JsonResponse
    {
        $request->validate(['state' => ['nullable', 'string', 'max:30'], 'search' => ['nullable', 'string', 'max:100']]);
        $subs = $this->insights->latestSubscriptions();
        $search = trim((string) $request->input('search'));

        $owners = CompanyMembership::with('user:id,name,email,mobile')->where('is_owner', true)->get()->keyBy('company_id');
        $rows = Company::query()
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('gstin', 'like', $like));
            })
            ->when($request->filled('industry'), fn ($q) => $q->where('industry_code', $request->input('industry')))
            ->latest('id')->get()
            ->map(fn (Company $c) => $this->companyRow($c, $subs->get($c->id), $owners->get($c->id)))
            ->when($request->filled('state'), function ($col) use ($request) {
                $st = (string) $request->input('state');
                $group = ['active' => ['active', 'expiring_soon'], 'expired' => ['expired', 'grace_period']][$st] ?? [$st];

                return $col->filter(fn ($r) => in_array($r['state'], $group, true));
            })
            ->when($request->filled('plan'), fn ($col) => $col->filter(fn ($r) => ($r['plan']['code'] ?? null) === $request->input('plan')))
            ->values();

        $per = $this->perPage();
        $page = max(1, (int) $request->integer('page', 1));
        $paginator = new LengthAwarePaginator($rows->forPage($page, $per)->values(), $rows->count(), $per, $page);

        return ApiResponse::paginated($paginator);
    }

    public function company(string $publicId): JsonResponse
    {
        $c = Company::where('public_id', $publicId)->firstOrFail();
        $sub = $this->subs->current($c);
        $owner = CompanyMembership::with('user:id,name,email,mobile,email_verified_at,last_login_at')->where('company_id', $c->id)->where('is_owner', true)->first();

        $payments = SubscriptionPayment::withoutGlobalScope('company')->with('order.planPrice.plan')->where('company_id', $c->id)->latest('id')->limit(20)->get()
            ->map(fn ($p) => [
                'id' => $p->id, 'date' => $p->created_at?->toIso8601String(), 'amount' => $p->amount, 'status' => $p->status,
                'method' => $p->method, 'reference' => $p->gateway_payment_id,
                'plan' => $p->order?->planPrice?->plan?->name, 'cycle' => $p->order?->planPrice?->cycle,
                'invoice' => SubscriptionInvoice::withoutGlobalScope('company')->where('payment_id', $p->id)->first(['id', 'invoice_no']),
            ]);

        return ApiResponse::ok($this->companyRow($c, $sub, $owner) + [
            'address' => $c->address,
            'website' => $c->website,
            'timezone' => $c->timezone,
            'suspension_reason' => $c->suspension_reason,
            'suspended_at' => $c->suspended_at?->toIso8601String(),
            'business' => [
                'employee_count_range' => $c->employee_count_range, 'technician_count_range' => $c->technician_count_range,
                'approx_amc_count' => $c->approx_amc_count, 'service_categories' => $c->service_categories,
                'notification_channels' => $c->notification_channels,
            ],
            'subscription' => $this->subs->summary($c),
            'users' => CompanyMembership::with('user:id,name,email')->where('company_id', $c->id)->get()
                ->map(fn ($m) => ['name' => $m->user?->name, 'email' => $m->user?->email, 'status' => $m->status, 'is_owner' => $m->is_owner]),
            'payments' => $payments,
        ]);
    }

    public function suspend(Request $request, string $publicId, SessionService $sessions): JsonResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $c = Company::where('public_id', $publicId)->firstOrFail();
        if ($c->status === 'suspended') {
            throw ApiException::conflict('Company is already suspended.');
        }
        $old = $c->status;
        $c->forceFill(['status' => 'suspended', 'suspended_at' => now(), 'suspension_reason' => $d['reason']])->save();
        RefreshToken::where('company_id', $c->id)->whereNull('revoked_at')->distinct()->pluck('session_id')
            ->each(fn ($sid) => $sessions->revokeSession($sid, 'company_suspended'));
        $this->audit->record('platform.company_suspended', $c, ['company_id' => $c->id, 'old' => ['status' => $old], 'new' => ['status' => 'suspended', 'reason' => $d['reason']]]);

        return ApiResponse::ok(null, "{$c->name} has been suspended and all its users signed out.");
    }

    public function activate(string $publicId): JsonResponse
    {
        $c = Company::where('public_id', $publicId)->firstOrFail();
        $old = $c->status;
        $c->forceFill(['status' => 'active', 'suspended_at' => null, 'suspension_reason' => null])->save();
        if (! $this->subs->current($c)) {
            $this->subs->startTrial($c);
        }
        $this->audit->record('platform.company_activated', $c, ['company_id' => $c->id, 'old' => ['status' => $old], 'new' => ['status' => 'active']]);

        return ApiResponse::ok(null, "{$c->name} is active.");
    }

    /** Manual extension by Super Admin (e.g. offline payment, goodwill). */
    public function extend(Request $request, string $publicId): JsonResponse
    {
        $d = $request->validate(['days' => ['required', 'integer', 'min:1', 'max:730'], 'reason' => ['required', 'string', 'max:255']]);
        $c = Company::where('public_id', $publicId)->firstOrFail();
        $sub = $this->subs->current($c) ?? $this->subs->startTrial($c);
        $base = $this->subs->dateIn($sub->paid_through, $c)->max($this->subs->today($c)->subDay());
        $to = $base->addDays((int) $d['days']);
        $old = $sub->paid_through?->toDateString();
        $sub->forceFill(['paid_through' => $to->toDateString(), 'grace_until' => $sub->status === 'trial' ? null : $to->addDays($this->subs->graceDays())->toDateString()])->save();
        $this->audit->record('platform.subscription_extended', $sub, ['company_id' => $c->id, 'old' => ['paid_through' => $old], 'new' => ['paid_through' => $to->toDateString(), 'reason' => $d['reason']]]);

        return ApiResponse::ok($this->subs->summary($c), "Extended to {$to->format('d M Y')}.");
    }

    private function companyRow(Company $c, $sub, ?CompanyMembership $owner): array
    {
        return [
            'public_id' => $c->public_id,
            'name' => $c->name,
            'industry_code' => $c->industry_code,
            'gstin' => $c->gstin,
            'email' => $c->email,
            'phone' => $c->phone,
            'state_code' => $c->state_code,
            'status' => $c->status,
            'state' => $this->insights->stateOf($c, $sub),
            'is_sample' => (bool) $c->is_sample,
            'owner' => $owner?->user ? ['name' => $owner->user->name, 'email' => $owner->user->email, 'mobile' => $owner->user->mobile] : null,
            'plan' => $sub?->plan ? ['code' => $sub->plan->code, 'name' => $sub->plan->name] : null,
            'is_trial' => $sub?->status === 'trial',
            'paid_through' => $sub?->paid_through?->toDateString(),
            'created_at' => $c->created_at?->toIso8601String(),
        ];
    }

    // ------------------------------------------------------------ plans & settings

    public function plans(BillingService $billing): JsonResponse
    {
        $plans = Plan::with(['planPrices' => fn ($q) => $q->orderBy('duration_days'), 'planLimits', 'planFeatures'])->orderBy('sort_order')->get()
            ->map(fn (Plan $p) => [
                'id' => $p->id, 'code' => $p->code, 'name' => $p->name, 'description' => $p->description,
                'is_custom' => (bool) $p->is_custom, 'is_public' => (bool) $p->is_public, 'trial_eligible' => (bool) $p->trial_eligible,
                'status' => $p->status, 'sort_order' => $p->sort_order,
                'prices' => $p->planPrices->map(fn ($pp) => [
                    'id' => $pp->id, 'cycle' => $pp->cycle, 'duration_days' => $pp->duration_days, 'inclusive_price' => $pp->inclusive_price,
                    'tax_rate' => $pp->tax_rate, 'status' => $pp->status,
                ])->values(),
                'limits' => $p->planLimits->pluck('value', 'limit_key'),
                'features' => $p->planFeatures->pluck('feature_key')->values(),
            ]);

        return ApiResponse::ok([
            'plans' => $plans,
            'limit_keys' => ['customers', 'active_amcs', 'equipment', 'staff', 'technicians', 'branches', 'storage_mb'],
            'cycles' => BillingService::CYCLE_LABELS,
            'trial' => $this->subs->trialSettings(),
        ]);
    }

    public function updatePlan(Request $request, int $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);
        $d = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'is_public' => ['sometimes', 'boolean'],
            'trial_eligible' => ['sometimes', 'boolean'],
            'prices' => ['sometimes', 'array'],
            'prices.*.cycle' => ['required_with:prices', Rule::in(array_keys(BillingService::CYCLE_LABELS))],
            'prices.*.duration_days' => ['required_with:prices', 'integer', 'min:1', 'max:1095'],
            'prices.*.inclusive_price' => ['required_with:prices', 'numeric', 'min:1', 'max:10000000'],
            'prices.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
            'prices.*.status' => ['nullable', Rule::in(['active', 'inactive'])],
            'limits' => ['sometimes', 'array'],
            'limits.*' => ['integer', 'min:-1'],
            'features' => ['sometimes', 'array'],
            'features.*' => ['string', 'max:60'],
        ]);
        $before = ['name' => $plan->name, 'prices' => $plan->planPrices()->get(['cycle', 'inclusive_price', 'status'])->toArray()];

        DB::transaction(function () use ($plan, $d) {
            $plan->fill(array_intersect_key($d, array_flip(['name', 'description', 'status', 'is_public', 'trial_eligible'])))->save();
            foreach ($d['prices'] ?? [] as $p) {
                $plan->planPrices()->updateOrCreate(['cycle' => $p['cycle']], [
                    'duration_days' => (int) $p['duration_days'],
                    'inclusive_price' => number_format((float) $p['inclusive_price'], 2, '.', ''),
                    'tax_rate' => number_format((float) ($p['tax_rate'] ?? 18), 2, '.', ''),
                    'status' => $p['status'] ?? 'active',
                ]);
            }
            foreach ($d['limits'] ?? [] as $key => $value) {
                $plan->planLimits()->updateOrCreate(['limit_key' => (string) $key], ['value' => (int) $value]);
            }
            if (array_key_exists('features', $d)) {
                $plan->planFeatures()->whereNotIn('feature_key', $d['features'])->delete();
                foreach ($d['features'] as $f) {
                    $plan->planFeatures()->firstOrCreate(['feature_key' => $f]);
                }
            }
        });
        $this->audit->record('platform.plan_updated', $plan, ['company_id' => null, 'old' => $before, 'new' => $d]);

        return ApiResponse::ok(null, 'Plan saved. New prices apply to new orders; existing subscriptions keep their terms until renewal.');
    }

    public function updateTrial(Request $request): JsonResponse
    {
        $d = $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:90'],
            'plan_code' => ['required', Rule::exists('plans', 'code')],
            'limits' => ['required', 'array'],
            'limits.*' => ['integer', 'min:-1'],
        ]);
        $current = $this->subs->trialSettings();
        $setting = SystemSetting::firstOrNew(['key' => 'trial']);
        $setting->fill(['value' => array_merge($current, $d), 'description' => 'Free trial duration, limits and features'])->save();
        $this->audit->record('platform.trial_settings_updated', $setting, ['company_id' => null, 'old' => $current, 'new' => $d]);

        return ApiResponse::ok($setting->value, 'Trial settings saved. They apply to new registrations.');
    }

    // ------------------------------------------------------------ payments & invoices

    public function payments(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', Rule::in(['captured', 'failed', 'refunded', 'authorized', 'partially_refunded'])], 'search' => ['nullable', 'string', 'max:100']]);
        [$start, $end] = $request->filled('range') ? $this->insights->range($request->input('range'), $request->input('from'), $request->input('to')) : [null, null];
        $search = trim((string) $request->input('search'));

        $page = SubscriptionPayment::withoutGlobalScope('company')->with(['order.planPrice.plan'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($start, fn ($q) => $q->whereBetween('created_at', [$start->utc(), $end->utc()]))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereIn('company_id', Company::where('name', 'like', '%'.addcslashes($search, '%_\\').'%')->pluck('id'))
                ->orWhere('gateway_payment_id', $search)))
            ->latest('id')->paginate($this->perPage());

        $companies = Company::whereIn('id', collect($page->items())->pluck('company_id'))->get(['id', 'public_id', 'name'])->keyBy('id');
        $invoices = SubscriptionInvoice::withoutGlobalScope('company')->whereIn('payment_id', collect($page->items())->pluck('id'))->get(['id', 'payment_id', 'invoice_no', 'total_tax'])->keyBy('payment_id');

        return ApiResponse::paginated($page, fn (SubscriptionPayment $p) => [
            'id' => $p->id,
            'date' => $p->created_at?->toIso8601String(),
            'company' => ($c = $companies->get($p->company_id)) ? ['public_id' => $c->public_id, 'name' => $c->name] : null,
            'plan' => $p->order?->planPrice?->plan?->name,
            'cycle' => BillingService::CYCLE_LABELS[$p->order?->planPrice?->cycle] ?? null,
            'amount' => $p->amount,
            'gst' => $invoices->get($p->id)?->total_tax,
            'status' => $p->status,
            'method' => $p->method,
            'reference' => $p->gateway_payment_id,
            'failure_reason' => $p->failure_reason,
            'invoice' => ($i = $invoices->get($p->id)) ? ['id' => $i->id, 'invoice_no' => $i->invoice_no] : null,
        ]);
    }

    public function invoicePdf(int $id, InvoicePdfService $pdf): Response
    {
        return $pdf->download(SubscriptionInvoice::withoutGlobalScope('company')->findOrFail($id));
    }

    public function industries(): JsonResponse
    {
        return ApiResponse::ok(IndustryTemplate::orderBy('sort_order')->get(['code', 'name', 'is_active', 'equipment_categories']));
    }
}
