<?php

namespace App\Services\Service;

use App\Exceptions\ApiException;
use App\Models\AmcContract;
use App\Models\Complaint;
use App\Models\ComplaintAssignment;
use App\Models\ComplaintAttachment;
use App\Models\ComplaintStatusLog;
use App\Models\Customer;
use App\Models\CustomerLocation;
use App\Models\Equipment;
use App\Models\ServiceType;
use App\Models\ServiceVisit;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\NumberSequenceService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Complaints / breakdown calls: numbering, AMC + warranty coverage check,
 * response deadline (SLA), assignment (creates the breakdown visit) and the
 * status flow with a full log.
 */
class ComplaintService
{
    public const PRIORITIES = ['low', 'medium', 'high', 'critical'];

    public const SOURCES = ['phone', 'whatsapp', 'email', 'customer_portal', 'qr_code', 'manual', 'api'];

    /** Response target when the equipment has no AMC response time. */
    public const DEFAULT_SLA_HOURS = ['critical' => 4, 'high' => 8, 'medium' => 24, 'low' => 48];

    public const OPEN = ['received', 'coverage_checked', 'technician_assigned', 'visit_scheduled', 'in_progress', 'waiting_for_parts', 'waiting_for_customer', 'rescheduled', 'reopened'];

    /** Statuses a person can set by hand (the rest follow from visits). */
    public const MANUAL = ['waiting_for_parts', 'waiting_for_customer', 'service_completed', 'customer_acknowledged', 'closed', 'reopened', 'cancelled'];

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly NumberSequenceService $numbers,
        private readonly BranchAccess $branches,
        private readonly WorkScope $scope,
        private readonly AuditLogger $audit,
    ) {}

    public function create(array $d): Complaint
    {
        $customer = Customer::findOrFail($d['customer_id']);
        $this->branches->assertAllowed($customer->branch_id);
        if ($customer->status === 'archived') {
            throw ApiException::validation(['customer_id' => ['This customer is archived. Restore them first.']]);
        }
        $equipment = null;
        if (! empty($d['equipment_id'])) {
            $equipment = Equipment::where('customer_id', $customer->id)->find($d['equipment_id']);
            if (! $equipment) {
                throw ApiException::validation(['equipment_id' => ['Select equipment that belongs to this customer.']]);
            }
        }
        $locationId = $d['location_id'] ?? $equipment?->location_id;
        if ($locationId && ! CustomerLocation::where('customer_id', $customer->id)->whereKey($locationId)->exists()) {
            throw ApiException::validation(['location_id' => ['Select a location of this customer.']]);
        }

        $tz = $this->tenant->company()->timezone;
        $reported = isset($d['reported_at']) ? CarbonImmutable::parse($d['reported_at'], $tz) : CarbonImmutable::now($tz);
        if ($reported->gt(CarbonImmutable::now($tz)->addMinutes(5))) {
            throw ApiException::validation(['reported_at' => ['The reported time cannot be in the future.']]);
        }
        $priority = $d['priority'] ?? 'medium';
        $cov = $this->coverage($equipment, $reported);

        $created = DB::transaction(function () use ($d, $customer, $equipment, $locationId, $reported, $priority, $cov) {
            $c = new Complaint([
                'customer_id' => $customer->id, 'branch_id' => $customer->branch_id, 'location_id' => $locationId, 'equipment_id' => $equipment?->id,
                'amc_contract_id' => $cov['contract']?->id, 'category' => $d['category'] ?? null, 'description' => $d['description'],
                'priority' => $priority, 'source' => $d['source'] ?? 'manual', 'reported_at' => $reported->utc(),
                'amc_coverage' => $cov['amc'], 'warranty_coverage' => $cov['warranty'], 'is_chargeable' => $d['is_chargeable'] ?? $cov['chargeable'],
                'status' => 'received', 'expected_resolution_at' => $reported->addHours($cov['contract']?->response_time_hours ?: self::DEFAULT_SLA_HOURS[$priority])->utc(),
                'reporter_name' => $d['reporter_name'] ?? null, 'reporter_phone' => $d['reporter_phone'] ?? null, 'notes' => $d['notes'] ?? null,
                'created_by' => $this->scope->userId(),
            ]);
            $c->complaint_no = $this->numbers->next($this->tenant->companyId(), 'complaint', 'CMP', NumberSequenceService::financialYear($reported));
            $c->save();
            $this->log($c, null, 'received', $cov['note']);
            $this->audit->record('complaint.created', $c);

            return $c;
        });
        app(\App\Services\Notifications\NotificationService::class)->notify('complaint.created', \App\Services\Notifications\NotificationService::customer($customer),
            ['complaint_no' => $created->complaint_no, 'customer_name' => $customer->name], 'complaint:'.$created->id);

        return $created;
    }

    /**
     * @return array{contract: ?AmcContract, amc: string, warranty: string, chargeable: bool, note: string}
     */
    public function coverage(?Equipment $e, CarbonImmutable $on): array
    {
        if (! $e) {
            return ['contract' => null, 'amc' => 'unknown', 'warranty' => 'unknown', 'chargeable' => false, 'note' => 'No equipment selected — coverage to be checked.'];
        }
        $date = $on->toDateString();
        $contract = AmcContract::whereIn('status', ['active', 'expiring_soon'])->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)
            ->whereHas('amcContractEquipment', fn ($q) => $q->where('equipment_id', $e->id))->orderByDesc('end_date')->first();
        $amc = $contract ? 'covered' : 'not_covered';
        $notes = [];
        if ($contract) {
            $notes[] = "Under AMC {$contract->contract_no}";
            if ($contract->breakdown_visits !== null) {
                $used = ServiceVisit::where('amc_contract_id', $contract->id)->where('kind', 'breakdown')->where('status', '!=', 'cancelled')->count();
                if ($used >= $contract->breakdown_visits) {
                    $amc = 'partially_covered';
                    $notes[] = "all {$contract->breakdown_visits} breakdown visits already used";
                }
            }
            if ($contract->parts_coverage !== 'included') {
                $notes[] = 'parts '.($contract->parts_coverage === 'partial' ? 'partly covered' : 'not covered');
            }
        } else {
            $notes[] = 'Not under an active AMC';
        }
        $warranty = $e->warranty_expiry ? ($e->warranty_expiry->toDateString() >= $date ? 'covered' : 'not_covered') : 'unknown';
        if ($warranty === 'covered') {
            $notes[] = 'in warranty till '.$e->warranty_expiry->format('d M Y');
        }

        return ['contract' => $contract, 'amc' => $amc, 'warranty' => $warranty,
            'chargeable' => $amc !== 'covered' && $warranty !== 'covered', 'note' => implode('; ', $notes).'.'];
    }

    public function update(Complaint $c, array $d): Complaint
    {
        $this->assertOpen($c);
        $c->fill(array_intersect_key($d, array_flip(['category', 'description', 'priority', 'is_chargeable', 'reporter_name', 'reporter_phone', 'notes'])));
        if ($c->isDirty('priority') && ! $c->amc_contract_id) {
            $c->expected_resolution_at = CarbonImmutable::parse($c->reported_at)->addHours(self::DEFAULT_SLA_HOURS[$c->priority]);
        }
        $c->save();
        $this->audit->record('complaint.updated', $c);

        return $c;
    }

    /** Assign a technician: creates (or moves) the breakdown visit for this complaint. */
    public function assign(Complaint $c, int $technicianId, string $date, ?string $time, ?string $note): ServiceVisit
    {
        $visit = $this->assignInner($c, $technicianId, $date, $time, $note);
        app(VisitService::class)->notifyAssigned($visit);

        return $visit;
    }

    private function assignInner(Complaint $c, int $technicianId, string $date, ?string $time, ?string $note): ServiceVisit
    {
        $this->assertOpen($c);
        $this->scope->assertTechnician($technicianId);
        $tz = $this->tenant->company()->timezone;
        if ($date < CarbonImmutable::now($tz)->toDateString()) {
            throw ApiException::validation(['scheduled_date' => ['Choose today or a later date.']]);
        }
        $visits = app(VisitService::class);

        return DB::transaction(function () use ($c, $technicianId, $date, $time, $note, $visits) {
            $visit = ServiceVisit::where('complaint_id', $c->id)->whereIn('status', VisitService::OPEN)->latest('id')->first();
            if ($visit) {
                if ($visit->scheduled_date->toDateString() !== $date || substr((string) $visit->scheduled_time, 0, 5) !== (string) $time) {
                    $visit = $visits->reschedule($visit, $date, $time, $note ?: 'Changed while reassigning');
                }
                $visit = $visits->assign($visit, $technicianId, $note);
            } else {
                $visit = $visits->newVisit([
                    'kind' => 'breakdown', 'complaint_id' => $c->id, 'amc_contract_id' => $c->amc_contract_id, 'customer_id' => $c->customer_id,
                    'location_id' => $c->location_id, 'service_type_id' => ServiceType::where('kind', 'breakdown')->where('is_active', true)->value('id'),
                    'scheduled_date' => $date, 'scheduled_time' => $time, 'technician_id' => $technicianId, 'branch_id' => $c->branch_id,
                ], $c->equipment_id ? [$c->equipment_id] : [], 'Breakdown visit for '.$c->complaint_no);
            }
            ComplaintAssignment::where('complaint_id', $c->id)->whereNull('unassigned_at')->where('technician_id', '!=', $technicianId)->update(['unassigned_at' => now()]);
            if (! ComplaintAssignment::where('complaint_id', $c->id)->whereNull('unassigned_at')->where('technician_id', $technicianId)->exists()) {
                ComplaintAssignment::create(['complaint_id' => $c->id, 'technician_id' => $technicianId, 'assigned_by' => $this->scope->userId(), 'assigned_at' => now(), 'note' => $note]);
            }
            $c->refresh();
            $c->assigned_technician_id = $technicianId;
            $this->setStatus($c, 'technician_assigned', $note ?: 'Technician assigned, visit '.$visit->visit_no, true);

            return $visit;
        });
    }

    /** Status change with transition rules. $system = triggered by a visit/report, not a person. */
    public function setStatus(Complaint $c, string $to, ?string $note = null, bool $system = false): Complaint
    {
        $from = $c->status;
        if ($from === $to) {
            if ($c->isDirty()) {
                $c->save();
            }

            return $c;
        }
        if (! $system) {
            if (! in_array($to, self::MANUAL, true)) {
                throw ApiException::validation(['status' => ['This status is set automatically by the service visit.']]);
            }
            if ($from === 'cancelled' || ($from === 'closed' && $to !== 'reopened')) {
                throw ApiException::conflict('This complaint is '.$from.'. Reopen it first.');
            }
            if ($to === 'reopened' && $from !== 'closed') {
                throw ApiException::conflict('Only closed complaints can be reopened.');
            }
            if (in_array($to, ['reopened', 'cancelled'], true) && trim((string) $note) === '') {
                throw ApiException::validation(['note' => ['Please give a reason.']]);
            }
        }

        $now = now();
        $c->status = $to;
        if (in_array($to, ['service_completed', 'customer_acknowledged'], true)) {
            $c->resolved_at ??= $now;
        }
        if ($to === 'closed') {
            $c->closed_at = $now;
            $c->resolved_at ??= $now;
        }
        if ($to === 'reopened') {
            $c->closed_at = null;
            $c->resolved_at = null;
        }
        $c->save();
        $this->log($c, $from, $to, $note);
        if ($to === 'cancelled') {
            foreach (ServiceVisit::where('complaint_id', $c->id)->whereIn('status', VisitService::OPEN)->get() as $v) {
                app(VisitService::class)->cancel($v, 'Complaint cancelled: '.$note);
            }
        }
        $this->audit->record('complaint.status', $c, ['old' => ['status' => $from], 'new' => ['status' => $to]]);

        return $c;
    }

    public function addAttachment(Complaint $c, UploadedFile $file): ComplaintAttachment
    {
        if (ComplaintAttachment::where('complaint_id', $c->id)->count() >= 10) {
            throw ApiException::validation(['file' => ['A complaint can have up to 10 photos or files.']]);
        }
        $path = $file->storeAs("complaints/{$c->company_id}/{$c->id}", Str::ulid().'.'.$file->extension(), 'local');

        return ComplaintAttachment::create(['complaint_id' => $c->id, 'disk' => 'local', 'path' => $path, 'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(), 'uploaded_by' => $this->scope->userId()]);
    }

    public static function slaState(Complaint $c, ?string $tz = null): string
    {
        if (! $c->expected_resolution_at) {
            return 'none';
        }
        $done = $c->resolved_at ?? $c->closed_at;
        if ($done) {
            return $done->lte($c->expected_resolution_at) ? 'met' : 'missed';
        }
        if (in_array($c->status, ['cancelled'], true)) {
            return 'none';
        }
        $now = now();

        return $now->gt($c->expected_resolution_at) ? 'breached' : ($now->diffInMinutes($c->expected_resolution_at) <= 120 ? 'due_soon' : 'on_track');
    }

    private function assertOpen(Complaint $c): void
    {
        if (in_array($c->status, ['closed', 'cancelled'], true)) {
            throw ApiException::conflict('This complaint is '.$c->status.'.');
        }
    }

    private function log(Complaint $c, ?string $from, string $to, ?string $note): void
    {
        ComplaintStatusLog::create(['complaint_id' => $c->id, 'from_status' => $from, 'to_status' => $to, 'changed_by' => $this->scope->userId(), 'note' => $note]);
    }
}
