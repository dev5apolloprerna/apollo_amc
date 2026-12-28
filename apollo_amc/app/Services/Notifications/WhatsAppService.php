<?php

namespace App\Services\Notifications;

use App\Exceptions\ApiException;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\WhatsappMessageLog;
use App\Services\Billing\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * WhatsApp Business Cloud API (Meta). Each company connects its own number:
 * phone number id + permanent access token (+ app secret for webhooks).
 * Only pre-approved message templates can be sent to customers, so every
 * event is mapped to a template name and an ordered list of variables.
 */
class WhatsAppService
{
    public const SETTING_KEY = 'whatsapp';

    public function __construct(private readonly TenantContext $tenant, private readonly SubscriptionService $subs) {}

    /** Raw settings (secrets still encrypted). */
    public function settings(int $companyId): array
    {
        $v = CompanySetting::withoutGlobalScope('company')->where('company_id', $companyId)->where('key', self::SETTING_KEY)->value('value');

        return is_array($v) ? $v : [];
    }

    public function save(Company $company, array $d): array
    {
        $cur = $this->settings($company->id);
        $next = array_merge($cur, array_intersect_key($d, array_flip(['enabled', 'phone_number_id', 'business_account_id', 'language'])));
        if (! empty($d['access_token'])) {
            $next['token'] = Crypt::encryptString(trim($d['access_token']));
        }
        if (! empty($d['app_secret'])) {
            $next['app_secret'] = Crypt::encryptString(trim($d['app_secret']));
        }
        $next['verify_token'] ??= Str::random(32);
        $next['language'] = $next['language'] ?? 'en';

        if (! empty($next['enabled'])) {
            if (empty($next['phone_number_id']) || empty($next['token'])) {
                throw ApiException::validation(['access_token' => ['Enter the phone number ID and access token before turning WhatsApp on.']]);
            }
            $info = $this->verify($next['phone_number_id'], Crypt::decryptString($next['token']));
            $next['display_phone'] = $info['display_phone_number'] ?? null;
            $next['verified_name'] = $info['verified_name'] ?? null;
        }
        $this->tenant->runAs($company, fn () => CompanySetting::updateOrCreate(['key' => self::SETTING_KEY], ['value' => $next]));

        return $next;
    }

    /** Ready to send for this company: switched on, credentials present, plan includes WhatsApp. */
    public function ready(Company $company): bool
    {
        $s = $this->settings($company->id);

        return ! empty($s['enabled']) && ! empty($s['phone_number_id']) && ! empty($s['token']) && $this->subs->hasFeature($company, 'whatsapp');
    }

    /** E.164 without "+": 9876543210 → 919876543210. */
    public static function normalize(?string $phone): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);
        if ($d === '') {
            return null;
        }
        $d = ltrim($d, '0');
        if (strlen($d) === 10 && preg_match('/^[6-9]/', $d)) {
            $d = '91'.$d;
        }

        return strlen($d) >= 11 && strlen($d) <= 15 ? $d : null;
    }

    /**
     * Send an approved template. Returns the WhatsApp message id.
     *
     * @param  list<string>  $params  body variables in template order
     */
    public function sendTemplate(Company $company, string $to, string $template, ?string $language, array $params, ?int $notificationLogId = null): string
    {
        $s = $this->settings($company->id);
        $phone = self::normalize($to) ?? throw new \RuntimeException('Invalid mobile number.');
        $components = $params ? [['type' => 'body', 'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => mb_substr((string) ($p ?? '-') ?: '-', 0, 1024)], $params)]] : [];
        $payload = ['messaging_product' => 'whatsapp', 'to' => $phone, 'type' => 'template',
            'template' => array_filter(['name' => $template, 'language' => ['code' => $language ?: ($s['language'] ?? 'en')], 'components' => $components ?: null])];
        $log = WhatsappMessageLog::create(['company_id' => $company->id, 'notification_log_id' => $notificationLogId, 'to_phone' => $phone, 'template_name' => $template,
            'direction' => 'outbound', 'status' => 'queued', 'billable' => true, 'payload' => ['template' => $template, 'params' => $params]]);
        try {
            $res = $this->http(Crypt::decryptString($s['token'] ?? ''))->post(rtrim((string) config('apollo.whatsapp.graph_url'), '/').'/'.$s['phone_number_id'].'/messages', $payload);
        } catch (ConnectionException $e) {
            $log->forceFill(['status' => 'failed', 'error' => 'Could not reach WhatsApp: '.$e->getMessage()])->save();
            throw new \RuntimeException('Could not reach WhatsApp (check internet / SSL).');
        }
        if ($res->failed()) {
            $msg = $res->json('error.error_user_msg') ?? $res->json('error.message') ?? ('HTTP '.$res->status());
            $log->forceFill(['status' => 'failed', 'error' => mb_substr((string) $msg, 0, 1000)])->save();
            throw new \RuntimeException((string) $msg);
        }
        $id = (string) $res->json('messages.0.id');
        $log->forceFill(['status' => 'sent', 'provider_message_id' => $id ?: null])->save();

        return $id;
    }

    /** Check credentials against Meta; returns the phone number's display info. */
    public function verify(string $phoneNumberId, string $token): array
    {
        try {
            $res = $this->http($token)->get(rtrim((string) config('apollo.whatsapp.graph_url'), '/').'/'.$phoneNumberId, ['fields' => 'display_phone_number,verified_name,quality_rating']);
        } catch (ConnectionException $e) {
            throw ApiException::validation(['access_token' => ['Could not reach WhatsApp (graph.facebook.com). Check the internet connection. On a local PC behind antivirus, set WHATSAPP_LOCAL_SKIP_SSL_VERIFY=true.']]);
        }
        if ($res->failed()) {
            throw ApiException::validation(['access_token' => ['WhatsApp rejected these details: '.($res->json('error.message') ?? 'HTTP '.$res->status())]]);
        }

        return (array) $res->json();
    }

    /** @return array{sent:int, delivered:int, read:int, failed:int, total:int} this calendar month */
    public function usage(int $companyId): array
    {
        $rows = WhatsappMessageLog::withoutGlobalScope('company')->where('company_id', $companyId)->where('direction', 'outbound')
            ->where('created_at', '>=', now()->startOfMonth())->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return ['sent' => (int) ($rows['sent'] ?? 0), 'delivered' => (int) ($rows['delivered'] ?? 0), 'read' => (int) ($rows['read'] ?? 0),
            'failed' => (int) ($rows['failed'] ?? 0), 'total' => (int) $rows->sum()];
    }

    private function http(string $token): PendingRequest
    {
        $req = Http::withToken($token)->acceptJson()->timeout((int) config('apollo.whatsapp.timeout', 15));
        if (app()->environment('local') && config('apollo.whatsapp.local_skip_ssl_verify')) {
            $req = $req->withoutVerifying();
        }

        return $req;
    }
}
