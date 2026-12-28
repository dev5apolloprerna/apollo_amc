<?php

namespace Tests\Feature\Mobile;

use App\Models\DeviceToken;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    public function test_mobile_login_refresh_in_body_and_app_config(): void
    {
        $m = $this->makeCompany();
        $this->getJson('/api/v1/app-config')->assertOk()->assertJsonPath('data.min_version', '1.0.0')->assertJsonPath('data.push_enabled', false);

        $login = $this->withHeader('X-Client-Type', 'mobile')->postJson('/api/v1/auth/login', ['email' => $m->user->email, 'password' => 'Password@123'])->assertOk();
        $refresh = $login->json('data.refresh_token');
        $this->assertNotEmpty($refresh);
        $this->assertNotEmpty($login->json('data.me.permissions'));

        $again = $this->withHeader('X-Client-Type', 'mobile')->postJson('/api/v1/auth/refresh', ['refresh_token' => $refresh])->assertOk();
        $this->assertNotSame($refresh, $again->json('data.refresh_token'));
        // Rotated: the old refresh token no longer works.
        $this->withHeader('X-Client-Type', 'mobile')->postJson('/api/v1/auth/refresh', ['refresh_token' => $refresh])->assertUnauthorized();
    }

    public function test_device_registration_and_push_on_job_assignment(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);
        $file = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($file, json_encode(['type' => 'service_account', 'project_id' => 'apollo-test', 'client_email' => 'push@apollo-test.iam.gserviceaccount.com', 'private_key' => $pem]));
        config(['apollo.push.firebase_credentials' => $file]);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.test', 'expires_in' => 3600]),
            'fcm.googleapis.com/*' => Http::sequence()->push(['name' => 'projects/apollo-test/messages/1'])->push(['error' => ['status' => 'UNREGISTERED']], 404),
        ]);

        $m = $this->makeCompany();
        $m->company->forceFill(['status' => 'active'])->save();
        $owner = $this->loginCompany($m->user)['token'];
        $tech = $this->addMember($m, ['technician']);
        $techToken = $this->loginCompany($tech)['token'];
        $this->asBearer($techToken)->postJson('/api/v1/devices', ['token' => str_repeat('fcmtoken', 5), 'platform' => 'android'])->assertOk()->assertJsonPath('data.push_enabled', true);

        $cid = $this->asBearer($owner)->postJson('/api/v1/customers', ['type' => 'individual', 'name' => 'Ravi', 'mobile' => '9876543210', 'city' => 'Surat', 'state_code' => '24',
            'billing_address' => ['line1' => 'Ring Road']])->assertCreated()->json('data.id');
        $today = now('Asia/Kolkata')->toDateString();
        $this->asBearer($owner)->postJson('/api/v1/service-visits', ['customer_id' => $cid, 'kind' => 'inspection', 'scheduled_date' => $today, 'technician_id' => $tech->id])->assertCreated();
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'fcm.googleapis.com') && $r['message']['token'] === str_repeat('fcmtoken', 5)
            && str_contains($r['message']['notification']['title'], 'SV/'));

        // Second push gets UNREGISTERED → token removed.
        $this->asBearer($owner)->postJson('/api/v1/service-visits', ['customer_id' => $cid, 'kind' => 'inspection', 'scheduled_date' => $today, 'technician_id' => $tech->id])->assertCreated();
        $this->assertSame(0, DeviceToken::count());
        @unlink($file);
    }
}
