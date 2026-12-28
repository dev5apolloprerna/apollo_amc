<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Who did what, when — the company's audit trail (read-only) — /api/v1/activity-log */
class ActivityLogController extends Controller
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));
        $q = AuditLog::where('company_id', $this->tenant->companyId())
            ->when($request->filled('user_id'), fn ($w) => $w->where('actor_type', 'user')->where('actor_id', $request->integer('user_id')))
            ->when($request->filled('area'), fn ($w) => $w->where('action', 'like', $this->like((string) $request->input('area')).'%'))
            ->when($request->filled('from'), fn ($w) => $w->where('created_at', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn ($w) => $w->where('created_at', '<=', $request->date('to')->endOfDay()))
            ->when($search !== '', fn ($w) => $w->where(fn ($x) => $x->where('action', 'like', '%'.$this->like($search).'%')->orWhere('auditable_type', 'like', '%'.$this->like($search).'%')))
            ->orderByDesc('id');
        $page = $q->paginate($this->perPage());
        $users = User::whereIn('id', collect($page->items())->where('actor_type', 'user')->pluck('actor_id')->unique())->pluck('name', 'id');

        return ApiResponse::paginated($page, fn (AuditLog $l) => [
            'id' => $l->id, 'action' => $l->action, 'area' => explode('.', $l->action)[0],
            'actor' => $l->actor_type === 'user' ? ($users[$l->actor_id] ?? 'Deleted user') : ($l->actor_type === 'admin' ? 'Apollo support' : 'System'),
            'record' => $l->auditable_type ? $l->auditable_type.' #'.$l->auditable_id : null,
            'changes' => self::summarise($l->old_values, $l->new_values), 'ip' => $l->ip, 'created_at' => $l->created_at?->toIso8601String(),
        ]);
    }

    /** Short "field: old → new" text; secrets are already redacted by the logger. */
    private static function summarise(?array $old, ?array $new): ?string
    {
        $parts = [];
        foreach (array_unique(array_merge(array_keys($old ?? []), array_keys($new ?? []))) as $k) {
            $o = $old[$k] ?? null;
            $n = $new[$k] ?? null;
            $fmt = fn ($v) => is_scalar($v) || $v === null ? (string) ($v ?? '—') : mb_strimwidth(json_encode($v, JSON_UNESCAPED_UNICODE), 0, 60, '…');
            $parts[] = $old !== null && array_key_exists($k, $old) ? "{$k}: {$fmt($o)} → {$fmt($n)}" : "{$k}: {$fmt($n)}";
            if (count($parts) >= 6) {
                break;
            }
        }

        return $parts ? mb_strimwidth(implode('; ', $parts), 0, 400, '…') : null;
    }
}
