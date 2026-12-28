<?php

namespace App\Services\Service;

use App\Exceptions\ApiException;
use App\Models\AmcContract;
use App\Models\AmcContractEquipment;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\CustomerLocation;
use App\Models\Equipment;
use App\Models\ServiceSchedule;
use App\Models\ServiceType;
use App\Models\ServiceVisit;
use App\Models\ServiceVisitAssignment;
use App\Models\ServiceVisitStatusLog;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\NumberSequenceService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Service visits: planning from AMC contracts, manual/breakdown visits,
 * assignment, rescheduling, cancellation and the overdue sweep.
 */
class VisitService
{
    /** Visits that are still waiting to be done. */
    public const OPEN = ['scheduled', 'assigned', 'customer_confirmed', 'overdue', 'on_hold'];

    public const KINDS = ['preventive', 'breakdown', 'installation', 'inspection'];

    private const STEP_DAYS = ['weekly' => 7, 'monthly' => 30, 'bi_monthly' => 61, 'quarterly' => 91, 'half_yearly' => 182, 'yearly' => 365];

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly NumberSequenceService $numbers,
        private readonly BranchAccess $branches,
        private readonly WorkScope $scope,
        private readonly AuditLogger $audit,
    ) {}

    // ------------------------------------------------------------------ planning

    /**
     * Spread the contract's preventive visits over its period.
     * Past dates are skipped; Sundays move to Monday. With $replace, open
     * visits from an earlier plan (today onwards, no report) are replaced.
     *
     * @return array{created:int, skipped_past:int, kept:int}
     */
    public function planContract(AmcContract $c, array $opt = []): array
    {
        if (! in_array($c->status, ['active', 'expiring_soon'], true)) {
            throw ApiException::conflict('Visits can only be planned for active contracts.');
        }
        $count = (int) ($opt['visits_count'] ?? $c->preventive_visits);
        if ($count < 1) {
            throw ApiException::validation(['visits_count' => ['This contract has no preventive visits. Set the number of visits first.']]);
        }
        $techId = $opt['technician_id'] ?? null;
        $this->scope->assertTechnician($techId);
        $typeId = $opt['service_type_id'] ?? ServiceType::where('kind', 'preventive')->where('is_active', true)->value('id');

        $tz = $this->tenant->company()->timezone;
        $today = CarbonImmutable::now($tz)->startOfDay();
        $start = CarbonImmutable::parse($c->start_date->toDateString(), $tz);
        $end = CarbonImmutable::parse($c->end_date->toDateString(), $tz);

        $existing = ServiceSchedule::where('amc_contract_id', $c->id)->latest('id')->first();
        $existingVisits = $existing ? ServiceVisit::where('service_schedule_id', $existing->id)->count() : 0;
        if ($existingVisits > 0 && empty($opt['replace'])) {
            throw ApiException::conflict('Visits are already planned for this contract. Choose "re-plan" to replace the open ones.');
        }

        return DB::transaction(function () use ($c, $count, $techId, $typeId, $tz, $today, $start, $end, $existing, $opt) {
            $kept = 0;
            $nextSeq = 1;
            if ($existing) {
                // Remove open future visits that have no report; keep history.
                $removable = ServiceVisit::where('service_schedule_id', $existing->id)->whereIn('status', self::OPEN)
                    ->where('scheduled_date', '>=', $today->toDateString())->whereDoesntHave('serviceReport')->pluck('id');
                ServiceVisit::whereIn('id', $removable)->get()->each->forceDelete();
                $kept = ServiceVisit::where('service_schedule_id', $existing->id)->where('status', '!=', 'cancelled')->count();
                $nextSeq = (int) ServiceVisit::withTrashed()->where('service_schedule_id', $existing->id)->max('sequence_no') + 1;
            }

            $first = isset($opt['first_visit_date']) ? CarbonImmutable::parse($opt['first_visit_date'], $tz) : null;
            $dates = $this->spread($start, $end, $count, $c->service_frequency, $first);
            if ($existing) {
                // Re-plan: only the dates still in the future, as many as are missing.
                $dates = array_slice(array_values(array_filter($dates, fn ($d) => $d->gte($today))), 0, max(0, $count - $kept));
            }

            $schedule = $existing ?? new ServiceSchedule(['amc_contract_id' => $c->id]);
            $schedule->fill([
                'frequency' => $c->service_frequency, 'first_visit_date' => ($dates[0] ?? $start)->toDateString(), 'visits_count' => $count,
                'default_technician_id' => $techId, 'service_type_id' => $typeId, 'generated_at' => now(),
            ])->save();

            $links = AmcContractEquipment::where('amc_contract_id', $c->id)->with('equipment:id,location_id')->get();
            $equipmentIds = $links->pluck('equipment_id')->all();
            $locationId = $links->map(fn ($l) => $l->location_id ?? $l->equipment?->location_id)->filter()->countBy()->sortDesc()->keys()->first()
                ?? CustomerLocation::where('customer_id', $c->customer_id)->orderByDesc('is_primary')->value('id');

            $created = 0;
            $skipped = 0;
            foreach ($dates as $date) {
                if ($date->lt($today)) {
                    $skipped++;
                    $nextSeq++;

                    continue;
                }
                $v = $this->newVisit([
                    'kind' => 'preventive', 'service_schedule_id' => $schedule->id, 'amc_contract_id' => $c->id, 'customer_id' => $c->customer_id,
                    'location_id' => $locationId, 'service_type_id' => $typeId, 'sequence_no' => $nextSeq++, 'scheduled_date' => $date->toDateString(),
                    'technician_id' => $techId, 'branch_id' => $c->branch_id,
                ], $equipmentIds);
                $created++;
                unset($v);
            }
            $this->audit->record('visits.planned', $c, ['new' => ['created' => $created, 'replace' => (bool) ($opt['replace'] ?? false)]]);

            return ['created' => $created, 'skipped_past' => $skipped, 'kept' => $kept];
        });
    }

    /**
     * Evenly spread $count dates from the first visit to the contract end,
     * using calendar months for month-based frequencies when they fit.
     *
     * @return list<CarbonImmutable>
     */
    public function spread(CarbonImmutable $start, CarbonImmutable $end, int $count, string $frequency, ?CarbonImmutable $first = null): array
    {
        $months = ['monthly' => 1, 'bi_monthly' => 2, 'quarterly' => 3, 'half_yearly' => 6, 'yearly' => 12][$frequency] ?? null;
        $period = (int) $start->diffInDays($end) + 1;
        $first ??= $start->addDays((int) floor($period / max(1, $count) / 2));
        $room = max(0, (int) $first->diffInDays($end, false));

        $useMonths = $months !== null && $first->addMonthsNoOverflow($months * ($count - 1))->lte($end);
        $step = self::STEP_DAYS[$frequency] ?? 0;
        if (! $useMonths && (! $step || $step * ($count - 1) > $room)) {
            $step = $count > 1 ? intdiv($room, $count - 1) : 0;
        }

        $dates = [];
        for ($i = 0; $i < $count; $i++) {
            $d = $useMonths ? $first->addMonthsNoOverflow($months * $i) : $first->addDays($step * $i);
            if ($d->isSunday()) {
                $d = $d->addDay();
            }
            $dates[] = $d->gt($end) ? $end : $d;
        }

        return $dates;
    }

    // ------------------------------------------------------------------ create & change

    /** Manual visit (installation, inspection, extra preventive) or breakdown visit for a complaint. */
    public function create(array $d): ServiceVisit
    {
        $customer = Customer::findOrFail($d['customer_id']);
        $this->branches->assertAllowed($customer->branch_id);
        if (! empty($d['location_id']) && ! CustomerLocation::where('customer_id', $customer->id)->whereKey($d['location_id'])->exists()) {
            throw ApiException::validation(['location_id' => ['Select a location of this customer.']]);
        }
        $ids = array_values(array_unique(array_map('intval', $d['equipment_ids'] ?? [])));
        if ($ids && Equipment::where('customer_id', $customer->id)->whereIn('id', $ids)->count() !== count($ids)) {
            throw ApiException::validation(['equipment_ids' => ['Select equipment that belongs to this customer.']]);
        }
        if (! empty($d['amc_contract_id']) && ! AmcContract::where('customer_id', $customer->id)->whereKey($d['amc_contract_id'])->exists()) {
            throw ApiException::validation(['amc_contract_id' => ['Select a contract of this customer.']]);
        }
        $this->scope->assertTechnician($d['technician_id'] ?? null);
        if (! empty($d['service_type_id']) && ! ServiceType::whereKey($d['service_type_id'])->exists()) {
            throw ApiException::validation(['service_type_id' => ['Select a valid service type.']]);
        }

        $v = DB::transaction(function () use ($d, $customer, $ids) {
            $v = $this->newVisit([
                'kind' => $d['kind'] ?? 'inspection', 'amc_contract_id' => $d['amc_contract_id'] ?? null, 'complaint_id' => $d['complaint_id'] ?? null,
                'customer_id' => $customer->id, 'location_id' => $d['location_id'] ?? null, 'service_type_id' => $d['service_type_id'] ?? null,
                'scheduled_date' => $d['scheduled_date'], 'scheduled_time' => $d['scheduled_time'] ?? null, 'technician_id' => $d['technician_id'] ?? null,
                'branch_id' => $d['branch_id'] ?? $customer->branch_id,
            ], $ids, $d['note'] ?? null);
            $this->audit->record('visit.created', $v);

            return $v;
        });
        if ($v->technician_id) {
            $this->notifyAssigned($v);
        }

        return $v;
    }

    public function assign(ServiceVisit $v, int $technicianId, ?string $note = null): ServiceVisit
    {
        $this->assertOpen($v, 'assign a technician to');
        $this->scope->assertTechnician($technicianId);
        if ((int) $v->technician_id === $technicianId) {
            return $v;
        }

        DB::transaction(function () use ($v, $technicianId, $note) {
            ServiceVisitAssignment::where('service_visit_id', $v->id)->whereNull('unassigned_at')->update(['unassigned_at' => now()]);
            ServiceVisitAssignment::create(['service_visit_id' => $v->id, 'technician_id' => $technicianId, 'assigned_by' => $this->scope->userId(), 'assigned_at' => now(), 'note' => $note]);
            $to = in_array($v->status, ['scheduled', 'overdue'], true) ? ($v->status === 'overdue' ? 'overdue' : 'assigned') : $v->status;
            $this->log($v, $to, null, null, $note ?: 'Technician assigned');
            $v->forceFill(['technician_id' => $technicianId, 'status' => $to])->save();
            if ($v->complaint_id) {
                Complaint::whereKey($v->complaint_id)->update(['assigned_technician_id' => $technicianId]);
            }
        });
        $this->audit->record('visit.assigned', $v, ['new' => ['technician_id' => $technicianId]]);
        $this->notifyAssigned($v->fresh());

        return $v->fresh();
    }

    public function reschedule(ServiceVisit $v, string $date, ?string $time, string $reason): ServiceVisit
    {
        $this->assertOpen($v, 'reschedule');
        $old = $v->scheduled_date->toDateString();
        $today = CarbonImmutable::now($this->tenant->company()->timezone)->toDateString();
        if ($date < $today) {
            throw ApiException::validation(['scheduled_date' => ['Choose today or a later date.']]);
        }
        $to = $v->technician_id ? 'assigned' : 'scheduled';
        DB::transaction(function () use ($v, $date, $time, $reason, $old, $to) {
            $this->log($v, $to, $old, $date, $reason, 'rescheduled');
            $v->forceFill(['scheduled_date' => $date, 'scheduled_time' => $time, 'status' => $to, 'customer_confirmed_at' => null])->save();
            if ($v->complaint_id) {
                $this->complaintStatus($v->complaint_id, 'rescheduled', $reason);
            }
        });

        return $v->fresh();
    }

    public function confirm(ServiceVisit $v): ServiceVisit
    {
        $this->assertOpen($v, 'confirm');
        $this->log($v, 'customer_confirmed', null, null, 'Customer confirmed the visit');
        $v->forceFill(['status' => 'customer_confirmed', 'customer_confirmed_at' => now()])->save();

        return $v;
    }

    public function cancel(ServiceVisit $v, string $reason): void
    {
        $this->assertOpen($v, 'cancel');
        $this->log($v, 'cancelled', null, null, $reason);
        $v->forceFill(['status' => 'cancelled', 'cancellation_reason' => $reason])->save();
        $this->audit->record('visit.cancelled', $v, ['new' => ['reason' => $reason]]);
    }

    /** Technician arrives on site. */
    public function start(ServiceVisit $v, ?float $lat = null, ?float $lng = null): ServiceVisit
    {
        $this->assertDoer($v);
        if ($v->status === 'in_progress') {
            return $v;
        }
        $this->assertOpen($v, 'start');
        $tz = $this->tenant->company()->timezone;
        if ($v->scheduled_date->toDateString() > CarbonImmutable::now($tz)->toDateString()) {
            throw ApiException::conflict('This visit is planned for '.$v->scheduled_date->format('d M Y').'. Ask the office to move it to today first.');
        }
        DB::transaction(function () use ($v, $lat, $lng) {
            $this->log($v, 'in_progress', null, null, $lat !== null ? sprintf('Started at %.5f, %.5f', $lat, $lng) : 'Started');
            $v->forceFill(['status' => 'in_progress', 'arrived_at' => $v->arrived_at ?? now(), 'started_at' => $v->started_at ?? now(),
                'technician_id' => $v->technician_id ?? $this->scope->userId()])->save();
            if ($v->complaint_id) {
                $this->complaintStatus($v->complaint_id, 'in_progress', 'Technician started work');
            }
        });

        return $v->fresh();
    }

    /** The assigned technician, or anyone who can assign visits (office entering on their behalf). */
    public function assertDoer(ServiceVisit $v): void
    {
        $uid = $this->scope->userId();
        if ((int) $v->technician_id !== (int) $uid && ! $this->scope->can('service_visits.assign')) {
            throw ApiException::forbidden('Only the assigned technician can work on this visit.');
        }
    }

    // ------------------------------------------------------------------ contract hooks

    /** Contract cancelled/suspended/resumed: follow with its open future visits. */
    public function onContractStatus(AmcContract $c, string $event, ?string $reason = null): int
    {
        $today = CarbonImmutable::now($this->tenant->company()->timezone)->toDateString();
        $q = ServiceVisit::where('amc_contract_id', $c->id)->where('scheduled_date', '>=', $today);
        $n = 0;
        foreach ($q->whereIn('status', $event === 'resumed' ? ['on_hold'] : array_diff(self::OPEN, $event === 'suspended' ? ['on_hold'] : []))->get() as $v) {
            $to = match ($event) {
                'cancelled' => 'cancelled',
                'suspended' => 'on_hold',
                default => $v->technician_id ? 'assigned' : 'scheduled',
            };
            $this->log($v, $to, null, null, $reason ?? 'Contract '.$event);
            $v->forceFill(['status' => $to, 'cancellation_reason' => $to === 'cancelled' ? ($reason ?? 'Contract cancelled') : $v->cancellation_reason])->save();
            $n++;
        }

        return $n;
    }

    // ------------------------------------------------------------------ overdue sweep

    public static function markOverdue(int $companyId, string $tz): int
    {
        $today = CarbonImmutable::now($tz)->toDateString();
        $ids = ServiceVisit::withoutGlobalScope('company')->where('company_id', $companyId)
            ->whereIn('status', ['scheduled', 'assigned', 'customer_confirmed'])->where('scheduled_date', '<', $today)->pluck('id');
        if ($ids->isEmpty()) {
            return 0;
        }
        $rows = $ids->map(fn ($id) => ['company_id' => $companyId, 'service_visit_id' => $id, 'from_status' => null, 'to_status' => 'overdue', 'reason' => 'Not completed on the planned date', 'created_at' => now()])->all();
        DB::table('service_visit_status_logs')->insert($rows);

        return ServiceVisit::withoutGlobalScope('company')->whereIn('id', $ids)->update(['status' => 'overdue', 'updated_at' => now()]);
    }

    public function refreshOncePerDay(): void
    {
        $company = $this->tenant->company();
        $key = 'visits-overdue:'.$company->id.':'.CarbonImmutable::now($company->timezone)->toDateString();
        if (! Cache::has($key)) {
            self::markOverdue($company->id, $company->timezone);
            Cache::put($key, true, now()->addDay());
        }
    }

    // ------------------------------------------------------------------ helpers

    /** Email + in-app message to the technician about a visit assigned to them. */
    public function notifyAssigned(ServiceVisit $v): void
    {
        if (! $v->technician_id) {
            return;
        }
        $v->loadMissing(['technician:id,name,email,mobile', 'customer:id,name', 'location:id,name,city']);
        app(\App\Services\Notifications\NotificationService::class)->notify('technician.assigned', \App\Services\Notifications\NotificationService::users([$v->technician]), [
            'job_no' => $v->visit_no, 'customer_name' => $v->customer?->name, 'location' => trim(($v->location?->name ?? '').($v->location?->city ? ', '.$v->location->city : '')),
            'scheduled_date' => $v->scheduled_date->format('d M Y').($v->scheduled_time ? ' '.substr($v->scheduled_time, 0, 5) : ''),
        ], 'assign:'.$v->id.':'.$v->technician_id.':'.$v->scheduled_date->toDateString(), rtrim((string) config('apollo.frontend_url'), '/').'/technician/jobs/'.$v->id);
    }

    public function newVisit(array $attrs, array $equipmentIds, ?string $note = null): ServiceVisit
    {
        $date = CarbonImmutable::parse($attrs['scheduled_date']);
        $v = new ServiceVisit($attrs + ['status' => 'scheduled']);
        $v->status = $v->technician_id ? 'assigned' : 'scheduled';
        $v->visit_no = $this->numbers->next($this->tenant->companyId(), 'service_visit', 'SV', NumberSequenceService::financialYear($date));
        $v->created_by = $this->scope->userId();
        $v->save();
        if ($equipmentIds) {
            $v->equipment()->sync(array_fill_keys($equipmentIds, ['company_id' => $this->tenant->companyId()]));
        }
        $this->log($v, $v->status, null, $v->scheduled_date->toDateString(), $note ?? 'Visit created', null);
        if ($v->technician_id) {
            ServiceVisitAssignment::create(['service_visit_id' => $v->id, 'technician_id' => $v->technician_id, 'assigned_by' => $this->scope->userId(), 'assigned_at' => now()]);
        }

        return $v;
    }

    private function assertOpen(ServiceVisit $v, string $action): void
    {
        if (! in_array($v->status, self::OPEN, true)) {
            throw ApiException::conflict("You cannot {$action} a visit that is ".str_replace('_', ' ', $v->status).'.');
        }
    }

    private function log(ServiceVisit $v, string $to, ?string $oldDate, ?string $newDate, ?string $reason, ?string $from = null): void
    {
        ServiceVisitStatusLog::create([
            'service_visit_id' => $v->id, 'from_status' => $from ?? ($v->exists && $v->getOriginal('status') !== $to ? $v->getOriginal('status') : null),
            'to_status' => $to, 'old_date' => $oldDate, 'new_date' => $newDate, 'reason' => $reason, 'changed_by' => $this->scope->userId(),
        ]);
    }

    private function complaintStatus(int $complaintId, string $to, string $note): void
    {
        $c = Complaint::find($complaintId);
        if ($c && ! in_array($c->status, ['closed', 'cancelled', 'service_completed', 'customer_acknowledged'], true) && $c->status !== $to) {
            app(ComplaintService::class)->setStatus($c, $to, $note, true);
        }
    }
}
