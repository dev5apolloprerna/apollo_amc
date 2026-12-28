<?php

namespace App\Http\Controllers\Api\V1\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\NotificationLog;
use App\Models\WhatsappMessageLog;
use App\Services\Notifications\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

/**
 * Meta WhatsApp webhook, one URL per company: /api/v1/webhooks/whatsapp/{companyPublicId}
 *  GET  — subscription check (hub.verify_token must match the company's verify token)
 *  POST — delivery statuses (sent / delivered / read / failed), signed with the app secret
 */
class WhatsAppWebhookController extends Controller
{
    private const RANK = ['queued' => 0, 'sent' => 1, 'delivered' => 2, 'read' => 3, 'failed' => 4];

    public function verify(Request $request, string $companyPublicId): Response
    {
        $s = $this->settings($companyPublicId);
        if ($request->query('hub_mode', $request->query('hub.mode')) === 'subscribe'
            && ! empty($s['verify_token']) && hash_equals((string) $s['verify_token'], (string) $request->query('hub_verify_token', $request->query('hub.verify_token')))) {
            return response((string) $request->query('hub_challenge', $request->query('hub.challenge')), 200, ['Content-Type' => 'text/plain']);
        }

        return response('Forbidden', 403);
    }

    public function receive(Request $request, string $companyPublicId): Response
    {
        $s = $this->settings($companyPublicId);
        $secret = ! empty($s['app_secret']) ? Crypt::decryptString($s['app_secret']) : null;
        $sig = (string) $request->header('X-Hub-Signature-256');
        if (! $secret || ! hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), $sig)) {
            return response('Invalid signature', 401);
        }
        $companyId = (int) $s['_company_id'];
        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) ($change['value']['statuses'] ?? []) as $st) {
                    $this->applyStatus($companyId, (string) ($st['id'] ?? ''), (string) ($st['status'] ?? ''), $st['errors'][0]['title'] ?? $st['errors'][0]['message'] ?? null);
                }
            }
        }

        return response('OK', 200);
    }

    private function applyStatus(int $companyId, string $id, string $status, ?string $error): void
    {
        if ($id === '' || ! isset(self::RANK[$status])) {
            return;
        }
        $log = WhatsappMessageLog::where('company_id', $companyId)->where('provider_message_id', $id)->first();
        if (! $log) {
            return;
        }
        // Statuses can arrive out of order; never move backwards (except to failed).
        if ($status !== 'failed' && (self::RANK[$log->status] ?? 0) >= self::RANK[$status]) {
            return;
        }
        $log->forceFill(['status' => $status, 'error' => $error ?? $log->error])->save();
        if ($log->notification_log_id && ($n = NotificationLog::find($log->notification_log_id))) {
            $n->forceFill(array_filter(['status' => $status, 'delivered_at' => in_array($status, ['delivered', 'read'], true) ? ($n->delivered_at ?? now()) : null,
                'error' => $status === 'failed' ? $error : null], fn ($v) => $v !== null))->save();
        }
    }

    /** @return array<string, mixed> company WhatsApp settings + _company_id; 404 when unknown */
    private function settings(string $publicId): array
    {
        abort_unless(preg_match('/^[0-9A-Za-z]{26}$/', $publicId) === 1, 404);
        $company = Company::where('public_id', $publicId)->first();
        abort_unless($company, 404);
        $s = app(WhatsAppService::class)->settings($company->id);
        if (! $s) {
            Log::info('WhatsApp webhook for company without WhatsApp settings', ['company' => $company->id]);
            abort(404);
        }

        return $s + ['_company_id' => $company->id];
    }
}
