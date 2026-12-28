<?php

namespace App\Domain\Rbac;

/**
 * Single source of truth for every permission key in Apollo AMC.
 * Framework-free so it can be unit-tested and reused by seeders, the role
 * service, and the API that exposes the permission catalogue to the UI.
 *
 * Mirrors docs/05-role-permission-matrix.md.
 */
final class PermissionRegistry
{
    public const SCOPE_COMPANY = 'company';

    public const SCOPE_PLATFORM = 'platform';

    public const ACTIONS = ['view', 'create', 'edit', 'delete', 'assign', 'approve', 'export', 'print', 'manage'];

    /** module => [label, allowed actions, extra special actions] */
    private const COMPANY_MODULES = [
        'dashboard' => ['Dashboard', ['view'], []],
        'company' => ['Company profile', ['view', 'edit', 'manage'], []],
        'branches' => ['Branches', ['view', 'create', 'edit', 'delete', 'manage'], []],
        'employees' => ['Employees', ['view', 'create', 'edit', 'delete', 'manage'], []],
        'roles' => ['Roles & permissions', ['view', 'create', 'edit', 'delete', 'manage'], []],
        'customers' => ['Customers', ['view', 'create', 'edit', 'delete', 'export', 'print', 'manage'], []],
        'customer_locations' => ['Customer locations', ['view', 'create', 'edit', 'delete'], []],
        'equipment' => ['Equipment', ['view', 'create', 'edit', 'delete', 'export', 'print', 'manage'], []],
        'warranties' => ['Warranties', ['view', 'create', 'edit', 'delete', 'export'], []],
        'amc_contracts' => ['AMC contracts', ['view', 'create', 'edit', 'delete', 'approve', 'export', 'print', 'manage'], ['view_financials']],
        'service_visits' => ['Service visits', ['view', 'create', 'edit', 'delete', 'assign', 'export', 'print', 'manage'], []],
        'complaints' => ['Complaints', ['view', 'create', 'edit', 'delete', 'assign', 'export', 'print', 'manage'], []],
        'technicians' => ['Technicians', ['view', 'assign', 'manage'], []],
        'checklists' => ['Service checklists', ['view', 'create', 'edit', 'delete', 'manage'], []],
        'service_reports' => ['Service reports', ['view', 'create', 'approve', 'export', 'print'], []],
        'renewals' => ['Renewals', ['view', 'create', 'edit', 'assign', 'export', 'manage'], []],
        'quotations' => ['Quotations', ['view', 'create', 'edit', 'delete', 'approve', 'export', 'print'], []],
        'customer_payments' => ['Customer payments', ['view', 'create', 'edit', 'delete', 'export', 'print'], []],
        'notifications' => ['Notifications', ['view', 'manage'], []],
        'reports' => ['Reports', ['view', 'export', 'print'], ['financial']],
        'imports' => ['Data import', ['view', 'create', 'manage'], []],
        'subscription' => ['Subscription & billing', ['view', 'manage'], []],
        'audit_logs' => ['Audit logs', ['view'], []],
    ];

    private const PLATFORM_KEYS = [
        'platform.companies.view', 'platform.companies.manage', 'platform.companies.suspend',
        'platform.plans.manage',
        'platform.subscriptions.view', 'platform.subscriptions.manage',
        'platform.payments.view', 'platform.payments.refund',
        'platform.revenue.view',
        'platform.templates.manage',
        'platform.settings.manage',
        'platform.audit.view',
    ];

    /**
     * Default system roles. 'company_admin' receives every company permission.
     * Compact notation: module => list of actions.
     */
    private const DEFAULT_ROLES = [
        'company_admin' => ['Company Admin', 'Full access to the company.', '*'],
        'service_manager' => ['Service Manager', 'Runs complaints, schedules and technicians.', [
            'dashboard' => ['view'],
            'company' => ['view'],
            'branches' => ['view'],
            'employees' => ['view'],
            'customers' => ['view', 'create', 'edit', 'export'],
            'customer_locations' => ['view', 'create', 'edit'],
            'equipment' => ['view', 'create', 'edit', 'export', 'print'],
            'warranties' => ['view', 'create', 'edit'],
            'amc_contracts' => ['view', 'edit', 'export', 'print'],
            'service_visits' => ['view', 'create', 'edit', 'assign', 'export', 'print'],
            'complaints' => ['view', 'create', 'edit', 'assign', 'export', 'print'],
            'technicians' => ['view', 'assign'],
            'checklists' => ['view', 'create', 'edit'],
            'service_reports' => ['view', 'approve', 'export', 'print'],
            'renewals' => ['view'],
            'quotations' => ['view', 'create'],
            'notifications' => ['view'],
            'reports' => ['view', 'export'],
        ]],
        'office_employee' => ['Office Employee', 'Customers, contracts, renewals and quotations.', [
            'dashboard' => ['view'],
            'company' => ['view'],
            'branches' => ['view'],
            'customers' => ['view', 'create', 'edit', 'export'],
            'customer_locations' => ['view', 'create', 'edit'],
            'equipment' => ['view', 'create', 'edit', 'export'],
            'warranties' => ['view', 'create', 'edit'],
            'amc_contracts' => ['view', 'create', 'edit', 'export', 'print'],
            'service_visits' => ['view', 'create'],
            'complaints' => ['view', 'create', 'edit'],
            'technicians' => ['view'],
            'checklists' => ['view'],
            'service_reports' => ['view', 'print'],
            'renewals' => ['view', 'create', 'edit', 'export'],
            'quotations' => ['view', 'create', 'edit', 'export', 'print'],
            'customer_payments' => ['view', 'create', 'export', 'print'],
            'notifications' => ['view'],
            'reports' => ['view', 'export'],
            'imports' => ['view', 'create'],
        ]],
        'technician' => ['Technician', 'Executes assigned service visits and complaints.', [
            'customers' => ['view'],
            'customer_locations' => ['view'],
            'equipment' => ['view'],
            'warranties' => ['view'],
            'amc_contracts' => ['view'],
            'service_visits' => ['view', 'edit'],
            'complaints' => ['view', 'edit'],
            'checklists' => ['view'],
            'service_reports' => ['view', 'create', 'print'],
            'notifications' => ['view'],
        ]],
    ];

    /** @return list<array{key:string,module:string,action:string,label:string,scope:string}> */
    public static function all(): array
    {
        $out = [];
        foreach (self::COMPANY_MODULES as $module => [$label, $actions, $extra]) {
            foreach (array_merge($actions, $extra) as $action) {
                $out[] = [
                    'key' => "{$module}.{$action}",
                    'module' => $module,
                    'action' => $action,
                    'label' => $label,
                    'scope' => self::SCOPE_COMPANY,
                ];
            }
        }
        foreach (self::PLATFORM_KEYS as $key) {
            [, $module, $action] = explode('.', $key);
            $out[] = ['key' => $key, 'module' => "platform.{$module}", 'action' => $action, 'label' => ucfirst($module), 'scope' => self::SCOPE_PLATFORM];
        }

        return $out;
    }

    /** @return list<string> */
    public static function companyKeys(): array
    {
        return array_values(array_map(
            fn ($p) => $p['key'],
            array_filter(self::all(), fn ($p) => $p['scope'] === self::SCOPE_COMPANY)
        ));
    }

    /** @return list<string> */
    public static function platformKeys(): array
    {
        return self::PLATFORM_KEYS;
    }

    public static function isCompanyKey(string $key): bool
    {
        return in_array($key, self::companyKeys(), true);
    }

    /** @return array<string, array{name:string,description:string,permissions:list<string>}> */
    public static function defaultRoles(): array
    {
        $roles = [];
        foreach (self::DEFAULT_ROLES as $slug => [$name, $description, $grants]) {
            if ($grants === '*') {
                $keys = self::companyKeys();
            } else {
                $keys = [];
                foreach ($grants as $module => $actions) {
                    foreach ($actions as $action) {
                        $key = "{$module}.{$action}";
                        if (! self::isCompanyKey($key)) {
                            throw new \LogicException("Default role {$slug} references unknown permission {$key}");
                        }
                        $keys[] = $key;
                    }
                }
            }
            $roles[$slug] = ['name' => $name, 'description' => $description, 'permissions' => $keys];
        }

        return $roles;
    }

    /** Where a user lands after login. */
    public static function homeRoute(array $roleSlugs): string
    {
        $nonTech = array_diff($roleSlugs, ['technician']);

        return in_array('technician', $roleSlugs, true) && $nonTech === [] ? '/technician/dashboard' : '/dashboard';
    }
}
