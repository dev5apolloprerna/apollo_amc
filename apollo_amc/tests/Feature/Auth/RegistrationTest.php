<?php

namespace Tests\Feature\Auth;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    private function payload(array $over = []): array
    {
        return array_merge([
            'owner_name' => 'Ravi Shah', 'email' => 'ravi@coolfix.in', 'mobile' => '9876543210',
            'password' => 'Secret@1234', 'password_confirmation' => 'Secret@1234',
            'company_name' => 'CoolFix Services', 'industry_code' => 'hvac',
            'address_line1' => '12 Ring Road', 'city' => 'Surat', 'state' => 'Gujarat', 'state_code' => '24', 'pincode' => '395003',
            'gstin' => '24ABCDE1234F1Z5', 'employee_count_range' => '6-20', 'technician_count_range' => '1-5',
            'service_categories' => ['Split AC'], 'notification_channels' => ['email', 'whatsapp'], 'accept_terms' => true,
        ], $over);
    }

    public function test_full_flow_register_verify_trial_login(): void
    {
        Mail::fake();
        $this->postJson('/api/v1/auth/register', $this->payload())->assertCreated()
            ->assertJsonPath('data.verification_required', true);

        $company = Company::where('name', 'CoolFix Services')->firstOrFail();
        $this->assertSame('pending_verification', $company->status);
        $this->assertDatabaseHas('equipment_categories', ['company_id' => $company->id, 'name' => 'Split AC']);
        $this->assertDatabaseHas('checklist_templates', ['company_id' => $company->id]);

        // Cannot sign in before verifying.
        $this->postJson('/api/v1/auth/login', ['email' => 'ravi@coolfix.in', 'password' => 'Secret@1234'])
            ->assertStatus(403)->assertJsonPath('errors.email_verification.0', 'required');

        $token = Str::random(64);
        DB::table('email_verification_tokens')->update(['token_hash' => hash('sha256', $token)]);
        $this->postJson('/api/v1/auth/verify-email', ['token' => $token])->assertOk();

        $this->assertSame('active', $company->fresh()->status);
        $login = $this->loginCompany(User::where('email', 'ravi@coolfix.in')->first(), null, 'Secret@1234');
        $sub = $login['body']['data']['me']['subscription'];
        $this->assertSame('trial', $sub['status']);
        $this->assertSame(7, $sub['days_left']);
        $this->assertSame(25, $sub['limits']['customers']);
        $this->assertFalse($sub['read_only']);
    }

    public function test_validation_rules(): void
    {
        $this->makeCompany('Taken', ['email' => 'taken@x.in']);
        $this->postJson('/api/v1/auth/register', $this->payload([
            'email' => 'taken@x.in', 'mobile' => '12345', 'gstin' => '27ABCDE1234F1Z5', 'accept_terms' => false, 'industry_code' => 'nope',
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['email', 'mobile', 'gstin', 'accept_terms', 'industry_code']]);

        $this->postJson('/api/v1/auth/register', $this->payload(['email' => 'x@mailinator.com']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_public_plans_are_gst_inclusive_from_database(): void
    {
        $plans = collect($this->getJson('/api/v1/plans')->assertOk()->json('data'))->keyBy('code');
        $monthly = collect($plans['starter']['prices'])->firstWhere('cycle', 'monthly');
        $this->assertSame('799.00', $monthly['price']);
        $this->assertSame('677.12', $monthly['taxable']);
        $this->assertSame('121.88', $monthly['gst']);
    }
}
