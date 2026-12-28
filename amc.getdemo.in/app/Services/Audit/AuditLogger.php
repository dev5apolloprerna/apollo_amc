<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Append-only audit trail. Actor and company default to the current request
 * context; jobs and auth flows may pass them explicitly.
 */
class AuditLogger
{
    private const REDACT = ['password', 'token', 'token_hash', 'secret', 'refresh_token'];

    public function __construct(private readonly TenantContext $tenant) {}

    /**
     * @param  array{company_id?:?int,actor_type?:string,actor_id?:?int,old?:array,new?:array,context?:array}  $opts
     */
    public function record(string $action, ?Model $subject = null, array $opts = []): AuditLog
    {
        $request = request();
        $admin = $request?->attributes->get('platform_admin');
        $user = $this->tenant->user();

        $actorType = $opts['actor_type'] ?? ($admin ? 'admin' : ($user ? 'user' : 'system'));
        $actorId = array_key_exists('actor_id', $opts) ? $opts['actor_id'] : ($admin?->id ?? $user?->id);

        return AuditLog::create([
            'company_id' => array_key_exists('company_id', $opts) ? $opts['company_id'] : $this->tenant->companyId(),
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'action' => $action,
            'auditable_type' => $subject ? class_basename($subject) : null,
            'auditable_id' => $subject?->getKey(),
            'old_values' => isset($opts['old']) ? $this->redact($opts['old']) : null,
            'new_values' => isset($opts['new']) ? $this->redact($opts['new']) : null,
            'context' => $opts['context'] ?? null,
            'ip' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 500, '') : null,
        ]);
    }

    private function redact(array $values): array
    {
        foreach ($values as $k => $v) {
            if (in_array($k, self::REDACT, true)) {
                $values[$k] = '[redacted]';
            } elseif (is_array($v)) {
                $values[$k] = $this->redact($v);
            }
        }

        return $values;
    }
}
