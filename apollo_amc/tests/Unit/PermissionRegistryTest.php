<?php

namespace Tests\Unit;

use App\Domain\Rbac\PermissionRegistry;
use PHPUnit\Framework\TestCase;

class PermissionRegistryTest extends TestCase
{
    public function test_keys_are_unique_and_scoped(): void
    {
        $keys = array_column(PermissionRegistry::all(), 'key');
        $this->assertSame(count($keys), count(array_unique($keys)));
        foreach (PermissionRegistry::platformKeys() as $k) {
            $this->assertFalse(PermissionRegistry::isCompanyKey($k));
        }
    }

    public function test_default_roles_never_contain_platform_permissions(): void
    {
        foreach (PermissionRegistry::defaultRoles() as $role) {
            foreach ($role['permissions'] as $k) {
                $this->assertStringStartsNotWith('platform.', $k);
            }
        }
    }

    public function test_company_admin_has_everything_and_technician_has_no_financials(): void
    {
        $roles = PermissionRegistry::defaultRoles();
        $this->assertEqualsCanonicalizing(PermissionRegistry::companyKeys(), $roles['company_admin']['permissions']);
        foreach (['customer_payments.view', 'quotations.view', 'amc_contracts.view_financials', 'reports.financial', 'subscription.view'] as $k) {
            $this->assertNotContains($k, $roles['technician']['permissions']);
        }
    }

    public function test_home_route(): void
    {
        $this->assertSame('/technician/dashboard', PermissionRegistry::homeRoute(['technician']));
        $this->assertSame('/dashboard', PermissionRegistry::homeRoute(['technician', 'service_manager']));
        $this->assertSame('/dashboard', PermissionRegistry::homeRoute(['company_admin']));
    }
}
