<?php

namespace Tests\Feature\Ops;

use App\Models\NotificationLog;
use App\Models\WhatsappMessageLog;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OpsTest extends TestCase
{
    public function test_whatsapp_connect_send_template_and_delivery_webhook(): void
    {
        Http::fake([
            'graph.facebook.com/*/123456789012345?*' => Http::response(['display_phone_number' => '+91 98765 00000', 'verified_name' => 'Acme Services', 'id' => '123456789012345']),
            'graph.facebook.com/*/123456789012345/messages' => Http::response(['messages' => [['id' => 'wamid.TEST1']]]),
        ]);
        $m = $this->makeCompany();
        $m->company->forceFill(['status' => 'active'])->save();
        $owner = $this->loginCompany($m->user)['token'];

        $this->asBearer($owner)->putJson('/api/v1/whatsapp', ['enabled' => true, 'phone_number_id' => '123456789012345'])->assertStatus(422);
        $this->asBearer($owner)->putJson('/api/v1/whatsapp', ['enabled' => true, 'phone_number_id' => '123456789012345', 'access_token' => str_repeat('EAAG', 10),
            'app_secret' => 'app-secret-0123456789'])->assertOk()->assertJsonPath('data.display_phone', '+91 98765 00000');
        $s = $this->asBearer($owner)->getJson('/api/v1/whatsapp')->assertOk()->assertJsonPath('data.ready', true)->assertJsonPath('data.has_token', true);
        $this->assertStringNotContainsString('EAAGEAAG', $s->getContent());
        $verify = $s->json('data.verify_token');

        $this->asBearer($owner)->putJson('/api/v1/whatsapp/templates/complaint.created', ['template_name' => 'complaint_registered', 'language' => 'en', 'params' => ['customer_name', 'complaint_no']])->assertOk();
        $cid = $this->asBearer($owner)->postJson('/api/v1/customers', ['type' => 'individual', 'name' => 'Ravi Shah', 'mobile' => '9876543210', 'city' => 'Surat', 'state_code' => '24', 'billing_address' => ['line1' => 'Ring Road']])->assertCreated()->json('data.id');
        $this->asBearer($owner)->postJson('/api/v1/complaints', ['customer_id' => $cid, 'description' => 'AC leaking', 'priority' => 'medium'])->assertCreated();

        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/messages') && $r['to'] === '919876543210'
            && $r['template']['name'] === 'complaint_registered' && $r['template']['components'][0]['parameters'][0]['text'] === 'Ravi Shah');
        $log = WhatsappMessageLog::where('provider_message_id', 'wamid.TEST1')->firstOrFail();
        $this->assertSame('sent', $log->status);

        // Delivery webhook: bad signature rejected, good one updates both logs.
        $public = $m->company->public_id;
        $body = json_encode(['entry' => [['changes' => [['value' => ['statuses' => [['id' => 'wamid.TEST1', 'status' => 'delivered']]]]]]]]);
        $this->flushHeaders();
        $this->call('POST', "/api/v1/webhooks/whatsapp/{$public}", [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=bad'], $body)->assertStatus(401);
        $this->call('POST', "/api/v1/webhooks/whatsapp/{$public}", [], [], [], ['CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'app-secret-0123456789')], $body)->assertOk();
        $this->assertSame('delivered', $log->fresh()->status);
        $this->assertSame('delivered', NotificationLog::find($log->notification_log_id)->status);

        $this->get("/api/v1/webhooks/whatsapp/{$public}?hub.mode=subscribe&hub.verify_token={$verify}&hub.challenge=12345")->assertOk()->assertSee('12345');
        $this->get("/api/v1/webhooks/whatsapp/{$public}?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=1")->assertForbidden();
    }

    public function test_backup_command_and_super_admin_download(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('logos/1/logo.png', 'png-bytes');
        $this->makeCompany();
        $this->artisan('apollo:backup')->assertSuccessful();
        $files = Storage::disk('local')->files('backups');
        $this->assertCount(1, $files);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('local')->path($files[0])));
        $this->assertNotFalse($zip->locateName('database.sql'));
        $this->assertNotFalse($zip->locateName('files/logos/1/logo.png'));
        $this->assertStringContainsString('INSERT INTO', (string) $zip->getFromName('database.sql'));
        $zip->close();

        $admin = $this->loginAdmin()['token'];
        $list = $this->asBearer($admin)->getJson('/api/v1/admin/backups')->assertOk();
        $name = $list->json('data.backups.0.name');
        $this->asBearer($admin)->get("/api/v1/admin/backups/{$name}")->assertOk();
        $this->asBearer($admin)->get('/api/v1/admin/backups/..%2F.env')->assertNotFound();
    }

    public function test_activity_log_security_headers_and_permissions(): void
    {
        $m = $this->makeCompany();
        $owner = $this->loginCompany($m->user)['token'];
        $this->asBearer($owner)->postJson('/api/v1/customers', ['type' => 'individual', 'name' => 'Ravi', 'mobile' => '9876543210', 'city' => 'Surat', 'state_code' => '24', 'billing_address' => ['line1' => 'Ring Road']])->assertCreated();
        $res = $this->asBearer($owner)->getJson('/api/v1/activity-log')->assertOk();
        $this->assertContains('customer.created', collect($res->json('data'))->pluck('action')->all());
        $this->assertNotEmpty($res->headers->get('X-Request-Id'));
        $this->assertStringContainsString("default-src 'none'", (string) $res->headers->get('Content-Security-Policy'));

        $tech = $this->loginCompany($this->addMember($m, ['technician']))['token'];
        $this->asBearer($tech)->getJson('/api/v1/activity-log')->assertForbidden();
        $this->asBearer($tech)->getJson('/api/v1/whatsapp')->assertForbidden();
    }
}
