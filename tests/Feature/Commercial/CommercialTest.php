<?php

namespace Tests\Feature\Commercial;

use App\Mail\TemplateMail;
use App\Models\AmcType;
use App\Models\EquipmentCategory;
use App\Models\NotificationLog;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CommercialTest extends TestCase
{
    /** Gujarat company, a Gujarat customer with one AC, an AMC type. */
    private function world(): array
    {
        Mail::fake();
        $m = $this->makeCompany();
        $m->company->forceFill(['status' => 'active', 'state_code' => '24'])->save();
        $owner = $this->loginCompany($m->user)['token'];
        [$type, $cat] = app(TenantContext::class)->runAs($m->company, fn () => [
            AmcType::create(['name' => 'Comprehensive', 'code' => 'CAMC', 'category' => 'comprehensive', 'parts_included' => true, 'is_active' => true]),
            EquipmentCategory::create(['name' => 'Split AC', 'status' => 'active']),
        ]);
        $cid = $this->asBearer($owner)->postJson('/api/v1/customers', ['type' => 'business', 'name' => 'ABC Industries', 'mobile' => '9876543210', 'email' => 'abc@example.test',
            'city' => 'Ahmedabad', 'state_code' => '24', 'billing_address' => ['line1' => 'Plot 12']])->assertCreated()->json('data.id');
        $eid = $this->asBearer($owner)->postJson('/api/v1/equipment', ['customer_id' => $cid, 'category_id' => $cat->id, 'name' => 'AC 1'])->assertCreated()->json('data.id');

        return compact('m', 'owner', 'type', 'cid', 'eid');
    }

    private function contract(array $w, string $start, string $end): int
    {
        $id = $this->asBearer($w['owner'])->postJson('/api/v1/amc-contracts', [
            'customer_id' => $w['cid'], 'amc_type_id' => $w['type']->id, 'start_date' => $start, 'end_date' => $end, 'contract_value' => 10000, 'gst_treatment' => 'exclusive',
            'tax_rate' => 18, 'service_frequency' => 'quarterly', 'preventive_visits' => 4, 'parts_coverage' => 'excluded', 'equipment' => [['equipment_id' => $w['eid']]],
        ])->assertCreated()->json('data.id');
        $this->asBearer($w['owner'])->postJson("/api/v1/amc-contracts/{$id}/activate")->assertOk();

        return $id;
    }

    public function test_quotation_gst_send_public_accept_and_convert(): void
    {
        $w = $this->world();
        $items = [['description' => 'AMC for split AC', 'equipment_id' => $w['eid'], 'quantity' => 1, 'rate' => 10000, 'tax_rate' => 18],
            ['description' => 'Gas top-up', 'quantity' => 2, 'rate' => 1250.50, 'tax_rate' => 18]];
        $calc = $this->asBearer($w['owner'])->postJson('/api/v1/quotations/calculate', ['customer_id' => $w['cid'], 'items' => $items])->assertOk();
        $this->assertSame('12501.00', $calc->json('data.totals.taxable'));
        $this->assertSame('1125.09', $calc->json('data.totals.cgst'));
        $this->assertSame('0.00', $calc->json('data.totals.igst'));
        $this->assertSame('14751.18', $calc->json('data.totals.total'));
        // Another state → IGST.
        $this->asBearer($w['owner'])->postJson('/api/v1/quotations/calculate', ['place_of_supply' => '27', 'items' => $items])->assertJsonPath('data.totals.igst', '2250.18');

        $id = $this->asBearer($w['owner'])->postJson('/api/v1/quotations', ['type' => 'new_amc', 'customer_id' => $w['cid'], 'items' => $items])->assertCreated()->json('data.id');
        $q = $this->asBearer($w['owner'])->getJson("/api/v1/quotations/{$id}")->assertOk()->assertJsonPath('data.grand_total', '14751.18');
        $this->assertStringStartsWith('QT/', $q->json('data.quotation_no'));

        $this->asBearer($w['owner'])->postJson("/api/v1/quotations/{$id}/send")->assertOk()->assertJsonPath('data.emailed', true);
        Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo('abc@example.test') && str_contains($m->subjectLine, 'Quotation QT/'));
        $public = basename($q->json('data.public_url'));

        $this->flushHeaders();
        $this->getJson("/api/v1/public/quotations/{$public}")->assertOk()->assertJsonPath('data.can_respond', true)->assertJsonPath('data.grand_total', '14751.18');
        $this->postJson("/api/v1/public/quotations/{$public}/respond", ['action' => 'accept', 'name' => 'Mahesh'])->assertStatus(422);
        $this->postJson("/api/v1/public/quotations/{$public}/respond", ['action' => 'accept', 'name' => 'Mahesh', 'agree' => true])->assertOk();
        $this->postJson("/api/v1/public/quotations/{$public}/respond", ['action' => 'reject'])->assertStatus(409);

        $this->asBearer($w['owner'])->getJson("/api/v1/quotations/{$id}")->assertJsonPath('data.status', 'accepted')->assertJsonPath('data.accepted_by_name', 'Mahesh');
        $conv = $this->asBearer($w['owner'])->postJson("/api/v1/quotations/{$id}/convert")->assertOk()->assertJsonPath('data.type', 'contract');
        $this->asBearer($w['owner'])->getJson('/api/v1/amc-contracts/'.$conv->json('data.id'))->assertJsonPath('data.status', 'draft')->assertJsonPath('data.contract_value', '12501.00');
        $this->asBearer($w['owner'])->putJson("/api/v1/quotations/{$id}", ['customer_id' => $w['cid'], 'items' => $items])->assertStatus(409);
    }

    public function test_invoice_payments_balances_and_reversal(): void
    {
        $w = $this->world();
        $c = $this->contract($w, now('Asia/Kolkata')->toDateString(), now('Asia/Kolkata')->addYear()->subDay()->toDateString());
        $inv = $this->asBearer($w['owner'])->postJson("/api/v1/amc-contracts/{$c}/invoice")->assertCreated()->json('data.id');
        $this->asBearer($w['owner'])->postJson("/api/v1/amc-contracts/{$c}/invoice")->assertStatus(409);
        $this->asBearer($w['owner'])->getJson("/api/v1/invoices/{$inv}")->assertJsonPath('data.total_amount', '11800.00')->assertJsonPath('data.status', 'issued')
            ->assertJsonPath('data.cgst', '900.00');

        $this->asBearer($w['owner'])->postJson('/api/v1/payments', ['customer_id' => $w['cid'], 'customer_invoice_id' => $inv, 'amount' => 20000, 'mode' => 'upi'])->assertStatus(422);
        $p1 = $this->asBearer($w['owner'])->postJson('/api/v1/payments', ['customer_id' => $w['cid'], 'customer_invoice_id' => $inv, 'amount' => 5000, 'mode' => 'upi', 'transaction_reference' => 'UPI123'])
            ->assertCreated()->json('data.id');
        $this->asBearer($w['owner'])->getJson("/api/v1/invoices/{$inv}")->assertJsonPath('data.status', 'partially_paid')->assertJsonPath('data.balance', '6800.00');
        $this->asBearer($w['owner'])->getJson("/api/v1/amc-contracts/{$c}")->assertJsonPath('data.payment_status', 'partially_paid');

        $this->asBearer($w['owner'])->postJson('/api/v1/payments', ['customer_id' => $w['cid'], 'customer_invoice_id' => $inv, 'amount' => 6800, 'mode' => 'cheque'])->assertStatus(422);
        $p2 = $this->asBearer($w['owner'])->postJson('/api/v1/payments', ['customer_id' => $w['cid'], 'customer_invoice_id' => $inv, 'amount' => 6800, 'mode' => 'cheque', 'cheque_no' => '000123'])
            ->assertCreated()->json('data.id');
        $this->asBearer($w['owner'])->getJson("/api/v1/invoices/{$inv}")->assertJsonPath('data.status', 'paid');
        $this->asBearer($w['owner'])->getJson("/api/v1/amc-contracts/{$c}")->assertJsonPath('data.payment_status', 'paid');

        $this->asBearer($w['owner'])->postJson("/api/v1/payments/{$p2}/status", ['status' => 'bounced', 'note' => 'Insufficient funds'])->assertOk();
        $this->asBearer($w['owner'])->getJson("/api/v1/invoices/{$inv}")->assertJsonPath('data.status', 'partially_paid')->assertJsonPath('data.balance', '6800.00');
        $this->asBearer($w['owner'])->postJson("/api/v1/invoices/{$inv}/cancel", ['reason' => 'Mistake'])->assertStatus(409);

        $this->asBearer($w['owner'])->get("/api/v1/invoices/{$inv}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->asBearer($w['owner'])->get("/api/v1/payments/{$p1}/receipt")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->asBearer($w['owner'])->getJson('/api/v1/payments')->assertOk()->assertJsonPath('meta.total_received', 5000);
        Mail::assertSent(TemplateMail::class, fn ($m) => str_contains($m->subjectLine, 'Payment received'));
    }

    public function test_renewal_pipeline_to_renewed_contract(): void
    {
        $w = $this->world();
        $tz = 'Asia/Kolkata';
        $c = $this->contract($w, now($tz)->subDays(345)->toDateString(), now($tz)->addDays(20)->toDateString());
        $list = $this->asBearer($w['owner'])->getJson('/api/v1/renewals?status=open')->assertOk();
        $this->assertSame(1, $list->json('meta.pagination.total'));
        $rid = $list->json('data.0.id');
        $this->assertSame(20, $list->json('data.0.days_left'));

        $this->asBearer($w['owner'])->postJson("/api/v1/renewals/{$rid}/followups", ['followup_date' => now($tz)->toDateString(), 'channel' => 'call',
            'outcome' => 'Customer wants 5% discount', 'next_followup_date' => now($tz)->addDays(3)->toDateString()])->assertCreated();
        $this->asBearer($w['owner'])->getJson("/api/v1/renewals/{$rid}")->assertJsonPath('data.status', 'customer_contacted')->assertJsonCount(1, 'data.followups');
        $this->asBearer($w['owner'])->putJson("/api/v1/renewals/{$rid}", ['proposed_value' => 9500])->assertOk();
        $this->asBearer($w['owner'])->putJson("/api/v1/renewals/{$rid}", ['status' => 'lost'])->assertStatus(422);

        $qid = $this->asBearer($w['owner'])->postJson("/api/v1/renewals/{$rid}/quotation")->assertOk()->json('data.quotation_id');
        $this->asBearer($w['owner'])->getJson("/api/v1/quotations/{$qid}")->assertJsonPath('data.type', 'amc_renewal')->assertJsonPath('data.taxable_amount', '9500.00');
        $this->asBearer($w['owner'])->getJson("/api/v1/renewals/{$rid}")->assertJsonPath('data.status', 'quotation_draft');

        $new = $this->asBearer($w['owner'])->postJson("/api/v1/renewals/{$rid}/renew")->assertOk()->json('data.contract_id');
        $this->asBearer($w['owner'])->getJson("/api/v1/amc-contracts/{$new}")->assertJsonPath('data.start_date', now($tz)->addDays(21)->toDateString());
        $this->asBearer($w['owner'])->postJson("/api/v1/amc-contracts/{$new}/activate")->assertOk();
        $this->asBearer($w['owner'])->getJson("/api/v1/renewals/{$rid}")->assertJsonPath('data.status', 'renewed')->assertJsonPath('data.renewed_contract_id', $new);
    }

    public function test_notifications_inbox_preferences_and_idempotent_reminders(): void
    {
        $w = $this->world();
        $tech = $this->addMember($w['m'], ['technician']);
        $cmp = $this->asBearer($w['owner'])->postJson('/api/v1/complaints', ['customer_id' => $w['cid'], 'equipment_id' => $w['eid'], 'description' => 'Not cooling', 'priority' => 'high'])
            ->assertCreated()->json('data.id');
        Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo('abc@example.test') && str_contains($m->subjectLine, 'Complaint'));
        $this->asBearer($w['owner'])->postJson("/api/v1/complaints/{$cmp}/assign", ['technician_id' => $tech->id, 'scheduled_date' => now('Asia/Kolkata')->toDateString()])->assertOk();
        Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo($tech->email) && str_contains($m->subjectLine, 'New job'));

        $tok = $this->loginCompany($tech)['token'];
        $inbox = $this->asBearer($tok)->getJson('/api/v1/notifications')->assertOk();
        $this->assertSame(1, $inbox->json('meta.unread'));
        $this->asBearer($tok)->postJson('/api/v1/notifications/read-all')->assertOk();
        $this->asBearer($tok)->getJson('/api/v1/notifications/unread')->assertJsonPath('data.unread', 0);
        $this->asBearer($tok)->getJson('/api/v1/notification-settings')->assertForbidden();

        // Turning off an event stops the email.
        $this->asBearer($w['owner'])->putJson('/api/v1/notification-settings', ['preferences' => [['event_key' => 'complaint.created', 'channel' => 'email', 'enabled' => false]]])->assertOk();
        $before = NotificationLog::where('company_id', $w['m']->company_id)->count();
        $this->asBearer($w['owner'])->postJson('/api/v1/complaints', ['customer_id' => $w['cid'], 'description' => 'Second issue', 'priority' => 'low'])->assertCreated();
        $this->assertSame($before, NotificationLog::where('company_id', $w['m']->company_id)->count());

        // Company template override is used.
        $this->asBearer($w['owner'])->putJson('/api/v1/notification-templates/invoice.issued', ['subject' => 'Bill {{invoice_no}} ready', 'body' => 'Hi {{customer_name}}'])->assertOk();
        $c = $this->contract($w, now('Asia/Kolkata')->toDateString(), now('Asia/Kolkata')->addYear()->subDay()->toDateString());
        $this->asBearer($w['owner'])->postJson("/api/v1/amc-contracts/{$c}/invoice", ['invoice_date' => now('Asia/Kolkata')->subDays(30)->toDateString(),
            'due_date' => now('Asia/Kolkata')->subDays(10)->toDateString()])->assertCreated();
        Mail::assertSent(TemplateMail::class, fn ($m) => str_starts_with($m->subjectLine, 'Bill INV/'));

        // Reminder job can run repeatedly without duplicate emails.
        $this->artisan('apollo:notifications:run', ['--force-hours' => true])->assertSuccessful();
        $this->artisan('apollo:notifications:run', ['--force-hours' => true])->assertSuccessful();
        Mail::assertSent(TemplateMail::class, fn ($m) => str_contains($m->subjectLine, 'Payment reminder'));
        $reminders = collect(Mail::sent(TemplateMail::class))->filter(fn ($m) => str_contains($m->subjectLine, 'Payment reminder'))->count();
        $this->assertSame(1, $reminders);
    }

    public function test_reports_summary_export_and_permissions(): void
    {
        $w = $this->world();
        $c = $this->contract($w, now('Asia/Kolkata')->toDateString(), now('Asia/Kolkata')->addYear()->subDay()->toDateString());
        $inv = $this->asBearer($w['owner'])->postJson("/api/v1/amc-contracts/{$c}/invoice")->json('data.id');
        $this->asBearer($w['owner'])->postJson('/api/v1/payments', ['customer_id' => $w['cid'], 'customer_invoice_id' => $inv, 'amount' => 1000, 'mode' => 'cash'])->assertCreated();

        $r = $this->asBearer($w['owner'])->getJson('/api/v1/reports/summary')->assertOk();
        $this->assertSame(1, $r->json('data.contracts.active'));
        $this->assertEquals(11800, $r->json('data.finance.invoiced'));
        $this->assertEquals(1000, $r->json('data.finance.collected'));
        $this->assertEquals(10800, $r->json('data.finance.outstanding'));
        $this->assertCount(12, $r->json('data.trend'));

        $this->asBearer($w['owner'])->get('/api/v1/reports/export/invoices')->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->asBearer($w['owner'])->get('/api/v1/reports/export/nope')->assertStatus(422);

        $tech = $this->loginCompany($this->addMember($w['m'], ['technician']))['token'];
        $this->asBearer($tech)->getJson('/api/v1/reports/summary')->assertForbidden();
        $this->asBearer($tech)->getJson('/api/v1/invoices')->assertForbidden();
    }
}
