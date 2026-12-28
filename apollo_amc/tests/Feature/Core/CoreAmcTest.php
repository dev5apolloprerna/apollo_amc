<?php

namespace Tests\Feature\Core;

use App\Models\AmcType;
use App\Models\EquipmentCategory;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CoreAmcTest extends TestCase
{
    private function setupCompany(): array
    {
        $m = $this->makeCompany();
        $token = $this->loginCompany($m->user)['token'];
        $type = app(TenantContext::class)->runAs($m->company, fn () => AmcType::create(['name' => 'Comprehensive', 'code' => 'CAMC', 'category' => 'comprehensive', 'parts_included' => true, 'is_active' => true]));
        $cat = app(TenantContext::class)->runAs($m->company, fn () => EquipmentCategory::create(['name' => 'Split AC', 'status' => 'active']));

        return [$m, $token, $type, $cat];
    }

    private function customer(string $token, string $mobile = '9876543210'): int
    {
        return $this->asBearer($token)->postJson('/api/v1/customers', [
            'type' => 'business', 'name' => 'ABC Industries', 'mobile' => $mobile, 'city' => 'Ahmedabad', 'state' => 'Gujarat', 'state_code' => '24',
            'billing_address' => ['line1' => 'Plot 12'], 'locations' => [['name' => 'Sanand Factory', 'address_line1' => 'GIDC', 'city' => 'Sanand']],
        ])->assertCreated()->json('data.id');
    }

    private function equipment(string $token, int $customerId, int $catId, string $serial): int
    {
        return $this->asBearer($token)->postJson('/api/v1/equipment', [
            'customer_id' => $customerId, 'category_id' => $catId, 'name' => 'AC '.$serial, 'serial_no' => $serial, 'warranty_start' => now()->subYear()->toDateString(), 'warranty_expiry' => now()->addDays(10)->toDateString(),
        ])->assertCreated()->json('data.id');
    }

    public function test_customer_codes_duplicates_and_archive(): void
    {
        [, $token] = $this->setupCompany();
        $id = $this->customer($token);
        $this->asBearer($token)->getJson("/api/v1/customers/{$id}")->assertOk()
            ->assertJsonPath('data.customer_code', 'CUST-00001')->assertJsonCount(1, 'data.locations');

        $this->asBearer($token)->postJson('/api/v1/customers', ['type' => 'individual', 'name' => 'Dup', 'mobile' => '9876543210'])
            ->assertStatus(409)->assertJsonStructure(['errors' => ['duplicates']]);

        $this->asBearer($token)->postJson("/api/v1/customers/{$id}/archive")->assertOk();
        $this->asBearer($token)->getJson('/api/v1/customers')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_equipment_must_belong_to_customer_and_warranty_status(): void
    {
        [$m, $token, , $cat] = $this->setupCompany();
        $c1 = $this->customer($token, '9876543210');
        $c2 = $this->customer($token, '9876500001');
        $locOfC2 = $this->asBearer($token)->getJson("/api/v1/customers/{$c2}/locations")->json('data.0.id');

        $this->asBearer($token)->postJson('/api/v1/equipment', ['customer_id' => $c1, 'location_id' => $locOfC2, 'name' => 'AC', 'category_id' => $cat->id])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['location_id']]);

        $eid = $this->equipment($token, $c1, $cat->id, 'SN1');
        $this->asBearer($token)->getJson("/api/v1/equipment/{$eid}")->assertOk()
            ->assertJsonPath('data.asset_code', 'EQ-00001')->assertJsonPath('data.warranty_status', 'expiring');
    }

    public function test_amc_pricing_overlap_and_activation(): void
    {
        [, $token, $type, $cat] = $this->setupCompany();
        $cid = $this->customer($token);
        $eid = $this->equipment($token, $cid, $cat->id, 'SN1');
        $payload = [
            'customer_id' => $cid, 'amc_type_id' => $type->id, 'start_date' => now()->toDateString(), 'end_date' => now()->addYear()->subDay()->toDateString(),
            'contract_value' => 10000, 'discount' => 0, 'gst_treatment' => 'exclusive', 'tax_rate' => 18, 'service_frequency' => 'quarterly',
            'preventive_visits' => 4, 'parts_coverage' => 'excluded', 'equipment' => [['equipment_id' => $eid]],
        ];

        $first = $this->asBearer($token)->postJson('/api/v1/amc-contracts', $payload)->assertCreated()->json('data.id');
        $this->asBearer($token)->getJson("/api/v1/amc-contracts/{$first}")->assertOk()
            ->assertJsonPath('data.status', 'draft')->assertJsonPath('data.taxable_amount', '10000.00')
            ->assertJsonPath('data.tax_amount', '1800.00')->assertJsonPath('data.total_amount', '11800.00');
        $this->asBearer($token)->postJson("/api/v1/amc-contracts/{$first}/activate")->assertOk()->assertJsonPath('data.status', 'active');

        // Same asset, same period → blocked; with approval + notes → allowed.
        $this->asBearer($token)->postJson('/api/v1/amc-contracts', $payload)->assertStatus(409)->assertJsonStructure(['errors' => ['overlaps']]);
        $payload['allow_overlap'] = true;
        $payload['equipment'] = [['equipment_id' => $eid, 'coverage_notes' => 'Compressor only']];
        $this->asBearer($token)->postJson('/api/v1/amc-contracts', $payload)->assertCreated();

        // Active contracts cannot change price.
        $this->asBearer($token)->putJson("/api/v1/amc-contracts/{$first}", ['contract_value' => 5])->assertStatus(409);
        $this->asBearer($token)->get("/api/v1/amc-contracts/{$first}/pdf")->assertOk();
    }

    public function test_contract_rejects_other_customers_equipment_and_other_tenants(): void
    {
        [, $token, $type, $cat] = $this->setupCompany();
        $c1 = $this->customer($token, '9876543210');
        $c2 = $this->customer($token, '9876500001');
        $e2 = $this->equipment($token, $c2, $cat->id, 'SN2');
        $this->asBearer($token)->postJson('/api/v1/amc-contracts', [
            'customer_id' => $c1, 'amc_type_id' => $type->id, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'contract_value' => 1,
            'gst_treatment' => 'exempt', 'tax_rate' => 0, 'service_frequency' => 'yearly', 'preventive_visits' => 1, 'parts_coverage' => 'excluded',
            'equipment' => [['equipment_id' => $e2]],
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['equipment']]);

        $this->flushHeaders();
        $other = $this->makeCompany('Other Co');
        $otherToken = $this->loginCompany($other->user)['token'];
        $this->asBearer($otherToken)->getJson("/api/v1/customers/{$c1}")->assertStatus(404);
        $this->asBearer($otherToken)->getJson("/api/v1/equipment/{$e2}")->assertStatus(404);
        $this->asBearer($otherToken)->getJson('/api/v1/customers')->assertJsonCount(0, 'data');
    }

    public function test_excel_import_customers_preview_and_confirm(): void
    {
        [, $token] = $this->setupCompany();
        $book = new Spreadsheet();
        $book->getActiveSheet()->fromArray([
            ['Customer name *', 'Mobile *', 'City', 'State'],
            ['Good Row', '9811111111', 'Surat', 'Gujarat'],
            ['Bad Mobile', '12345', 'Surat', 'Gujarat'],
            ['Bad State', '9822222222', 'Surat', 'Atlantis'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($book))->save($path);

        $job = $this->asBearer($token)->post('/api/v1/imports', [
            'type' => 'customers', 'file' => new UploadedFile($path, 'customers.xlsx', null, null, true),
        ], ['Accept' => 'application/json'])->assertCreated();
        $this->assertSame(3, $job->json('data.total_rows'));
        $this->assertSame(1, $job->json('data.valid_rows'));
        $this->assertSame(2, $job->json('data.invalid_rows'));

        $this->asBearer($token)->postJson('/api/v1/imports/'.$job->json('data.id').'/confirm')->assertOk()->assertJsonPath('data.status', 'completed');
        $this->asBearer($token)->getJson('/api/v1/customers?search=Good')->assertJsonCount(1, 'data');
        $this->asBearer($token)->get('/api/v1/imports/'.$job->json('data.id').'/errors')->assertOk();
    }

    public function test_expired_subscription_blocks_writes_but_allows_reads(): void
    {
        [$m, $token] = $this->setupCompany();
        $sub = app(\App\Services\Billing\SubscriptionService::class)->current($m->company);
        $sub->forceFill(['paid_through' => now()->subDays(10)->toDateString()])->save();

        $this->asBearer($token)->getJson('/api/v1/customers')->assertOk();
        $this->asBearer($token)->postJson('/api/v1/customers', ['type' => 'individual', 'name' => 'X', 'mobile' => '9800000000'])
            ->assertStatus(403)->assertJsonPath('errors.subscription.0', 'read_only');
    }
}
