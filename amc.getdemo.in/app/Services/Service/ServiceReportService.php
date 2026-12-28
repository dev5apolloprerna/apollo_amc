<?php

namespace App\Services\Service;

use App\Exceptions\ApiException;
use App\Models\Complaint;
use App\Models\CustomerSignature;
use App\Models\Equipment;
use App\Models\ServiceAttachment;
use App\Models\ServiceChecklistAnswer;
use App\Models\ServicePartUsed;
use App\Models\ServiceReport;
use App\Models\ServiceVisit;
use App\Models\ServiceVisitStatusLog;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\NumberSequenceService;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Completing a visit: checklist answers, work notes, parts, before/after
 * photos and the customer's signature become one service report, and the
 * visit (and its complaint) move to completed in the same transaction.
 */
class ServiceReportService
{
    public const MAX_PHOTOS = 10;

    public const MAX_SIGNATURE_BYTES = 400_000;

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly NumberSequenceService $numbers,
        private readonly ChecklistService $checklists,
        private readonly VisitService $visits,
        private readonly ComplaintService $complaints,
        private readonly WorkScope $scope,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $d  validated payload
     * @param  array<int, UploadedFile>  $before
     * @param  array<int, UploadedFile>  $after
     */
    public function submit(ServiceVisit $v, array $d, array $before = [], array $after = [], ?string $ip = null): ServiceReport
    {
        $this->visits->assertDoer($v);
        if ($v->serviceReport()->exists()) {
            throw ApiException::conflict('A report has already been submitted for this visit.');
        }
        if (! in_array($v->status, array_merge(VisitService::OPEN, ['in_progress']), true) || $v->status === 'on_hold') {
            throw ApiException::conflict('This visit is '.str_replace('_', ' ', $v->status).' and cannot be completed.');
        }
        if (count($before) + count($after) > self::MAX_PHOTOS) {
            throw ApiException::validation(['photos' => ['Attach up to '.self::MAX_PHOTOS.' photos.']]);
        }

        $v->loadMissing('equipment:equipment.id,equipment.customer_id,equipment.category_id');
        $versions = $this->checklists->forVisit($v);
        $answers = $this->checklists->validateAnswers($versions, $d['answers'] ?? []);
        $visitEquipment = $v->equipment->pluck('id')->all();
        foreach ($d['parts'] ?? [] as $i => $p) {
            if (! empty($p['equipment_id']) && ! in_array((int) $p['equipment_id'], $visitEquipment, true)) {
                throw ApiException::validation(["parts.{$i}.equipment_id" => ['Choose equipment from this visit.']]);
            }
        }
        $signature = null;
        if (! empty($d['signature'])) {
            if (! preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', (string) $d['signature'], $m) || ! ($signature = base64_decode($m[1], true))
                || strlen($signature) > self::MAX_SIGNATURE_BYTES || ! str_starts_with($signature, "\x89PNG")) {
                throw ApiException::validation(['signature' => ['The signature could not be read. Please sign again.']]);
            }
            if (trim((string) ($d['signer_name'] ?? '')) === '') {
                throw ApiException::validation(['signer_name' => ['Enter the name of the person signing.']]);
            }
        }

        $tz = $this->tenant->company()->timezone;
        $stored = [];
        try {
            $report = DB::transaction(function () use ($v, $d, $answers, $versions, $before, $after, $signature, $ip, $tz, &$stored) {
                $now = CarbonImmutable::now($tz);
                $r = new ServiceReport([
                    'service_visit_id' => $v->id, 'checklist_version_id' => $versions->first()?->id, 'technician_id' => $v->technician_id ?? $this->scope->userId(),
                    'findings' => $d['findings'] ?? null, 'work_performed' => $d['work_performed'], 'recommendations' => $d['recommendations'] ?? null,
                    'next_service_date' => $d['next_service_date'] ?? null,
                    'acknowledgment_method' => $signature ? 'signature' : ($d['acknowledgment_method'] ?? 'none'),
                    'acknowledged_by_name' => $d['signer_name'] ?? null, 'acknowledged_at' => ($signature || ($d['acknowledgment_method'] ?? 'none') !== 'none') ? now() : null,
                    'latitude' => $d['latitude'] ?? null, 'longitude' => $d['longitude'] ?? null, 'revision' => 1, 'status' => 'submitted',
                ]);
                $r->report_no = $this->numbers->next($this->tenant->companyId(), 'service_report', 'SR', NumberSequenceService::financialYear($now));
                $r->save();

                foreach ($answers as $a) {
                    ServiceChecklistAnswer::create($a + ['service_report_id' => $r->id]);
                }
                foreach ($d['parts'] ?? [] as $p) {
                    ServicePartUsed::create([
                        'service_report_id' => $r->id, 'equipment_id' => $p['equipment_id'] ?? null, 'part_name' => $p['part_name'], 'part_code' => $p['part_code'] ?? null,
                        'quantity' => $p['quantity'] ?? 1, 'unit' => $p['unit'] ?? null, 'is_chargeable' => (bool) ($p['is_chargeable'] ?? false),
                        'unit_price' => $p['unit_price'] ?? null, 'notes' => $p['notes'] ?? null,
                    ]);
                }
                $dir = "service/{$r->company_id}/{$r->id}";
                foreach ([['before', $before], ['after', $after]] as [$type, $files]) {
                    foreach ($files as $f) {
                        $path = $f->storeAs($dir, $type.'-'.Str::ulid().'.'.($f->extension() ?: 'jpg'), 'local');
                        $stored[] = $path;
                        ServiceAttachment::create(['service_report_id' => $r->id, 'type' => $type, 'disk' => 'local', 'path' => $path,
                            'mime' => $f->getMimeType() ?: 'image/jpeg', 'size_bytes' => $f->getSize(), 'uploaded_by' => $this->scope->userId()]);
                    }
                }
                if ($signature) {
                    $path = "{$dir}/signature-".Str::ulid().'.png';
                    Storage::disk('local')->put($path, $signature);
                    $stored[] = $path;
                    CustomerSignature::create(['service_report_id' => $r->id, 'signer_name' => trim((string) $d['signer_name']),
                        'signer_designation' => $d['signer_designation'] ?? null, 'disk' => 'local', 'path' => $path, 'signed_at' => now(), 'ip' => $ip]);
                }

                $started = $v->started_at ? CarbonImmutable::parse($v->started_at) : null;
                ServiceVisitStatusLog::create(['service_visit_id' => $v->id, 'from_status' => $v->status, 'to_status' => 'completed',
                    'reason' => 'Report '.$r->report_no.' submitted', 'changed_by' => $this->scope->userId()]);
                $v->forceFill([
                    'status' => 'completed', 'started_at' => $v->started_at ?? now(), 'arrived_at' => $v->arrived_at ?? now(), 'completed_at' => now(),
                    'duration_minutes' => $started ? max(1, (int) $started->diffInMinutes(now())) : null,
                    'follow_up_required' => (bool) ($d['follow_up_required'] ?? false), 'technician_id' => $v->technician_id ?? $this->scope->userId(),
                ])->save();

                if ($v->complaint_id && ($c = Complaint::find($v->complaint_id)) && ! in_array($c->status, ['closed', 'cancelled'], true)) {
                    $to = ! empty($d['follow_up_required']) ? 'waiting_for_parts' : ($signature ? 'customer_acknowledged' : 'service_completed');
                    $this->complaints->setStatus($c, $to, 'Visit '.$v->visit_no.' completed — report '.$r->report_no, true);
                }
                if (! empty($d['equipment_status'])) {
                    Equipment::whereIn('id', $v->equipment->pluck('id'))->update(['status' => $d['equipment_status']]);
                }
                $this->audit->record('service_report.submitted', $r);

                return $r;
            });
            $v->loadMissing('customer');
            if ($v->customer) {
                app(\App\Services\Notifications\NotificationService::class)->notify('service.completed', \App\Services\Notifications\NotificationService::customer($v->customer),
                    ['customer_name' => $v->customer->name, 'visit_no' => $v->visit_no, 'report_no' => $report->report_no], 'report:'.$report->id);
            }

            return $report;
        } catch (\Throwable $e) {
            foreach ($stored as $p) {
                Storage::disk('local')->delete($p);
            }
            throw $e;
        }
    }

    public function approve(ServiceReport $r): ServiceReport
    {
        if ($r->status === 'approved') {
            return $r;
        }
        $r->forceFill(['status' => 'approved', 'approved_by' => $this->scope->userId(), 'approved_at' => now()])->save();
        $this->audit->record('service_report.approved', $r);

        return $r;
    }
}
