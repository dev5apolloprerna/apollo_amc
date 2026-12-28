-- =====================================================================
-- Apollo AMC — MySQL 8 database schema + reference data
-- Generated 2026-12-04. Engine InnoDB, charset utf8mb4 / utf8mb4_unicode_ci.
--
-- What this file contains
--   * All 89 tables for every module (platform, RBAC, auth, SaaS billing,
--     customers & equipment, AMC & service, renewals & commercial,
--     notifications & system, Laravel queue/cache).
--   * The `migrations` table pre-filled, so `php artisan migrate` afterwards
--     reports "Nothing to migrate" and future migrations run normally.
--   * Reference data: permission catalogue, subscription plans (GST-inclusive),
--     plan limits/features, Apollo tax settings, platform settings,
--     16 industry templates, 17 default email notification templates.
--
-- How to use (choose ONE route — not both):
--   A) phpMyAdmin / MySQL client:
--        CREATE DATABASE apollo_amc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--        mysql -u USER -p apollo_amc < apollo_amc_schema.sql
--        (optional, local/staging only) mysql -u USER -p apollo_amc < apollo_amc_demo_data.sql
--   B) Laravel: php artisan migrate --seed   (builds the identical schema)
--
-- WARNING: this script DROPS and recreates every table it defines.
-- Do not run it against a database that holds data you need.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ---------------------------------------------------------------
-- 2026_01_01_000001_create_platform_and_identity_tables
-- ---------------------------------------------------------------

DROP TABLE IF EXISTS `platform_admins`;
CREATE TABLE `platform_admins` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('active','disabled') NOT NULL DEFAULT 'active',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `platform_admins_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `companies`;
CREATE TABLE `companies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `industry_code` varchar(50) NULL DEFAULT NULL,
  `gstin` varchar(15) NULL DEFAULT NULL,
  `email` varchar(255) NULL DEFAULT NULL,
  `phone` varchar(20) NULL DEFAULT NULL,
  `website` varchar(255) NULL DEFAULT NULL,
  `logo_path` varchar(255) NULL DEFAULT NULL,
  `address` json NULL DEFAULT NULL,
  `state_code` varchar(2) NULL DEFAULT NULL,
  `timezone` varchar(64) NOT NULL DEFAULT 'Asia/Kolkata',
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `fy_start_month` tinyint unsigned NOT NULL DEFAULT '4',
  `date_format` varchar(20) NOT NULL DEFAULT 'd/m/Y',
  `employee_count_range` varchar(20) NULL DEFAULT NULL,
  `technician_count_range` varchar(20) NULL DEFAULT NULL,
  `approx_amc_count` int unsigned NULL DEFAULT NULL,
  `service_categories` json NULL DEFAULT NULL,
  `notification_channels` json NULL DEFAULT NULL,
  `onboarding` json NULL DEFAULT NULL,
  `terms_accepted_at` timestamp NULL DEFAULT NULL,
  `status` enum('pending_verification','active','suspended') NOT NULL DEFAULT 'pending_verification',
  `suspended_at` timestamp NULL DEFAULT NULL,
  `suspension_reason` varchar(255) NULL DEFAULT NULL,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `companies_public_id_unique` (`public_id`),
  UNIQUE KEY `companies_slug_unique` (`slug`),
  KEY `companies_industry_code_index` (`industry_code`),
  KEY `companies_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `branches`;
CREATE TABLE `branches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(20) NOT NULL,
  `address` json NULL DEFAULT NULL,
  `contact_person` varchar(255) NULL DEFAULT NULL,
  `phone` varchar(20) NULL DEFAULT NULL,
  `email` varchar(255) NULL DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branches_company_id_code_unique` (`company_id`,`code`),
  KEY `branches_company_id_status_index` (`company_id`,`status`),
  CONSTRAINT `branches_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mobile` varchar(20) NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `mobile_verified_at` timestamp NULL DEFAULT NULL,
  `status` enum('active','disabled') NOT NULL DEFAULT 'active',
  `token_version` int unsigned NOT NULL DEFAULT '1',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_mobile_index` (`mobile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `company_memberships`;
CREATE TABLE `company_memberships` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `is_owner` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('invited','active','disabled') NOT NULL DEFAULT 'active',
  `branch_ids` json NULL DEFAULT NULL,
  `employee_code` varchar(30) NULL DEFAULT NULL,
  `designation` varchar(255) NULL DEFAULT NULL,
  `joined_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_memberships_company_id_user_id_unique` (`company_id`,`user_id`),
  KEY `company_memberships_company_id_status_index` (`company_id`,`status`),
  KEY `company_memberships_user_id_foreign` (`user_id`),
  CONSTRAINT `company_memberships_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `company_memberships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 2026_01_01_000002_create_rbac_tables
-- ---------------------------------------------------------------

DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(100) NOT NULL,
  `module` varchar(60) NOT NULL,
  `action` varchar(30) NOT NULL,
  `label` varchar(255) NOT NULL,
  `scope` enum('company','platform') NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_key_unique` (`key`),
  KEY `permissions_module_index` (`module`),
  KEY `permissions_scope_index` (`scope`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(80) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `description` varchar(255) NULL DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_company_id_slug_unique` (`company_id`,`slug`),
  UNIQUE KEY `roles_company_id_name_unique` (`company_id`,`name`),
  CONSTRAINT `roles_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `role_permissions`;
CREATE TABLE `role_permissions` (
  `role_id` bigint unsigned NOT NULL,
  `permission_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `role_permissions_permission_id_foreign` (`permission_id`),
  CONSTRAINT `role_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `membership_roles`;
CREATE TABLE `membership_roles` (
  `membership_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`membership_id`,`role_id`),
  KEY `membership_roles_role_id_foreign` (`role_id`),
  CONSTRAINT `membership_roles_membership_id_foreign` FOREIGN KEY (`membership_id`) REFERENCES `company_memberships` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membership_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 2026_01_01_000003_create_auth_and_audit_tables
-- ---------------------------------------------------------------

DROP TABLE IF EXISTS `refresh_tokens`;
CREATE TABLE `refresh_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `subject_type` enum('user','admin') NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NULL DEFAULT NULL,
  `membership_id` bigint unsigned NULL DEFAULT NULL,
  `session_id` char(26) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` timestamp NOT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `revoked_reason` varchar(50) NULL DEFAULT NULL,
  `ip` varchar(45) NULL DEFAULT NULL,
  `user_agent` varchar(512) NULL DEFAULT NULL,
  `device_name` varchar(120) NULL DEFAULT NULL,
  `client_type` enum('web','mobile') NOT NULL DEFAULT 'web',
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `refresh_tokens_token_hash_unique` (`token_hash`),
  KEY `refresh_tokens_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `refresh_tokens_session_id_index` (`session_id`),
  KEY `refresh_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `audience` enum('company','admin') NOT NULL DEFAULT 'company',
  `token_hash` char(64) NOT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`email`,`audience`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `email_verification_tokens`;
CREATE TABLE `email_verification_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` timestamp NOT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_verification_tokens_token_hash_unique` (`token_hash`),
  KEY `email_verification_tokens_user_id_foreign` (`user_id`),
  CONSTRAINT `email_verification_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `login_logs`;
CREATE TABLE `login_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `audience` enum('company','admin') NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject_id` bigint unsigned NULL DEFAULT NULL,
  `company_id` bigint unsigned NULL DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT '0',
  `failure_reason` varchar(50) NULL DEFAULT NULL,
  `ip` varchar(45) NULL DEFAULT NULL,
  `user_agent` varchar(512) NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `login_logs_company_id_index` (`company_id`),
  KEY `login_logs_email_created_at_index` (`email`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NULL DEFAULT NULL,
  `actor_type` enum('user','admin','system') NOT NULL,
  `actor_id` bigint unsigned NULL DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `auditable_type` varchar(80) NULL DEFAULT NULL,
  `auditable_id` bigint unsigned NULL DEFAULT NULL,
  `old_values` json NULL DEFAULT NULL,
  `new_values` json NULL DEFAULT NULL,
  `context` json NULL DEFAULT NULL,
  `ip` varchar(45) NULL DEFAULT NULL,
  `user_agent` varchar(512) NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_company_id_created_at_index` (`company_id`,`created_at`),
  KEY `audit_logs_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
  KEY `audit_logs_company_id_action_index` (`company_id`,`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 2026_01_01_000004_create_saas_subscription_tables
-- ---------------------------------------------------------------

DROP TABLE IF EXISTS `plans`;
CREATE TABLE `plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text NULL DEFAULT NULL,
  `is_custom` tinyint(1) NOT NULL DEFAULT '0',
  `is_public` tinyint(1) NOT NULL DEFAULT '1',
  `trial_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plans_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `plan_prices`;
CREATE TABLE `plan_prices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `plan_id` bigint unsigned NOT NULL,
  `cycle` enum('monthly','days_180','annual','custom') NOT NULL,
  `duration_days` int unsigned NOT NULL,
  `inclusive_price` decimal(12,2) NOT NULL,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT '18.00',
  `discount_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `razorpay_plan_id` varchar(100) NULL DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_prices_plan_id_cycle_unique` (`plan_id`,`cycle`),
  CONSTRAINT `plan_prices_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `plan_limits`;
CREATE TABLE `plan_limits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `plan_id` bigint unsigned NOT NULL,
  `limit_key` varchar(50) NOT NULL,
  `value` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_limits_plan_id_limit_key_unique` (`plan_id`,`limit_key`),
  CONSTRAINT `plan_limits_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `plan_features`;
CREATE TABLE `plan_features` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `plan_id` bigint unsigned NOT NULL,
  `feature_key` varchar(60) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_features_plan_id_feature_key_unique` (`plan_id`,`feature_key`),
  CONSTRAINT `plan_features_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subscriptions`;
CREATE TABLE `subscriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `plan_id` bigint unsigned NOT NULL,
  `plan_price_id` bigint unsigned NULL DEFAULT NULL,
  `status` enum('trial','active','expiring_soon','payment_pending','payment_failed','grace_period','expired','cancelled','suspended') NOT NULL DEFAULT 'trial',
  `starts_on` date NOT NULL,
  `paid_through` date NOT NULL,
  `grace_until` date NULL DEFAULT NULL,
  `auto_renew` tinyint(1) NOT NULL DEFAULT '0',
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `limits_snapshot` json NULL DEFAULT NULL,
  `features_snapshot` json NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscriptions_company_id_status_index` (`company_id`,`status`),
  KEY `subscriptions_paid_through_index` (`paid_through`),
  KEY `subscriptions_plan_id_foreign` (`plan_id`),
  KEY `subscriptions_plan_price_id_foreign` (`plan_price_id`),
  CONSTRAINT `subscriptions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscriptions_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `subscriptions_plan_price_id_foreign` FOREIGN KEY (`plan_price_id`) REFERENCES `plan_prices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subscription_items`;
CREATE TABLE `subscription_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `subscription_id` bigint unsigned NOT NULL,
  `addon_key` varchar(50) NOT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `unit_price` decimal(12,2) NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscription_items_company_id_foreign` (`company_id`),
  KEY `subscription_items_subscription_id_foreign` (`subscription_id`),
  CONSTRAINT `subscription_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_items_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subscription_usage`;
CREATE TABLE `subscription_usage` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `metric` varchar(50) NOT NULL,
  `used` int NOT NULL DEFAULT '0',
  `period_start` date NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_usage_company_id_metric_period_start_unique` (`company_id`,`metric`,`period_start`),
  CONSTRAINT `subscription_usage_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `coupons`;
CREATE TABLE `coupons` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `description` varchar(255) NULL DEFAULT NULL,
  `discount_type` enum('percent','fixed') NOT NULL,
  `discount_value` decimal(12,2) NOT NULL,
  `max_redemptions` int unsigned NULL DEFAULT NULL,
  `redeemed_count` int unsigned NOT NULL DEFAULT '0',
  `valid_from` timestamp NULL DEFAULT NULL,
  `valid_until` timestamp NULL DEFAULT NULL,
  `applies_to_plan_ids` json NULL DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupons_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subscription_orders`;
CREATE TABLE `subscription_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `plan_price_id` bigint unsigned NOT NULL,
  `coupon_id` bigint unsigned NULL DEFAULT NULL,
  `purpose` enum('new','renewal','upgrade','addon') NOT NULL DEFAULT 'new',
  `gateway` varchar(20) NOT NULL DEFAULT 'razorpay',
  `gateway_order_id` varchar(100) NULL DEFAULT NULL,
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `list_price` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `amount` decimal(12,2) NOT NULL,
  `taxable_amount` decimal(12,2) NOT NULL,
  `tax_amount` decimal(12,2) NOT NULL,
  `tax_rate` decimal(5,2) NOT NULL,
  `auto_renew` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('created','attempted','paid','failed','cancelled','expired') NOT NULL DEFAULT 'created',
  `idempotency_key` varchar(100) NOT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_orders_public_id_unique` (`public_id`),
  UNIQUE KEY `subscription_orders_gateway_order_id_unique` (`gateway_order_id`),
  UNIQUE KEY `subscription_orders_idempotency_key_unique` (`idempotency_key`),
  KEY `subscription_orders_company_id_status_index` (`company_id`,`status`),
  KEY `subscription_orders_plan_price_id_foreign` (`plan_price_id`),
  KEY `subscription_orders_coupon_id_foreign` (`coupon_id`),
  KEY `subscription_orders_created_by_foreign` (`created_by`),
  CONSTRAINT `subscription_orders_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_orders_plan_price_id_foreign` FOREIGN KEY (`plan_price_id`) REFERENCES `plan_prices` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `subscription_orders_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subscription_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subscription_payments`;
CREATE TABLE `subscription_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `gateway_payment_id` varchar(100) NOT NULL,
  `gateway_signature` varchar(255) NULL DEFAULT NULL,
  `method` varchar(30) NULL DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `status` enum('authorized','captured','failed','refunded','partially_refunded') NOT NULL,
  `failure_reason` varchar(255) NULL DEFAULT NULL,
  `captured_at` timestamp NULL DEFAULT NULL,
  `raw` json NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_payments_gateway_payment_id_unique` (`gateway_payment_id`),
  KEY `subscription_payments_company_id_status_index` (`company_id`,`status`),
  KEY `subscription_payments_order_id_foreign` (`order_id`),
  CONSTRAINT `subscription_payments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `subscription_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `payment_mandates`;
CREATE TABLE `payment_mandates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `subscription_id` bigint unsigned NOT NULL,
  `gateway_subscription_id` varchar(100) NOT NULL,
  `gateway_plan_id` varchar(100) NULL DEFAULT NULL,
  `status` enum('created','authenticated','active','paused','halted','cancelled','completed') NOT NULL DEFAULT 'created',
  `current_start` timestamp NULL DEFAULT NULL,
  `current_end` timestamp NULL DEFAULT NULL,
  `next_charge_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_mandates_gateway_subscription_id_unique` (`gateway_subscription_id`),
  KEY `payment_mandates_company_id_foreign` (`company_id`),
  KEY `payment_mandates_subscription_id_foreign` (`subscription_id`),
  CONSTRAINT `payment_mandates_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payment_mandates_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `payment_webhook_events`;
CREATE TABLE `payment_webhook_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `gateway` varchar(20) NOT NULL,
  `event_id` varchar(100) NOT NULL,
  `event_type` varchar(80) NOT NULL,
  `payload` json NOT NULL,
  `signature_valid` tinyint(1) NOT NULL DEFAULT '0',
  `processed_at` timestamp NULL DEFAULT NULL,
  `processing_error` text NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_webhook_events_event_id_unique` (`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subscription_invoices`;
CREATE TABLE `subscription_invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `payment_id` bigint unsigned NULL DEFAULT NULL,
  `invoice_no` varchar(50) NOT NULL,
  `invoice_date` date NOT NULL,
  `financial_year` varchar(9) NOT NULL,
  `billing_name` varchar(255) NOT NULL,
  `billing_gstin` varchar(15) NULL DEFAULT NULL,
  `billing_address` json NULL DEFAULT NULL,
  `place_of_supply` varchar(2) NOT NULL,
  `supplier_state` varchar(2) NOT NULL,
  `taxable_value` decimal(12,2) NOT NULL,
  `cgst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sgst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `igst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_tax` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL,
  `payment_status` enum('paid','unpaid','refunded','partially_refunded') NOT NULL DEFAULT 'paid',
  `pdf_path` varchar(500) NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_invoices_invoice_no_unique` (`invoice_no`),
  KEY `subscription_invoices_company_id_invoice_date_index` (`company_id`,`invoice_date`),
  KEY `subscription_invoices_payment_id_foreign` (`payment_id`),
  CONSTRAINT `subscription_invoices_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_invoices_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `subscription_payments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subscription_invoice_items`;
CREATE TABLE `subscription_invoice_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint unsigned NOT NULL,
  `description` varchar(255) NOT NULL,
  `sac_code` varchar(10) NULL DEFAULT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `taxable_value` decimal(12,2) NOT NULL,
  `tax_rate` decimal(5,2) NOT NULL,
  `tax_amount` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscription_invoice_items_invoice_id_foreign` (`invoice_id`),
  CONSTRAINT `subscription_invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `subscription_invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subscription_renewal_logs`;
CREATE TABLE `subscription_renewal_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `subscription_id` bigint unsigned NOT NULL,
  `action` enum('reminder_sent','renewed','auto_renew_charged','auto_renew_failed','expired','grace_started','cancelled') NOT NULL,
  `from_paid_through` date NULL DEFAULT NULL,
  `to_paid_through` date NULL DEFAULT NULL,
  `order_id` bigint unsigned NULL DEFAULT NULL,
  `notes` text NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `subscription_renewal_logs_company_id_foreign` (`company_id`),
  KEY `subscription_renewal_logs_subscription_id_foreign` (`subscription_id`),
  KEY `subscription_renewal_logs_order_id_foreign` (`order_id`),
  CONSTRAINT `subscription_renewal_logs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_renewal_logs_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscription_renewal_logs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `subscription_orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `refunds`;
CREATE TABLE `refunds` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `payment_id` bigint unsigned NOT NULL,
  `gateway_refund_id` varchar(100) NULL DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reason` varchar(255) NULL DEFAULT NULL,
  `status` enum('pending','processed','failed') NOT NULL DEFAULT 'pending',
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_by_admin_id` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `refunds_gateway_refund_id_unique` (`gateway_refund_id`),
  KEY `refunds_company_id_foreign` (`company_id`),
  KEY `refunds_payment_id_foreign` (`payment_id`),
  KEY `refunds_created_by_admin_id_foreign` (`created_by_admin_id`),
  CONSTRAINT `refunds_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `refunds_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `subscription_payments` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `refunds_created_by_admin_id_foreign` FOREIGN KEY (`created_by_admin_id`) REFERENCES `platform_admins` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 2026_01_01_000005_create_customer_and_equipment_tables
-- ---------------------------------------------------------------

DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NULL DEFAULT NULL,
  `customer_code` varchar(30) NOT NULL,
  `type` enum('individual','business') NOT NULL DEFAULT 'business',
  `name` varchar(255) NOT NULL,
  `company_name` varchar(255) NULL DEFAULT NULL,
  `contact_person` varchar(255) NULL DEFAULT NULL,
  `mobile` varchar(20) NOT NULL,
  `alternate_mobile` varchar(20) NULL DEFAULT NULL,
  `email` varchar(255) NULL DEFAULT NULL,
  `gstin` varchar(15) NULL DEFAULT NULL,
  `billing_address` json NULL DEFAULT NULL,
  `country` char(2) NOT NULL DEFAULT 'IN',
  `state` varchar(100) NULL DEFAULT NULL,
  `state_code` varchar(2) NULL DEFAULT NULL,
  `city` varchar(100) NULL DEFAULT NULL,
  `pincode` varchar(10) NULL DEFAULT NULL,
  `assigned_user_id` bigint unsigned NULL DEFAULT NULL,
  `status` enum('active','inactive','archived') NOT NULL DEFAULT 'active',
  `notes` text NULL DEFAULT NULL,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_company_id_customer_code_unique` (`company_id`,`customer_code`),
  KEY `customers_company_id_status_index` (`company_id`,`status`),
  KEY `customers_company_id_mobile_index` (`company_id`,`mobile`),
  KEY `customers_company_id_name_index` (`company_id`,`name`),
  KEY `customers_company_id_branch_id_index` (`company_id`,`branch_id`),
  KEY `customers_branch_id_foreign` (`branch_id`),
  KEY `customers_assigned_user_id_foreign` (`assigned_user_id`),
  KEY `customers_created_by_foreign` (`created_by`),
  CONSTRAINT `customers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customers_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customers_assigned_user_id_foreign` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `customer_locations`;
CREATE TABLE `customer_locations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `address_line1` varchar(255) NOT NULL,
  `address_line2` varchar(255) NULL DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `state_code` varchar(2) NULL DEFAULT NULL,
  `country` char(2) NOT NULL DEFAULT 'IN',
  `pincode` varchar(10) NOT NULL,
  `latitude` decimal(10,7) NULL DEFAULT NULL,
  `longitude` decimal(10,7) NULL DEFAULT NULL,
  `contact_person` varchar(255) NULL DEFAULT NULL,
  `contact_phone` varchar(20) NULL DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_locations_company_id_customer_id_index` (`company_id`,`customer_id`),
  KEY `customer_locations_customer_id_foreign` (`customer_id`),
  CONSTRAINT `customer_locations_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_locations_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `customer_contacts`;
CREATE TABLE `customer_contacts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `designation` varchar(100) NULL DEFAULT NULL,
  `mobile` varchar(20) NULL DEFAULT NULL,
  `email` varchar(255) NULL DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `whatsapp_opt_in` tinyint(1) NOT NULL DEFAULT '0',
  `email_opt_in` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_contacts_company_id_customer_id_index` (`company_id`,`customer_id`),
  KEY `customer_contacts_customer_id_foreign` (`customer_id`),
  CONSTRAINT `customer_contacts_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_contacts_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `equipment_categories`;
CREATE TABLE `equipment_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned NULL DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(30) NULL DEFAULT NULL,
  `description` text NULL DEFAULT NULL,
  `default_checklist_template_id` bigint unsigned NULL DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `equipment_categories_company_id_name_unique` (`company_id`,`name`),
  KEY `equipment_categories_parent_id_foreign` (`parent_id`),
  CONSTRAINT `equipment_categories_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipment_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `equipment_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `equipment`;
CREATE TABLE `equipment` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NULL DEFAULT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `location_id` bigint unsigned NULL DEFAULT NULL,
  `category_id` bigint unsigned NULL DEFAULT NULL,
  `asset_code` varchar(40) NOT NULL,
  `name` varchar(255) NOT NULL,
  `brand` varchar(100) NULL DEFAULT NULL,
  `model_no` varchar(100) NULL DEFAULT NULL,
  `serial_no` varchar(100) NULL DEFAULT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `installation_date` date NULL DEFAULT NULL,
  `purchase_date` date NULL DEFAULT NULL,
  `warranty_start` date NULL DEFAULT NULL,
  `warranty_expiry` date NULL DEFAULT NULL,
  `status` enum('active','under_repair','inactive','scrapped') NOT NULL DEFAULT 'active',
  `notes` text NULL DEFAULT NULL,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `equipment_company_id_asset_code_unique` (`company_id`,`asset_code`),
  KEY `equipment_company_id_customer_id_index` (`company_id`,`customer_id`),
  KEY `equipment_company_id_serial_no_index` (`company_id`,`serial_no`),
  KEY `equipment_company_id_warranty_expiry_index` (`company_id`,`warranty_expiry`),
  KEY `equipment_company_id_status_index` (`company_id`,`status`),
  KEY `equipment_branch_id_foreign` (`branch_id`),
  KEY `equipment_customer_id_foreign` (`customer_id`),
  KEY `equipment_location_id_foreign` (`location_id`),
  KEY `equipment_category_id_foreign` (`category_id`),
  KEY `equipment_created_by_foreign` (`created_by`),
  CONSTRAINT `equipment_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipment_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `equipment_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `equipment_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `customer_locations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `equipment_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `equipment_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `equipment_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `equipment_custom_fields`;
CREATE TABLE `equipment_custom_fields` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `category_id` bigint unsigned NOT NULL,
  `label` varchar(100) NOT NULL,
  `field_key` varchar(60) NOT NULL,
  `field_type` enum('text','number','date','select','boolean','textarea') NOT NULL DEFAULT 'text',
  `options` json NULL DEFAULT NULL,
  `unit` varchar(20) NULL DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `equipment_custom_fields_category_id_field_key_unique` (`category_id`,`field_key`),
  KEY `equipment_custom_fields_company_id_foreign` (`company_id`),
  CONSTRAINT `equipment_custom_fields_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipment_custom_fields_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `equipment_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `equipment_custom_field_values`;
CREATE TABLE `equipment_custom_field_values` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `equipment_id` bigint unsigned NOT NULL,
  `custom_field_id` bigint unsigned NOT NULL,
  `value` text NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `equipment_custom_field_values_uni_40427b17` (`equipment_id`,`custom_field_id`),
  KEY `equipment_custom_field_values_company_id_foreign` (`company_id`),
  KEY `equipment_custom_field_values_custom_field_id_foreign` (`custom_field_id`),
  CONSTRAINT `equipment_custom_field_values_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipment_custom_field_values_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipment_custom_field_values_custom_field_id_foreign` FOREIGN KEY (`custom_field_id`) REFERENCES `equipment_custom_fields` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `equipment_documents`;
CREATE TABLE `equipment_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `equipment_id` bigint unsigned NOT NULL,
  `type` enum('photo','installation','invoice','warranty','manual','other') NOT NULL DEFAULT 'other',
  `title` varchar(255) NOT NULL,
  `disk` varchar(20) NOT NULL DEFAULT 'private',
  `path` varchar(500) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `uploaded_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `equipment_documents_company_id_foreign` (`company_id`),
  KEY `equipment_documents_equipment_id_foreign` (`equipment_id`),
  KEY `equipment_documents_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `equipment_documents_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipment_documents_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipment_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `equipment_qr_codes`;
CREATE TABLE `equipment_qr_codes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `equipment_id` bigint unsigned NOT NULL,
  `public_id` char(26) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `scan_count` int unsigned NOT NULL DEFAULT '0',
  `last_scanned_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `equipment_qr_codes_equipment_id_unique` (`equipment_id`),
  UNIQUE KEY `equipment_qr_codes_public_id_unique` (`public_id`),
  KEY `equipment_qr_codes_company_id_foreign` (`company_id`),
  CONSTRAINT `equipment_qr_codes_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipment_qr_codes_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `warranties`;
CREATE TABLE `warranties` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `equipment_id` bigint unsigned NOT NULL,
  `provider` varchar(255) NULL DEFAULT NULL,
  `start_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `terms` text NULL DEFAULT NULL,
  `document_path` varchar(500) NULL DEFAULT NULL,
  `status` enum('active','expiring','expired','void') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `warranties_company_id_expiry_date_index` (`company_id`,`expiry_date`),
  KEY `warranties_company_id_status_index` (`company_id`,`status`),
  KEY `warranties_equipment_id_foreign` (`equipment_id`),
  CONSTRAINT `warranties_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `warranties_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `warranty_claims`;
CREATE TABLE `warranty_claims` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `warranty_id` bigint unsigned NOT NULL,
  `complaint_id` bigint unsigned NULL DEFAULT NULL,
  `claim_no` varchar(40) NOT NULL,
  `claim_date` date NOT NULL,
  `description` text NULL DEFAULT NULL,
  `status` enum('submitted','approved','rejected','completed') NOT NULL DEFAULT 'submitted',
  `resolution` text NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `warranty_claims_company_id_foreign` (`company_id`),
  KEY `warranty_claims_warranty_id_foreign` (`warranty_id`),
  CONSTRAINT `warranty_claims_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `warranty_claims_warranty_id_foreign` FOREIGN KEY (`warranty_id`) REFERENCES `warranties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 2026_01_01_000006_create_amc_and_service_tables
-- ---------------------------------------------------------------

DROP TABLE IF EXISTS `amc_types`;
CREATE TABLE `amc_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(30) NOT NULL,
  `category` enum('comprehensive','non_comprehensive','preventive','on_call','custom') NOT NULL,
  `parts_included` tinyint(1) NOT NULL DEFAULT '0',
  `description` text NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_types_company_id_code_unique` (`company_id`,`code`),
  CONSTRAINT `amc_types_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `amc_contracts`;
CREATE TABLE `amc_contracts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NULL DEFAULT NULL,
  `contract_no` varchar(40) NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `amc_type_id` bigint unsigned NOT NULL,
  `renewed_from_id` bigint unsigned NULL DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `duration_months` tinyint unsigned NULL DEFAULT NULL,
  `contract_value` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gst_treatment` enum('exclusive','inclusive','exempt') NOT NULL DEFAULT 'exclusive',
  `tax_rate` decimal(5,2) NOT NULL DEFAULT '18.00',
  `taxable_amount` decimal(12,2) NOT NULL,
  `tax_amount` decimal(12,2) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `service_frequency` enum('weekly','monthly','bi_monthly','quarterly','half_yearly','yearly','custom') NOT NULL DEFAULT 'quarterly',
  `preventive_visits` int unsigned NOT NULL DEFAULT '0',
  `breakdown_visits` int unsigned NULL DEFAULT NULL,
  `response_time_hours` int unsigned NULL DEFAULT NULL,
  `parts_coverage` enum('included','excluded','partial') NOT NULL DEFAULT 'excluded',
  `coverage_terms` text NULL DEFAULT NULL,
  `exclusions` text NULL DEFAULT NULL,
  `payment_terms` text NULL DEFAULT NULL,
  `status` enum('draft','active','expiring_soon','expired','renewed','cancelled','suspended') NOT NULL DEFAULT 'draft',
  `payment_status` enum('unpaid','partially_paid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `amount_paid` decimal(12,2) NOT NULL DEFAULT '0.00',
  `service_manager_id` bigint unsigned NULL DEFAULT NULL,
  `activated_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` varchar(255) NULL DEFAULT NULL,
  `notes` text NULL DEFAULT NULL,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_contracts_public_id_unique` (`public_id`),
  UNIQUE KEY `amc_contracts_company_id_contract_no_unique` (`company_id`,`contract_no`),
  KEY `amc_contracts_company_id_status_index` (`company_id`,`status`),
  KEY `amc_contracts_company_id_end_date_index` (`company_id`,`end_date`),
  KEY `amc_contracts_company_id_customer_id_index` (`company_id`,`customer_id`),
  KEY `amc_contracts_company_id_branch_id_index` (`company_id`,`branch_id`),
  KEY `amc_contracts_branch_id_foreign` (`branch_id`),
  KEY `amc_contracts_customer_id_foreign` (`customer_id`),
  KEY `amc_contracts_amc_type_id_foreign` (`amc_type_id`),
  KEY `amc_contracts_renewed_from_id_foreign` (`renewed_from_id`),
  KEY `amc_contracts_service_manager_id_foreign` (`service_manager_id`),
  KEY `amc_contracts_created_by_foreign` (`created_by`),
  CONSTRAINT `amc_contracts_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `amc_contracts_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_contracts_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `amc_contracts_amc_type_id_foreign` FOREIGN KEY (`amc_type_id`) REFERENCES `amc_types` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `amc_contracts_renewed_from_id_foreign` FOREIGN KEY (`renewed_from_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_contracts_service_manager_id_foreign` FOREIGN KEY (`service_manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_contracts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `amc_contract_equipment`;
CREATE TABLE `amc_contract_equipment` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `amc_contract_id` bigint unsigned NOT NULL,
  `equipment_id` bigint unsigned NOT NULL,
  `location_id` bigint unsigned NULL DEFAULT NULL,
  `coverage_notes` varchar(255) NULL DEFAULT NULL,
  `overlap_approved` tinyint(1) NOT NULL DEFAULT '0',
  `overlap_approved_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_contract_equipment_amc_contract_id_equipment_id_unique` (`amc_contract_id`,`equipment_id`),
  KEY `amc_contract_equipment_company_id_equipment_id_index` (`company_id`,`equipment_id`),
  KEY `amc_contract_equipment_equipment_id_foreign` (`equipment_id`),
  KEY `amc_contract_equipment_location_id_foreign` (`location_id`),
  KEY `amc_contract_equipment_overlap_approved_by_foreign` (`overlap_approved_by`),
  CONSTRAINT `amc_contract_equipment_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `amc_contract_equipment_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `amc_contract_equipment_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `amc_contract_equipment_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `customer_locations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_contract_equipment_overlap_approved_by_foreign` FOREIGN KEY (`overlap_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `amc_contract_documents`;
CREATE TABLE `amc_contract_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `amc_contract_id` bigint unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `disk` varchar(20) NOT NULL DEFAULT 'private',
  `path` varchar(500) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `uploaded_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `amc_contract_documents_company_id_foreign` (`company_id`),
  KEY `amc_contract_documents_amc_contract_id_foreign` (`amc_contract_id`),
  KEY `amc_contract_documents_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `amc_contract_documents_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `amc_contract_documents_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `amc_contract_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `service_types`;
CREATE TABLE `service_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(30) NOT NULL,
  `kind` enum('preventive','breakdown','installation','inspection','other') NOT NULL,
  `default_duration_minutes` int unsigned NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_types_company_id_code_unique` (`company_id`,`code`),
  CONSTRAINT `service_types_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `checklist_templates`;
CREATE TABLE `checklist_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `equipment_category_id` bigint unsigned NULL DEFAULT NULL,
  `service_type_id` bigint unsigned NULL DEFAULT NULL,
  `current_version_id` bigint unsigned NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `checklist_templates_company_id_foreign` (`company_id`),
  KEY `checklist_templates_equipment_category_id_foreign` (`equipment_category_id`),
  KEY `checklist_templates_service_type_id_foreign` (`service_type_id`),
  CONSTRAINT `checklist_templates_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `checklist_templates_equipment_category_id_foreign` FOREIGN KEY (`equipment_category_id`) REFERENCES `equipment_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `checklist_templates_service_type_id_foreign` FOREIGN KEY (`service_type_id`) REFERENCES `service_types` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `checklist_template_versions`;
CREATE TABLE `checklist_template_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `checklist_template_id` bigint unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `published_by` bigint unsigned NULL DEFAULT NULL,
  `notes` text NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `checklist_template_versions_checklist_template_id_version_unique` (`checklist_template_id`,`version`),
  KEY `checklist_template_versions_company_id_foreign` (`company_id`),
  KEY `checklist_template_versions_published_by_foreign` (`published_by`),
  CONSTRAINT `checklist_template_versions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `checklist_template_versions_checklist_template_id_foreign` FOREIGN KEY (`checklist_template_id`) REFERENCES `checklist_templates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `checklist_template_versions_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `checklist_questions`;
CREATE TABLE `checklist_questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `version_id` bigint unsigned NOT NULL,
  `question` text NOT NULL,
  `type` enum('yes_no','pass_fail','good_average_poor','multiple_choice','numeric','text','image','signature','not_applicable') NOT NULL,
  `options` json NULL DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `allow_na` tinyint(1) NOT NULL DEFAULT '0',
  `unit` varchar(20) NULL DEFAULT NULL,
  `min_value` decimal(14,4) NULL DEFAULT NULL,
  `max_value` decimal(14,4) NULL DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `checklist_questions_company_id_foreign` (`company_id`),
  KEY `checklist_questions_version_id_foreign` (`version_id`),
  CONSTRAINT `checklist_questions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `checklist_questions_version_id_foreign` FOREIGN KEY (`version_id`) REFERENCES `checklist_template_versions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `service_schedules`;
CREATE TABLE `service_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `amc_contract_id` bigint unsigned NOT NULL,
  `frequency` enum('weekly','monthly','bi_monthly','quarterly','half_yearly','yearly','custom') NOT NULL,
  `first_visit_date` date NOT NULL,
  `visits_count` int unsigned NOT NULL,
  `custom_dates` json NULL DEFAULT NULL,
  `default_technician_id` bigint unsigned NULL DEFAULT NULL,
  `service_type_id` bigint unsigned NULL DEFAULT NULL,
  `generated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_schedules_company_id_foreign` (`company_id`),
  KEY `service_schedules_amc_contract_id_foreign` (`amc_contract_id`),
  KEY `service_schedules_default_technician_id_foreign` (`default_technician_id`),
  KEY `service_schedules_service_type_id_foreign` (`service_type_id`),
  CONSTRAINT `service_schedules_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_schedules_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_schedules_default_technician_id_foreign` FOREIGN KEY (`default_technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `service_schedules_service_type_id_foreign` FOREIGN KEY (`service_type_id`) REFERENCES `service_types` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `complaints`;
CREATE TABLE `complaints` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NULL DEFAULT NULL,
  `complaint_no` varchar(40) NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `location_id` bigint unsigned NULL DEFAULT NULL,
  `equipment_id` bigint unsigned NULL DEFAULT NULL,
  `amc_contract_id` bigint unsigned NULL DEFAULT NULL,
  `category` varchar(100) NULL DEFAULT NULL,
  `description` text NOT NULL,
  `priority` enum('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `source` enum('phone','whatsapp','email','customer_portal','qr_code','manual','api') NOT NULL DEFAULT 'manual',
  `reported_at` timestamp NULL DEFAULT NULL,
  `amc_coverage` enum('covered','not_covered','partially_covered','unknown') NOT NULL DEFAULT 'unknown',
  `warranty_coverage` enum('covered','not_covered','unknown') NOT NULL DEFAULT 'unknown',
  `is_chargeable` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('received','coverage_checked','technician_assigned','visit_scheduled','in_progress','service_completed','customer_acknowledged','closed','waiting_for_parts','waiting_for_customer','rescheduled','reopened','cancelled') NOT NULL DEFAULT 'received',
  `assigned_technician_id` bigint unsigned NULL DEFAULT NULL,
  `expected_resolution_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `reporter_name` varchar(255) NULL DEFAULT NULL,
  `reporter_phone` varchar(20) NULL DEFAULT NULL,
  `notes` text NULL DEFAULT NULL,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `complaints_public_id_unique` (`public_id`),
  UNIQUE KEY `complaints_company_id_complaint_no_unique` (`company_id`,`complaint_no`),
  KEY `complaints_company_id_status_index` (`company_id`,`status`),
  KEY `complaints_company_id_priority_index` (`company_id`,`priority`),
  KEY `complaints_company_id_customer_id_index` (`company_id`,`customer_id`),
  KEY `complaints_company_id_reported_at_index` (`company_id`,`reported_at`),
  KEY `complaints_branch_id_foreign` (`branch_id`),
  KEY `complaints_customer_id_foreign` (`customer_id`),
  KEY `complaints_location_id_foreign` (`location_id`),
  KEY `complaints_equipment_id_foreign` (`equipment_id`),
  KEY `complaints_amc_contract_id_foreign` (`amc_contract_id`),
  KEY `complaints_assigned_technician_id_foreign` (`assigned_technician_id`),
  KEY `complaints_created_by_foreign` (`created_by`),
  CONSTRAINT `complaints_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `complaints_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `complaints_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `complaints_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `customer_locations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `complaints_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE SET NULL,
  CONSTRAINT `complaints_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `complaints_assigned_technician_id_foreign` FOREIGN KEY (`assigned_technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `complaints_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `complaint_assignments`;
CREATE TABLE `complaint_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `complaint_id` bigint unsigned NOT NULL,
  `technician_id` bigint unsigned NOT NULL,
  `assigned_by` bigint unsigned NULL DEFAULT NULL,
  `assigned_at` timestamp NULL DEFAULT NULL,
  `unassigned_at` timestamp NULL DEFAULT NULL,
  `note` varchar(255) NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `complaint_assignments_company_id_foreign` (`company_id`),
  KEY `complaint_assignments_complaint_id_foreign` (`complaint_id`),
  KEY `complaint_assignments_technician_id_foreign` (`technician_id`),
  KEY `complaint_assignments_assigned_by_foreign` (`assigned_by`),
  CONSTRAINT `complaint_assignments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `complaint_assignments_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `complaint_assignments_technician_id_foreign` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `complaint_assignments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `complaint_status_logs`;
CREATE TABLE `complaint_status_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `complaint_id` bigint unsigned NOT NULL,
  `from_status` varchar(40) NULL DEFAULT NULL,
  `to_status` varchar(40) NOT NULL,
  `changed_by` bigint unsigned NULL DEFAULT NULL,
  `note` text NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `complaint_status_logs_company_id_foreign` (`company_id`),
  KEY `complaint_status_logs_complaint_id_foreign` (`complaint_id`),
  KEY `complaint_status_logs_changed_by_foreign` (`changed_by`),
  CONSTRAINT `complaint_status_logs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `complaint_status_logs_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `complaint_status_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `complaint_attachments`;
CREATE TABLE `complaint_attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `complaint_id` bigint unsigned NOT NULL,
  `disk` varchar(20) NOT NULL DEFAULT 'private',
  `path` varchar(500) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `uploaded_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `complaint_attachments_company_id_foreign` (`company_id`),
  KEY `complaint_attachments_complaint_id_foreign` (`complaint_id`),
  KEY `complaint_attachments_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `complaint_attachments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `complaint_attachments_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `complaint_attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `service_visits`;
CREATE TABLE `service_visits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NULL DEFAULT NULL,
  `visit_no` varchar(40) NOT NULL,
  `kind` enum('preventive','breakdown','installation','inspection') NOT NULL,
  `service_schedule_id` bigint unsigned NULL DEFAULT NULL,
  `amc_contract_id` bigint unsigned NULL DEFAULT NULL,
  `complaint_id` bigint unsigned NULL DEFAULT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `location_id` bigint unsigned NULL DEFAULT NULL,
  `service_type_id` bigint unsigned NULL DEFAULT NULL,
  `sequence_no` int unsigned NULL DEFAULT NULL,
  `scheduled_date` date NOT NULL,
  `scheduled_time` time NULL DEFAULT NULL,
  `status` enum('scheduled','assigned','customer_confirmed','in_progress','completed','rescheduled','cancelled','overdue','on_hold') NOT NULL DEFAULT 'scheduled',
  `technician_id` bigint unsigned NULL DEFAULT NULL,
  `customer_confirmed_at` timestamp NULL DEFAULT NULL,
  `arrived_at` timestamp NULL DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `duration_minutes` int unsigned NULL DEFAULT NULL,
  `follow_up_required` tinyint(1) NOT NULL DEFAULT '0',
  `cancellation_reason` varchar(255) NULL DEFAULT NULL,
  `idempotency_key` varchar(100) NULL DEFAULT NULL,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_visits_public_id_unique` (`public_id`),
  UNIQUE KEY `service_visits_idempotency_key_unique` (`idempotency_key`),
  UNIQUE KEY `service_visits_company_id_visit_no_unique` (`company_id`,`visit_no`),
  UNIQUE KEY `service_visits_service_schedule_id_sequence_no_unique` (`service_schedule_id`,`sequence_no`),
  KEY `service_visits_company_id_scheduled_date_index` (`company_id`,`scheduled_date`),
  KEY `service_visits_company_id_status_index` (`company_id`,`status`),
  KEY `service_visits_technician_id_scheduled_date_index` (`technician_id`,`scheduled_date`),
  KEY `service_visits_company_id_customer_id_index` (`company_id`,`customer_id`),
  KEY `service_visits_branch_id_foreign` (`branch_id`),
  KEY `service_visits_amc_contract_id_foreign` (`amc_contract_id`),
  KEY `service_visits_complaint_id_foreign` (`complaint_id`),
  KEY `service_visits_customer_id_foreign` (`customer_id`),
  KEY `service_visits_location_id_foreign` (`location_id`),
  KEY `service_visits_service_type_id_foreign` (`service_type_id`),
  KEY `service_visits_created_by_foreign` (`created_by`),
  CONSTRAINT `service_visits_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_visits_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `service_visits_service_schedule_id_foreign` FOREIGN KEY (`service_schedule_id`) REFERENCES `service_schedules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `service_visits_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `service_visits_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE SET NULL,
  CONSTRAINT `service_visits_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `service_visits_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `customer_locations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `service_visits_service_type_id_foreign` FOREIGN KEY (`service_type_id`) REFERENCES `service_types` (`id`) ON DELETE SET NULL,
  CONSTRAINT `service_visits_technician_id_foreign` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `service_visits_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `service_visit_equipment`;
CREATE TABLE `service_visit_equipment` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `service_visit_id` bigint unsigned NOT NULL,
  `equipment_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_visit_equipment_service_visit_id_equipment_id_unique` (`service_visit_id`,`equipment_id`),
  KEY `service_visit_equipment_company_id_foreign` (`company_id`),
  KEY `service_visit_equipment_equipment_id_foreign` (`equipment_id`),
  CONSTRAINT `service_visit_equipment_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_visit_equipment_service_visit_id_foreign` FOREIGN KEY (`service_visit_id`) REFERENCES `service_visits` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_visit_equipment_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `service_visit_assignments`;
CREATE TABLE `service_visit_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `service_visit_id` bigint unsigned NOT NULL,
  `technician_id` bigint unsigned NOT NULL,
  `assigned_by` bigint unsigned NULL DEFAULT NULL,
  `assigned_at` timestamp NULL DEFAULT NULL,
  `unassigned_at` timestamp NULL DEFAULT NULL,
  `note` varchar(255) NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_visit_assignments_company_id_foreign` (`company_id`),
  KEY `service_visit_assignments_service_visit_id_foreign` (`service_visit_id`),
  KEY `service_visit_assignments_technician_id_foreign` (`technician_id`),
  KEY `service_visit_assignments_assigned_by_foreign` (`assigned_by`),
  CONSTRAINT `service_visit_assignments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_visit_assignments_service_visit_id_foreign` FOREIGN KEY (`service_visit_id`) REFERENCES `service_visits` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_visit_assignments_technician_id_foreign` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `service_visit_assignments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `service_visit_status_logs`;
CREATE TABLE `service_visit_status_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `service_visit_id` bigint unsigned NOT NULL,
  `from_status` varchar(40) NULL DEFAULT NULL,
  `to_status` varchar(40) NOT NULL,
  `old_date` date NULL DEFAULT NULL,
  `new_date` date NULL DEFAULT NULL,
  `reason` text NULL DEFAULT NULL,
  `changed_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `service_visit_status_logs_company_id_foreign` (`company_id`),
  KEY `service_visit_status_logs_service_visit_id_foreign` (`service_visit_id`),
  KEY `service_visit_status_logs_changed_by_foreign` (`changed_by`),
  CONSTRAINT `service_visit_status_logs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_visit_status_logs_service_visit_id_foreign` FOREIGN KEY (`service_visit_id`) REFERENCES `service_visits` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_visit_status_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `service_reports`;
CREATE TABLE `service_reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `service_visit_id` bigint unsigned NOT NULL,
  `report_no` varchar(40) NOT NULL,
  `checklist_version_id` bigint unsigned NULL DEFAULT NULL,
  `technician_id` bigint unsigned NULL DEFAULT NULL,
  `findings` text NULL DEFAULT NULL,
  `work_performed` text NULL DEFAULT NULL,
  `recommendations` text NULL DEFAULT NULL,
  `next_service_date` date NULL DEFAULT NULL,
  `acknowledgment_method` enum('signature','otp','photo','verbal','none') NOT NULL DEFAULT 'none',
  `acknowledged_by_name` varchar(255) NULL DEFAULT NULL,
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `latitude` decimal(10,7) NULL DEFAULT NULL,
  `longitude` decimal(10,7) NULL DEFAULT NULL,
  `revision` int unsigned NOT NULL DEFAULT '1',
  `status` enum('submitted','approved','revised') NOT NULL DEFAULT 'submitted',
  `approved_by` bigint unsigned NULL DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `pdf_path` varchar(500) NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_reports_public_id_unique` (`public_id`),
  UNIQUE KEY `service_reports_service_visit_id_unique` (`service_visit_id`),
  UNIQUE KEY `service_reports_company_id_report_no_unique` (`company_id`,`report_no`),
  KEY `service_reports_checklist_version_id_foreign` (`checklist_version_id`),
  KEY `service_reports_technician_id_foreign` (`technician_id`),
  KEY `service_reports_approved_by_foreign` (`approved_by`),
  CONSTRAINT `service_reports_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_reports_service_visit_id_foreign` FOREIGN KEY (`service_visit_id`) REFERENCES `service_visits` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `service_reports_checklist_version_id_foreign` FOREIGN KEY (`checklist_version_id`) REFERENCES `checklist_template_versions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `service_reports_technician_id_foreign` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `service_reports_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `service_report_versions`;
CREATE TABLE `service_report_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `service_report_id` bigint unsigned NOT NULL,
  `revision` int unsigned NOT NULL,
  `snapshot` json NOT NULL,
  `reason` text NULL DEFAULT NULL,
  `revised_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_report_versions_service_report_id_revision_unique` (`service_report_id`,`revision`),
  KEY `service_report_versions_company_id_foreign` (`company_id`),
  KEY `service_report_versions_revised_by_foreign` (`revised_by`),
  CONSTRAINT `service_report_versions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_report_versions_service_report_id_foreign` FOREIGN KEY (`service_report_id`) REFERENCES `service_reports` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_report_versions_revised_by_foreign` FOREIGN KEY (`revised_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `service_checklist_answers`;
CREATE TABLE `service_checklist_answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `service_report_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `equipment_id` bigint unsigned NULL DEFAULT NULL,
  `answer_text` text NULL DEFAULT NULL,
  `answer_numeric` decimal(14,4) NULL DEFAULT NULL,
  `answer_option` varchar(100) NULL DEFAULT NULL,
  `is_na` tinyint(1) NOT NULL DEFAULT '0',
  `remarks` varchar(255) NULL DEFAULT NULL,
  `attachment_path` varchar(500) NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_checklist_answers_company_id_foreign` (`company_id`),
  KEY `service_checklist_answers_service_report_id_foreign` (`service_report_id`),
  KEY `service_checklist_answers_question_id_foreign` (`question_id`),
  KEY `service_checklist_answers_equipment_id_foreign` (`equipment_id`),
  CONSTRAINT `service_checklist_answers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_checklist_answers_service_report_id_foreign` FOREIGN KEY (`service_report_id`) REFERENCES `service_reports` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_checklist_answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `checklist_questions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `service_checklist_answers_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `service_attachments`;
CREATE TABLE `service_attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `service_report_id` bigint unsigned NOT NULL,
  `type` enum('before','after','other') NOT NULL DEFAULT 'other',
  `disk` varchar(20) NOT NULL DEFAULT 'private',
  `path` varchar(500) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `size_bytes` bigint unsigned NOT NULL,
  `caption` varchar(255) NULL DEFAULT NULL,
  `uploaded_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_attachments_company_id_foreign` (`company_id`),
  KEY `service_attachments_service_report_id_foreign` (`service_report_id`),
  KEY `service_attachments_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `service_attachments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_attachments_service_report_id_foreign` FOREIGN KEY (`service_report_id`) REFERENCES `service_reports` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `service_parts_used`;
CREATE TABLE `service_parts_used` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `service_report_id` bigint unsigned NOT NULL,
  `equipment_id` bigint unsigned NULL DEFAULT NULL,
  `part_name` varchar(255) NOT NULL,
  `part_code` varchar(60) NULL DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT '1.00',
  `unit` varchar(20) NULL DEFAULT NULL,
  `is_chargeable` tinyint(1) NOT NULL DEFAULT '0',
  `unit_price` decimal(12,2) NULL DEFAULT NULL,
  `notes` text NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_parts_used_company_id_foreign` (`company_id`),
  KEY `service_parts_used_service_report_id_foreign` (`service_report_id`),
  KEY `service_parts_used_equipment_id_foreign` (`equipment_id`),
  CONSTRAINT `service_parts_used_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_parts_used_service_report_id_foreign` FOREIGN KEY (`service_report_id`) REFERENCES `service_reports` (`id`) ON DELETE CASCADE,
  CONSTRAINT `service_parts_used_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `customer_signatures`;
CREATE TABLE `customer_signatures` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `service_report_id` bigint unsigned NOT NULL,
  `signer_name` varchar(255) NOT NULL,
  `signer_designation` varchar(100) NULL DEFAULT NULL,
  `disk` varchar(20) NOT NULL DEFAULT 'private',
  `path` varchar(500) NOT NULL,
  `signed_at` timestamp NULL DEFAULT NULL,
  `ip` varchar(45) NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customer_signatures_service_report_id_unique` (`service_report_id`),
  KEY `customer_signatures_company_id_foreign` (`company_id`),
  CONSTRAINT `customer_signatures_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_signatures_service_report_id_foreign` FOREIGN KEY (`service_report_id`) REFERENCES `service_reports` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 2026_01_01_000007_create_renewal_and_commercial_tables
-- ---------------------------------------------------------------

DROP TABLE IF EXISTS `quotations`;
CREATE TABLE `quotations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NULL DEFAULT NULL,
  `quotation_no` varchar(40) NOT NULL,
  `type` enum('new_amc','amc_renewal','chargeable_service','equipment_maintenance','spare_parts') NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `amc_contract_id` bigint unsigned NULL DEFAULT NULL,
  `complaint_id` bigint unsigned NULL DEFAULT NULL,
  `quotation_date` date NOT NULL,
  `valid_until` date NOT NULL,
  `pricing_mode` enum('exclusive','inclusive') NOT NULL DEFAULT 'exclusive',
  `place_of_supply` varchar(2) NULL DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `taxable_amount` decimal(12,2) NOT NULL,
  `cgst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sgst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `igst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(12,2) NOT NULL,
  `grand_total` decimal(12,2) NOT NULL,
  `terms` text NULL DEFAULT NULL,
  `notes` text NULL DEFAULT NULL,
  `status` enum('draft','sent','viewed','accepted','rejected','expired','converted') NOT NULL DEFAULT 'draft',
  `sent_at` timestamp NULL DEFAULT NULL,
  `viewed_at` timestamp NULL DEFAULT NULL,
  `accepted_at` timestamp NULL DEFAULT NULL,
  `accepted_by_name` varchar(255) NULL DEFAULT NULL,
  `accepted_ip` varchar(45) NULL DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` varchar(255) NULL DEFAULT NULL,
  `converted_contract_id` bigint unsigned NULL DEFAULT NULL,
  `created_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quotations_public_id_unique` (`public_id`),
  UNIQUE KEY `quotations_company_id_quotation_no_unique` (`company_id`,`quotation_no`),
  KEY `quotations_company_id_status_index` (`company_id`,`status`),
  KEY `quotations_company_id_customer_id_index` (`company_id`,`customer_id`),
  KEY `quotations_branch_id_foreign` (`branch_id`),
  KEY `quotations_customer_id_foreign` (`customer_id`),
  KEY `quotations_amc_contract_id_foreign` (`amc_contract_id`),
  KEY `quotations_complaint_id_foreign` (`complaint_id`),
  KEY `quotations_converted_contract_id_foreign` (`converted_contract_id`),
  KEY `quotations_created_by_foreign` (`created_by`),
  CONSTRAINT `quotations_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `quotations_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `quotations_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `quotations_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `quotations_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE SET NULL,
  CONSTRAINT `quotations_converted_contract_id_foreign` FOREIGN KEY (`converted_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `quotations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `quotation_items`;
CREATE TABLE `quotation_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `quotation_id` bigint unsigned NOT NULL,
  `equipment_id` bigint unsigned NULL DEFAULT NULL,
  `description` varchar(500) NOT NULL,
  `hsn_sac` varchar(10) NULL DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT '1.00',
  `unit` varchar(20) NULL DEFAULT NULL,
  `rate` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_rate` decimal(5,2) NOT NULL DEFAULT '18.00',
  `taxable_amount` decimal(12,2) NOT NULL,
  `tax_amount` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `quotation_items_company_id_foreign` (`company_id`),
  KEY `quotation_items_quotation_id_foreign` (`quotation_id`),
  KEY `quotation_items_equipment_id_foreign` (`equipment_id`),
  CONSTRAINT `quotation_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `quotation_items_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `quotation_items_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `amc_renewals`;
CREATE TABLE `amc_renewals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `amc_contract_id` bigint unsigned NOT NULL,
  `assigned_user_id` bigint unsigned NULL DEFAULT NULL,
  `status` enum('not_contacted','follow_up_pending','customer_contacted','quotation_draft','quotation_sent','negotiation','accepted','renewed','declined','lost') NOT NULL DEFAULT 'not_contacted',
  `current_value` decimal(12,2) NOT NULL,
  `proposed_value` decimal(12,2) NULL DEFAULT NULL,
  `next_follow_up_date` date NULL DEFAULT NULL,
  `quotation_id` bigint unsigned NULL DEFAULT NULL,
  `renewed_contract_id` bigint unsigned NULL DEFAULT NULL,
  `lost_reason` varchar(255) NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_renewals_amc_contract_id_unique` (`amc_contract_id`),
  UNIQUE KEY `amc_renewals_renewed_contract_id_unique` (`renewed_contract_id`),
  KEY `amc_renewals_company_id_status_index` (`company_id`,`status`),
  KEY `amc_renewals_company_id_next_follow_up_date_index` (`company_id`,`next_follow_up_date`),
  KEY `amc_renewals_assigned_user_id_foreign` (`assigned_user_id`),
  KEY `amc_renewals_quotation_id_foreign` (`quotation_id`),
  CONSTRAINT `amc_renewals_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `amc_renewals_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `amc_renewals_assigned_user_id_foreign` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_renewals_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amc_renewals_renewed_contract_id_foreign` FOREIGN KEY (`renewed_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `renewal_followups`;
CREATE TABLE `renewal_followups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `amc_renewal_id` bigint unsigned NOT NULL,
  `followup_date` date NOT NULL,
  `channel` enum('call','email','whatsapp','visit','other') NOT NULL DEFAULT 'call',
  `outcome` text NULL DEFAULT NULL,
  `next_followup_date` date NULL DEFAULT NULL,
  `user_id` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `renewal_followups_company_id_foreign` (`company_id`),
  KEY `renewal_followups_amc_renewal_id_foreign` (`amc_renewal_id`),
  KEY `renewal_followups_user_id_foreign` (`user_id`),
  CONSTRAINT `renewal_followups_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `renewal_followups_amc_renewal_id_foreign` FOREIGN KEY (`amc_renewal_id`) REFERENCES `amc_renewals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `renewal_followups_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `customer_invoices`;
CREATE TABLE `customer_invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NULL DEFAULT NULL,
  `invoice_no` varchar(40) NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `amc_contract_id` bigint unsigned NULL DEFAULT NULL,
  `quotation_id` bigint unsigned NULL DEFAULT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date NULL DEFAULT NULL,
  `place_of_supply` varchar(2) NULL DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `taxable_amount` decimal(12,2) NOT NULL,
  `cgst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sgst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `igst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(12,2) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `amount_paid` decimal(12,2) NOT NULL DEFAULT '0.00',
  `balance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('draft','issued','partially_paid','paid','cancelled') NOT NULL DEFAULT 'draft',
  `notes` text NULL DEFAULT NULL,
  `pdf_path` varchar(500) NULL DEFAULT NULL,
  `created_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customer_invoices_public_id_unique` (`public_id`),
  UNIQUE KEY `customer_invoices_company_id_invoice_no_unique` (`company_id`,`invoice_no`),
  KEY `customer_invoices_company_id_status_index` (`company_id`,`status`),
  KEY `customer_invoices_company_id_customer_id_index` (`company_id`,`customer_id`),
  KEY `customer_invoices_branch_id_foreign` (`branch_id`),
  KEY `customer_invoices_customer_id_foreign` (`customer_id`),
  KEY `customer_invoices_amc_contract_id_foreign` (`amc_contract_id`),
  KEY `customer_invoices_quotation_id_foreign` (`quotation_id`),
  KEY `customer_invoices_created_by_foreign` (`created_by`),
  CONSTRAINT `customer_invoices_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_invoices_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_invoices_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `customer_invoices_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_invoices_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_invoices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `customer_invoice_items`;
CREATE TABLE `customer_invoice_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `customer_invoice_id` bigint unsigned NOT NULL,
  `equipment_id` bigint unsigned NULL DEFAULT NULL,
  `description` varchar(500) NOT NULL,
  `hsn_sac` varchar(10) NULL DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT '1.00',
  `unit` varchar(20) NULL DEFAULT NULL,
  `rate` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_rate` decimal(5,2) NOT NULL DEFAULT '18.00',
  `taxable_amount` decimal(12,2) NOT NULL,
  `tax_amount` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_invoice_items_company_id_foreign` (`company_id`),
  KEY `customer_invoice_items_customer_invoice_id_foreign` (`customer_invoice_id`),
  KEY `customer_invoice_items_equipment_id_foreign` (`equipment_id`),
  CONSTRAINT `customer_invoice_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_invoice_items_customer_invoice_id_foreign` FOREIGN KEY (`customer_invoice_id`) REFERENCES `customer_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_invoice_items_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `customer_payments`;
CREATE TABLE `customer_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NULL DEFAULT NULL,
  `receipt_no` varchar(40) NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `amc_contract_id` bigint unsigned NULL DEFAULT NULL,
  `customer_invoice_id` bigint unsigned NULL DEFAULT NULL,
  `quotation_id` bigint unsigned NULL DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_date` date NOT NULL,
  `mode` enum('cash','upi','bank_transfer','cheque','card','other') NOT NULL,
  `transaction_reference` varchar(100) NULL DEFAULT NULL,
  `cheque_no` varchar(30) NULL DEFAULT NULL,
  `cheque_date` date NULL DEFAULT NULL,
  `bank_name` varchar(100) NULL DEFAULT NULL,
  `notes` text NULL DEFAULT NULL,
  `status` enum('received','bounced','refunded','cancelled') NOT NULL DEFAULT 'received',
  `receipt_pdf_path` varchar(500) NULL DEFAULT NULL,
  `created_by` bigint unsigned NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customer_payments_public_id_unique` (`public_id`),
  UNIQUE KEY `customer_payments_company_id_receipt_no_unique` (`company_id`,`receipt_no`),
  KEY `customer_payments_company_id_payment_date_index` (`company_id`,`payment_date`),
  KEY `customer_payments_company_id_customer_id_index` (`company_id`,`customer_id`),
  KEY `customer_payments_branch_id_foreign` (`branch_id`),
  KEY `customer_payments_customer_id_foreign` (`customer_id`),
  KEY `customer_payments_amc_contract_id_foreign` (`amc_contract_id`),
  KEY `customer_payments_customer_invoice_id_foreign` (`customer_invoice_id`),
  KEY `customer_payments_quotation_id_foreign` (`quotation_id`),
  KEY `customer_payments_created_by_foreign` (`created_by`),
  CONSTRAINT `customer_payments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_payments_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_payments_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `customer_payments_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_payments_customer_invoice_id_foreign` FOREIGN KEY (`customer_invoice_id`) REFERENCES `customer_invoices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_payments_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 2026_01_01_000008_create_notification_and_system_tables
-- ---------------------------------------------------------------

DROP TABLE IF EXISTS `notification_templates`;
CREATE TABLE `notification_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NULL DEFAULT NULL,
  `event_key` varchar(60) NOT NULL,
  `channel` enum('email','whatsapp','in_app','push','sms') NOT NULL,
  `name` varchar(255) NOT NULL,
  `subject` varchar(255) NULL DEFAULT NULL,
  `body` text NOT NULL,
  `whatsapp_template_name` varchar(100) NULL DEFAULT NULL,
  `variables` json NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notification_templates_company_id_event_key_channel_index` (`company_id`,`event_key`,`channel`),
  CONSTRAINT `notification_templates_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `notification_preferences`;
CREATE TABLE `notification_preferences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NULL DEFAULT NULL,
  `event_key` varchar(60) NOT NULL,
  `channel` enum('email','whatsapp','in_app','push','sms') NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT '1',
  `quiet_hours_start` time NULL DEFAULT NULL,
  `quiet_hours_end` time NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_preferences_uni_61e29066` (`company_id`,`user_id`,`event_key`,`channel`),
  KEY `notification_preferences_user_id_foreign` (`user_id`),
  CONSTRAINT `notification_preferences_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notification_preferences_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NULL DEFAULT NULL,
  `recipient_type` enum('user','admin','customer') NOT NULL,
  `recipient_id` bigint unsigned NULL DEFAULT NULL,
  `event_key` varchar(60) NOT NULL,
  `title` varchar(255) NOT NULL,
  `body` text NULL DEFAULT NULL,
  `data` json NULL DEFAULT NULL,
  `action_url` varchar(500) NULL DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_recipient_type_recipient_id_read_at_index` (`recipient_type`,`recipient_id`,`read_at`),
  KEY `notifications_company_id_created_at_index` (`company_id`,`created_at`),
  CONSTRAINT `notifications_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `notification_logs`;
CREATE TABLE `notification_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NULL DEFAULT NULL,
  `notification_id` bigint unsigned NULL DEFAULT NULL,
  `channel` enum('email','whatsapp','in_app','push','sms') NOT NULL,
  `recipient` varchar(255) NOT NULL,
  `status` enum('queued','sent','delivered','read','failed','skipped') NOT NULL DEFAULT 'queued',
  `skip_reason` varchar(60) NULL DEFAULT NULL,
  `provider` varchar(30) NULL DEFAULT NULL,
  `provider_message_id` varchar(100) NULL DEFAULT NULL,
  `attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `error` text NULL DEFAULT NULL,
  `dedupe_key` varchar(150) NULL DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_logs_dedupe_key_unique` (`dedupe_key`),
  KEY `notification_logs_company_id_status_index` (`company_id`,`status`),
  KEY `notification_logs_company_id_created_at_index` (`company_id`,`created_at`),
  KEY `notification_logs_notification_id_foreign` (`notification_id`),
  CONSTRAINT `notification_logs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notification_logs_notification_id_foreign` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `whatsapp_message_logs`;
CREATE TABLE `whatsapp_message_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NULL DEFAULT NULL,
  `notification_log_id` bigint unsigned NULL DEFAULT NULL,
  `to_phone` varchar(20) NOT NULL,
  `template_name` varchar(100) NULL DEFAULT NULL,
  `direction` enum('outbound','inbound') NOT NULL DEFAULT 'outbound',
  `status` enum('queued','sent','delivered','read','failed') NOT NULL DEFAULT 'queued',
  `provider_message_id` varchar(100) NULL DEFAULT NULL,
  `cost` decimal(10,4) NOT NULL DEFAULT '0.0000',
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `billable` tinyint(1) NOT NULL DEFAULT '1',
  `error` text NULL DEFAULT NULL,
  `payload` json NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `whatsapp_message_logs_provider_message_id_unique` (`provider_message_id`),
  KEY `whatsapp_message_logs_company_id_created_at_index` (`company_id`,`created_at`),
  KEY `whatsapp_message_logs_notification_log_id_foreign` (`notification_log_id`),
  CONSTRAINT `whatsapp_message_logs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `whatsapp_message_logs_notification_log_id_foreign` FOREIGN KEY (`notification_log_id`) REFERENCES `notification_logs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `device_tokens`;
CREATE TABLE `device_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NULL DEFAULT NULL,
  `platform` enum('android','ios','web') NOT NULL,
  `token` varchar(255) NOT NULL,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `device_tokens_token_unique` (`token`),
  KEY `device_tokens_user_id_foreign` (`user_id`),
  KEY `device_tokens_company_id_foreign` (`company_id`),
  CONSTRAINT `device_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `device_tokens_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `import_jobs`;
CREATE TABLE `import_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NULL DEFAULT NULL,
  `type` enum('customers','customer_locations','equipment','amc_contracts') NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `disk` varchar(20) NOT NULL DEFAULT 'private',
  `path` varchar(500) NOT NULL,
  `status` enum('uploaded','validating','validated','importing','completed','failed','cancelled') NOT NULL DEFAULT 'uploaded',
  `total_rows` int unsigned NOT NULL DEFAULT '0',
  `valid_rows` int unsigned NOT NULL DEFAULT '0',
  `invalid_rows` int unsigned NOT NULL DEFAULT '0',
  `imported_rows` int unsigned NOT NULL DEFAULT '0',
  `duplicate_strategy` enum('skip','update') NOT NULL DEFAULT 'skip',
  `error_report_path` varchar(500) NULL DEFAULT NULL,
  `summary` json NULL DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `finished_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `import_jobs_public_id_unique` (`public_id`),
  KEY `import_jobs_company_id_created_at_index` (`company_id`,`created_at`),
  KEY `import_jobs_user_id_foreign` (`user_id`),
  CONSTRAINT `import_jobs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `import_jobs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `export_jobs`;
CREATE TABLE `export_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` bigint unsigned NULL DEFAULT NULL,
  `requested_by_type` enum('user','admin') NOT NULL,
  `requested_by_id` bigint unsigned NOT NULL,
  `report_key` varchar(80) NOT NULL,
  `filters` json NULL DEFAULT NULL,
  `format` enum('xlsx','pdf','csv') NOT NULL DEFAULT 'xlsx',
  `status` enum('queued','processing','completed','failed','expired') NOT NULL DEFAULT 'queued',
  `disk` varchar(20) NOT NULL DEFAULT 'private',
  `path` varchar(500) NULL DEFAULT NULL,
  `row_count` int unsigned NULL DEFAULT NULL,
  `error` text NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `export_jobs_public_id_unique` (`public_id`),
  KEY `export_jobs_company_id_created_at_index` (`company_id`,`created_at`),
  CONSTRAINT `export_jobs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `company_settings`;
CREATE TABLE `company_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `key` varchar(100) NOT NULL,
  `value` json NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_settings_company_id_key_unique` (`company_id`,`key`),
  CONSTRAINT `company_settings_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `industry_templates`;
CREATE TABLE `industry_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text NULL DEFAULT NULL,
  `equipment_categories` json NULL DEFAULT NULL,
  `custom_fields` json NULL DEFAULT NULL,
  `amc_types` json NULL DEFAULT NULL,
  `service_types` json NULL DEFAULT NULL,
  `checklists` json NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `industry_templates_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `tax_settings`;
CREATE TABLE `tax_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NULL DEFAULT NULL,
  `name` varchar(60) NOT NULL,
  `rate` decimal(5,2) NOT NULL,
  `cgst_rate` decimal(5,2) NOT NULL,
  `sgst_rate` decimal(5,2) NOT NULL,
  `igst_rate` decimal(5,2) NOT NULL,
  `sac_code` varchar(10) NULL DEFAULT NULL,
  `state_code` varchar(2) NULL DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tax_settings_company_id_foreign` (`company_id`),
  CONSTRAINT `tax_settings_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(100) NOT NULL,
  `value` json NULL DEFAULT NULL,
  `description` varchar(255) NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `system_settings_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `number_sequences`;
CREATE TABLE `number_sequences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NULL DEFAULT NULL,
  `sequence_key` varchar(40) NOT NULL,
  `prefix` varchar(20) NOT NULL,
  `financial_year` varchar(9) NULL DEFAULT NULL,
  `next_number` int unsigned NOT NULL DEFAULT '1',
  `padding` tinyint unsigned NOT NULL DEFAULT '5',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `number_sequences_company_id_sequence_key_financial_year_unique` (`company_id`,`sequence_key`,`financial_year`),
  CONSTRAINT `number_sequences_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- 2026_01_01_000009_create_laravel_infrastructure_tables
-- ---------------------------------------------------------------

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned NULL DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext NULL DEFAULT NULL,
  `cancelled_at` int NULL DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Laravel migration registry
-- ---------------------------------------------------------------
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `migrations` (`migration`, `batch`) VALUES
('2026_01_01_000001_create_platform_and_identity_tables', 1),
('2026_01_01_000002_create_rbac_tables', 1),
('2026_01_01_000003_create_auth_and_audit_tables', 1),
('2026_01_01_000004_create_saas_subscription_tables', 1),
('2026_01_01_000005_create_customer_and_equipment_tables', 1),
('2026_01_01_000006_create_amc_and_service_tables', 1),
('2026_01_01_000007_create_renewal_and_commercial_tables', 1),
('2026_01_01_000008_create_notification_and_system_tables', 1),
('2026_01_01_000009_create_laravel_infrastructure_tables', 1);

-- ---------------------------------------------------------------
-- Reference data
-- ---------------------------------------------------------------
-- Permission catalogue (mirrors app/Domain/Rbac/PermissionRegistry.php)
INSERT INTO `permissions` (`key`, `module`, `action`, `label`, `scope`, `created_at`, `updated_at`) VALUES
('dashboard.view', 'dashboard', 'view', 'Dashboard', 'company', NOW(), NOW()),
('company.view', 'company', 'view', 'Company profile', 'company', NOW(), NOW()),
('company.edit', 'company', 'edit', 'Company profile', 'company', NOW(), NOW()),
('company.manage', 'company', 'manage', 'Company profile', 'company', NOW(), NOW()),
('branches.view', 'branches', 'view', 'Branches', 'company', NOW(), NOW()),
('branches.create', 'branches', 'create', 'Branches', 'company', NOW(), NOW()),
('branches.edit', 'branches', 'edit', 'Branches', 'company', NOW(), NOW()),
('branches.delete', 'branches', 'delete', 'Branches', 'company', NOW(), NOW()),
('branches.manage', 'branches', 'manage', 'Branches', 'company', NOW(), NOW()),
('employees.view', 'employees', 'view', 'Employees', 'company', NOW(), NOW()),
('employees.create', 'employees', 'create', 'Employees', 'company', NOW(), NOW()),
('employees.edit', 'employees', 'edit', 'Employees', 'company', NOW(), NOW()),
('employees.delete', 'employees', 'delete', 'Employees', 'company', NOW(), NOW()),
('employees.manage', 'employees', 'manage', 'Employees', 'company', NOW(), NOW()),
('roles.view', 'roles', 'view', 'Roles & permissions', 'company', NOW(), NOW()),
('roles.create', 'roles', 'create', 'Roles & permissions', 'company', NOW(), NOW()),
('roles.edit', 'roles', 'edit', 'Roles & permissions', 'company', NOW(), NOW()),
('roles.delete', 'roles', 'delete', 'Roles & permissions', 'company', NOW(), NOW()),
('roles.manage', 'roles', 'manage', 'Roles & permissions', 'company', NOW(), NOW()),
('customers.view', 'customers', 'view', 'Customers', 'company', NOW(), NOW()),
('customers.create', 'customers', 'create', 'Customers', 'company', NOW(), NOW()),
('customers.edit', 'customers', 'edit', 'Customers', 'company', NOW(), NOW()),
('customers.delete', 'customers', 'delete', 'Customers', 'company', NOW(), NOW()),
('customers.export', 'customers', 'export', 'Customers', 'company', NOW(), NOW()),
('customers.print', 'customers', 'print', 'Customers', 'company', NOW(), NOW()),
('customers.manage', 'customers', 'manage', 'Customers', 'company', NOW(), NOW()),
('customer_locations.view', 'customer_locations', 'view', 'Customer locations', 'company', NOW(), NOW()),
('customer_locations.create', 'customer_locations', 'create', 'Customer locations', 'company', NOW(), NOW()),
('customer_locations.edit', 'customer_locations', 'edit', 'Customer locations', 'company', NOW(), NOW()),
('customer_locations.delete', 'customer_locations', 'delete', 'Customer locations', 'company', NOW(), NOW()),
('equipment.view', 'equipment', 'view', 'Equipment', 'company', NOW(), NOW()),
('equipment.create', 'equipment', 'create', 'Equipment', 'company', NOW(), NOW()),
('equipment.edit', 'equipment', 'edit', 'Equipment', 'company', NOW(), NOW()),
('equipment.delete', 'equipment', 'delete', 'Equipment', 'company', NOW(), NOW()),
('equipment.export', 'equipment', 'export', 'Equipment', 'company', NOW(), NOW()),
('equipment.print', 'equipment', 'print', 'Equipment', 'company', NOW(), NOW()),
('equipment.manage', 'equipment', 'manage', 'Equipment', 'company', NOW(), NOW()),
('warranties.view', 'warranties', 'view', 'Warranties', 'company', NOW(), NOW()),
('warranties.create', 'warranties', 'create', 'Warranties', 'company', NOW(), NOW()),
('warranties.edit', 'warranties', 'edit', 'Warranties', 'company', NOW(), NOW()),
('warranties.delete', 'warranties', 'delete', 'Warranties', 'company', NOW(), NOW()),
('warranties.export', 'warranties', 'export', 'Warranties', 'company', NOW(), NOW()),
('amc_contracts.view', 'amc_contracts', 'view', 'AMC contracts', 'company', NOW(), NOW()),
('amc_contracts.create', 'amc_contracts', 'create', 'AMC contracts', 'company', NOW(), NOW()),
('amc_contracts.edit', 'amc_contracts', 'edit', 'AMC contracts', 'company', NOW(), NOW()),
('amc_contracts.delete', 'amc_contracts', 'delete', 'AMC contracts', 'company', NOW(), NOW()),
('amc_contracts.approve', 'amc_contracts', 'approve', 'AMC contracts', 'company', NOW(), NOW()),
('amc_contracts.export', 'amc_contracts', 'export', 'AMC contracts', 'company', NOW(), NOW()),
('amc_contracts.print', 'amc_contracts', 'print', 'AMC contracts', 'company', NOW(), NOW()),
('amc_contracts.manage', 'amc_contracts', 'manage', 'AMC contracts', 'company', NOW(), NOW()),
('amc_contracts.view_financials', 'amc_contracts', 'view_financials', 'AMC contracts', 'company', NOW(), NOW()),
('service_visits.view', 'service_visits', 'view', 'Service visits', 'company', NOW(), NOW()),
('service_visits.create', 'service_visits', 'create', 'Service visits', 'company', NOW(), NOW()),
('service_visits.edit', 'service_visits', 'edit', 'Service visits', 'company', NOW(), NOW()),
('service_visits.delete', 'service_visits', 'delete', 'Service visits', 'company', NOW(), NOW()),
('service_visits.assign', 'service_visits', 'assign', 'Service visits', 'company', NOW(), NOW()),
('service_visits.export', 'service_visits', 'export', 'Service visits', 'company', NOW(), NOW()),
('service_visits.print', 'service_visits', 'print', 'Service visits', 'company', NOW(), NOW()),
('service_visits.manage', 'service_visits', 'manage', 'Service visits', 'company', NOW(), NOW()),
('complaints.view', 'complaints', 'view', 'Complaints', 'company', NOW(), NOW()),
('complaints.create', 'complaints', 'create', 'Complaints', 'company', NOW(), NOW()),
('complaints.edit', 'complaints', 'edit', 'Complaints', 'company', NOW(), NOW()),
('complaints.delete', 'complaints', 'delete', 'Complaints', 'company', NOW(), NOW()),
('complaints.assign', 'complaints', 'assign', 'Complaints', 'company', NOW(), NOW()),
('complaints.export', 'complaints', 'export', 'Complaints', 'company', NOW(), NOW()),
('complaints.print', 'complaints', 'print', 'Complaints', 'company', NOW(), NOW()),
('complaints.manage', 'complaints', 'manage', 'Complaints', 'company', NOW(), NOW()),
('technicians.view', 'technicians', 'view', 'Technicians', 'company', NOW(), NOW()),
('technicians.assign', 'technicians', 'assign', 'Technicians', 'company', NOW(), NOW()),
('technicians.manage', 'technicians', 'manage', 'Technicians', 'company', NOW(), NOW()),
('checklists.view', 'checklists', 'view', 'Service checklists', 'company', NOW(), NOW()),
('checklists.create', 'checklists', 'create', 'Service checklists', 'company', NOW(), NOW()),
('checklists.edit', 'checklists', 'edit', 'Service checklists', 'company', NOW(), NOW()),
('checklists.delete', 'checklists', 'delete', 'Service checklists', 'company', NOW(), NOW()),
('checklists.manage', 'checklists', 'manage', 'Service checklists', 'company', NOW(), NOW()),
('service_reports.view', 'service_reports', 'view', 'Service reports', 'company', NOW(), NOW()),
('service_reports.create', 'service_reports', 'create', 'Service reports', 'company', NOW(), NOW()),
('service_reports.approve', 'service_reports', 'approve', 'Service reports', 'company', NOW(), NOW()),
('service_reports.export', 'service_reports', 'export', 'Service reports', 'company', NOW(), NOW()),
('service_reports.print', 'service_reports', 'print', 'Service reports', 'company', NOW(), NOW()),
('renewals.view', 'renewals', 'view', 'Renewals', 'company', NOW(), NOW()),
('renewals.create', 'renewals', 'create', 'Renewals', 'company', NOW(), NOW()),
('renewals.edit', 'renewals', 'edit', 'Renewals', 'company', NOW(), NOW()),
('renewals.assign', 'renewals', 'assign', 'Renewals', 'company', NOW(), NOW()),
('renewals.export', 'renewals', 'export', 'Renewals', 'company', NOW(), NOW()),
('renewals.manage', 'renewals', 'manage', 'Renewals', 'company', NOW(), NOW()),
('quotations.view', 'quotations', 'view', 'Quotations', 'company', NOW(), NOW()),
('quotations.create', 'quotations', 'create', 'Quotations', 'company', NOW(), NOW()),
('quotations.edit', 'quotations', 'edit', 'Quotations', 'company', NOW(), NOW()),
('quotations.delete', 'quotations', 'delete', 'Quotations', 'company', NOW(), NOW()),
('quotations.approve', 'quotations', 'approve', 'Quotations', 'company', NOW(), NOW()),
('quotations.export', 'quotations', 'export', 'Quotations', 'company', NOW(), NOW()),
('quotations.print', 'quotations', 'print', 'Quotations', 'company', NOW(), NOW()),
('customer_payments.view', 'customer_payments', 'view', 'Customer payments', 'company', NOW(), NOW()),
('customer_payments.create', 'customer_payments', 'create', 'Customer payments', 'company', NOW(), NOW()),
('customer_payments.edit', 'customer_payments', 'edit', 'Customer payments', 'company', NOW(), NOW()),
('customer_payments.delete', 'customer_payments', 'delete', 'Customer payments', 'company', NOW(), NOW()),
('customer_payments.export', 'customer_payments', 'export', 'Customer payments', 'company', NOW(), NOW()),
('customer_payments.print', 'customer_payments', 'print', 'Customer payments', 'company', NOW(), NOW()),
('notifications.view', 'notifications', 'view', 'Notifications', 'company', NOW(), NOW()),
('notifications.manage', 'notifications', 'manage', 'Notifications', 'company', NOW(), NOW()),
('reports.view', 'reports', 'view', 'Reports', 'company', NOW(), NOW()),
('reports.export', 'reports', 'export', 'Reports', 'company', NOW(), NOW()),
('reports.print', 'reports', 'print', 'Reports', 'company', NOW(), NOW()),
('reports.financial', 'reports', 'financial', 'Reports', 'company', NOW(), NOW()),
('imports.view', 'imports', 'view', 'Data import', 'company', NOW(), NOW()),
('imports.create', 'imports', 'create', 'Data import', 'company', NOW(), NOW()),
('imports.manage', 'imports', 'manage', 'Data import', 'company', NOW(), NOW()),
('subscription.view', 'subscription', 'view', 'Subscription & billing', 'company', NOW(), NOW()),
('subscription.manage', 'subscription', 'manage', 'Subscription & billing', 'company', NOW(), NOW()),
('audit_logs.view', 'audit_logs', 'view', 'Audit logs', 'company', NOW(), NOW()),
('platform.companies.view', 'platform.companies', 'view', 'Companies', 'platform', NOW(), NOW()),
('platform.companies.manage', 'platform.companies', 'manage', 'Companies', 'platform', NOW(), NOW()),
('platform.companies.suspend', 'platform.companies', 'suspend', 'Companies', 'platform', NOW(), NOW()),
('platform.plans.manage', 'platform.plans', 'manage', 'Plans', 'platform', NOW(), NOW()),
('platform.subscriptions.view', 'platform.subscriptions', 'view', 'Subscriptions', 'platform', NOW(), NOW()),
('platform.subscriptions.manage', 'platform.subscriptions', 'manage', 'Subscriptions', 'platform', NOW(), NOW()),
('platform.payments.view', 'platform.payments', 'view', 'Payments', 'platform', NOW(), NOW()),
('platform.payments.refund', 'platform.payments', 'refund', 'Payments', 'platform', NOW(), NOW()),
('platform.revenue.view', 'platform.revenue', 'view', 'Revenue', 'platform', NOW(), NOW()),
('platform.templates.manage', 'platform.templates', 'manage', 'Templates', 'platform', NOW(), NOW()),
('platform.settings.manage', 'platform.settings', 'manage', 'Settings', 'platform', NOW(), NOW()),
('platform.audit.view', 'platform.audit', 'view', 'Audit', 'platform', NOW(), NOW());

-- Subscription plans (prices are GST-inclusive; -1 = unlimited)
INSERT INTO `plans` (`id`, `code`, `name`, `description`, `is_custom`, `is_public`, `trial_eligible`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 'starter', 'Starter', 'For small service teams getting organised.', 0, 1, 1, 1, 'active', NOW(), NOW()),
(2, 'growth', 'Growth', 'Complaints, technicians, checklists and renewals.', 0, 1, 1, 2, 'active', NOW(), NOW()),
(3, 'business', 'Business', 'Multi-branch operations with automation and analytics.', 0, 1, 1, 3, 'active', NOW(), NOW()),
(4, 'enterprise', 'Enterprise', 'Custom pricing, limits and features.', 1, 1, 0, 4, 'active', NOW(), NOW());
INSERT INTO `plan_prices` (`plan_id`, `cycle`, `duration_days`, `inclusive_price`, `tax_rate`, `discount_eligible`, `status`, `created_at`, `updated_at`) VALUES
(1, 'monthly', 30, '799.00', '18.00', 1, 'active', NOW(), NOW()),
(1, 'days_180', 180, '4499.00', '18.00', 1, 'active', NOW(), NOW()),
(1, 'annual', 365, '7990.00', '18.00', 1, 'active', NOW(), NOW()),
(2, 'monthly', 30, '1499.00', '18.00', 1, 'active', NOW(), NOW()),
(2, 'days_180', 180, '8499.00', '18.00', 1, 'active', NOW(), NOW()),
(2, 'annual', 365, '14990.00', '18.00', 1, 'active', NOW(), NOW()),
(3, 'monthly', 30, '2999.00', '18.00', 1, 'active', NOW(), NOW()),
(3, 'days_180', 180, '16999.00', '18.00', 1, 'active', NOW(), NOW()),
(3, 'annual', 365, '29990.00', '18.00', 1, 'active', NOW(), NOW());
INSERT INTO `plan_limits` (`plan_id`, `limit_key`, `value`, `created_at`, `updated_at`) VALUES
(1, 'active_amcs', 100, NOW(), NOW()),
(1, 'customers', 500, NOW(), NOW()),
(1, 'equipment', 500, NOW(), NOW()),
(1, 'staff', 2, NOW(), NOW()),
(1, 'technicians', -1, NOW(), NOW()),
(1, 'branches', 1, NOW(), NOW()),
(1, 'storage_mb', 1024, NOW(), NOW()),
(2, 'active_amcs', 500, NOW(), NOW()),
(2, 'customers', 2500, NOW(), NOW()),
(2, 'equipment', 2500, NOW(), NOW()),
(2, 'staff', 5, NOW(), NOW()),
(2, 'technicians', -1, NOW(), NOW()),
(2, 'branches', 2, NOW(), NOW()),
(2, 'storage_mb', 5120, NOW(), NOW()),
(3, 'active_amcs', 2000, NOW(), NOW()),
(3, 'customers', 10000, NOW(), NOW()),
(3, 'equipment', 10000, NOW(), NOW()),
(3, 'staff', 15, NOW(), NOW()),
(3, 'technicians', -1, NOW(), NOW()),
(3, 'branches', -1, NOW(), NOW()),
(3, 'storage_mb', 20480, NOW(), NOW()),
(4, 'active_amcs', -1, NOW(), NOW()),
(4, 'customers', -1, NOW(), NOW()),
(4, 'equipment', -1, NOW(), NOW()),
(4, 'staff', -1, NOW(), NOW()),
(4, 'technicians', -1, NOW(), NOW()),
(4, 'branches', -1, NOW(), NOW()),
(4, 'storage_mb', -1, NOW(), NOW());
INSERT INTO `plan_features` (`plan_id`, `feature_key`, `created_at`, `updated_at`) VALUES
(1, 'customers', NOW(), NOW()),
(1, 'equipment', NOW(), NOW()),
(1, 'amc_contracts', NOW(), NOW()),
(1, 'service_reminders', NOW(), NOW()),
(1, 'basic_scheduling', NOW(), NOW()),
(1, 'basic_reports', NOW(), NOW()),
(1, 'technician_portal', NOW(), NOW()),
(1, 'digital_service_report', NOW(), NOW()),
(2, 'customers', NOW(), NOW()),
(2, 'equipment', NOW(), NOW()),
(2, 'amc_contracts', NOW(), NOW()),
(2, 'service_reminders', NOW(), NOW()),
(2, 'basic_scheduling', NOW(), NOW()),
(2, 'basic_reports', NOW(), NOW()),
(2, 'technician_portal', NOW(), NOW()),
(2, 'digital_service_report', NOW(), NOW()),
(2, 'complaints', NOW(), NOW()),
(2, 'technician_assignment', NOW(), NOW()),
(2, 'preventive_maintenance', NOW(), NOW()),
(2, 'service_checklists', NOW(), NOW()),
(2, 'renewal_pipeline', NOW(), NOW()),
(2, 'quotations', NOW(), NOW()),
(2, 'customer_payments', NOW(), NOW()),
(2, 'excel_reports', NOW(), NOW()),
(2, 'excel_import', NOW(), NOW()),
(3, 'customers', NOW(), NOW()),
(3, 'equipment', NOW(), NOW()),
(3, 'amc_contracts', NOW(), NOW()),
(3, 'service_reminders', NOW(), NOW()),
(3, 'basic_scheduling', NOW(), NOW()),
(3, 'basic_reports', NOW(), NOW()),
(3, 'technician_portal', NOW(), NOW()),
(3, 'digital_service_report', NOW(), NOW()),
(3, 'complaints', NOW(), NOW()),
(3, 'technician_assignment', NOW(), NOW()),
(3, 'preventive_maintenance', NOW(), NOW()),
(3, 'service_checklists', NOW(), NOW()),
(3, 'renewal_pipeline', NOW(), NOW()),
(3, 'quotations', NOW(), NOW()),
(3, 'customer_payments', NOW(), NOW()),
(3, 'excel_reports', NOW(), NOW()),
(3, 'excel_import', NOW(), NOW()),
(3, 'multi_branch', NOW(), NOW()),
(3, 'advanced_analytics', NOW(), NOW()),
(3, 'qr_equipment', NOW(), NOW()),
(3, 'custom_checklists', NOW(), NOW()),
(3, 'renewal_automation', NOW(), NOW()),
(3, 'whatsapp', NOW(), NOW()),
(3, 'advanced_reports', NOW(), NOW()),
(3, 'api_integrations', NOW(), NOW()),
(4, 'customers', NOW(), NOW()),
(4, 'equipment', NOW(), NOW()),
(4, 'amc_contracts', NOW(), NOW()),
(4, 'service_reminders', NOW(), NOW()),
(4, 'basic_scheduling', NOW(), NOW()),
(4, 'basic_reports', NOW(), NOW()),
(4, 'technician_portal', NOW(), NOW()),
(4, 'digital_service_report', NOW(), NOW()),
(4, 'complaints', NOW(), NOW()),
(4, 'technician_assignment', NOW(), NOW()),
(4, 'preventive_maintenance', NOW(), NOW()),
(4, 'service_checklists', NOW(), NOW()),
(4, 'renewal_pipeline', NOW(), NOW()),
(4, 'quotations', NOW(), NOW()),
(4, 'customer_payments', NOW(), NOW()),
(4, 'excel_reports', NOW(), NOW()),
(4, 'excel_import', NOW(), NOW()),
(4, 'multi_branch', NOW(), NOW()),
(4, 'advanced_analytics', NOW(), NOW()),
(4, 'qr_equipment', NOW(), NOW()),
(4, 'custom_checklists', NOW(), NOW()),
(4, 'renewal_automation', NOW(), NOW()),
(4, 'whatsapp', NOW(), NOW()),
(4, 'advanced_reports', NOW(), NOW()),
(4, 'api_integrations', NOW(), NOW()),
(4, 'custom_limits', NOW(), NOW()),
(4, 'priority_support', NOW(), NOW());

-- Apollo Infotech SaaS tax configuration (company_id NULL = platform)
INSERT INTO `tax_settings` (`company_id`, `name`, `rate`, `cgst_rate`, `sgst_rate`, `igst_rate`, `sac_code`, `state_code`, `is_default`, `created_at`, `updated_at`) VALUES
(NULL, 'GST 18%', '18.00', '9.00', '9.00', '18.00', '998314', '24', 1, NOW(), NOW());

-- Platform settings
INSERT INTO `system_settings` (`key`, `value`, `description`, `created_at`, `updated_at`) VALUES
('trial', '{"days":7,"plan_code":"starter","limits":{"customers":25,"active_amcs":50,"equipment":50,"staff":2,"technicians":-1,"branches":1,"storage_mb":512,"notifications_per_month":100},"features":["customers","equipment","amc_contracts","service_reminders","basic_scheduling","basic_reports","technician_portal","digital_service_report","complaints","technician_assignment"]}', 'Free trial duration, limits and features', NOW(), NOW()),
('subscription_grace_period_days', 7, 'Days of read-only grace after expiry (to be confirmed)', NOW(), NOW()),
('subscription_reminder_days', '[15,7,3,1,0]', 'Days before expiry to send renewal reminders', NOW(), NOW()),
('amc_expiry_windows', '[7,15,30,60,90]', 'Renewal pipeline windows (days)', NOW(), NOW()),
('data_retention_days_after_expiry', 180, 'Days company data is retained after subscription expiry', NOW(), NOW()),
('apollo_billing', '{"legal_name":"Apollo Infotech","gstin":null,"state_code":"24","sac_code":"998314","invoice_prefix":"AI/SAAS","address":null}', 'Apollo Infotech SaaS billing identity (confirm GSTIN/state with accounts)', NOW(), NOW());

-- Industry templates offered during onboarding
INSERT INTO `industry_templates` (`code`, `name`, `description`, `equipment_categories`, `custom_fields`, `amc_types`, `service_types`, `checklists`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
('cctv', 'CCTV & security systems', 'Starter configuration for cctv & security systems businesses.', '["CCTV system","Access control","Intrusion alarm"]', '{"CCTV system":[{"label":"Number of cameras","field_key":"camera_count","field_type":"number","unit":null},{"label":"DVR/NVR model","field_key":"recorder_model","field_type":"text","unit":null},{"label":"Storage capacity","field_key":"storage_capacity","field_type":"number","unit":"TB"}]}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[{"name":"CCTV system preventive checklist","equipment_category":"CCTV system","questions":[{"question":"Camera image quality checked","type":"pass_fail","is_required":true},{"question":"Camera lens cleaned","type":"pass_fail","is_required":true},{"question":"Camera alignment checked","type":"pass_fail","is_required":true},{"question":"Cable connections checked","type":"pass_fail","is_required":true},{"question":"NVR storage checked","type":"pass_fail","is_required":true},{"question":"Recording functionality checked","type":"pass_fail","is_required":true},{"question":"Remote viewing tested","type":"pass_fail","is_required":true}]}]', 1, 1, NOW(), NOW()),
('it_hardware', 'IT hardware & computers', 'Starter configuration for it hardware & computers businesses.', '["Desktop","Laptop","Printer","UPS"]', '{"UPS":[{"label":"Capacity","field_key":"capacity_kva","field_type":"number","unit":"kVA"},{"label":"Battery count","field_key":"battery_count","field_type":"number","unit":null}]}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[]', 2, 1, NOW(), NOW()),
('networking', 'Networking & servers', 'Starter configuration for networking & servers businesses.', '["Server","Switch / router","Firewall","Wi-Fi access point"]', '{"Server":[{"label":"Processor","field_key":"cpu","field_type":"text","unit":null},{"label":"RAM","field_key":"ram_gb","field_type":"number","unit":"GB"}]}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[]', 3, 1, NOW(), NOW()),
('hvac', 'Air conditioning & HVAC', 'Starter configuration for air conditioning & hvac businesses.', '["Split AC","Ductable / VRF","Chiller"]', '{"Split AC":[{"label":"AC capacity","field_key":"capacity_tr","field_type":"number","unit":"TR"},{"label":"Refrigerant type","field_key":"refrigerant","field_type":"select","unit":null}]}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[{"name":"Split AC preventive checklist","equipment_category":"Split AC","questions":[{"question":"Filter condition","type":"pass_fail","is_required":true},{"question":"Cooling performance","type":"pass_fail","is_required":true},{"question":"Electrical connections","type":"pass_fail","is_required":true},{"question":"Refrigerant pressure","type":"pass_fail","is_required":true},{"question":"Outdoor unit cleaning","type":"pass_fail","is_required":true}]}]', 4, 1, NOW(), NOW()),
('ro_water', 'RO purifiers & water treatment', 'Starter configuration for ro purifiers & water treatment businesses.', '["RO purifier","Water softener"]', '{"RO purifier":[{"label":"Capacity","field_key":"capacity_lph","field_type":"number","unit":"LPH"}]}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[{"name":"RO purifier preventive checklist","equipment_category":"RO purifier","questions":[{"question":"TDS checked","type":"pass_fail","is_required":true},{"question":"Filters inspected","type":"pass_fail","is_required":true},{"question":"Membrane checked","type":"pass_fail","is_required":true},{"question":"Leak check","type":"pass_fail","is_required":true},{"question":"Tank sanitised","type":"pass_fail","is_required":true}]}]', 5, 1, NOW(), NOW()),
('solar', 'Solar installation & maintenance', 'Starter configuration for solar installation & maintenance businesses.', '["Solar PV system"]', '{"Solar PV system":[{"label":"System capacity","field_key":"capacity_kw","field_type":"number","unit":"kW"},{"label":"Inverter details","field_key":"inverter","field_type":"text","unit":null},{"label":"Number of panels","field_key":"panel_count","field_type":"number","unit":null}]}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[{"name":"Solar PV system preventive checklist","equipment_category":"Solar PV system","questions":[{"question":"Panels cleaned","type":"pass_fail","is_required":true},{"question":"Inverter status checked","type":"pass_fail","is_required":true},{"question":"Generation reading recorded","type":"pass_fail","is_required":true},{"question":"Earthing checked","type":"pass_fail","is_required":true},{"question":"Cable/MC4 connectors checked","type":"pass_fail","is_required":true}]}]', 6, 1, NOW(), NOW()),
('lift', 'Lifts & elevators', 'Starter configuration for lifts & elevators businesses.', '["Passenger lift"]', '{"Passenger lift":[{"label":"Capacity","field_key":"capacity_persons","field_type":"number","unit":"persons"},{"label":"Floors served","field_key":"floors","field_type":"number","unit":null}]}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[{"name":"Passenger lift preventive checklist","equipment_category":"Passenger lift","questions":[{"question":"Door operation","type":"pass_fail","is_required":true},{"question":"Brake check","type":"pass_fail","is_required":true},{"question":"Ropes inspected","type":"pass_fail","is_required":true},{"question":"Emergency alarm tested","type":"pass_fail","is_required":true}]}]', 7, 1, NOW(), NOW()),
('industrial', 'Industrial machinery', 'Starter configuration for industrial machinery businesses.', '["Machine"]', '{"Machine":[{"label":"Machine capacity","field_key":"capacity","field_type":"text","unit":null},{"label":"Operating hours","field_key":"operating_hours","field_type":"number","unit":"h"},{"label":"Machine identification number","field_key":"machine_id","field_type":"text","unit":null}]}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[{"name":"Machine preventive checklist","equipment_category":"Machine","questions":[{"question":"Lubrication","type":"pass_fail","is_required":true},{"question":"Vibration check","type":"pass_fail","is_required":true},{"question":"Safety guards in place","type":"pass_fail","is_required":true},{"question":"Electrical panel inspected","type":"pass_fail","is_required":true}]}]', 8, 1, NOW(), NOW()),
('fire_safety', 'Fire safety systems', 'Starter configuration for fire safety systems businesses.', '["Fire extinguisher","Fire alarm panel","Sprinkler system"]', '{"Fire extinguisher":[{"label":"Type","field_key":"agent_type","field_type":"select","unit":null},{"label":"Refill due","field_key":"refill_due","field_type":"date","unit":null}]}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[{"name":"Fire extinguisher preventive checklist","equipment_category":"Fire extinguisher","questions":[{"question":"Pressure gauge OK","type":"pass_fail","is_required":true},{"question":"Seal intact","type":"pass_fail","is_required":true},{"question":"Hose & nozzle OK","type":"pass_fail","is_required":true}]}]', 9, 1, NOW(), NOW()),
('medical', 'Medical equipment', 'Starter configuration for medical equipment businesses.', '["Diagnostic equipment","Patient monitor","Sterilizer"]', '{}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[]', 10, 1, NOW(), NOW()),
('generators', 'Generators & electrical', 'Starter configuration for generators & electrical businesses.', '["DG set"]', '{"DG set":[{"label":"Rating","field_key":"rating_kva","field_type":"number","unit":"kVA"},{"label":"Run hours","field_key":"run_hours","field_type":"number","unit":"h"}]}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[{"name":"DG set preventive checklist","equipment_category":"DG set","questions":[{"question":"Oil level","type":"pass_fail","is_required":true},{"question":"Coolant level","type":"pass_fail","is_required":true},{"question":"Battery voltage","type":"pass_fail","is_required":true},{"question":"Load test","type":"pass_fail","is_required":true}]}]', 11, 1, NOW(), NOW()),
('compressors', 'Compressors & pumps', 'Starter configuration for compressors & pumps businesses.', '["Air compressor","Pump"]', '{"Air compressor":[{"label":"Capacity","field_key":"capacity_cfm","field_type":"number","unit":"CFM"}]}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[]', 12, 1, NOW(), NOW()),
('printing', 'Printing machinery', 'Starter configuration for printing machinery businesses.', '["Offset press","Digital press"]', '{}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[]', 13, 1, NOW(), NOW()),
('kitchen', 'Commercial kitchen equipment', 'Starter configuration for commercial kitchen equipment businesses.', '["Refrigeration","Cooking range","Dishwasher"]', '{}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[]', 14, 1, NOW(), NOW()),
('electronics', 'Electronic equipment', 'Starter configuration for electronic equipment businesses.', '["Electronic device"]', '{}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[]', 15, 1, NOW(), NOW()),
('other', 'Other equipment & services', 'Starter configuration for other equipment & services businesses.', '["General equipment"]', '{}', '[{"code":"CAMC","name":"Comprehensive AMC","category":"comprehensive","parts_included":true},{"code":"NCAMC","name":"Non-Comprehensive AMC","category":"non_comprehensive","parts_included":false},{"code":"PMC","name":"Preventive Maintenance Contract","category":"preventive","parts_included":false},{"code":"OCSC","name":"On-Call Service Contract","category":"on_call","parts_included":false}]', '[{"code":"PM","name":"Preventive maintenance","kind":"preventive"},{"code":"BD","name":"Breakdown repair","kind":"breakdown"},{"code":"INST","name":"Installation","kind":"installation"},{"code":"INSP","name":"Inspection","kind":"inspection"}]', '[]', 16, 1, NOW(), NOW());

-- Platform default notification templates (company_id NULL; companies may override)
INSERT INTO `notification_templates` (`company_id`, `is_active`, `event_key`, `channel`, `name`, `subject`, `body`, `variables`, `created_at`, `updated_at`) VALUES
(NULL, 1, 'employee.created', 'email', 'Employee Created', 'Welcome to {{company_name}} on Apollo AMC', 'Hello {{name}}, an account has been created for you. Sign in at {{login_url}}.', '["company_name","login_url","name"]', NOW(), NOW()),
(NULL, 1, 'amc.created', 'email', 'Amc Created', 'AMC {{contract_no}} created', 'AMC {{contract_no}} for {{customer_name}} is valid from {{start_date}} to {{end_date}}.', '["contract_no","customer_name","end_date","start_date"]', NOW(), NOW()),
(NULL, 1, 'service.upcoming', 'email', 'Service Upcoming', 'Upcoming maintenance visit on {{scheduled_date}}', 'Dear {{customer_name}}, a preventive maintenance visit is scheduled on {{scheduled_date}}.', '["customer_name","scheduled_date"]', NOW(), NOW()),
(NULL, 1, 'service.overdue', 'email', 'Service Overdue', 'Overdue service visit {{visit_no}}', 'Visit {{visit_no}} for {{customer_name}} scheduled on {{scheduled_date}} is overdue.', '["customer_name","scheduled_date","visit_no"]', NOW(), NOW()),
(NULL, 1, 'technician.assigned', 'email', 'Technician Assigned', 'New job assigned: {{job_no}}', 'You have been assigned {{job_no}} at {{location}} on {{scheduled_date}}.', '["job_no","location","scheduled_date"]', NOW(), NOW()),
(NULL, 1, 'complaint.created', 'email', 'Complaint Created', 'Complaint {{complaint_no}} registered', 'Dear {{customer_name}}, your complaint {{complaint_no}} has been registered.', '["complaint_no","customer_name"]', NOW(), NOW()),
(NULL, 1, 'complaint.escalated', 'email', 'Complaint Escalated', 'Complaint {{complaint_no}} escalated', 'Complaint {{complaint_no}} ({{priority}}) has not been resolved within the expected time.', '["complaint_no","priority"]', NOW(), NOW()),
(NULL, 1, 'service.completed', 'email', 'Service Completed', 'Service completed – report {{report_no}}', 'Dear {{customer_name}}, the service is complete. Report: {{report_url}}', '["customer_name","report_no","report_url"]', NOW(), NOW()),
(NULL, 1, 'amc.expiring', 'email', 'Amc Expiring', 'Your AMC {{contract_no}} expires on {{end_date}}', 'Dear {{customer_name}}, your AMC {{contract_no}} expires on {{end_date}}. Contact us to renew.', '["contract_no","customer_name","end_date"]', NOW(), NOW()),
(NULL, 1, 'amc.expired', 'email', 'Amc Expired', 'Your AMC {{contract_no}} has expired', 'Dear {{customer_name}}, AMC {{contract_no}} expired on {{end_date}}.', '["contract_no","customer_name","end_date"]', NOW(), NOW()),
(NULL, 1, 'warranty.expiring', 'email', 'Warranty Expiring', 'Warranty expiring for {{equipment_name}}', 'The warranty for {{equipment_name}} ({{serial_no}}) expires on {{expiry_date}}.', '["equipment_name","expiry_date","serial_no"]', NOW(), NOW()),
(NULL, 1, 'renewal.followup_due', 'email', 'Renewal Followup Due', 'Renewal follow-up due: {{customer_name}}', 'Follow up with {{customer_name}} about AMC {{contract_no}} (expires {{end_date}}).', '["contract_no","customer_name","end_date"]', NOW(), NOW()),
(NULL, 1, 'quotation.sent', 'email', 'Quotation Sent', 'Quotation {{quotation_no}} from {{company_name}}', 'Dear {{customer_name}}, please review quotation {{quotation_no}}: {{quotation_url}}', '["company_name","customer_name","quotation_no","quotation_url"]', NOW(), NOW()),
(NULL, 1, 'payment.reminder', 'email', 'Payment Reminder', 'Payment reminder – {{amount}} due', 'Dear {{customer_name}}, {{amount}} is outstanding against {{reference}}.', '["amount","customer_name","reference"]', NOW(), NOW()),
(NULL, 1, 'saas.subscription_expiring', 'email', 'Saas Subscription Expiring', 'Your Apollo AMC subscription expires in {{days}} day(s)', 'Hello {{name}}, renew {{plan_name}} before {{paid_through}} to avoid interruption: {{renew_url}}', '["days","name","paid_through","plan_name","renew_url"]', NOW(), NOW()),
(NULL, 1, 'saas.payment_success', 'email', 'Saas Payment Success', 'Payment received – thank you', 'We received {{amount}} for {{plan_name}}. Invoice {{invoice_no}} is attached.', '["amount","invoice_no","plan_name"]', NOW(), NOW()),
(NULL, 1, 'saas.payment_failed', 'email', 'Saas Payment Failed', 'Payment failed for your Apollo AMC subscription', 'We could not process {{amount}} for {{plan_name}}. Renew now: {{renew_url}}', '["amount","plan_name","renew_url"]', NOW(), NOW());

SET FOREIGN_KEY_CHECKS = 1;
