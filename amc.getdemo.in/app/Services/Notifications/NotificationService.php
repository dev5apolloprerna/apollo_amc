<?php

namespace App\Services\Notifications;

use App\Mail\TemplateMail;
use App\Models\Company;
use App\Models\Notification;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Models\NotificationTemplate;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends event notifications by email and in-app, using the company's own
 * template when it has one, else Apollo's default. Every attempt is logged;
 * a dedupe key makes reminders idempotent (the daily job can run many times).
 * Never throws — a failed email must not break the business action.
 */
class NotificationService
{
    /**
     * Event catalogue: who it is for, default channels and fallback wording.
     * Templates in the database (company first, then global) override the wording.
     */
    public const EVENTS = [
        'technician.assigned' => ['label' => 'Job assigned to technician', 'audience' => 'staff', 'channels' => ['in_app', 'email'],
            'subject' => 'New job {{job_no}} on {{scheduled_date}}', 'body' => 'You have been assigned {{job_no}} for {{customer_name}} at {{location}} on {{scheduled_date}}.'],
        'service.upcoming' => ['label' => 'Visit reminder to customer (day before)', 'audience' => 'customer', 'channels' => ['email'],
            'subject' => 'Maintenance visit on {{scheduled_date}}', 'body' => 'Dear {{customer_name}}, our technician will visit on {{scheduled_date}} for scheduled maintenance ({{visit_no}}).'],
        'service.completed' => ['label' => 'Service completed (to customer)', 'audience' => 'customer', 'channels' => ['email'],
            'subject' => 'Service completed – report {{report_no}}', 'body' => 'Dear {{customer_name}}, the service visit {{visit_no}} is complete. Report: {{report_no}}.'],
        'service.overdue' => ['label' => 'Visit overdue (to technician)', 'audience' => 'staff', 'channels' => ['in_app'],
            'subject' => 'Overdue visit {{visit_no}}', 'body' => 'Visit {{visit_no}} for {{customer_name}} planned on {{scheduled_date}} is overdue.'],
        'complaint.created' => ['label' => 'Complaint registered (to customer)', 'audience' => 'customer', 'channels' => ['email'],
            'subject' => 'Complaint {{complaint_no}} registered', 'body' => 'Dear {{customer_name}}, we have registered your complaint {{complaint_no}}. Our team will contact you shortly.'],
        'complaint.escalated' => ['label' => 'Complaint past its deadline (to managers)', 'audience' => 'staff', 'channels' => ['in_app', 'email'],
            'subject' => 'Complaint {{complaint_no}} is past its deadline', 'body' => 'Complaint {{complaint_no}} ({{priority}}) for {{customer_name}} has passed its response deadline.'],
        'amc.expiring' => ['label' => 'AMC expiring (to customer, 30 and 7 days before)', 'audience' => 'customer', 'channels' => ['email'],
            'subject' => 'Your AMC {{contract_no}} expires on {{end_date}}', 'body' => 'Dear {{customer_name}}, your maintenance contract {{contract_no}} expires on {{end_date}}. Please contact us to renew.'],
        'amc.expired' => ['label' => 'AMC expired (to customer)', 'audience' => 'customer', 'channels' => ['email'],
            'subject' => 'Your AMC {{contract_no}} has expired', 'body' => 'Dear {{customer_name}}, your maintenance contract {{contract_no}} expired on {{end_date}}.'],
        'renewal.followup_due' => ['label' => 'Renewal follow-up due (to owner of the renewal)', 'audience' => 'staff', 'channels' => ['in_app', 'email'],
            'subject' => 'Renewal follow-up due: {{customer_name}}', 'body' => 'Follow up with {{customer_name}} about renewing {{contract_no}} (ends {{end_date}}).'],
        'quotation.sent' => ['label' => 'Quotation sent (to customer)', 'audience' => 'customer', 'channels' => ['email'],
            'subject' => 'Quotation {{quotation_no}} from {{company_name}}', 'body' => 'Dear {{customer_name}}, please find quotation {{quotation_no}} for {{amount}}, valid until {{valid_until}}. View and accept it online:'],
        'invoice.issued' => ['label' => 'Invoice issued (to customer)', 'audience' => 'customer', 'channels' => ['email'],
            'subject' => 'Invoice {{invoice_no}} from {{company_name}}', 'body' => 'Dear {{customer_name}}, invoice {{invoice_no}} for {{amount}} has been issued. Due date: {{due_date}}.'],
        'payment.received' => ['label' => 'Payment receipt (to customer)', 'audience' => 'customer', 'channels' => ['email'],
            'subject' => 'Payment received – {{receipt_no}}', 'body' => 'Dear {{customer_name}}, we have received {{amount}} on {{payment_date}} ({{reference}}). Thank you.'],
        'payment.reminder' => ['label' => 'Payment reminder for overdue invoices', 'audience' => 'customer', 'channels' => ['email'],
            'subject' => 'Payment reminder – {{amount}} due', 'body' => 'Dear {{customer_name}}, {{amount}} is pending against {{reference}}. Kindly arrange the payment.'],
    ];

    public function __construct(private readonly TenantContext $tenant) {}

    /**
     * @param  list<array{type:'user'|'customer', id:?int, email:?string, name?:?string}>  $recipients
     * @param  array<string, scalar|null>  $vars
     * @param  string|null  $ref  stable reference for de-duplication (e.g. "visit:12:2026-12-09")
     */
    public function notify(string $event, array $recipients, array $vars, ?string $ref = null, ?string $actionUrl = null, ?Company $company = null): void
    {
        try {
            $company ??= $this->tenant->company();
            $def = self::EVENTS[$event] ?? null;
            if (! $company || ! $def) {
                return;
            }
            $vars += ['company_name' => $company->name];
            $channels = $def['channels'];
            $wa = $this->whatsappMapping($company->id, $event);
            if ($wa && app(WhatsAppService::class)->ready($company)) {
                $channels[] = 'whatsapp';
            }
            foreach ($channels as $channel) {
                if (! $this->enabled($company->id, $event, $channel)) {
                    continue;
                }
                if ($channel === 'whatsapp') {
                    foreach ($recipients as $r) {
                        $this->deliverWhatsApp($company, $event, $r, $wa, $vars, $ref);
                    }

                    continue;
                }
                [$subject, $body] = $this->render($company->id, $event, $channel, $vars, $def);
                foreach ($recipients as $r) {
                    $this->deliver($company, $event, $channel, $r, $subject, $body, $ref, $actionUrl, $vars);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Notification failed', ['event' => $event, 'error' => $e->getMessage()]);
        }
    }

    public function enabled(int $companyId, string $event, string $channel): bool
    {
        $pref = NotificationPreference::withoutGlobalScope('company')->where('company_id', $companyId)->whereNull('user_id')
            ->where('event_key', $event)->where('channel', $channel)->value('enabled');

        return $pref === null ? true : (bool) $pref;
    }

    /** @return array{0:string,1:string} */
    public function render(int $companyId, string $event, string $channel, array $vars, ?array $def = null): array
    {
        $def ??= self::EVENTS[$event];
        $tpl = NotificationTemplate::where('event_key', $event)->where('channel', $channel === 'in_app' ? 'email' : $channel)->where('is_active', true)
            ->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'))->orderByRaw('company_id IS NULL')->first();
        $subject = $tpl?->subject ?: $def['subject'];
        $body = $tpl?->body ?: $def['body'];
        $fill = fn (string $s) => preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', fn ($m) => (string) ($vars[$m[1]] ?? ''), $s);

        return [trim($fill($subject)), trim($fill($body))];
    }

    private function deliver(Company $company, string $event, string $channel, array $r, string $subject, string $body, ?string $ref, ?string $url, array $vars): void
    {
        if ($channel === 'in_app' && $r['type'] !== 'user') {
            return;
        }
        $address = $channel === 'email' ? ($r['email'] ?? null) : ($r['type'].':'.($r['id'] ?? ''));
        $dedupe = $ref ? substr(hash('sha256', implode('|', [$company->id, $event, $channel, $r['type'], $r['id'] ?? '', $address ?? '', $ref])), 0, 64) : null;
        $log = new NotificationLog(['company_id' => $company->id, 'channel' => $channel, 'recipient' => mb_substr($address ?: ($r['type'].' #'.($r['id'] ?? '?')), 0, 255),
            'status' => 'queued', 'dedupe_key' => $dedupe, 'attempts' => 0]);
        try {
            $log->save();
        } catch (QueryException) {
            return; // already sent for this reference
        }

        try {
            if ($channel === 'in_app') {
                $n = Notification::create(['company_id' => $company->id, 'recipient_type' => 'user', 'recipient_id' => $r['id'], 'event_key' => $event,
                    'title' => mb_substr($subject, 0, 255), 'body' => $body, 'data' => array_filter($vars, fn ($v) => is_scalar($v)), 'action_url' => $url]);
                $log->forceFill(['notification_id' => $n->id, 'status' => 'delivered', 'provider' => 'in_app', 'attempts' => 1, 'sent_at' => now(), 'delivered_at' => now()])->save();
                // Also to the user's phone(s) when the mobile app is installed and push is configured.
                try {
                    app(PushService::class)->toUser((int) $r['id'], $company->id, $subject, $body, ['event' => $event, 'notification_id' => $n->id, 'url' => (string) $url]);
                } catch (\Throwable $e) {
                    Log::info('Push skipped', ['error' => $e->getMessage()]);
                }

                return;
            }
            if (! $address || ! filter_var($address, FILTER_VALIDATE_EMAIL)) {
                $log->forceFill(['status' => 'skipped', 'skip_reason' => 'no_email'])->save();

                return;
            }
            Mail::to($address, $r['name'] ?? null)->send(new TemplateMail($subject, $body, $company->name, $url, $company->email));
            $log->forceFill(['status' => 'sent', 'provider' => config('mail.default'), 'attempts' => 1, 'sent_at' => now()])->save();
        } catch (\Throwable $e) {
            $log->forceFill(['status' => 'failed', 'attempts' => 1, 'error' => mb_substr($e->getMessage(), 0, 1000)])->save();
        }
    }

    /** Company mapping of an event to an approved WhatsApp template: [name, language, params[]]. */
    public function whatsappMapping(int $companyId, string $event): ?array
    {
        $t = NotificationTemplate::where('company_id', $companyId)->where('event_key', $event)->where('channel', 'whatsapp')->where('is_active', true)->first();
        if (! $t || ! $t->whatsapp_template_name) {
            return null;
        }
        $v = (array) ($t->variables ?? []);

        return ['name' => $t->whatsapp_template_name, 'language' => $v['language'] ?? null, 'params' => array_values((array) ($v['params'] ?? []))];
    }

    private function deliverWhatsApp(Company $company, string $event, array $r, array $wa, array $vars, ?string $ref): void
    {
        $phone = WhatsAppService::normalize($r['phone'] ?? null);
        $dedupe = $ref ? substr(hash('sha256', implode('|', [$company->id, $event, 'whatsapp', $r['type'], $r['id'] ?? '', $phone ?? '', $ref])), 0, 64) : null;
        $log = new NotificationLog(['company_id' => $company->id, 'channel' => 'whatsapp', 'recipient' => $phone ?: ($r['type'].' #'.($r['id'] ?? '?')),
            'status' => 'queued', 'dedupe_key' => $dedupe, 'attempts' => 0, 'provider' => 'whatsapp_cloud']);
        try {
            $log->save();
        } catch (QueryException) {
            return;
        }
        if (! $phone) {
            $log->forceFill(['status' => 'skipped', 'skip_reason' => 'no_mobile'])->save();

            return;
        }
        try {
            $id = app(WhatsAppService::class)->sendTemplate($company, $phone, $wa['name'], $wa['language'], array_map(fn ($k) => (string) ($vars[$k] ?? ''), $wa['params']), $log->id);
            $log->forceFill(['status' => 'sent', 'provider_message_id' => $id ?: null, 'attempts' => 1, 'sent_at' => now()])->save();
        } catch (\Throwable $e) {
            $log->forceFill(['status' => 'failed', 'attempts' => 1, 'error' => mb_substr($e->getMessage(), 0, 1000)])->save();
        }
    }

    // ---- recipient helpers

    /** @return list<array{type:'customer', id:int, email:?string, name:?string}> */
    public static function customer(\App\Models\Customer $c): array
    {
        $email = $c->email;
        if (! $email) {
            $email = \App\Models\CustomerContact::where('customer_id', $c->id)->where('email_opt_in', true)->whereNotNull('email')->orderByDesc('is_primary')->value('email');
        }

        return [['type' => 'customer', 'id' => $c->id, 'email' => $email, 'name' => $c->contact_person ?: $c->name, 'phone' => $c->mobile]];
    }

    /** @return list<array{type:'user', id:int, email:?string, name:?string}> */
    public static function users(iterable $users): array
    {
        $out = [];
        foreach ($users as $u) {
            if ($u) {
                $out[] = ['type' => 'user', 'id' => $u->id, 'email' => $u->email, 'name' => $u->name, 'phone' => $u->mobile ?? null];
            }
        }

        return $out;
    }

    /** Active members holding a permission (e.g. managers for escalations). */
    public static function usersWithPermission(int $companyId, string $permission): array
    {
        $perm = app(\App\Services\Rbac\PermissionService::class);
        $members = \App\Models\CompanyMembership::with('user:id,name,email,mobile')->where('company_id', $companyId)->where('status', 'active')->get();

        return self::users($members->filter(fn ($m) => $perm->membershipHas($m, $permission))->map(fn ($m) => $m->user));
    }
}
