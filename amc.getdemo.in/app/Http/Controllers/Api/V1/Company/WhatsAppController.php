<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\NotificationTemplate;
use App\Models\WhatsappMessageLog;
use App\Services\Billing\SubscriptionService;
use App\Services\Notifications\NotificationService;
use App\Services\Notifications\WhatsAppService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** WhatsApp Business connection, template mapping and test message — /api/v1/whatsapp */
class WhatsAppController extends Controller
{
    public function __construct(private readonly WhatsAppService $wa, private readonly TenantContext $tenant, private readonly SubscriptionService $subs) {}

    public function show(): JsonResponse
    {
        $co = $this->tenant->company();
        $s = $this->wa->settings($co->id);
        $maps = NotificationTemplate::where('company_id', $co->id)->where('channel', 'whatsapp')->get()->keyBy('event_key');

        return ApiResponse::ok([
            'plan_allows' => $this->subs->hasFeature($co, 'whatsapp'),
            'enabled' => (bool) ($s['enabled'] ?? false), 'ready' => $this->wa->ready($co),
            'phone_number_id' => $s['phone_number_id'] ?? null, 'business_account_id' => $s['business_account_id'] ?? null, 'language' => $s['language'] ?? 'en',
            'display_phone' => $s['display_phone'] ?? null, 'verified_name' => $s['verified_name'] ?? null,
            'has_token' => ! empty($s['token']), 'has_app_secret' => ! empty($s['app_secret']),
            'webhook_url' => rtrim((string) config('app.url'), '/').'/api/v1/webhooks/whatsapp/'.$co->public_id,
            'verify_token' => $s['verify_token'] ?? null,
            'usage' => $this->wa->usage($co->id),
            'events' => collect(NotificationService::EVENTS)->map(function ($def, $key) use ($maps) {
                $m = $maps->get($key);
                $v = (array) ($m?->variables ?? []);

                return ['event_key' => $key, 'label' => $def['label'], 'audience' => $def['audience'], 'template_name' => $m?->whatsapp_template_name,
                    'language' => $v['language'] ?? null, 'params' => array_values((array) ($v['params'] ?? [])), 'active' => (bool) ($m?->is_active ?? false),
                    'available' => self::vars($def['subject'].' '.$def['body'].' {{company_name}}')];
            })->values(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $d = $request->validate([
            'enabled' => ['required', 'boolean'], 'phone_number_id' => ['nullable', 'string', 'regex:/^\d{6,25}$/'], 'business_account_id' => ['nullable', 'string', 'regex:/^\d{6,25}$/'],
            'access_token' => ['nullable', 'string', 'min:20', 'max:1000'], 'app_secret' => ['nullable', 'string', 'min:16', 'max:200'], 'language' => ['nullable', 'string', 'max:10', 'regex:/^[a-z]{2}(_[A-Z]{2})?$/'],
        ], ['phone_number_id.regex' => 'The phone number ID is the long number shown in Meta → WhatsApp → API setup.', 'language.regex' => 'Use a code like en, hi or en_US.']);
        if ($d['enabled'] && ! $this->subs->hasFeature($this->tenant->company(), 'whatsapp')) {
            return ApiResponse::error('WhatsApp messages are part of the Business and Enterprise plans. Upgrade to turn them on.', 403, ['plan_limit' => ['whatsapp']]);
        }
        $s = $this->wa->save($this->tenant->company(), $d);

        return ApiResponse::ok(['display_phone' => $s['display_phone'] ?? null], $d['enabled'] ? 'WhatsApp connected'.(! empty($s['display_phone']) ? ' to '.$s['display_phone'] : '').'.' : 'WhatsApp settings saved (switched off).');
    }

    public function mapTemplate(Request $request, string $event): JsonResponse
    {
        abort_unless(isset(NotificationService::EVENTS[$event]), 404);
        $d = $request->validate(['template_name' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/'], 'language' => ['nullable', 'string', 'max:10'],
            'params' => ['nullable', 'array', 'max:10'], 'params.*' => ['string', 'max:40'], 'active' => ['nullable', 'boolean']],
            ['template_name.regex' => 'Template names use lowercase letters, numbers and underscores, exactly as approved in Meta.']);
        $cid = $this->tenant->companyId();
        if (empty($d['template_name'])) {
            NotificationTemplate::where('company_id', $cid)->where('event_key', $event)->where('channel', 'whatsapp')->delete();

            return ApiResponse::ok(null, 'WhatsApp turned off for this event.');
        }
        NotificationTemplate::updateOrCreate(['company_id' => $cid, 'event_key' => $event, 'channel' => 'whatsapp'], [
            'name' => NotificationService::EVENTS[$event]['label'], 'body' => 'WhatsApp template '.$d['template_name'], 'whatsapp_template_name' => $d['template_name'],
            'variables' => ['language' => $d['language'] ?? null, 'params' => array_values($d['params'] ?? [])], 'is_active' => $d['active'] ?? true,
        ]);

        return ApiResponse::ok(null, 'WhatsApp template saved.');
    }

    public function test(Request $request): JsonResponse
    {
        $d = $request->validate(['to' => ['required', 'string', 'max:20'], 'template_name' => ['nullable', 'string', 'max:100'], 'language' => ['nullable', 'string', 'max:10']]);
        $co = $this->tenant->company();
        if (! $this->wa->ready($co)) {
            return ApiResponse::error('Connect and switch on WhatsApp first.', 409);
        }
        if (! WhatsAppService::normalize($d['to'])) {
            return ApiResponse::error('Enter a valid mobile number.', 422, ['to' => ['Enter a valid mobile number.']]);
        }
        try {
            $id = $this->wa->sendTemplate($co, $d['to'], $d['template_name'] ?? 'hello_world', $d['language'] ?? ($d['template_name'] ?? null ? null : 'en_US'), []);
        } catch (\Throwable $e) {
            return ApiResponse::error('WhatsApp did not accept the message: '.$e->getMessage(), 422, ['to' => [$e->getMessage()]]);
        }

        return ApiResponse::ok(['message_id' => $id], 'Test message sent. It should arrive in a few seconds.');
    }

    public function log(Request $request): JsonResponse
    {
        $q = WhatsappMessageLog::where('company_id', $this->tenant->companyId())->when($request->filled('status'), fn ($w) => $w->where('status', $request->input('status')))->latest('id');

        return ApiResponse::paginated($q->paginate($this->perPage()), fn ($l) => ['id' => $l->id, 'to' => $l->to_phone, 'template' => $l->template_name, 'status' => $l->status,
            'error' => $l->error, 'created_at' => $l->created_at?->toIso8601String()]);
    }

    private static function vars(string $text): array
    {
        preg_match_all('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', $text, $m);

        return array_values(array_unique($m[1]));
    }
}
