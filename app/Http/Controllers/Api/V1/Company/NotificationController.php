<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Notification;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Models\NotificationTemplate;
use App\Services\Notifications\NotificationService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** In-app inbox, notification settings, templates and delivery log. */
class NotificationController extends Controller
{
    public function __construct(private readonly TenantContext $tenant, private readonly NotificationService $service) {}

    // ---- inbox (every signed-in user)

    public function inbox(Request $request): JsonResponse
    {
        $q = $this->mine()->when($request->boolean('unread'), fn ($w) => $w->whereNull('read_at'))->latest('id');

        return ApiResponse::paginated($q->paginate(min(50, $this->perPage())), fn (Notification $n) => [
            'id' => $n->id, 'event_key' => $n->event_key, 'title' => $n->title, 'body' => $n->body, 'action_url' => $n->action_url,
            'read' => $n->read_at !== null, 'created_at' => $n->created_at?->toIso8601String(),
        ], 'OK', ['unread' => $this->mine()->whereNull('read_at')->count()]);
    }

    public function unread(): JsonResponse
    {
        return ApiResponse::ok(['unread' => $this->mine()->whereNull('read_at')->count()]);
    }

    public function read(int $id): JsonResponse
    {
        $this->mine()->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);

        return ApiResponse::ok(null, 'Marked as read.');
    }

    public function readAll(): JsonResponse
    {
        $n = $this->mine()->whereNull('read_at')->update(['read_at' => now()]);

        return ApiResponse::ok(['updated' => $n], 'All marked as read.');
    }

    // ---- settings (notifications.manage)

    public function settings(): JsonResponse
    {
        $cid = $this->tenant->companyId();
        $prefs = NotificationPreference::whereNull('user_id')->get()->mapWithKeys(fn ($p) => [$p->event_key.'|'.$p->channel => $p->enabled]);
        $templates = NotificationTemplate::where('company_id', $cid)->get()->keyBy('event_key');

        return ApiResponse::ok(collect(NotificationService::EVENTS)->map(function ($def, $key) use ($prefs, $templates, $cid) {
            [$subject, $body] = $this->service->render($cid, $key, 'email', [], $def);
            $raw = $templates->get($key) ?? NotificationTemplate::whereNull('company_id')->where('event_key', $key)->where('channel', 'email')->first();

            return [
                'event_key' => $key, 'label' => $def['label'], 'audience' => $def['audience'],
                'channels' => collect($def['channels'])->map(fn ($ch) => ['channel' => $ch, 'enabled' => $prefs[$key.'|'.$ch] ?? true])->values(),
                'subject' => $raw?->subject ?? $def['subject'], 'body' => $raw?->body ?? $def['body'], 'customised' => $templates->has($key),
                'variables' => array_values(array_unique(array_merge(self::vars($def['subject'].' '.$def['body']), self::vars(($raw?->subject ?? '').' '.($raw?->body ?? ''))))),
            ];
        })->values());
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $d = $request->validate(['preferences' => ['required', 'array', 'max:100'], 'preferences.*.event_key' => ['required', Rule::in(array_keys(NotificationService::EVENTS))],
            'preferences.*.channel' => ['required', Rule::in(['email', 'in_app', 'whatsapp', 'sms', 'push'])], 'preferences.*.enabled' => ['required', 'boolean']]);
        foreach ($d['preferences'] as $p) {
            NotificationPreference::updateOrCreate(['user_id' => null, 'event_key' => $p['event_key'], 'channel' => $p['channel']], ['enabled' => $p['enabled']]);
        }

        return ApiResponse::ok(null, 'Notification settings saved.');
    }

    public function updateTemplate(Request $request, string $event): JsonResponse
    {
        abort_unless(isset(NotificationService::EVENTS[$event]), 404);
        $d = $request->validate(['subject' => ['required', 'string', 'max:255'], 'body' => ['required', 'string', 'max:5000'], 'reset' => ['nullable', 'boolean']]);
        $cid = $this->tenant->companyId();
        if (! empty($d['reset'])) {
            NotificationTemplate::where('company_id', $cid)->where('event_key', $event)->delete();

            return ApiResponse::ok(null, 'Template reset to the Apollo default.');
        }
        NotificationTemplate::updateOrCreate(['company_id' => $cid, 'event_key' => $event, 'channel' => 'email'],
            ['name' => NotificationService::EVENTS[$event]['label'], 'subject' => $d['subject'], 'body' => $d['body'], 'is_active' => true, 'variables' => self::vars($d['subject'].' '.$d['body'])]);

        return ApiResponse::ok(null, 'Template saved.');
    }

    public function logs(Request $request): JsonResponse
    {
        $q = NotificationLog::where('company_id', $this->tenant->companyId())
            ->when($request->filled('status'), fn ($w) => $w->where('status', $request->input('status')))
            ->when($request->filled('channel'), fn ($w) => $w->where('channel', $request->input('channel')))
            ->with('notification:id,event_key,title')->latest('id');

        return ApiResponse::paginated($q->paginate($this->perPage()), fn (NotificationLog $l) => [
            'id' => $l->id, 'channel' => $l->channel, 'recipient' => $l->recipient, 'status' => $l->status, 'skip_reason' => $l->skip_reason,
            'error' => $l->error, 'title' => $l->notification?->title, 'created_at' => $l->created_at?->toIso8601String(), 'sent_at' => $l->sent_at?->toIso8601String(),
        ]);
    }

    private function mine()
    {
        return Notification::where('company_id', $this->tenant->companyId())->where('recipient_type', 'user')->where('recipient_id', $this->tenant->user()?->id ?? 0);
    }

    private static function vars(string $text): array
    {
        preg_match_all('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', $text, $m);

        return array_values(array_unique($m[1]));
    }
}
