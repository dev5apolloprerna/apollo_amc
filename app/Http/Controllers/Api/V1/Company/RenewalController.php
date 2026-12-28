<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AmcContract;
use App\Models\AmcRenewal;
use App\Models\RenewalFollowup;
use App\Services\Commercial\RenewalService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Renewal pipeline — /api/v1/renewals */
class RenewalController extends Controller
{
    public function __construct(private readonly RenewalService $renewals, private readonly BranchAccess $branches, private readonly TenantContext $tenant) {}

    public function index(Request $request): JsonResponse
    {
        $this->renewals->syncOncePerDay();
        $today = CarbonImmutable::now($this->tenant->company()->timezone)->toDateString();
        $search = trim((string) $request->input('search'));
        $status = (string) $request->input('status');
        $q = $this->base()->with(['amcContract' => fn ($c) => $c->with('customer:id,name,customer_code,mobile'), 'assignedUser:id,name', 'quotation:id,quotation_no,status,grand_total'])
            ->when($status === 'open', fn ($w) => $w->whereNotIn('status', RenewalService::CLOSED))
            ->when(! in_array($status, ['', 'open'], true), fn ($w) => $w->where('status', $status))
            ->when($request->input('follow_up') === 'due', fn ($w) => $w->whereNotIn('status', RenewalService::CLOSED)->whereDate('next_follow_up_date', '<=', $today))
            ->when($request->filled('assigned_user_id'), fn ($w) => $w->where('assigned_user_id', $request->integer('assigned_user_id')))
            ->when($request->boolean('mine'), fn ($w) => $w->where('assigned_user_id', $this->tenant->user()?->id ?? 0))
            ->when($request->filled('ending_within'), fn ($w) => $w->whereHas('amcContract', fn ($c) => $c->whereDate('end_date', '<=', CarbonImmutable::now($this->tenant->company()->timezone)->addDays($request->integer('ending_within'))->toDateString())))
            ->when($search !== '', fn ($w) => $w->whereHas('amcContract', fn ($c) => $c->where('contract_no', 'like', $this->like($search))
                ->orWhereHas('customer', fn ($x) => $x->where('name', 'like', $this->like($search))->orWhere('customer_code', 'like', $this->like($search)))));
        $q->orderByRaw('CASE WHEN status IN (\'renewed\', \'lost\', \'declined\') THEN 1 ELSE 0 END')
            ->orderBy(AmcContract::select('end_date')->whereColumn('amc_contracts.id', 'amc_renewals.amc_contract_id')->limit(1));

        return ApiResponse::paginated($q->paginate($this->perPage()), fn (AmcRenewal $r) => self::row($r, $today));
    }

    public function summary(): JsonResponse
    {
        $this->renewals->syncOncePerDay();
        $rows = $this->base()->get(['id', 'status', 'current_value', 'proposed_value', 'next_follow_up_date']);
        $today = CarbonImmutable::now($this->tenant->company()->timezone)->toDateString();
        $open = $rows->whereNotIn('status', RenewalService::CLOSED);

        return ApiResponse::ok([
            'by_status' => collect(RenewalService::STATUSES)->mapWithKeys(fn ($s) => [$s => $rows->where('status', $s)->count()]),
            'open' => $open->count(),
            'open_value' => round($open->sum(fn ($r) => (float) ($r->proposed_value ?? $r->current_value)), 2),
            'follow_ups_due' => $open->filter(fn ($r) => $r->next_follow_up_date && $r->next_follow_up_date->toDateString() <= $today)->count(),
            'renewed' => $rows->where('status', 'renewed')->count(),
            'lost' => $rows->whereIn('status', ['lost', 'declined'])->count(),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $today = CarbonImmutable::now($this->tenant->company()->timezone)->toDateString();
        $r = $this->find($id)->load(['amcContract' => fn ($c) => $c->with(['customer:id,name,customer_code,mobile,email', 'amcType:id,name'])->withCount('amcContractEquipment'),
            'assignedUser:id,name', 'quotation:id,quotation_no,status,grand_total,taxable_amount', 'renewedContract:id,contract_no,status,start_date,end_date',
            'renewalFollowups' => fn ($f) => $f->with('user:id,name')->orderByDesc('followup_date')->orderByDesc('id')]);
        $c = $r->amcContract;

        return ApiResponse::ok(self::row($r, $today) + [
            'contract' => $c ? ['id' => $c->id, 'contract_no' => $c->contract_no, 'status' => $c->status, 'start_date' => $c->start_date?->toDateString(), 'end_date' => $c->end_date?->toDateString(),
                'amc_type' => $c->amcType?->name, 'total_amount' => $c->total_amount, 'contract_value' => $c->contract_value, 'equipment_count' => $c->amc_contract_equipment_count,
                'payment_status' => $c->payment_status] : null,
            'customer' => $c?->customer?->only(['id', 'name', 'customer_code', 'mobile', 'email']),
            'renewed_contract' => $r->renewedContract?->only(['id', 'contract_no', 'status']),
            'followups' => $r->renewalFollowups->map(fn (RenewalFollowup $f) => ['id' => $f->id, 'date' => $f->followup_date?->toDateString(), 'channel' => $f->channel,
                'outcome' => $f->outcome, 'next' => $f->next_followup_date?->toDateString(), 'by' => $f->user?->name])->values(),
        ]);
    }

    /** POST /amc-contracts/{id}/renewal — open (or fetch) the renewal of a contract. */
    public function start(int $id): JsonResponse
    {
        $r = $this->renewals->start($this->branches->scope(AmcContract::query())->findOrFail($id));

        return ApiResponse::ok(['id' => $r->id], 'Renewal opened.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $d = $request->validate([
            'assigned_user_id' => ['nullable', 'integer'], 'status' => ['sometimes', Rule::in(RenewalService::STATUSES)],
            'proposed_value' => ['nullable', 'numeric', 'min:0', 'max:99999999'], 'next_follow_up_date' => ['nullable', 'date'], 'lost_reason' => ['nullable', 'string', 'max:255'],
        ]);
        $this->renewals->update($this->find($id), $d);

        return ApiResponse::ok(null, 'Renewal updated.');
    }

    public function followUp(Request $request, int $id): JsonResponse
    {
        $d = $request->validate([
            'followup_date' => ['required', 'date', 'before_or_equal:'.CarbonImmutable::now($this->tenant->company()->timezone)->toDateString()],
            'channel' => ['required', Rule::in(['call', 'email', 'whatsapp', 'visit', 'other'])], 'outcome' => ['required', 'string', 'min:2', 'max:2000'],
            'next_followup_date' => ['nullable', 'date', 'after_or_equal:followup_date'],
        ], ['followup_date.before_or_equal' => 'The follow-up date cannot be in the future.']);
        $this->renewals->followUp($this->find($id), $d);

        return ApiResponse::created(null, 'Follow-up saved.');
    }

    public function quotation(int $id): JsonResponse
    {
        $q = $this->renewals->quotation($this->find($id));

        return ApiResponse::ok(['quotation_id' => $q->id, 'quotation_no' => $q->quotation_no], "Renewal quotation {$q->quotation_no} ready.");
    }

    public function renew(Request $request, int $id): JsonResponse
    {
        $d = $request->validate(['start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after:start_date'], 'contract_value' => ['nullable', 'numeric', 'min:0']]);
        $c = $this->renewals->renewDirect($this->find($id), $d);

        return ApiResponse::ok(['contract_id' => $c->id, 'contract_no' => $c->contract_no], "Draft renewal contract {$c->contract_no} created. Activate it to complete the renewal.");
    }

    private function base(): Builder
    {
        return AmcRenewal::query()->whereHas('amcContract', fn ($c) => $this->branches->scope($c));
    }

    private function find(int $id): AmcRenewal
    {
        return $this->base()->findOrFail($id);
    }

    private static function row(AmcRenewal $r, string $today): array
    {
        $c = $r->amcContract;
        $end = $c?->end_date;

        return [
            'id' => $r->id, 'status' => $r->status, 'amc_contract_id' => $r->amc_contract_id, 'contract_no' => $c?->contract_no, 'contract_status' => $c?->status,
            'end_date' => $end?->toDateString(), 'days_left' => $end ? (int) CarbonImmutable::parse($today)->diffInDays(CarbonImmutable::parse($end->toDateString()), false) : null,
            'customer_name' => $c?->customer?->name, 'customer_code' => $c?->customer?->customer_code, 'customer_mobile' => $c?->customer?->mobile,
            'assigned_user_id' => $r->assigned_user_id, 'assigned_user' => $r->assignedUser?->name,
            'current_value' => $r->current_value, 'proposed_value' => $r->proposed_value,
            'next_follow_up_date' => $r->next_follow_up_date?->toDateString(),
            'follow_up_due' => ! in_array($r->status, RenewalService::CLOSED, true) && $r->next_follow_up_date && $r->next_follow_up_date->toDateString() <= $today,
            'quotation' => $r->relationLoaded('quotation') ? $r->quotation?->only(['id', 'quotation_no', 'status', 'grand_total']) : null,
            'renewed_contract_id' => $r->renewed_contract_id, 'lost_reason' => $r->lost_reason,
        ];
    }
}
