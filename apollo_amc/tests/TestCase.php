<?php

namespace Tests;

use App\Models\CompanyMembership;
use App\Models\PlatformAdmin;
use App\Models\User;
use App\Services\Tenancy\CompanyProvisioner;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(\Database\Seeders\ReferenceDataSeeder::class);
    }

    /** Company + owner (Company Admin). */
    protected function makeCompany(string $name = 'Acme Services', array $owner = []): CompanyMembership
    {
        $user = User::factory()->create($owner);

        return app(CompanyProvisioner::class)->provision(['name' => $name, 'state_code' => '24'], $user);
    }

    protected function addMember(CompanyMembership $ownerMembership, array $roles, array $attrs = []): User
    {
        $user = User::factory()->create($attrs);
        app(CompanyProvisioner::class)->addMember($ownerMembership->company, $user, $roles);

        return $user;
    }

    /** @return array{token:string,refresh:?string,body:array} */
    protected function loginCompany(User $user, ?string $companyPublicId = null, string $password = 'Password@123'): array
    {
        $res = $this->withHeader('X-Client-Type', 'mobile')->postJson('/api/v1/auth/login', array_filter([
            'email' => $user->email,
            'password' => $password,
            'company_public_id' => $companyPublicId,
        ]));
        $res->assertOk();
        $this->flushHeaders();

        return ['token' => $res->json('data.access_token'), 'refresh' => $res->json('data.refresh_token'), 'body' => $res->json()];
    }

    protected function loginAdmin(?PlatformAdmin $admin = null): array
    {
        $admin ??= PlatformAdmin::factory()->create();
        $res = $this->withHeader('X-Client-Type', 'mobile')->postJson('/api/v1/admin/auth/login', [
            'email' => $admin->email, 'password' => 'AdminPassword@123',
        ])->assertOk();
        $this->flushHeaders();

        return ['token' => $res->json('data.access_token'), 'refresh' => $res->json('data.refresh_token'), 'admin' => $admin];
    }

    protected function asBearer(string $token): static
    {
        return $this->withHeader('Authorization', 'Bearer '.$token);
    }
}
