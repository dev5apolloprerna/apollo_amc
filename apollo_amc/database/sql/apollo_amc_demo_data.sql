-- =====================================================================
-- Apollo AMC — DEMO DATA (local / staging only — never import into production)
-- Import AFTER apollo_amc_schema.sql into an empty database.
--
-- Super Admin   : http://<web>/admin/login   admin@apolloamc.test  /  Admin@Demo2026!
-- Company users : http://<web>/login          password for all: Password@123
--   owner@demo.apolloamc.test    Company Admin
--   manager@demo.apolloamc.test  Service Manager
--   office@demo.apolloamc.test   Office Employee
--   tech@demo.apolloamc.test     Technician
-- The demo company is flagged is_sample = 1 (never sends real notifications).
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;

INSERT INTO `platform_admins` (`id`, `name`, `email`, `password`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Demo Super Admin', 'admin@apolloamc.test', '$2y$12$OXWJ7E8wvYBvd0uUT2Fd3eGF14LItcAYftD2ZKl7fgZ2OU5miPxOS', 'active', NOW(), NOW());
INSERT INTO `companies` (`id`, `public_id`, `name`, `slug`, `industry_code`, `email`, `phone`, `address`, `state_code`, `timezone`, `currency`, `fy_start_month`, `date_format`, `status`, `is_sample`, `created_at`, `updated_at`) VALUES
(1, '01JEDEM0000000000000000001', 'Demo Cooling Services', 'demo-cooling-services', 'hvac', 'owner@demo.apolloamc.test', '9800000001', '{"line1":"SG Highway","city":"Ahmedabad","state":"Gujarat","pincode":"380054","country":"IN"}', '24', 'Asia/Kolkata', 'INR', 4, 'd/m/Y', 'active', 1, NOW(), NOW());
INSERT INTO `branches` (`id`, `company_id`, `name`, `code`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Head Office', 'HO', 'active', NOW(), NOW());
INSERT INTO `users` (`id`, `name`, `email`, `mobile`, `password`, `email_verified_at`, `status`, `token_version`, `created_at`, `updated_at`) VALUES
(1, 'Demo Owner', 'owner@demo.apolloamc.test', '9800000001', '$2y$12$79wmp9lilxgFNVzGZDjere2I6nCAWqwWyTqGUfoIxjaDVuLWRPjgy', '2026-01-01 00:00:00', 'active', 1, NOW(), NOW()),
(2, 'Demo Manager', 'manager@demo.apolloamc.test', '9800000002', '$2y$12$TqN0BeocifcJiD9FWF5U2OYMfMYXsKHGuUkGPVKnbvzcM3szhnexa', '2026-01-01 00:00:00', 'active', 1, NOW(), NOW()),
(3, 'Demo Office', 'office@demo.apolloamc.test', '9800000003', '$2y$12$cr05RyFzzszeBPpIf0T17.r89vZvBye8zuGxKxCWG0JmgVz2DSofK', '2026-01-01 00:00:00', 'active', 1, NOW(), NOW()),
(4, 'Demo Technician', 'tech@demo.apolloamc.test', '9800000004', '$2y$12$oKE38T5LplVcueZ6t46x7eZwtryq25Z1rOyh520vGpKRj1Zp9WWIa', '2026-01-01 00:00:00', 'active', 1, NOW(), NOW());
INSERT INTO `company_memberships` (`id`, `company_id`, `user_id`, `is_owner`, `status`, `joined_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 'active', '2026-01-01 00:00:00', NOW(), NOW()),
(2, 1, 2, 0, 'active', '2026-01-01 00:00:00', NOW(), NOW()),
(3, 1, 3, 0, 'active', '2026-01-01 00:00:00', NOW(), NOW()),
(4, 1, 4, 0, 'active', '2026-01-01 00:00:00', NOW(), NOW());
INSERT INTO `roles` (`id`, `company_id`, `name`, `slug`, `description`, `is_system`, `created_at`, `updated_at`) VALUES
(1, 1, 'Company Admin', 'company_admin', 'Full access to the company.', 1, NOW(), NOW()),
(2, 1, 'Service Manager', 'service_manager', 'Runs complaints, schedules and technicians.', 1, NOW(), NOW()),
(3, 1, 'Office Employee', 'office_employee', 'Customers, contracts, renewals and quotations.', 1, NOW(), NOW()),
(4, 1, 'Technician', 'technician', 'Executes assigned service visits and complaints.', 1, NOW(), NOW());
INSERT INTO `role_permissions` (`role_id`, `permission_id`) SELECT 1, `id` FROM `permissions` WHERE `key` IN ('dashboard.view', 'company.view', 'company.edit', 'company.manage', 'branches.view', 'branches.create', 'branches.edit', 'branches.delete', 'branches.manage', 'employees.view', 'employees.create', 'employees.edit', 'employees.delete', 'employees.manage', 'roles.view', 'roles.create', 'roles.edit', 'roles.delete', 'roles.manage', 'customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.export', 'customers.print', 'customers.manage', 'customer_locations.view', 'customer_locations.create', 'customer_locations.edit', 'customer_locations.delete', 'equipment.view', 'equipment.create', 'equipment.edit', 'equipment.delete', 'equipment.export', 'equipment.print', 'equipment.manage', 'warranties.view', 'warranties.create', 'warranties.edit', 'warranties.delete', 'warranties.export', 'amc_contracts.view', 'amc_contracts.create', 'amc_contracts.edit', 'amc_contracts.delete', 'amc_contracts.approve', 'amc_contracts.export', 'amc_contracts.print', 'amc_contracts.manage', 'amc_contracts.view_financials', 'service_visits.view', 'service_visits.create', 'service_visits.edit', 'service_visits.delete', 'service_visits.assign', 'service_visits.export', 'service_visits.print', 'service_visits.manage', 'complaints.view', 'complaints.create', 'complaints.edit', 'complaints.delete', 'complaints.assign', 'complaints.export', 'complaints.print', 'complaints.manage', 'technicians.view', 'technicians.assign', 'technicians.manage', 'checklists.view', 'checklists.create', 'checklists.edit', 'checklists.delete', 'checklists.manage', 'service_reports.view', 'service_reports.create', 'service_reports.approve', 'service_reports.export', 'service_reports.print', 'renewals.view', 'renewals.create', 'renewals.edit', 'renewals.assign', 'renewals.export', 'renewals.manage', 'quotations.view', 'quotations.create', 'quotations.edit', 'quotations.delete', 'quotations.approve', 'quotations.export', 'quotations.print', 'customer_payments.view', 'customer_payments.create', 'customer_payments.edit', 'customer_payments.delete', 'customer_payments.export', 'customer_payments.print', 'notifications.view', 'notifications.manage', 'reports.view', 'reports.export', 'reports.print', 'reports.financial', 'imports.view', 'imports.create', 'imports.manage', 'subscription.view', 'subscription.manage', 'audit_logs.view');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) SELECT 2, `id` FROM `permissions` WHERE `key` IN ('dashboard.view', 'company.view', 'branches.view', 'employees.view', 'customers.view', 'customers.create', 'customers.edit', 'customers.export', 'customer_locations.view', 'customer_locations.create', 'customer_locations.edit', 'equipment.view', 'equipment.create', 'equipment.edit', 'equipment.export', 'equipment.print', 'warranties.view', 'warranties.create', 'warranties.edit', 'amc_contracts.view', 'amc_contracts.edit', 'amc_contracts.export', 'amc_contracts.print', 'service_visits.view', 'service_visits.create', 'service_visits.edit', 'service_visits.assign', 'service_visits.export', 'service_visits.print', 'complaints.view', 'complaints.create', 'complaints.edit', 'complaints.assign', 'complaints.export', 'complaints.print', 'technicians.view', 'technicians.assign', 'checklists.view', 'checklists.create', 'checklists.edit', 'service_reports.view', 'service_reports.approve', 'service_reports.export', 'service_reports.print', 'renewals.view', 'quotations.view', 'quotations.create', 'notifications.view', 'reports.view', 'reports.export');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) SELECT 3, `id` FROM `permissions` WHERE `key` IN ('dashboard.view', 'company.view', 'branches.view', 'customers.view', 'customers.create', 'customers.edit', 'customers.export', 'customer_locations.view', 'customer_locations.create', 'customer_locations.edit', 'equipment.view', 'equipment.create', 'equipment.edit', 'equipment.export', 'warranties.view', 'warranties.create', 'warranties.edit', 'amc_contracts.view', 'amc_contracts.create', 'amc_contracts.edit', 'amc_contracts.export', 'amc_contracts.print', 'service_visits.view', 'service_visits.create', 'complaints.view', 'complaints.create', 'complaints.edit', 'technicians.view', 'checklists.view', 'service_reports.view', 'service_reports.print', 'renewals.view', 'renewals.create', 'renewals.edit', 'renewals.export', 'quotations.view', 'quotations.create', 'quotations.edit', 'quotations.export', 'quotations.print', 'customer_payments.view', 'customer_payments.create', 'customer_payments.export', 'customer_payments.print', 'notifications.view', 'reports.view', 'reports.export', 'imports.view', 'imports.create');
INSERT INTO `role_permissions` (`role_id`, `permission_id`) SELECT 4, `id` FROM `permissions` WHERE `key` IN ('customers.view', 'customer_locations.view', 'equipment.view', 'warranties.view', 'amc_contracts.view', 'service_visits.view', 'service_visits.edit', 'complaints.view', 'complaints.edit', 'checklists.view', 'service_reports.view', 'service_reports.create', 'service_reports.print', 'notifications.view');
INSERT INTO `membership_roles` (`membership_id`, `role_id`) VALUES
(1, 1),
(2, 2),
(3, 3),
(4, 4);
INSERT INTO `subscriptions` (`company_id`, `plan_id`, `plan_price_id`, `status`, `starts_on`, `paid_through`, `auto_renew`, `limits_snapshot`, `features_snapshot`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 'trial', '2026-12-01', '2026-12-31', 0, '{"customers":25,"active_amcs":50,"equipment":50,"staff":2,"technicians":-1,"branches":1,"storage_mb":512,"notifications_per_month":100}', '["customers","equipment","amc_contracts","service_reminders","basic_scheduling","basic_reports","technician_portal","digital_service_report","complaints","technician_assignment"]', NOW(), NOW());

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;
