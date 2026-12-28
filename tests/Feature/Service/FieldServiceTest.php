<?php

namespace Tests\Feature\Service;

use App\Models\AmcType;
use App\Models\CompanyMembership;
use App\Models\EquipmentCategory;
use App\Models\EquipmentQrCode;
use App\Models\ServiceVisit;
use App\Services\Service\VisitService;
use App\Support\Tenancy\TenantContext;
use Tests\TestCase;

class FieldServiceTest extends TestCase
{
    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    /** Company with owner token, a technician, one customer, one equipment under an active 4-visit AMC. */
    private function world(): array
    {
        $m = $this->makeCompany();
        $m->company->forceFill(['status' => 'active'])->save();
        $owner = $this->loginCompany($m->user)['token'];
        $tech = $this->addMember($m, ['technician']);
        [$type, $cat] = app(TenantContext::class)->runAs($m->company, fn () => [
            AmcType::create(['name' => 'Comprehensive', 'code' => 'CAMC', 'category' => 'comprehensive', 'parts_included' => true, 'is_active' => true]),
            EquipmentCategory::create(['name' => 'Split AC', 'status' => 'active']),
        ]);
        $cid = $this->asBearer($owner)->postJson('/api/v1/customers', [
            'type' => 'business', 'name' => 'ABC Industries', 'mobile' => '9876543210', 'city' => 'Ahmedabad', 'state_code' => '24',
            'billing_address' => ['line1' => 'Plot 12'],
        ])->assertCreated()->json('data.id');
        $eid = $this->asBearer($owner)->postJson('/api/v1/equipment', ['customer_id' => $cid, 'category_id' => $cat->id, 'name' => 'AC 1', 'serial_no' => 'SN12345'])
            ->assertCreated()->json('data.id');
        $contract = $this->asBearer($owner)->postJson('/api/v1/amc-contracts', [
            'customer_id' => $cid, 'amc_type_id' => $type->id, 'start_date' => now('Asia/Kolkata')->toDateString(), 'end_date' => now('Asia/Kolkata')->addYear()->subDay()->toDateString(),
            'contract_value' => 12000, 'gst_treatment' => 'exclusive', 'tax_rate' => 18, 'service_frequency' => 'quarterly', 'preventive_visits' => 4,
            'response_time_hours' => 6, 'parts_coverage' => 'excluded', 'equipment' => [['equipment_id' => $eid]],
        ])->assertCreated()->json('data.id');
        $this->asBearer($owner)->postJson("/api/v1/amc-contracts/{$contract}/activate")->assertOk();

        return compact('m', 'owner', 'tech', 'cat', 'cid', 'eid', 'contract');
    }

    public function test_activation_plans_preventive_visits_and_replan_is_guarded(): void
    {
        $w = $this->world();
        $res = $this->asBearer($w['owner'])->getJson("/api/v1/service-visits?amc_contract_id={$w['contract']}")->assertOk();
        $this->assertSame(4, $res->json('meta.pagination.total'));
        $this->assertStringStartsWith('SV/', $res->json('data.0.visit_no'));
        $dates = collect($res->json('data'))->pluck('scheduled_date')->all();
        $this->assertSame($dates, collect($dates)->sort()->values()->all());

        $this->asBearer($w['owner'])->postJson("/api/v1/amc-contracts/{$w['contract']}/plan-visits")->assertStatus(409);
        $this->asBearer($w['owner'])->postJson("/api/v1/amc-contracts/{$w['contract']}/plan-visits", ['replace' => true])->assertOk()->assertJsonPath('data.created', 4);
        $this->asBearer($w['owner'])->getJson("/api/v1/service-visits?amc_contract_id={$w['contract']}")->assertJsonPath('meta.pagination.total', 4);

        // Suspending the contract puts open visits on hold.
        $this->asBearer($w['owner'])->postJson("/api/v1/amc-contracts/{$w['contract']}/suspend")->assertOk();
        $this->asBearer($w['owner'])->getJson("/api/v1/service-visits?amc_contract_id={$w['contract']}&status=on_hold")->assertJsonPath('meta.pagination.total', 4);
    }

    public function test_complaint_coverage_assignment_and_technician_completes_with_signature(): void
    {
        $w = $this->world();
        $c = $this->asBearer($w['owner'])->postJson('/api/v1/complaints', [
            'customer_id' => $w['cid'], 'equipment_id' => $w['eid'], 'description' => 'AC not cooling', 'priority' => 'high', 'source' => 'phone',
        ])->assertCreated()->json('data.id');
        $this->asBearer($w['owner'])->getJson("/api/v1/complaints/{$c}")->assertOk()
            ->assertJsonPath('data.amc_coverage', 'covered')->assertJsonPath('data.is_chargeable', false)->assertJsonPath('data.status', 'received');

        $visit = $this->asBearer($w['owner'])->postJson("/api/v1/complaints/{$c}/assign", [
            'technician_id' => $w['tech']->id, 'scheduled_date' => now('Asia/Kolkata')->toDateString(),
        ])->assertOk()->json('data.visit_id');

        $tech = $this->loginCompany($w['tech'])['token'];
        // Technicians only see their own work.
        $list = $this->asBearer($tech)->getJson('/api/v1/service-visits')->assertOk();
        $this->assertSame([$visit], collect($list->json('data'))->pluck('id')->all());
        $preventive = ServiceVisit::withoutGlobalScope('company')->where('kind', 'preventive')->value('id');
        $this->asBearer($tech)->getJson("/api/v1/service-visits/{$preventive}")->assertNotFound();

        $this->asBearer($tech)->postJson("/api/v1/service-visits/{$visit}/start", ['latitude' => 23.02, 'longitude' => 72.57])->assertOk();
        $this->asBearer($tech)->getJson("/api/v1/service-visits/{$visit}/job")->assertOk()->assertJsonPath('data.can_work', true);

        $payload = ['work_performed' => 'Cleaned filters, topped up gas', 'parts' => [['part_name' => 'Gas R32', 'quantity' => 1, 'unit' => 'kg', 'is_chargeable' => true, 'unit_price' => 1500]],
            'signature' => self::PNG, 'signer_name' => 'Mahesh Patel'];
        $report = $this->asBearer($tech)->post("/api/v1/service-visits/{$visit}/report", ['payload' => json_encode($payload)], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.report_id');
        $this->asBearer($tech)->post("/api/v1/service-visits/{$visit}/report", ['payload' => json_encode($payload)], ['Accept' => 'application/json'])->assertStatus(409);

        $this->asBearer($w['owner'])->getJson("/api/v1/complaints/{$c}")->assertJsonPath('data.status', 'customer_acknowledged');
        $this->asBearer($w['owner'])->getJson("/api/v1/service-visits/{$visit}")->assertJsonPath('data.status', 'completed');
        $this->asBearer($w['owner'])->getJson("/api/v1/service-reports/{$report}")->assertOk()
            ->assertJsonPath('data.signature.name', 'Mahesh Patel')->assertJsonCount(1, 'data.parts');
        $this->asBearer($w['owner'])->get("/api/v1/service-reports/{$report}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->asBearer($w['owner'])->get("/api/v1/service-reports/{$report}/files/signature")->assertOk();
        $this->asBearer($w['owner'])->postJson("/api/v1/service-reports/{$report}/approve")->assertOk();

        // Technicians cannot close complaints.
        $this->asBearer($tech)->postJson("/api/v1/complaints/{$c}/status", ['status' => 'closed'])->assertForbidden();
        $this->asBearer($w['owner'])->postJson("/api/v1/complaints/{$c}/status", ['status' => 'closed'])->assertOk();
        $this->asBearer($w['owner'])->postJson("/api/v1/complaints/{$c}/status", ['status' => 'reopened'])->assertStatus(422);
    }

    public function test_required_checklist_answers_are_enforced(): void
    {
        $w = $this->world();
        $tpl = $this->asBearer($w['owner'])->postJson('/api/v1/checklists', [
            'name' => 'AC PM', 'equipment_category_id' => $w['cat']->id, 'is_default' => true,
            'questions' => [['question' => 'Filter cleaned?', 'type' => 'yes_no', 'is_required' => true], ['question' => 'Gas pressure', 'type' => 'numeric', 'unit' => 'psi', 'min_value' => 60, 'max_value' => 80]],
        ])->assertCreated()->json('data.id');
        $visit = $this->asBearer($w['owner'])->getJson("/api/v1/service-visits?amc_contract_id={$w['contract']}")->json('data.0.id');
        $this->asBearer($w['owner'])->postJson("/api/v1/service-visits/{$visit}/reschedule", ['scheduled_date' => now('Asia/Kolkata')->toDateString(), 'reason' => 'Customer asked'])->assertOk();

        $job = $this->asBearer($w['owner'])->getJson("/api/v1/service-visits/{$visit}/job")->assertOk()->assertJsonCount(1, 'data.checklists');
        $q = $job->json('data.checklists.0.questions');

        $this->asBearer($w['owner'])->post("/api/v1/service-visits/{$visit}/report", ['payload' => json_encode(['work_performed' => 'PM done'])], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ["answers.{$q[0]['id']}"]]);
        $this->asBearer($w['owner'])->post("/api/v1/service-visits/{$visit}/report", ['payload' => json_encode(['work_performed' => 'PM done',
            'answers' => [['question_id' => $q[0]['id'], 'answer' => 'yes'], ['question_id' => $q[1]['id'], 'answer' => 95]]])], ['Accept' => 'application/json'])
            ->assertCreated();

        // Editing questions creates version 2; the old answers stay linked to version 1.
        $this->asBearer($w['owner'])->putJson("/api/v1/checklists/{$tpl}", ['questions' => [['question' => 'Filter cleaned?', 'type' => 'yes_no']]])->assertOk();
        $this->asBearer($w['owner'])->getJson("/api/v1/checklists/{$tpl}")->assertJsonCount(2, 'data.versions');
        $this->asBearer($w['owner'])->deleteJson("/api/v1/checklists/{$tpl}")->assertStatus(409);
    }

    public function test_overdue_sweep_and_dashboard(): void
    {
        $w = $this->world();
        $id = $this->asBearer($w['owner'])->getJson("/api/v1/service-visits?amc_contract_id={$w['contract']}")->json('data.0.id');
        ServiceVisit::withoutGlobalScope('company')->whereKey($id)->update(['scheduled_date' => now()->subDays(3)->toDateString()]);
        $this->assertSame(1, VisitService::markOverdue($w['m']->company_id, 'Asia/Kolkata'));
        $this->asBearer($w['owner'])->getJson('/api/v1/dashboard/operations')->assertOk()->assertJsonPath('data.kpis.visits_overdue', 1);
    }

    public function test_public_qr_page_and_request_without_customer_data(): void
    {
        $w = $this->world();
        $this->asBearer($w['owner'])->get("/api/v1/equipment/{$w['eid']}/qr")->assertOk()->assertHeader('content-type', 'image/svg+xml');
        $public = EquipmentQrCode::withoutGlobalScope('company')->where('equipment_id', $w['eid'])->value('public_id');
        $this->flushHeaders();

        $res = $this->getJson("/api/v1/public/equipment/{$public}")->assertOk()->assertJsonPath('data.amc.covered', true);
        $this->assertStringNotContainsString('9876543210', $res->getContent());
        $this->assertStringNotContainsString('ABC Industries', $res->getContent());

        $this->postJson("/api/v1/public/equipment/{$public}/complaints", ['name' => 'Guard', 'mobile' => '9123456780', 'description' => 'Water leaking from AC'])
            ->assertCreated()->assertJsonPath('data.duplicate', false);
        $this->postJson("/api/v1/public/equipment/{$public}/complaints", ['name' => 'Guard', 'mobile' => '9123456780', 'description' => 'Still leaking'])
            ->assertOk()->assertJsonPath('data.duplicate', true);
        $this->getJson('/api/v1/public/equipment/01HZZZZZZZZZZZZZZZZZZZZZZZ')->assertNotFound();
    }

    public function test_other_company_cannot_touch_visits(): void
    {
        $w = $this->world();
        $visit = $this->asBearer($w['owner'])->getJson('/api/v1/service-visits')->json('data.0.id');
        $other = $this->makeCompany('Other Co', ['email' => 'other@example.test']);
        $tok = $this->loginCompany($other->user)['token'];
        $this->asBearer($tok)->getJson("/api/v1/service-visits/{$visit}")->assertNotFound();
        $this->asBearer($tok)->postJson("/api/v1/service-visits/{$visit}/cancel", ['reason' => 'nope'])->assertNotFound();
        $this->assertSame(0, CompanyMembership::where('company_id', $other->company_id)->where('user_id', $w['tech']->id)->count());
    }
}
