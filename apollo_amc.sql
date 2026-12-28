-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 22, 2026 at 09:59 PM
-- Server version: 8.0.31
-- PHP Version: 8.1.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `apollo_amc`
--

-- --------------------------------------------------------

--
-- Table structure for table `amc_contracts`
--

DROP TABLE IF EXISTS `amc_contracts`;
CREATE TABLE IF NOT EXISTS `amc_contracts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_id` bigint UNSIGNED NOT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `contract_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `amc_type_id` bigint UNSIGNED NOT NULL,
  `renewed_from_id` bigint UNSIGNED DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `duration_months` tinyint UNSIGNED DEFAULT NULL,
  `contract_value` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gst_treatment` enum('exclusive','inclusive','exempt') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'exclusive',
  `tax_rate` decimal(5,2) NOT NULL DEFAULT '18.00',
  `taxable_amount` decimal(12,2) NOT NULL,
  `tax_amount` decimal(12,2) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `service_frequency` enum('weekly','monthly','bi_monthly','quarterly','half_yearly','yearly','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'quarterly',
  `preventive_visits` int UNSIGNED NOT NULL DEFAULT '0',
  `breakdown_visits` int UNSIGNED DEFAULT NULL,
  `response_time_hours` int UNSIGNED DEFAULT NULL,
  `parts_coverage` enum('included','excluded','partial') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'excluded',
  `coverage_terms` text COLLATE utf8mb4_unicode_ci,
  `exclusions` text COLLATE utf8mb4_unicode_ci,
  `payment_terms` text COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','active','expiring_soon','expired','renewed','cancelled','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `payment_status` enum('unpaid','partially_paid','paid','refunded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `amount_paid` decimal(12,2) NOT NULL DEFAULT '0.00',
  `service_manager_id` bigint UNSIGNED DEFAULT NULL,
  `activated_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint UNSIGNED DEFAULT NULL,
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
  KEY `amc_contracts_created_by_foreign` (`created_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `amc_contracts`
--

INSERT INTO `amc_contracts` (`id`, `public_id`, `company_id`, `branch_id`, `contract_no`, `customer_id`, `amc_type_id`, `renewed_from_id`, `start_date`, `end_date`, `duration_months`, `contract_value`, `discount`, `gst_treatment`, `tax_rate`, `taxable_amount`, `tax_amount`, `total_amount`, `service_frequency`, `preventive_visits`, `breakdown_visits`, `response_time_hours`, `parts_coverage`, `coverage_terms`, `exclusions`, `payment_terms`, `status`, `payment_status`, `amount_paid`, `service_manager_id`, `activated_at`, `cancelled_at`, `cancellation_reason`, `notes`, `is_sample`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, '01MAEN60YQAT5MPXMRF51YXP4K', 1, NULL, 'AMC/2026-27/00001', 1, 5, NULL, '2026-12-22', '2027-12-21', 12, '500000.00', '0.00', 'exclusive', '18.00', '500000.00', '90000.00', '590000.00', 'quarterly', 4, 2, 24, 'included', 'test coverage terms', 'test exclusions', 'balance in 30 days', 'active', 'unpaid', '0.00', 4, '2026-12-22 05:06:52', NULL, NULL, 'test internal notes', 0, 1, '2026-12-22 05:06:33', '2026-12-22 05:06:52', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `amc_contract_documents`
--

DROP TABLE IF EXISTS `amc_contract_documents`;
CREATE TABLE IF NOT EXISTS `amc_contract_documents` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `amc_contract_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `disk` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'private',
  `path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint UNSIGNED NOT NULL,
  `uploaded_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `amc_contract_documents_company_id_foreign` (`company_id`),
  KEY `amc_contract_documents_amc_contract_id_foreign` (`amc_contract_id`),
  KEY `amc_contract_documents_uploaded_by_foreign` (`uploaded_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `amc_contract_equipment`
--

DROP TABLE IF EXISTS `amc_contract_equipment`;
CREATE TABLE IF NOT EXISTS `amc_contract_equipment` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `amc_contract_id` bigint UNSIGNED NOT NULL,
  `equipment_id` bigint UNSIGNED NOT NULL,
  `location_id` bigint UNSIGNED DEFAULT NULL,
  `coverage_notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `overlap_approved` tinyint(1) NOT NULL DEFAULT '0',
  `overlap_approved_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_contract_equipment_amc_contract_id_equipment_id_unique` (`amc_contract_id`,`equipment_id`),
  KEY `amc_contract_equipment_company_id_equipment_id_index` (`company_id`,`equipment_id`),
  KEY `amc_contract_equipment_equipment_id_foreign` (`equipment_id`),
  KEY `amc_contract_equipment_location_id_foreign` (`location_id`),
  KEY `amc_contract_equipment_overlap_approved_by_foreign` (`overlap_approved_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `amc_contract_equipment`
--

INSERT INTO `amc_contract_equipment` (`id`, `company_id`, `amc_contract_id`, `equipment_id`, `location_id`, `coverage_notes`, `overlap_approved`, `overlap_approved_by`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 1, NULL, 0, NULL, '2026-12-22 05:06:33', '2026-12-22 05:06:33');

-- --------------------------------------------------------

--
-- Table structure for table `amc_renewals`
--

DROP TABLE IF EXISTS `amc_renewals`;
CREATE TABLE IF NOT EXISTS `amc_renewals` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `amc_contract_id` bigint UNSIGNED NOT NULL,
  `assigned_user_id` bigint UNSIGNED DEFAULT NULL,
  `status` enum('not_contacted','follow_up_pending','customer_contacted','quotation_draft','quotation_sent','negotiation','accepted','renewed','declined','lost') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_contacted',
  `current_value` decimal(12,2) NOT NULL,
  `proposed_value` decimal(12,2) DEFAULT NULL,
  `next_follow_up_date` date DEFAULT NULL,
  `quotation_id` bigint UNSIGNED DEFAULT NULL,
  `renewed_contract_id` bigint UNSIGNED DEFAULT NULL,
  `lost_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_renewals_amc_contract_id_unique` (`amc_contract_id`),
  UNIQUE KEY `amc_renewals_renewed_contract_id_unique` (`renewed_contract_id`),
  KEY `amc_renewals_company_id_status_index` (`company_id`,`status`),
  KEY `amc_renewals_company_id_next_follow_up_date_index` (`company_id`,`next_follow_up_date`),
  KEY `amc_renewals_assigned_user_id_foreign` (`assigned_user_id`),
  KEY `amc_renewals_quotation_id_foreign` (`quotation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `amc_types`
--

DROP TABLE IF EXISTS `amc_types`;
CREATE TABLE IF NOT EXISTS `amc_types` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` enum('comprehensive','non_comprehensive','preventive','on_call','custom') COLLATE utf8mb4_unicode_ci NOT NULL,
  `parts_included` tinyint(1) NOT NULL DEFAULT '0',
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amc_types_company_id_code_unique` (`company_id`,`code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `amc_types`
--

INSERT INTO `amc_types` (`id`, `company_id`, `name`, `code`, `category`, `parts_included`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 3, 'Comprehensive AMC', 'CAMC', 'comprehensive', 1, NULL, 1, '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(2, 3, 'Non-Comprehensive AMC', 'NCAMC', 'non_comprehensive', 0, NULL, 1, '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(3, 3, 'Preventive Maintenance Contract', 'PMC', 'preventive', 0, NULL, 1, '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(4, 3, 'On-Call Service Contract', 'OCSC', 'on_call', 0, NULL, 1, '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(5, 1, 'test amc type', 'CAMD', 'comprehensive', 1, 'test description', 1, '2026-12-22 05:05:08', '2026-12-22 05:05:08');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `actor_type` enum('user','admin','system') COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `auditable_type` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `auditable_id` bigint UNSIGNED DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `context` json DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(512) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_company_id_created_at_index` (`company_id`,`created_at`),
  KEY `audit_logs_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
  KEY `audit_logs_company_id_action_index` (`company_id`,`action`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `company_id`, `actor_type`, `actor_id`, `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `context`, `ip`, `user_agent`, `created_at`) VALUES
(1, 1, 'user', 1, 'auth.login', 'User', 1, NULL, NULL, '{\"client\": \"web\", \"session_id\": \"01M9818NAKGSYJ14101TJ5NRHV\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:07:19'),
(2, 1, 'user', 1, 'auth.logout', 'User', 1, NULL, NULL, '{\"session_id\": \"01M9818NAKGSYJ14101TJ5NRHV\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:07:26'),
(3, NULL, 'admin', 1, 'admin.login', 'PlatformAdmin', 1, NULL, NULL, '{\"session_id\": \"01M9819YTMSCG7RFG1XAF75WG9\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:08:02'),
(4, 1, 'user', 1, 'auth.login', 'User', 1, NULL, NULL, '{\"client\": \"web\", \"session_id\": \"01M981B8F4PC5559H6FKY1VJNS\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:08:44'),
(5, 1, 'user', 1, 'auth.logout', 'User', 1, NULL, NULL, '{\"session_id\": \"01M981B8F4PC5559H6FKY1VJNS\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:13:52'),
(6, NULL, 'admin', 1, 'admin.logout', 'PlatformAdmin', 1, NULL, NULL, '{\"session_id\": \"01M9819YTMSCG7RFG1XAF75WG9\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:13:54'),
(7, 1, 'user', 1, 'auth.login', 'User', 1, NULL, NULL, '{\"client\": \"web\", \"session_id\": \"01M981PY3BKQRZF8KSPHKYC3P0\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:15:07'),
(8, NULL, 'admin', 1, 'admin.login', 'PlatformAdmin', 1, NULL, NULL, '{\"session_id\": \"01M981QPZW2K8ZC6R3ZET6MCDR\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:15:32'),
(9, 1, 'user', 1, 'role.created', 'Role', 5, NULL, '{\"name\": \"Accounts Clerk\", \"permissions\": [\"dashboard.view\", \"customer_payments.view\", \"customer_payments.create\"]}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:16:59'),
(10, 1, 'user', 1, 'role.updated', 'Role', 5, '{\"name\": \"Accounts Clerk\", \"description\": null, \"permissions\": [\"dashboard.view\", \"customer_payments.view\", \"customer_payments.create\"]}', '{\"name\": \"Accounts Clerk\", \"description\": null, \"permissions\": [\"dashboard.view\", \"customer_payments.view\", \"customer_payments.create\", \"customer_payments.edit\", \"customer_payments.delete\", \"customer_payments.export\", \"customer_payments.print\"]}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:17:30'),
(11, 2, 'system', NULL, 'company.provisioned', 'Company', 2, NULL, '{\"name\": \"Your Company Pvt Ltd\", \"owner_user_id\": 5}', NULL, '127.0.0.1', 'Symfony', '2026-12-07 05:23:19'),
(12, 2, 'admin', 1, 'platform.subscription_extended', 'Subscription', 2, '{\"paid_through\": \"2026-12-14\"}', '{\"reason\": \"goodwill\", \"paid_through\": \"2026-12-21\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 03:04:47'),
(13, 1, 'user', 1, 'auth.logout', 'User', 1, NULL, NULL, '{\"session_id\": \"01M981PY3BKQRZF8KSPHKYC3P0\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 03:06:00'),
(14, 3, 'system', NULL, 'company.provisioned', 'Company', 3, NULL, '{\"name\": \"Apollo Infotech\", \"owner_user_id\": 6}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 03:07:32'),
(15, 3, 'user', 6, 'company.registered', 'Company', 3, NULL, '{\"company\": \"Apollo Infotech\", \"industry\": \"it_hardware\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 03:07:43'),
(16, NULL, 'user', 6, 'auth.email_verified', 'User', 6, NULL, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 03:08:07'),
(17, 3, 'user', 6, 'subscription.trial_started', 'Company', 3, NULL, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 03:08:07'),
(18, 3, 'user', 6, 'auth.login', 'User', 6, NULL, NULL, '{\"client\": \"web\", \"session_id\": \"01M9ACVFJGZDVR4P0ENVXDRXTB\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 03:08:19'),
(19, NULL, 'admin', 1, 'admin.logout', 'PlatformAdmin', 1, NULL, NULL, '{\"session_id\": \"01M981QPZW2K8ZC6R3ZET6MCDR\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 03:20:35'),
(20, 3, 'system', NULL, 'subscription.payment_captured', 'SubscriptionPayment', 1, NULL, '{\"plan\": \"starter\", \"cycle\": \"annual\", \"amount\": \"7990.00\", \"invoice\": \"AI/SAAS/2026-27/00001\", \"paid_through\": \"2027-12-07\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 03:36:07'),
(21, NULL, 'admin', 1, 'admin.login', 'PlatformAdmin', 1, NULL, NULL, '{\"session_id\": \"01M9AEFK0TQ8F6YHBA87DHJX6M\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 03:36:46'),
(22, 3, 'user', 6, 'auth.logout', 'User', 6, NULL, NULL, '{\"session_id\": \"01M9ACVFJGZDVR4P0ENVXDRXTB\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 05:04:50'),
(23, 1, 'user', 1, 'auth.login', 'User', 1, NULL, NULL, '{\"client\": \"web\", \"session_id\": \"01M9AKHE574RKHG8EYTDMEJM1V\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 05:05:10'),
(24, 1, 'user', 1, 'auth.refresh_token_reuse', NULL, NULL, NULL, NULL, '{\"session_id\": \"01M9AKHE574RKHG8EYTDMEJM1V\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 06:17:07'),
(25, NULL, 'admin', 1, 'auth.refresh_token_reuse', NULL, NULL, NULL, NULL, '{\"session_id\": \"01M9AEFK0TQ8F6YHBA87DHJX6M\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 06:17:09'),
(26, 1, 'user', 1, 'auth.login', 'User', 1, NULL, NULL, '{\"client\": \"web\", \"session_id\": \"01M9AQNQAP9XYVY3VAR0A8Z4W9\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 06:17:25'),
(27, NULL, 'admin', 1, 'admin.login', 'PlatformAdmin', 1, NULL, NULL, '{\"session_id\": \"01M9ASKZNPR9YK8AKD6DJHRMEH\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 06:51:25'),
(28, 1, 'user', 1, 'customer.created', 'Customer', 1, NULL, '{\"code\": \"CUST-00001\", \"name\": \"apollo infotech\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 06:58:51'),
(29, 1, 'user', 1, 'visit.created', 'ServiceVisit', 1, NULL, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 07:05:24'),
(30, 1, 'user', 1, 'visit.assigned', 'ServiceVisit', 1, NULL, '{\"technician_id\": 4}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 07:05:38'),
(31, 1, 'user', 1, 'quotation.created', 'Quotation', 1, NULL, '{\"total\": \"17936.00\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 02:51:04'),
(32, 1, 'user', 4, 'auth.login', 'User', 4, NULL, NULL, '{\"client\": \"web\", \"session_id\": \"01M9D1SR5MYYAK0SXFK737AF5N\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 03:52:51'),
(33, 1, 'user', 1, 'auth.refresh_token_reuse', NULL, NULL, NULL, NULL, '{\"session_id\": \"01M9AQNQAP9XYVY3VAR0A8Z4W9\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 04:27:24'),
(34, 1, 'user', 4, 'auth.login', 'User', 4, NULL, NULL, '{\"client\": \"web\", \"session_id\": \"01MAEK5B5ATCSS9TK033D95W00\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-22 04:31:13'),
(35, 1, 'user', 4, 'auth.login', 'User', 4, NULL, NULL, '{\"client\": \"web\", \"session_id\": \"01MAEK6C2BQ1929XJ3AQH661GG\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 04:31:47'),
(36, 1, 'user', 4, 'auth.logout', 'User', 4, NULL, NULL, '{\"session_id\": \"01MAEK6C2BQ1929XJ3AQH661GG\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 04:33:19'),
(37, 1, 'user', 2, 'auth.login', 'User', 2, NULL, NULL, '{\"client\": \"web\", \"session_id\": \"01MAEK9RD81TBSGJEHF4GQDB94\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 04:33:38'),
(38, 1, 'user', 2, 'auth.logout', 'User', 2, NULL, NULL, '{\"session_id\": \"01MAEK9RD81TBSGJEHF4GQDB94\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 04:48:17'),
(39, 1, 'user', 1, 'auth.login', 'User', 1, NULL, NULL, '{\"client\": \"web\", \"session_id\": \"01MAEM4WD9P4N5E67ES3EDEFFP\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 04:48:27'),
(40, 1, 'user', 1, 'company.updated', 'Company', 1, '{\"name\": \"Demo Cooling Services\", \"gstin\": null, \"timezone\": \"Asia/Kolkata\", \"state_code\": \"24\"}', '{\"name\": \"Demo Cooling Services\", \"gstin\": \"24BQGPS4162L1ZH\", \"timezone\": \"Asia/Kolkata\", \"state_code\": \"24\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 04:49:53'),
(41, 1, 'user', 1, 'equipment.created', 'Equipment', 1, NULL, '{\"customer\": \"CUST-00001\", \"asset_code\": \"EQ-00001\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 05:04:18'),
(42, 1, 'user', 1, 'amc.created', 'AmcContract', 1, NULL, '{\"total\": \"590000.00\", \"customer\": \"CUST-00001\", \"contract_no\": \"AMC/2026-27/00001\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 05:06:33'),
(43, 1, 'user', 1, 'amc.activated', 'AmcContract', 1, NULL, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 05:06:52'),
(44, 1, 'user', 1, 'visits.planned', 'AmcContract', 1, NULL, '{\"created\": 4, \"replace\": false}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 05:06:53'),
(45, 1, 'user', 1, 'auth.logout', 'User', 1, NULL, NULL, '{\"session_id\": \"01MAEM4WD9P4N5E67ES3EDEFFP\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 05:07:06'),
(46, 1, 'user', 4, 'auth.login', 'User', 4, NULL, NULL, '{\"client\": \"web\", \"session_id\": \"01MAEN7PGQW5SKRGEAEX71XRTG\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 05:07:28'),
(47, 1, 'user', 4, 'service_report.submitted', 'ServiceReport', 1, NULL, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 05:18:48'),
(48, 1, 'user', 4, 'auth.refresh_token_reuse', NULL, NULL, NULL, NULL, '{\"session_id\": \"01MAEK5B5ATCSS9TK033D95W00\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-22 10:51:13');

-- --------------------------------------------------------

--
-- Table structure for table `branches`
--

DROP TABLE IF EXISTS `branches`;
CREATE TABLE IF NOT EXISTS `branches` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` json DEFAULT NULL,
  `contact_person` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branches_company_id_code_unique` (`company_id`,`code`),
  KEY `branches_company_id_status_index` (`company_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `branches`
--

INSERT INTO `branches` (`id`, `company_id`, `name`, `code`, `address`, `contact_person`, `phone`, `email`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'Head Office', 'HO', NULL, NULL, NULL, NULL, 'active', '2026-12-07 08:45:11', '2026-12-07 08:45:11', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('apollo_amc_cache_0018d6f9d1b8f1629cd1d7eafe17e23c', 'i:2;', 1797935719),
('apollo_amc_cache_0018d6f9d1b8f1629cd1d7eafe17e23c:timer', 'i:1797935719;', 1797935719),
('apollo_amc_cache_0a80308f9e88f901d3bcf379cf1c3364', 'i:1;', 1796732544),
('apollo_amc_cache_0a80308f9e88f901d3bcf379cf1c3364:timer', 'i:1796732544;', 1796732544),
('apollo_amc_cache_0fde01bb2625dfcf846ea36cdada94e1', 'i:8;', 1797935854),
('apollo_amc_cache_0fde01bb2625dfcf846ea36cdada94e1:timer', 'i:1797935854;', 1797935854),
('apollo_amc_cache_219b4641225cbd9edd67043bf669d9ac', 'i:1;', 1797934765),
('apollo_amc_cache_219b4641225cbd9edd67043bf669d9ac:timer', 'i:1797934765;', 1797934765),
('apollo_amc_cache_46d11e944d460e63e2b97b3c816aff0a', 'i:1;', 1797956861),
('apollo_amc_cache_46d11e944d460e63e2b97b3c816aff0a:timer', 'i:1797956861;', 1797956861),
('apollo_amc_cache_5696cb0a09ed2d5fdc602f10842aec0e', 'i:1;', 1797935907),
('apollo_amc_cache_5696cb0a09ed2d5fdc602f10842aec0e:timer', 'i:1797935907;', 1797935907),
('apollo_amc_cache_57ff5ac79e9800f39fa8836bb5503ea7', 'i:2;', 1797934754),
('apollo_amc_cache_57ff5ac79e9800f39fa8836bb5503ea7:timer', 'i:1797934754;', 1797934754),
('apollo_amc_cache_61e746eb1d539b00e924fcd90a0b9541', 'i:2;', 1797956533),
('apollo_amc_cache_61e746eb1d539b00e924fcd90a0b9541:timer', 'i:1797956533;', 1797956533),
('apollo_amc_cache_7abd2b2e48851962eb566b9a57a45251', 'i:1;', 1797933877),
('apollo_amc_cache_7abd2b2e48851962eb566b9a57a45251:timer', 'i:1797933877;', 1797933877),
('apollo_amc_cache_7c42b527de8c7ad23f7787c5567ead31', 'i:1;', 1797935907),
('apollo_amc_cache_7c42b527de8c7ad23f7787c5567ead31:timer', 'i:1797935907;', 1797935907),
('apollo_amc_cache_amc-status:1:2026-12-09', 'i:1;', 1796890738),
('apollo_amc_cache_amc-status:1:2026-12-22', 'i:1;', 1798020337),
('apollo_amc_cache_apollo:health', 's:2:\"ok\";', 1797956483),
('apollo_amc_cache_apollo:scheduler-heartbeat', 's:25:\"2026-12-22T11:46:01+00:00\";', 1797943561),
('apollo_amc_cache_auth:session:01M9ASKZNPR9YK8AKD6DJHRMEH', 'b:1;', 1797956081),
('apollo_amc_cache_auth:session:01M9D1SR5MYYAK0SXFK737AF5N', 'b:1;', 1796810449),
('apollo_amc_cache_auth:session:01MAEN7PGQW5SKRGEAEX71XRTG', 'b:1;', 1797956861),
('apollo_amc_cache_ee0a292ed2944e022d69a4c1bcffe0ec', 'i:2;', 1797936586),
('apollo_amc_cache_ee0a292ed2944e022d69a4c1bcffe0ec:timer', 'i:1797936586;', 1797936586),
('apollo_amc_cache_f449e2adbf34d69a4dd017edd4dede12', 'i:1;', 1797956081),
('apollo_amc_cache_f449e2adbf34d69a4dd017edd4dede12:timer', 'i:1797956081;', 1797956081),
('apollo_amc_cache_rbac:membership:1', 'a:111:{i:0;s:21:\"amc_contracts.approve\";i:1;s:20:\"amc_contracts.create\";i:2;s:20:\"amc_contracts.delete\";i:3;s:18:\"amc_contracts.edit\";i:4;s:20:\"amc_contracts.export\";i:5;s:20:\"amc_contracts.manage\";i:6;s:19:\"amc_contracts.print\";i:7;s:18:\"amc_contracts.view\";i:8;s:29:\"amc_contracts.view_financials\";i:9;s:15:\"audit_logs.view\";i:10;s:15:\"branches.create\";i:11;s:15:\"branches.delete\";i:12;s:13:\"branches.edit\";i:13;s:15:\"branches.manage\";i:14;s:13:\"branches.view\";i:15;s:17:\"checklists.create\";i:16;s:17:\"checklists.delete\";i:17;s:15:\"checklists.edit\";i:18;s:17:\"checklists.manage\";i:19;s:15:\"checklists.view\";i:20;s:12:\"company.edit\";i:21;s:14:\"company.manage\";i:22;s:12:\"company.view\";i:23;s:17:\"complaints.assign\";i:24;s:17:\"complaints.create\";i:25;s:17:\"complaints.delete\";i:26;s:15:\"complaints.edit\";i:27;s:17:\"complaints.export\";i:28;s:17:\"complaints.manage\";i:29;s:16:\"complaints.print\";i:30;s:15:\"complaints.view\";i:31;s:25:\"customer_locations.create\";i:32;s:25:\"customer_locations.delete\";i:33;s:23:\"customer_locations.edit\";i:34;s:23:\"customer_locations.view\";i:35;s:24:\"customer_payments.create\";i:36;s:24:\"customer_payments.delete\";i:37;s:22:\"customer_payments.edit\";i:38;s:24:\"customer_payments.export\";i:39;s:23:\"customer_payments.print\";i:40;s:22:\"customer_payments.view\";i:41;s:16:\"customers.create\";i:42;s:16:\"customers.delete\";i:43;s:14:\"customers.edit\";i:44;s:16:\"customers.export\";i:45;s:16:\"customers.manage\";i:46;s:15:\"customers.print\";i:47;s:14:\"customers.view\";i:48;s:14:\"dashboard.view\";i:49;s:16:\"employees.create\";i:50;s:16:\"employees.delete\";i:51;s:14:\"employees.edit\";i:52;s:16:\"employees.manage\";i:53;s:14:\"employees.view\";i:54;s:16:\"equipment.create\";i:55;s:16:\"equipment.delete\";i:56;s:14:\"equipment.edit\";i:57;s:16:\"equipment.export\";i:58;s:16:\"equipment.manage\";i:59;s:15:\"equipment.print\";i:60;s:14:\"equipment.view\";i:61;s:14:\"imports.create\";i:62;s:14:\"imports.manage\";i:63;s:12:\"imports.view\";i:64;s:20:\"notifications.manage\";i:65;s:18:\"notifications.view\";i:66;s:18:\"quotations.approve\";i:67;s:17:\"quotations.create\";i:68;s:17:\"quotations.delete\";i:69;s:15:\"quotations.edit\";i:70;s:17:\"quotations.export\";i:71;s:16:\"quotations.print\";i:72;s:15:\"quotations.view\";i:73;s:15:\"renewals.assign\";i:74;s:15:\"renewals.create\";i:75;s:13:\"renewals.edit\";i:76;s:15:\"renewals.export\";i:77;s:15:\"renewals.manage\";i:78;s:13:\"renewals.view\";i:79;s:14:\"reports.export\";i:80;s:17:\"reports.financial\";i:81;s:13:\"reports.print\";i:82;s:12:\"reports.view\";i:83;s:12:\"roles.create\";i:84;s:12:\"roles.delete\";i:85;s:10:\"roles.edit\";i:86;s:12:\"roles.manage\";i:87;s:10:\"roles.view\";i:88;s:23:\"service_reports.approve\";i:89;s:22:\"service_reports.create\";i:90;s:22:\"service_reports.export\";i:91;s:21:\"service_reports.print\";i:92;s:20:\"service_reports.view\";i:93;s:21:\"service_visits.assign\";i:94;s:21:\"service_visits.create\";i:95;s:21:\"service_visits.delete\";i:96;s:19:\"service_visits.edit\";i:97;s:21:\"service_visits.export\";i:98;s:21:\"service_visits.manage\";i:99;s:20:\"service_visits.print\";i:100;s:19:\"service_visits.view\";i:101;s:19:\"subscription.manage\";i:102;s:17:\"subscription.view\";i:103;s:18:\"technicians.assign\";i:104;s:18:\"technicians.manage\";i:105;s:16:\"technicians.view\";i:106;s:17:\"warranties.create\";i:107;s:17:\"warranties.delete\";i:108;s:15:\"warranties.edit\";i:109;s:17:\"warranties.export\";i:110;s:15:\"warranties.view\";}', 1797935848),
('apollo_amc_cache_rbac:membership:2', 'a:50:{i:0;s:18:\"amc_contracts.edit\";i:1;s:20:\"amc_contracts.export\";i:2;s:19:\"amc_contracts.print\";i:3;s:18:\"amc_contracts.view\";i:4;s:13:\"branches.view\";i:5;s:17:\"checklists.create\";i:6;s:15:\"checklists.edit\";i:7;s:15:\"checklists.view\";i:8;s:12:\"company.view\";i:9;s:17:\"complaints.assign\";i:10;s:17:\"complaints.create\";i:11;s:15:\"complaints.edit\";i:12;s:17:\"complaints.export\";i:13;s:16:\"complaints.print\";i:14;s:15:\"complaints.view\";i:15;s:25:\"customer_locations.create\";i:16;s:23:\"customer_locations.edit\";i:17;s:23:\"customer_locations.view\";i:18;s:16:\"customers.create\";i:19;s:14:\"customers.edit\";i:20;s:16:\"customers.export\";i:21;s:14:\"customers.view\";i:22;s:14:\"dashboard.view\";i:23;s:14:\"employees.view\";i:24;s:16:\"equipment.create\";i:25;s:14:\"equipment.edit\";i:26;s:16:\"equipment.export\";i:27;s:15:\"equipment.print\";i:28;s:14:\"equipment.view\";i:29;s:18:\"notifications.view\";i:30;s:17:\"quotations.create\";i:31;s:15:\"quotations.view\";i:32;s:13:\"renewals.view\";i:33;s:14:\"reports.export\";i:34;s:12:\"reports.view\";i:35;s:23:\"service_reports.approve\";i:36;s:22:\"service_reports.export\";i:37;s:21:\"service_reports.print\";i:38;s:20:\"service_reports.view\";i:39;s:21:\"service_visits.assign\";i:40;s:21:\"service_visits.create\";i:41;s:19:\"service_visits.edit\";i:42;s:21:\"service_visits.export\";i:43;s:20:\"service_visits.print\";i:44;s:19:\"service_visits.view\";i:45;s:18:\"technicians.assign\";i:46;s:16:\"technicians.view\";i:47;s:17:\"warranties.create\";i:48;s:15:\"warranties.edit\";i:49;s:15:\"warranties.view\";}', 1797934118),
('apollo_amc_cache_rbac:membership:4', 'a:14:{i:0;s:18:\"amc_contracts.view\";i:1;s:15:\"checklists.view\";i:2;s:15:\"complaints.edit\";i:3;s:15:\"complaints.view\";i:4;s:23:\"customer_locations.view\";i:5;s:14:\"customers.view\";i:6;s:14:\"equipment.view\";i:7;s:18:\"notifications.view\";i:8;s:22:\"service_reports.create\";i:9;s:21:\"service_reports.print\";i:10;s:20:\"service_reports.view\";i:11;s:19:\"service_visits.edit\";i:12;s:19:\"service_visits.view\";i:13;s:15:\"warranties.view\";}', 1797956773),
('apollo_amc_cache_renewal-sync:1:2026-12-22', 'i:1;', 1798020320),
('apollo_amc_cache_visits-overdue:1:2026-12-08', 'b:1;', 1796813067),
('apollo_amc_cache_visits-overdue:1:2026-12-09', 'b:1;', 1796890680),
('apollo_amc_cache_visits-overdue:1:2026-12-22', 'b:1;', 1798020076);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `checklist_questions`
--

DROP TABLE IF EXISTS `checklist_questions`;
CREATE TABLE IF NOT EXISTS `checklist_questions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `version_id` bigint UNSIGNED NOT NULL,
  `question` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('yes_no','pass_fail','good_average_poor','multiple_choice','numeric','text','image','signature','not_applicable') COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` json DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `allow_na` tinyint(1) NOT NULL DEFAULT '0',
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `min_value` decimal(14,4) DEFAULT NULL,
  `max_value` decimal(14,4) DEFAULT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `checklist_questions_company_id_foreign` (`company_id`),
  KEY `checklist_questions_version_id_foreign` (`version_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `checklist_questions`
--

INSERT INTO `checklist_questions` (`id`, `company_id`, `version_id`, `question`, `type`, `options`, `is_required`, `allow_na`, `unit`, `min_value`, `max_value`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'test question 1', 'yes_no', NULL, 1, 0, NULL, NULL, NULL, 1, '2026-12-22 04:58:34', '2026-12-22 04:58:34'),
(2, 1, 2, 'test question 2', 'pass_fail', NULL, 1, 0, NULL, NULL, NULL, 1, '2026-12-22 04:58:57', '2026-12-22 04:58:57'),
(3, 1, 3, 'test question for DG set 1', 'good_average_poor', NULL, 1, 0, NULL, NULL, NULL, 1, '2026-12-22 04:59:30', '2026-12-22 04:59:30'),
(4, 1, 4, 'test question for DG 2', 'text', NULL, 1, 0, NULL, NULL, NULL, 1, '2026-12-22 05:00:20', '2026-12-22 05:00:20');

-- --------------------------------------------------------

--
-- Table structure for table `checklist_templates`
--

DROP TABLE IF EXISTS `checklist_templates`;
CREATE TABLE IF NOT EXISTS `checklist_templates` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `equipment_category_id` bigint UNSIGNED DEFAULT NULL,
  `service_type_id` bigint UNSIGNED DEFAULT NULL,
  `current_version_id` bigint UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `checklist_templates_company_id_foreign` (`company_id`),
  KEY `checklist_templates_equipment_category_id_foreign` (`equipment_category_id`),
  KEY `checklist_templates_service_type_id_foreign` (`service_type_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `checklist_templates`
--

INSERT INTO `checklist_templates` (`id`, `company_id`, `name`, `equipment_category_id`, `service_type_id`, `current_version_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'test checklist', 5, NULL, 1, 1, '2026-12-22 04:58:34', '2026-12-22 04:58:34'),
(2, 1, 'test checklist 2', 5, NULL, 2, 1, '2026-12-22 04:58:57', '2026-12-22 04:58:57'),
(3, 1, 'test checklist 2', 6, NULL, 3, 1, '2026-12-22 04:59:30', '2026-12-22 04:59:30'),
(4, 1, 'test checklist 3', 6, NULL, 4, 1, '2026-12-22 05:00:20', '2026-12-22 05:00:20');

-- --------------------------------------------------------

--
-- Table structure for table `checklist_template_versions`
--

DROP TABLE IF EXISTS `checklist_template_versions`;
CREATE TABLE IF NOT EXISTS `checklist_template_versions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `checklist_template_id` bigint UNSIGNED NOT NULL,
  `version` int UNSIGNED NOT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `published_by` bigint UNSIGNED DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `checklist_template_versions_checklist_template_id_version_unique` (`checklist_template_id`,`version`),
  KEY `checklist_template_versions_company_id_foreign` (`company_id`),
  KEY `checklist_template_versions_published_by_foreign` (`published_by`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `checklist_template_versions`
--

INSERT INTO `checklist_template_versions` (`id`, `company_id`, `checklist_template_id`, `version`, `published_at`, `published_by`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, '2026-12-22 04:58:34', 1, 'First version', '2026-12-22 04:58:34', '2026-12-22 04:58:34'),
(2, 1, 2, 1, '2026-12-22 04:58:57', 1, 'First version', '2026-12-22 04:58:57', '2026-12-22 04:58:57'),
(3, 1, 3, 1, '2026-12-22 04:59:30', 1, 'First version', '2026-12-22 04:59:30', '2026-12-22 04:59:30'),
(4, 1, 4, 1, '2026-12-22 05:00:20', 1, 'First version', '2026-12-22 05:00:20', '2026-12-22 05:00:20');

-- --------------------------------------------------------

--
-- Table structure for table `companies`
--

DROP TABLE IF EXISTS `companies`;
CREATE TABLE IF NOT EXISTS `companies` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `industry_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gstin` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` json DEFAULT NULL,
  `state_code` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `timezone` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Asia/Kolkata',
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `fy_start_month` tinyint UNSIGNED NOT NULL DEFAULT '4',
  `date_format` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'd/m/Y',
  `employee_count_range` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `technician_count_range` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approx_amc_count` int UNSIGNED DEFAULT NULL,
  `service_categories` json DEFAULT NULL,
  `notification_channels` json DEFAULT NULL,
  `onboarding` json DEFAULT NULL,
  `terms_accepted_at` timestamp NULL DEFAULT NULL,
  `status` enum('pending_verification','active','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_verification',
  `suspended_at` timestamp NULL DEFAULT NULL,
  `suspension_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `companies_public_id_unique` (`public_id`),
  UNIQUE KEY `companies_slug_unique` (`slug`),
  KEY `companies_industry_code_index` (`industry_code`),
  KEY `companies_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `companies`
--

INSERT INTO `companies` (`id`, `public_id`, `name`, `slug`, `industry_code`, `gstin`, `email`, `phone`, `website`, `logo_path`, `address`, `state_code`, `timezone`, `currency`, `fy_start_month`, `date_format`, `employee_count_range`, `technician_count_range`, `approx_amc_count`, `service_categories`, `notification_channels`, `onboarding`, `terms_accepted_at`, `status`, `suspended_at`, `suspension_reason`, `is_sample`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, '01JEDEM0000000000000000001', 'Demo Cooling Services', 'demo-cooling-services', 'hvac', '24BQGPS4162L1ZH', 'owner@demo.apolloamc.test', '9800000001', NULL, NULL, '{\"city\": \"Ahmedabad\", \"line1\": \"SG Highway\", \"line2\": \"Science City\", \"state\": \"Gujarat\", \"pincode\": \"380054\"}', '24', 'Asia/Kolkata', 'INR', 4, 'd/m/Y', NULL, NULL, NULL, NULL, '[\"email\"]', NULL, NULL, 'active', NULL, NULL, 1, '2026-12-07 08:45:11', '2026-12-22 04:49:52', NULL),
(2, '01M9825YY36EM2NFMC4Y8GYP68', 'Your Company Pvt Ltd', 'your-company-pvt-ltd-spxmqa', 'hvac', NULL, NULL, NULL, NULL, NULL, NULL, '24', 'Asia/Kolkata', 'INR', 4, 'd/m/Y', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'active', NULL, NULL, 0, '2026-12-07 05:23:19', '2026-12-07 05:23:19', NULL),
(3, '01M9ACT1EBSHSW0FMJQZ1GB944', 'Apollo Infotech', 'apollo-infotech-ikcpou', 'it_hardware', NULL, 'dev5.apolloinfotech@gmail.com', '9824773136', 'https://www.apolloinfotech.com/', NULL, '{\"city\": \"Ahmedabad\", \"line1\": \"1, anurag flat,\", \"line2\": \"Bhairavnath Cross Road, Maninagar\", \"state\": \"Gujarat\", \"country\": \"IN\", \"pincode\": \"380060\"}', '24', 'Asia/Kolkata', 'INR', 4, 'd/m/Y', '1-5', '1-5', 5, '[\"Desktop\", \"Laptop\", \"Printer\", \"UPS\"]', '[\"email\"]', '{\"skipped\": [], \"completed\": []}', '2026-12-08 03:07:33', 'active', NULL, NULL, 0, '2026-12-08 03:07:32', '2026-12-08 03:08:07', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `company_memberships`
--

DROP TABLE IF EXISTS `company_memberships`;
CREATE TABLE IF NOT EXISTS `company_memberships` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `is_owner` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('invited','active','disabled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `branch_ids` json DEFAULT NULL,
  `employee_code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `designation` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `joined_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_memberships_company_id_user_id_unique` (`company_id`,`user_id`),
  KEY `company_memberships_company_id_status_index` (`company_id`,`status`),
  KEY `company_memberships_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `company_memberships`
--

INSERT INTO `company_memberships` (`id`, `company_id`, `user_id`, `is_owner`, `status`, `branch_ids`, `employee_code`, `designation`, `joined_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 'active', NULL, NULL, NULL, '2026-01-01 00:00:00', '2026-12-07 08:45:11', '2026-12-07 08:45:11'),
(2, 1, 2, 0, 'active', NULL, NULL, NULL, '2026-01-01 00:00:00', '2026-12-07 08:45:11', '2026-12-07 08:45:11'),
(3, 1, 3, 0, 'active', NULL, NULL, NULL, '2026-01-01 00:00:00', '2026-12-07 08:45:11', '2026-12-07 08:45:11'),
(4, 1, 4, 0, 'active', NULL, NULL, NULL, '2026-01-01 00:00:00', '2026-12-07 08:45:11', '2026-12-07 08:45:11'),
(5, 2, 5, 1, 'active', NULL, NULL, NULL, '2026-12-07 05:23:19', '2026-12-07 05:23:19', '2026-12-07 05:23:19'),
(6, 3, 6, 1, 'active', NULL, NULL, NULL, '2026-12-08 03:07:32', '2026-12-08 03:07:32', '2026-12-08 03:07:32');

-- --------------------------------------------------------

--
-- Table structure for table `company_settings`
--

DROP TABLE IF EXISTS `company_settings`;
CREATE TABLE IF NOT EXISTS `company_settings` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_settings_company_id_key_unique` (`company_id`,`key`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `company_settings`
--

INSERT INTO `company_settings` (`id`, `company_id`, `key`, `value`, `created_at`, `updated_at`) VALUES
(1, 1, 'invoice_prefix', NULL, '2026-12-22 04:49:53', '2026-12-22 04:49:53'),
(2, 1, 'invoice_terms', NULL, '2026-12-22 04:49:53', '2026-12-22 04:49:53'),
(3, 1, 'bank_details', NULL, '2026-12-22 04:49:53', '2026-12-22 04:49:53'),
(4, 1, 'pdf_footer', NULL, '2026-12-22 04:49:53', '2026-12-22 04:49:53'),
(5, 1, 'default_tax_rate', '18', '2026-12-22 04:49:53', '2026-12-22 04:49:53');

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

DROP TABLE IF EXISTS `complaints`;
CREATE TABLE IF NOT EXISTS `complaints` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_id` bigint UNSIGNED NOT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `complaint_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `location_id` bigint UNSIGNED DEFAULT NULL,
  `equipment_id` bigint UNSIGNED DEFAULT NULL,
  `amc_contract_id` bigint UNSIGNED DEFAULT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `priority` enum('low','medium','high','critical') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `source` enum('phone','whatsapp','email','customer_portal','qr_code','manual','api') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `reported_at` timestamp NULL DEFAULT NULL,
  `amc_coverage` enum('covered','not_covered','partially_covered','unknown') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unknown',
  `warranty_coverage` enum('covered','not_covered','unknown') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unknown',
  `is_chargeable` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('received','coverage_checked','technician_assigned','visit_scheduled','in_progress','service_completed','customer_acknowledged','closed','waiting_for_parts','waiting_for_customer','rescheduled','reopened','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'received',
  `assigned_technician_id` bigint UNSIGNED DEFAULT NULL,
  `expected_resolution_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `reporter_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reporter_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint UNSIGNED DEFAULT NULL,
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
  KEY `complaints_created_by_foreign` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `complaint_assignments`
--

DROP TABLE IF EXISTS `complaint_assignments`;
CREATE TABLE IF NOT EXISTS `complaint_assignments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `complaint_id` bigint UNSIGNED NOT NULL,
  `technician_id` bigint UNSIGNED NOT NULL,
  `assigned_by` bigint UNSIGNED DEFAULT NULL,
  `assigned_at` timestamp NULL DEFAULT NULL,
  `unassigned_at` timestamp NULL DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `complaint_assignments_company_id_foreign` (`company_id`),
  KEY `complaint_assignments_complaint_id_foreign` (`complaint_id`),
  KEY `complaint_assignments_technician_id_foreign` (`technician_id`),
  KEY `complaint_assignments_assigned_by_foreign` (`assigned_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `complaint_attachments`
--

DROP TABLE IF EXISTS `complaint_attachments`;
CREATE TABLE IF NOT EXISTS `complaint_attachments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `complaint_id` bigint UNSIGNED NOT NULL,
  `disk` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'private',
  `path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint UNSIGNED NOT NULL,
  `uploaded_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `complaint_attachments_company_id_foreign` (`company_id`),
  KEY `complaint_attachments_complaint_id_foreign` (`complaint_id`),
  KEY `complaint_attachments_uploaded_by_foreign` (`uploaded_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `complaint_status_logs`
--

DROP TABLE IF EXISTS `complaint_status_logs`;
CREATE TABLE IF NOT EXISTS `complaint_status_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `complaint_id` bigint UNSIGNED NOT NULL,
  `from_status` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` bigint UNSIGNED DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `complaint_status_logs_company_id_foreign` (`company_id`),
  KEY `complaint_status_logs_complaint_id_foreign` (`complaint_id`),
  KEY `complaint_status_logs_changed_by_foreign` (`changed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

DROP TABLE IF EXISTS `coupons`;
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `discount_type` enum('percent','fixed') COLLATE utf8mb4_unicode_ci NOT NULL,
  `discount_value` decimal(12,2) NOT NULL,
  `max_redemptions` int UNSIGNED DEFAULT NULL,
  `redeemed_count` int UNSIGNED NOT NULL DEFAULT '0',
  `valid_from` timestamp NULL DEFAULT NULL,
  `valid_until` timestamp NULL DEFAULT NULL,
  `applies_to_plan_ids` json DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupons_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
CREATE TABLE IF NOT EXISTS `customers` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `customer_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('individual','business') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'business',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_person` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alternate_mobile` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gstin` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `billing_address` json DEFAULT NULL,
  `country` char(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'IN',
  `state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state_code` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pincode` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assigned_user_id` bigint UNSIGNED DEFAULT NULL,
  `status` enum('active','inactive','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint UNSIGNED DEFAULT NULL,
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
  KEY `customers_created_by_foreign` (`created_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `company_id`, `branch_id`, `customer_code`, `type`, `name`, `company_name`, `contact_person`, `mobile`, `alternate_mobile`, `email`, `gstin`, `billing_address`, `country`, `state`, `state_code`, `city`, `pincode`, `assigned_user_id`, `status`, `notes`, `is_sample`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, NULL, 'CUST-00001', 'business', 'apollo infotech', 'Apollo infotech', 'krunal shah', '9824773136', NULL, 'dev5.apolloinfotech@gmail.com', NULL, '{\"line1\": \"Sola\", \"line2\": \"Science City\"}', 'IN', 'Gujarat', '24', 'Ahmedabad', '380008', NULL, 'active', NULL, 0, 1, '2026-12-08 06:58:51', '2026-12-08 06:58:51', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `customer_contacts`
--

DROP TABLE IF EXISTS `customer_contacts`;
CREATE TABLE IF NOT EXISTS `customer_contacts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `designation` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `whatsapp_opt_in` tinyint(1) NOT NULL DEFAULT '0',
  `email_opt_in` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_contacts_company_id_customer_id_index` (`company_id`,`customer_id`),
  KEY `customer_contacts_customer_id_foreign` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_invoices`
--

DROP TABLE IF EXISTS `customer_invoices`;
CREATE TABLE IF NOT EXISTS `customer_invoices` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_id` bigint UNSIGNED NOT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `invoice_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `amc_contract_id` bigint UNSIGNED DEFAULT NULL,
  `quotation_id` bigint UNSIGNED DEFAULT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `place_of_supply` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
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
  `status` enum('draft','issued','partially_paid','paid','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `pdf_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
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
  KEY `customer_invoices_created_by_foreign` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_invoice_items`
--

DROP TABLE IF EXISTS `customer_invoice_items`;
CREATE TABLE IF NOT EXISTS `customer_invoice_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `customer_invoice_id` bigint UNSIGNED NOT NULL,
  `equipment_id` bigint UNSIGNED DEFAULT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hsn_sac` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT '1.00',
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rate` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_rate` decimal(5,2) NOT NULL DEFAULT '18.00',
  `taxable_amount` decimal(12,2) NOT NULL,
  `tax_amount` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_invoice_items_company_id_foreign` (`company_id`),
  KEY `customer_invoice_items_customer_invoice_id_foreign` (`customer_invoice_id`),
  KEY `customer_invoice_items_equipment_id_foreign` (`equipment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_locations`
--

DROP TABLE IF EXISTS `customer_locations`;
CREATE TABLE IF NOT EXISTS `customer_locations` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address_line1` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address_line2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `state_code` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` char(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'IN',
  `pincode` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `contact_person` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_locations_company_id_customer_id_index` (`company_id`,`customer_id`),
  KEY `customer_locations_customer_id_foreign` (`customer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_locations`
--

INSERT INTO `customer_locations` (`id`, `company_id`, `customer_id`, `name`, `address_line1`, `address_line2`, `city`, `state`, `state_code`, `country`, `pincode`, `latitude`, `longitude`, `contact_person`, `contact_phone`, `is_primary`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 1, 'Main office', 'Sola', 'Science City', 'Ahmedabad', 'Gujarat', '24', 'IN', '380008', NULL, NULL, 'krunal shah', '9824773136', 1, '2026-12-08 06:58:51', '2026-12-08 06:58:51', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `customer_payments`
--

DROP TABLE IF EXISTS `customer_payments`;
CREATE TABLE IF NOT EXISTS `customer_payments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_id` bigint UNSIGNED NOT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `receipt_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `amc_contract_id` bigint UNSIGNED DEFAULT NULL,
  `customer_invoice_id` bigint UNSIGNED DEFAULT NULL,
  `quotation_id` bigint UNSIGNED DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_date` date NOT NULL,
  `mode` enum('cash','upi','bank_transfer','cheque','card','other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cheque_no` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cheque_date` date DEFAULT NULL,
  `bank_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` enum('received','bounced','refunded','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'received',
  `receipt_pdf_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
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
  KEY `customer_payments_created_by_foreign` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_signatures`
--

DROP TABLE IF EXISTS `customer_signatures`;
CREATE TABLE IF NOT EXISTS `customer_signatures` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `service_report_id` bigint UNSIGNED NOT NULL,
  `signer_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `signer_designation` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `disk` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'private',
  `path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `signed_at` timestamp NULL DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customer_signatures_service_report_id_unique` (`service_report_id`),
  KEY `customer_signatures_company_id_foreign` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `device_tokens`
--

DROP TABLE IF EXISTS `device_tokens`;
CREATE TABLE IF NOT EXISTS `device_tokens` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `platform` enum('android','ios','web') COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `device_tokens_token_unique` (`token`),
  KEY `device_tokens_user_id_foreign` (`user_id`),
  KEY `device_tokens_company_id_foreign` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_verification_tokens`
--

DROP TABLE IF EXISTS `email_verification_tokens`;
CREATE TABLE IF NOT EXISTS `email_verification_tokens` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_verification_tokens_token_hash_unique` (`token_hash`),
  KEY `email_verification_tokens_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `email_verification_tokens`
--

INSERT INTO `email_verification_tokens` (`id`, `user_id`, `token_hash`, `expires_at`, `used_at`, `created_at`, `updated_at`) VALUES
(1, 6, 'f5ee4cdf174de8143f9f20881bd0f7e33bfaffed380ba222c9f32f82d8c5a1e7', '2026-12-10 03:07:33', '2026-12-08 03:08:07', '2026-12-08 03:07:33', '2026-12-08 03:07:33');

-- --------------------------------------------------------

--
-- Table structure for table `equipment`
--

DROP TABLE IF EXISTS `equipment`;
CREATE TABLE IF NOT EXISTS `equipment` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `location_id` bigint UNSIGNED DEFAULT NULL,
  `category_id` bigint UNSIGNED DEFAULT NULL,
  `asset_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `serial_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` int UNSIGNED NOT NULL DEFAULT '1',
  `installation_date` date DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `warranty_start` date DEFAULT NULL,
  `warranty_expiry` date DEFAULT NULL,
  `status` enum('active','under_repair','inactive','scrapped') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint UNSIGNED DEFAULT NULL,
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
  KEY `equipment_created_by_foreign` (`created_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`id`, `company_id`, `branch_id`, `customer_id`, `location_id`, `category_id`, `asset_code`, `name`, `brand`, `model_no`, `serial_no`, `quantity`, `installation_date`, `purchase_date`, `warranty_start`, `warranty_expiry`, `status`, `notes`, `is_sample`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, NULL, 1, 1, 5, 'EQ-00001', 'Split Ac Server Room', 'ABCD', '9876543210', '123', 1, '2026-12-22', '2026-12-21', '2026-12-21', '2027-12-22', 'active', 'test notes', 0, 1, '2026-12-22 05:04:18', '2026-12-22 05:04:18', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `equipment_categories`
--

DROP TABLE IF EXISTS `equipment_categories`;
CREATE TABLE IF NOT EXISTS `equipment_categories` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `parent_id` bigint UNSIGNED DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `default_checklist_template_id` bigint UNSIGNED DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `equipment_categories_company_id_name_unique` (`company_id`,`name`),
  KEY `equipment_categories_parent_id_foreign` (`parent_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `equipment_categories`
--

INSERT INTO `equipment_categories` (`id`, `company_id`, `parent_id`, `name`, `code`, `description`, `default_checklist_template_id`, `status`, `created_at`, `updated_at`) VALUES
(1, 3, NULL, 'Desktop', 'DESKTOP', NULL, NULL, 'active', '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(2, 3, NULL, 'Laptop', 'LAPTOP', NULL, NULL, 'active', '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(3, 3, NULL, 'Printer', 'PRINTER', NULL, NULL, 'active', '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(4, 3, NULL, 'UPS', 'UPS', NULL, NULL, 'active', '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(5, 1, NULL, 'Split AC', '123', 'test description for Split AC', 2, 'active', '2026-12-22 04:51:09', '2026-12-22 04:58:57'),
(6, 1, NULL, 'DG Set', '456', 'test DG Set description', 4, 'active', '2026-12-22 04:57:27', '2026-12-22 05:00:20');

-- --------------------------------------------------------

--
-- Table structure for table `equipment_custom_fields`
--

DROP TABLE IF EXISTS `equipment_custom_fields`;
CREATE TABLE IF NOT EXISTS `equipment_custom_fields` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `category_id` bigint UNSIGNED NOT NULL,
  `label` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `field_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `field_type` enum('text','number','date','select','boolean','textarea') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `options` json DEFAULT NULL,
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `equipment_custom_fields_category_id_field_key_unique` (`category_id`,`field_key`),
  KEY `equipment_custom_fields_company_id_foreign` (`company_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `equipment_custom_fields`
--

INSERT INTO `equipment_custom_fields` (`id`, `company_id`, `category_id`, `label`, `field_key`, `field_type`, `options`, `unit`, `is_required`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 3, 4, 'Capacity', 'capacity_kva', 'number', NULL, 'kVA', 0, 0, '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(2, 3, 4, 'Battery count', 'battery_count', 'number', NULL, NULL, 0, 1, '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(3, 1, 5, 'test label', 'test_label', 'text', NULL, NULL, 0, 0, '2026-12-22 04:51:09', '2026-12-22 04:51:09');

-- --------------------------------------------------------

--
-- Table structure for table `equipment_custom_field_values`
--

DROP TABLE IF EXISTS `equipment_custom_field_values`;
CREATE TABLE IF NOT EXISTS `equipment_custom_field_values` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `equipment_id` bigint UNSIGNED NOT NULL,
  `custom_field_id` bigint UNSIGNED NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `equipment_custom_field_values_uni_40427b17` (`equipment_id`,`custom_field_id`),
  KEY `equipment_custom_field_values_company_id_foreign` (`company_id`),
  KEY `equipment_custom_field_values_custom_field_id_foreign` (`custom_field_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `equipment_custom_field_values`
--

INSERT INTO `equipment_custom_field_values` (`id`, `company_id`, `equipment_id`, `custom_field_id`, `value`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 3, 'test label', '2026-12-22 05:04:18', '2026-12-22 05:04:18');

-- --------------------------------------------------------

--
-- Table structure for table `equipment_documents`
--

DROP TABLE IF EXISTS `equipment_documents`;
CREATE TABLE IF NOT EXISTS `equipment_documents` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `equipment_id` bigint UNSIGNED NOT NULL,
  `type` enum('photo','installation','invoice','warranty','manual','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `disk` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'private',
  `path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint UNSIGNED NOT NULL,
  `uploaded_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `equipment_documents_company_id_foreign` (`company_id`),
  KEY `equipment_documents_equipment_id_foreign` (`equipment_id`),
  KEY `equipment_documents_uploaded_by_foreign` (`uploaded_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `equipment_qr_codes`
--

DROP TABLE IF EXISTS `equipment_qr_codes`;
CREATE TABLE IF NOT EXISTS `equipment_qr_codes` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `equipment_id` bigint UNSIGNED NOT NULL,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `scan_count` int UNSIGNED NOT NULL DEFAULT '0',
  `last_scanned_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `equipment_qr_codes_equipment_id_unique` (`equipment_id`),
  UNIQUE KEY `equipment_qr_codes_public_id_unique` (`public_id`),
  KEY `equipment_qr_codes_company_id_foreign` (`company_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `equipment_qr_codes`
--

INSERT INTO `equipment_qr_codes` (`id`, `company_id`, `equipment_id`, `public_id`, `is_active`, `scan_count`, `last_scanned_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '01MAEN1X8R5K8ZWXZ2PDV48BZZ', 1, 0, NULL, '2026-12-22 05:04:18', '2026-12-22 05:04:18');

-- --------------------------------------------------------

--
-- Table structure for table `export_jobs`
--

DROP TABLE IF EXISTS `export_jobs`;
CREATE TABLE IF NOT EXISTS `export_jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `requested_by_type` enum('user','admin') COLLATE utf8mb4_unicode_ci NOT NULL,
  `requested_by_id` bigint UNSIGNED NOT NULL,
  `report_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `filters` json DEFAULT NULL,
  `format` enum('xlsx','pdf','csv') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'xlsx',
  `status` enum('queued','processing','completed','failed','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `disk` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'private',
  `path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `row_count` int UNSIGNED DEFAULT NULL,
  `error` text COLLATE utf8mb4_unicode_ci,
  `expires_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `export_jobs_public_id_unique` (`public_id`),
  KEY `export_jobs_company_id_created_at_index` (`company_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `import_jobs`
--

DROP TABLE IF EXISTS `import_jobs`;
CREATE TABLE IF NOT EXISTS `import_jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `type` enum('customers','customer_locations','equipment','amc_contracts') COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `disk` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'private',
  `path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('uploaded','validating','validated','importing','completed','failed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'uploaded',
  `total_rows` int UNSIGNED NOT NULL DEFAULT '0',
  `valid_rows` int UNSIGNED NOT NULL DEFAULT '0',
  `invalid_rows` int UNSIGNED NOT NULL DEFAULT '0',
  `imported_rows` int UNSIGNED NOT NULL DEFAULT '0',
  `duplicate_strategy` enum('skip','update') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'skip',
  `error_report_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `summary` json DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `finished_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `import_jobs_public_id_unique` (`public_id`),
  KEY `import_jobs_company_id_created_at_index` (`company_id`,`created_at`),
  KEY `import_jobs_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `industry_templates`
--

DROP TABLE IF EXISTS `industry_templates`;
CREATE TABLE IF NOT EXISTS `industry_templates` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `equipment_categories` json DEFAULT NULL,
  `custom_fields` json DEFAULT NULL,
  `amc_types` json DEFAULT NULL,
  `service_types` json DEFAULT NULL,
  `checklists` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `industry_templates_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `industry_templates`
--

INSERT INTO `industry_templates` (`id`, `code`, `name`, `description`, `equipment_categories`, `custom_fields`, `amc_types`, `service_types`, `checklists`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'cctv', 'CCTV & security systems', 'Starter configuration for cctv & security systems businesses.', '[\"CCTV system\", \"Access control\", \"Intrusion alarm\"]', '{\"CCTV system\": [{\"unit\": null, \"label\": \"Number of cameras\", \"field_key\": \"camera_count\", \"field_type\": \"number\"}, {\"unit\": null, \"label\": \"DVR/NVR model\", \"field_key\": \"recorder_model\", \"field_type\": \"text\"}, {\"unit\": \"TB\", \"label\": \"Storage capacity\", \"field_key\": \"storage_capacity\", \"field_type\": \"number\"}]}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[{\"name\": \"CCTV system preventive checklist\", \"questions\": [{\"type\": \"pass_fail\", \"question\": \"Camera image quality checked\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Camera lens cleaned\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Camera alignment checked\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Cable connections checked\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"NVR storage checked\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Recording functionality checked\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Remote viewing tested\", \"is_required\": true}], \"equipment_category\": \"CCTV system\"}]', 1, 1, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(2, 'it_hardware', 'IT hardware & computers', 'Starter configuration for it hardware & computers businesses.', '[\"Desktop\", \"Laptop\", \"Printer\", \"UPS\"]', '{\"UPS\": [{\"unit\": \"kVA\", \"label\": \"Capacity\", \"field_key\": \"capacity_kva\", \"field_type\": \"number\"}, {\"unit\": null, \"label\": \"Battery count\", \"field_key\": \"battery_count\", \"field_type\": \"number\"}]}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[]', 1, 2, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(3, 'networking', 'Networking & servers', 'Starter configuration for networking & servers businesses.', '[\"Server\", \"Switch / router\", \"Firewall\", \"Wi-Fi access point\"]', '{\"Server\": [{\"unit\": null, \"label\": \"Processor\", \"field_key\": \"cpu\", \"field_type\": \"text\"}, {\"unit\": \"GB\", \"label\": \"RAM\", \"field_key\": \"ram_gb\", \"field_type\": \"number\"}]}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[]', 1, 3, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(4, 'hvac', 'Air conditioning & HVAC', 'Starter configuration for air conditioning & hvac businesses.', '[\"Split AC\", \"Ductable / VRF\", \"Chiller\"]', '{\"Split AC\": [{\"unit\": \"TR\", \"label\": \"AC capacity\", \"field_key\": \"capacity_tr\", \"field_type\": \"number\"}, {\"unit\": null, \"label\": \"Refrigerant type\", \"field_key\": \"refrigerant\", \"field_type\": \"select\"}]}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[{\"name\": \"Split AC preventive checklist\", \"questions\": [{\"type\": \"pass_fail\", \"question\": \"Filter condition\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Cooling performance\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Electrical connections\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Refrigerant pressure\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Outdoor unit cleaning\", \"is_required\": true}], \"equipment_category\": \"Split AC\"}]', 1, 4, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(5, 'ro_water', 'RO purifiers & water treatment', 'Starter configuration for ro purifiers & water treatment businesses.', '[\"RO purifier\", \"Water softener\"]', '{\"RO purifier\": [{\"unit\": \"LPH\", \"label\": \"Capacity\", \"field_key\": \"capacity_lph\", \"field_type\": \"number\"}]}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[{\"name\": \"RO purifier preventive checklist\", \"questions\": [{\"type\": \"pass_fail\", \"question\": \"TDS checked\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Filters inspected\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Membrane checked\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Leak check\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Tank sanitised\", \"is_required\": true}], \"equipment_category\": \"RO purifier\"}]', 1, 5, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(6, 'solar', 'Solar installation & maintenance', 'Starter configuration for solar installation & maintenance businesses.', '[\"Solar PV system\"]', '{\"Solar PV system\": [{\"unit\": \"kW\", \"label\": \"System capacity\", \"field_key\": \"capacity_kw\", \"field_type\": \"number\"}, {\"unit\": null, \"label\": \"Inverter details\", \"field_key\": \"inverter\", \"field_type\": \"text\"}, {\"unit\": null, \"label\": \"Number of panels\", \"field_key\": \"panel_count\", \"field_type\": \"number\"}]}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[{\"name\": \"Solar PV system preventive checklist\", \"questions\": [{\"type\": \"pass_fail\", \"question\": \"Panels cleaned\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Inverter status checked\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Generation reading recorded\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Earthing checked\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Cable/MC4 connectors checked\", \"is_required\": true}], \"equipment_category\": \"Solar PV system\"}]', 1, 6, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(7, 'lift', 'Lifts & elevators', 'Starter configuration for lifts & elevators businesses.', '[\"Passenger lift\"]', '{\"Passenger lift\": [{\"unit\": \"persons\", \"label\": \"Capacity\", \"field_key\": \"capacity_persons\", \"field_type\": \"number\"}, {\"unit\": null, \"label\": \"Floors served\", \"field_key\": \"floors\", \"field_type\": \"number\"}]}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[{\"name\": \"Passenger lift preventive checklist\", \"questions\": [{\"type\": \"pass_fail\", \"question\": \"Door operation\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Brake check\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Ropes inspected\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Emergency alarm tested\", \"is_required\": true}], \"equipment_category\": \"Passenger lift\"}]', 1, 7, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(8, 'industrial', 'Industrial machinery', 'Starter configuration for industrial machinery businesses.', '[\"Machine\"]', '{\"Machine\": [{\"unit\": null, \"label\": \"Machine capacity\", \"field_key\": \"capacity\", \"field_type\": \"text\"}, {\"unit\": \"h\", \"label\": \"Operating hours\", \"field_key\": \"operating_hours\", \"field_type\": \"number\"}, {\"unit\": null, \"label\": \"Machine identification number\", \"field_key\": \"machine_id\", \"field_type\": \"text\"}]}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[{\"name\": \"Machine preventive checklist\", \"questions\": [{\"type\": \"pass_fail\", \"question\": \"Lubrication\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Vibration check\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Safety guards in place\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Electrical panel inspected\", \"is_required\": true}], \"equipment_category\": \"Machine\"}]', 1, 8, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(9, 'fire_safety', 'Fire safety systems', 'Starter configuration for fire safety systems businesses.', '[\"Fire extinguisher\", \"Fire alarm panel\", \"Sprinkler system\"]', '{\"Fire extinguisher\": [{\"unit\": null, \"label\": \"Type\", \"field_key\": \"agent_type\", \"field_type\": \"select\"}, {\"unit\": null, \"label\": \"Refill due\", \"field_key\": \"refill_due\", \"field_type\": \"date\"}]}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[{\"name\": \"Fire extinguisher preventive checklist\", \"questions\": [{\"type\": \"pass_fail\", \"question\": \"Pressure gauge OK\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Seal intact\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Hose & nozzle OK\", \"is_required\": true}], \"equipment_category\": \"Fire extinguisher\"}]', 1, 9, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(10, 'medical', 'Medical equipment', 'Starter configuration for medical equipment businesses.', '[\"Diagnostic equipment\", \"Patient monitor\", \"Sterilizer\"]', '{}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[]', 1, 10, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(11, 'generators', 'Generators & electrical', 'Starter configuration for generators & electrical businesses.', '[\"DG set\"]', '{\"DG set\": [{\"unit\": \"kVA\", \"label\": \"Rating\", \"field_key\": \"rating_kva\", \"field_type\": \"number\"}, {\"unit\": \"h\", \"label\": \"Run hours\", \"field_key\": \"run_hours\", \"field_type\": \"number\"}]}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[{\"name\": \"DG set preventive checklist\", \"questions\": [{\"type\": \"pass_fail\", \"question\": \"Oil level\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Coolant level\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Battery voltage\", \"is_required\": true}, {\"type\": \"pass_fail\", \"question\": \"Load test\", \"is_required\": true}], \"equipment_category\": \"DG set\"}]', 1, 11, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(12, 'compressors', 'Compressors & pumps', 'Starter configuration for compressors & pumps businesses.', '[\"Air compressor\", \"Pump\"]', '{\"Air compressor\": [{\"unit\": \"CFM\", \"label\": \"Capacity\", \"field_key\": \"capacity_cfm\", \"field_type\": \"number\"}]}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[]', 1, 12, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(13, 'printing', 'Printing machinery', 'Starter configuration for printing machinery businesses.', '[\"Offset press\", \"Digital press\"]', '{}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[]', 1, 13, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(14, 'kitchen', 'Commercial kitchen equipment', 'Starter configuration for commercial kitchen equipment businesses.', '[\"Refrigeration\", \"Cooking range\", \"Dishwasher\"]', '{}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[]', 1, 14, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(15, 'electronics', 'Electronic equipment', 'Starter configuration for electronic equipment businesses.', '[\"Electronic device\"]', '{}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[]', 1, 15, '2026-12-07 08:45:02', '2026-12-07 05:04:37'),
(16, 'other', 'Other equipment & services', 'Starter configuration for other equipment & services businesses.', '[\"General equipment\"]', '{}', '[{\"code\": \"CAMC\", \"name\": \"Comprehensive AMC\", \"category\": \"comprehensive\", \"parts_included\": true}, {\"code\": \"NCAMC\", \"name\": \"Non-Comprehensive AMC\", \"category\": \"non_comprehensive\", \"parts_included\": false}, {\"code\": \"PMC\", \"name\": \"Preventive Maintenance Contract\", \"category\": \"preventive\", \"parts_included\": false}, {\"code\": \"OCSC\", \"name\": \"On-Call Service Contract\", \"category\": \"on_call\", \"parts_included\": false}]', '[{\"code\": \"PM\", \"kind\": \"preventive\", \"name\": \"Preventive maintenance\"}, {\"code\": \"BD\", \"kind\": \"breakdown\", \"name\": \"Breakdown repair\"}, {\"code\": \"INST\", \"kind\": \"installation\", \"name\": \"Installation\"}, {\"code\": \"INSP\", \"kind\": \"inspection\", \"name\": \"Inspection\"}]', '[]', 1, 16, '2026-12-07 08:45:02', '2026-12-07 05:04:37');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_logs`
--

DROP TABLE IF EXISTS `login_logs`;
CREATE TABLE IF NOT EXISTS `login_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `audience` enum('company','admin') COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_id` bigint UNSIGNED DEFAULT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT '0',
  `failure_reason` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(512) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `login_logs_company_id_index` (`company_id`),
  KEY `login_logs_email_created_at_index` (`email`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_logs`
--

INSERT INTO `login_logs` (`id`, `audience`, `email`, `subject_id`, `company_id`, `success`, `failure_reason`, `ip`, `user_agent`, `created_at`) VALUES
(1, 'company', 'owner@demo.apolloamc.test', 1, 1, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:07:19'),
(2, 'company', 'admin@apolloamc.test', NULL, NULL, 0, 'invalid_credentials', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:07:37'),
(3, 'admin', 'admin@apolloamc.test', 1, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:08:02'),
(4, 'company', 'owner@demo.apolloamc.test', 1, 1, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:08:44'),
(5, 'company', 'owner@demo.apolloamc.test', 1, NULL, 0, 'invalid_credentials', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:14:46'),
(6, 'company', 'owner@demo.apolloamc.test', 1, 1, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:15:07'),
(7, 'admin', 'admin@apolloamc.test', 1, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 05:15:32'),
(8, 'company', 'dev5.apolloinfotech@gmail.com', 6, 3, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 03:08:19'),
(9, 'admin', 'admin@apolloamc.test', 1, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 03:36:46'),
(10, 'company', 'owner@demo.apolloamc.test', 1, 1, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 05:05:10'),
(11, 'company', 'owner@demo.apolloamc.test', 1, 1, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 06:17:25'),
(12, 'admin', 'admin@apolloamc.test', 1, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 06:51:25'),
(13, 'company', 'tech@demo.apolloamc.test', 4, 1, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 03:52:51'),
(14, 'company', 'tech@demo.apolloamc.test', 4, 1, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', '2026-12-22 04:31:13'),
(15, 'company', 'tech@demo.apolloamc.test', 4, 1, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 04:31:47'),
(16, 'company', 'manager@demo.apolloamc.test', 2, 1, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 04:33:38'),
(17, 'company', 'owner@demo.apolloamc.test', 1, 1, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 04:48:27'),
(18, 'company', 'tech@demo.apolloamc.test', 4, 1, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', '2026-12-22 05:07:27');

-- --------------------------------------------------------

--
-- Table structure for table `membership_roles`
--

DROP TABLE IF EXISTS `membership_roles`;
CREATE TABLE IF NOT EXISTS `membership_roles` (
  `membership_id` bigint UNSIGNED NOT NULL,
  `role_id` bigint UNSIGNED NOT NULL,
  PRIMARY KEY (`membership_id`,`role_id`),
  KEY `membership_roles_role_id_foreign` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `membership_roles`
--

INSERT INTO `membership_roles` (`membership_id`, `role_id`) VALUES
(1, 1),
(2, 2),
(3, 3),
(4, 4),
(5, 6),
(6, 10);

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2026_01_01_000001_create_platform_and_identity_tables', 1),
(2, '2026_01_01_000002_create_rbac_tables', 1),
(3, '2026_01_01_000003_create_auth_and_audit_tables', 1),
(4, '2026_01_01_000004_create_saas_subscription_tables', 1),
(5, '2026_01_01_000005_create_customer_and_equipment_tables', 1),
(6, '2026_01_01_000006_create_amc_and_service_tables', 1),
(7, '2026_01_01_000007_create_renewal_and_commercial_tables', 1),
(8, '2026_01_01_000008_create_notification_and_system_tables', 1),
(9, '2026_01_01_000009_create_laravel_infrastructure_tables', 1);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `recipient_type` enum('user','admin','customer') COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient_id` bigint UNSIGNED DEFAULT NULL,
  `event_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci,
  `data` json DEFAULT NULL,
  `action_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_recipient_type_recipient_id_read_at_index` (`recipient_type`,`recipient_id`,`read_at`),
  KEY `notifications_company_id_created_at_index` (`company_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `company_id`, `recipient_type`, `recipient_id`, `event_key`, `title`, `body`, `data`, `action_url`, `read_at`, `is_sample`, `created_at`, `updated_at`) VALUES
(1, 1, 'user', 4, 'service.overdue', 'Overdue service visit SV/2026-27/00001', 'Visit SV/2026-27/00001 for apollo infotech scheduled on 08 Dec 2026 is overdue.', '{\"visit_no\": \"SV/2026-27/00001\", \"company_name\": \"Demo Cooling Services\", \"customer_name\": \"apollo infotech\", \"scheduled_date\": \"08 Dec 2026\"}', 'http://localhost:5173/technician/jobs/1', NULL, 0, '2026-12-22 04:45:04', '2026-12-22 04:45:04');

-- --------------------------------------------------------

--
-- Table structure for table `notification_logs`
--

DROP TABLE IF EXISTS `notification_logs`;
CREATE TABLE IF NOT EXISTS `notification_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `notification_id` bigint UNSIGNED DEFAULT NULL,
  `channel` enum('email','whatsapp','in_app','push','sms') COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('queued','sent','delivered','read','failed','skipped') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `skip_reason` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provider` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provider_message_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `error` text COLLATE utf8mb4_unicode_ci,
  `dedupe_key` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_logs_dedupe_key_unique` (`dedupe_key`),
  KEY `notification_logs_company_id_status_index` (`company_id`,`status`),
  KEY `notification_logs_company_id_created_at_index` (`company_id`,`created_at`),
  KEY `notification_logs_notification_id_foreign` (`notification_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_logs`
--

INSERT INTO `notification_logs` (`id`, `company_id`, `notification_id`, `channel`, `recipient`, `status`, `skip_reason`, `provider`, `provider_message_id`, `attempts`, `error`, `dedupe_key`, `sent_at`, `delivered_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'in_app', 'user:4', 'delivered', NULL, 'in_app', NULL, 1, NULL, '9a8ced85609b49cb0b58149ec46ff82df5973a7c53cb1eeb9d5e866048934574', '2026-12-22 04:45:04', '2026-12-22 04:45:04', '2026-12-22 04:45:04', '2026-12-22 04:45:04'),
(2, 1, NULL, 'email', 'dev5.apolloinfotech@gmail.com', 'failed', NULL, NULL, NULL, 1, 'Failed to authenticate on SMTP server with username \"info@getdemo.in\" using the following authenticators: \"LOGIN\", \"PLAIN\". Authenticator \"LOGIN\" returned \"Expected response code \"235\" but got code \"535\", with message \"535 Incorrect authentication data\".\". Authenticator \"PLAIN\" returned \"Expected response code \"235\" but got code \"535\", with message \"535 Incorrect authentication data\".\".', 'df6549845af5bff8d3435653872f586b255bd0220e39b8dac4dc2990a9b8ef64', NULL, NULL, '2026-12-22 05:18:48', '2026-12-22 05:19:16');

-- --------------------------------------------------------

--
-- Table structure for table `notification_preferences`
--

DROP TABLE IF EXISTS `notification_preferences`;
CREATE TABLE IF NOT EXISTS `notification_preferences` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `event_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `channel` enum('email','whatsapp','in_app','push','sms') COLLATE utf8mb4_unicode_ci NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT '1',
  `quiet_hours_start` time DEFAULT NULL,
  `quiet_hours_end` time DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_preferences_uni_61e29066` (`company_id`,`user_id`,`event_key`,`channel`),
  KEY `notification_preferences_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notification_templates`
--

DROP TABLE IF EXISTS `notification_templates`;
CREATE TABLE IF NOT EXISTS `notification_templates` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `event_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `channel` enum('email','whatsapp','in_app','push','sms') COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `whatsapp_template_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `variables` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notification_templates_company_id_event_key_channel_index` (`company_id`,`event_key`,`channel`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_templates`
--

INSERT INTO `notification_templates` (`id`, `company_id`, `event_key`, `channel`, `name`, `subject`, `body`, `whatsapp_template_name`, `variables`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, 'employee.created', 'email', 'Employee Created', 'Welcome to {{company_name}} on Apollo AMC', 'Hello {{name}}, an account has been created for you. Sign in at {{login_url}}.', NULL, '[\"company_name\", \"login_url\", \"name\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(2, NULL, 'amc.created', 'email', 'Amc Created', 'AMC {{contract_no}} created', 'AMC {{contract_no}} for {{customer_name}} is valid from {{start_date}} to {{end_date}}.', NULL, '[\"contract_no\", \"customer_name\", \"end_date\", \"start_date\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(3, NULL, 'service.upcoming', 'email', 'Service Upcoming', 'Upcoming maintenance visit on {{scheduled_date}}', 'Dear {{customer_name}}, a preventive maintenance visit is scheduled on {{scheduled_date}}.', NULL, '[\"customer_name\", \"scheduled_date\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(4, NULL, 'service.overdue', 'email', 'Service Overdue', 'Overdue service visit {{visit_no}}', 'Visit {{visit_no}} for {{customer_name}} scheduled on {{scheduled_date}} is overdue.', NULL, '[\"customer_name\", \"scheduled_date\", \"visit_no\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(5, NULL, 'technician.assigned', 'email', 'Technician Assigned', 'New job assigned: {{job_no}}', 'You have been assigned {{job_no}} at {{location}} on {{scheduled_date}}.', NULL, '[\"job_no\", \"location\", \"scheduled_date\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(6, NULL, 'complaint.created', 'email', 'Complaint Created', 'Complaint {{complaint_no}} registered', 'Dear {{customer_name}}, your complaint {{complaint_no}} has been registered.', NULL, '[\"complaint_no\", \"customer_name\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(7, NULL, 'complaint.escalated', 'email', 'Complaint Escalated', 'Complaint {{complaint_no}} escalated', 'Complaint {{complaint_no}} ({{priority}}) has not been resolved within the expected time.', NULL, '[\"complaint_no\", \"priority\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(8, NULL, 'service.completed', 'email', 'Service Completed', 'Service completed – report {{report_no}}', 'Dear {{customer_name}}, the service is complete. Report: {{report_url}}', NULL, '[\"customer_name\", \"report_no\", \"report_url\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(9, NULL, 'amc.expiring', 'email', 'Amc Expiring', 'Your AMC {{contract_no}} expires on {{end_date}}', 'Dear {{customer_name}}, your AMC {{contract_no}} expires on {{end_date}}. Contact us to renew.', NULL, '[\"contract_no\", \"customer_name\", \"end_date\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(10, NULL, 'amc.expired', 'email', 'Amc Expired', 'Your AMC {{contract_no}} has expired', 'Dear {{customer_name}}, AMC {{contract_no}} expired on {{end_date}}.', NULL, '[\"contract_no\", \"customer_name\", \"end_date\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(11, NULL, 'warranty.expiring', 'email', 'Warranty Expiring', 'Warranty expiring for {{equipment_name}}', 'The warranty for {{equipment_name}} ({{serial_no}}) expires on {{expiry_date}}.', NULL, '[\"equipment_name\", \"expiry_date\", \"serial_no\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(12, NULL, 'renewal.followup_due', 'email', 'Renewal Followup Due', 'Renewal follow-up due: {{customer_name}}', 'Follow up with {{customer_name}} about AMC {{contract_no}} (expires {{end_date}}).', NULL, '[\"contract_no\", \"customer_name\", \"end_date\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(13, NULL, 'quotation.sent', 'email', 'Quotation Sent', 'Quotation {{quotation_no}} from {{company_name}}', 'Dear {{customer_name}}, please review quotation {{quotation_no}}: {{quotation_url}}', NULL, '[\"company_name\", \"customer_name\", \"quotation_no\", \"quotation_url\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(14, NULL, 'payment.reminder', 'email', 'Payment Reminder', 'Payment reminder – {{amount}} due', 'Dear {{customer_name}}, {{amount}} is outstanding against {{reference}}.', NULL, '[\"amount\", \"customer_name\", \"reference\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(15, NULL, 'saas.subscription_expiring', 'email', 'Saas Subscription Expiring', 'Your Apollo AMC subscription expires in {{days}} day(s)', 'Hello {{name}}, renew {{plan_name}} before {{paid_through}} to avoid interruption: {{renew_url}}', NULL, '[\"days\", \"name\", \"paid_through\", \"plan_name\", \"renew_url\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(16, NULL, 'saas.payment_success', 'email', 'Saas Payment Success', 'Payment received – thank you', 'We received {{amount}} for {{plan_name}}. Invoice {{invoice_no}} is attached.', NULL, '[\"amount\", \"invoice_no\", \"plan_name\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16'),
(17, NULL, 'saas.payment_failed', 'email', 'Saas Payment Failed', 'Payment failed for your Apollo AMC subscription', 'We could not process {{amount}} for {{plan_name}}. Renew now: {{renew_url}}', NULL, '[\"amount\", \"plan_name\", \"renew_url\"]', 1, '2026-12-07 05:00:16', '2026-12-07 05:00:16');

-- --------------------------------------------------------

--
-- Table structure for table `number_sequences`
--

DROP TABLE IF EXISTS `number_sequences`;
CREATE TABLE IF NOT EXISTS `number_sequences` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `sequence_key` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prefix` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `financial_year` varchar(9) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_number` int UNSIGNED NOT NULL DEFAULT '1',
  `padding` tinyint UNSIGNED NOT NULL DEFAULT '5',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `number_sequences_company_id_sequence_key_financial_year_unique` (`company_id`,`sequence_key`,`financial_year`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `number_sequences`
--

INSERT INTO `number_sequences` (`id`, `company_id`, `sequence_key`, `prefix`, `financial_year`, `next_number`, `padding`, `created_at`, `updated_at`) VALUES
(1, NULL, 'saas_invoice', 'AI/SAAS', '2026-27', 2, 5, '2026-12-08 03:36:07', '2026-12-08 03:36:07'),
(2, 1, 'customer', 'CUST', NULL, 2, 5, '2026-12-08 06:58:51', '2026-12-08 06:58:51'),
(3, 1, 'service_visit', 'SV', '2026-27', 3, 5, '2026-12-08 07:05:24', '2026-12-22 05:06:53'),
(4, 1, 'quotation', 'QT', '2026-27', 2, 5, '2026-12-09 02:51:04', '2026-12-09 02:51:04'),
(5, 1, 'equipment', 'EQ', NULL, 2, 5, '2026-12-22 05:04:18', '2026-12-22 05:04:18'),
(6, 1, 'amc_contract', 'AMC', '2026-27', 2, 5, '2026-12-22 05:06:33', '2026-12-22 05:06:33'),
(7, 1, 'service_visit', 'SV', '2027-28', 4, 5, '2026-12-22 05:06:53', '2026-12-22 05:06:53'),
(8, 1, 'service_report', 'SR', '2026-27', 2, 5, '2026-12-22 05:18:47', '2026-12-22 05:18:47');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `audience` enum('company','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'company',
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`email`,`audience`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_mandates`
--

DROP TABLE IF EXISTS `payment_mandates`;
CREATE TABLE IF NOT EXISTS `payment_mandates` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `subscription_id` bigint UNSIGNED NOT NULL,
  `gateway_subscription_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gateway_plan_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('created','authenticated','active','paused','halted','cancelled','completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'created',
  `current_start` timestamp NULL DEFAULT NULL,
  `current_end` timestamp NULL DEFAULT NULL,
  `next_charge_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_mandates_gateway_subscription_id_unique` (`gateway_subscription_id`),
  KEY `payment_mandates_company_id_foreign` (`company_id`),
  KEY `payment_mandates_subscription_id_foreign` (`subscription_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_webhook_events`
--

DROP TABLE IF EXISTS `payment_webhook_events`;
CREATE TABLE IF NOT EXISTS `payment_webhook_events` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `gateway` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` json NOT NULL,
  `signature_valid` tinyint(1) NOT NULL DEFAULT '0',
  `processed_at` timestamp NULL DEFAULT NULL,
  `processing_error` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_webhook_events_event_id_unique` (`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
CREATE TABLE IF NOT EXISTS `permissions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope` enum('company','platform') COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_key_unique` (`key`),
  KEY `permissions_module_index` (`module`),
  KEY `permissions_scope_index` (`scope`)
) ENGINE=InnoDB AUTO_INCREMENT=124 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `key`, `module`, `action`, `label`, `scope`, `created_at`, `updated_at`) VALUES
(1, 'dashboard.view', 'dashboard', 'view', 'Dashboard', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(2, 'company.view', 'company', 'view', 'Company profile', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(3, 'company.edit', 'company', 'edit', 'Company profile', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(4, 'company.manage', 'company', 'manage', 'Company profile', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(5, 'branches.view', 'branches', 'view', 'Branches', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(6, 'branches.create', 'branches', 'create', 'Branches', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(7, 'branches.edit', 'branches', 'edit', 'Branches', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(8, 'branches.delete', 'branches', 'delete', 'Branches', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(9, 'branches.manage', 'branches', 'manage', 'Branches', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(10, 'employees.view', 'employees', 'view', 'Employees', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(11, 'employees.create', 'employees', 'create', 'Employees', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(12, 'employees.edit', 'employees', 'edit', 'Employees', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(13, 'employees.delete', 'employees', 'delete', 'Employees', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(14, 'employees.manage', 'employees', 'manage', 'Employees', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(15, 'roles.view', 'roles', 'view', 'Roles & permissions', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(16, 'roles.create', 'roles', 'create', 'Roles & permissions', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(17, 'roles.edit', 'roles', 'edit', 'Roles & permissions', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(18, 'roles.delete', 'roles', 'delete', 'Roles & permissions', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(19, 'roles.manage', 'roles', 'manage', 'Roles & permissions', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(20, 'customers.view', 'customers', 'view', 'Customers', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(21, 'customers.create', 'customers', 'create', 'Customers', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(22, 'customers.edit', 'customers', 'edit', 'Customers', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(23, 'customers.delete', 'customers', 'delete', 'Customers', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(24, 'customers.export', 'customers', 'export', 'Customers', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(25, 'customers.print', 'customers', 'print', 'Customers', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(26, 'customers.manage', 'customers', 'manage', 'Customers', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(27, 'customer_locations.view', 'customer_locations', 'view', 'Customer locations', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(28, 'customer_locations.create', 'customer_locations', 'create', 'Customer locations', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(29, 'customer_locations.edit', 'customer_locations', 'edit', 'Customer locations', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(30, 'customer_locations.delete', 'customer_locations', 'delete', 'Customer locations', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(31, 'equipment.view', 'equipment', 'view', 'Equipment', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(32, 'equipment.create', 'equipment', 'create', 'Equipment', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(33, 'equipment.edit', 'equipment', 'edit', 'Equipment', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(34, 'equipment.delete', 'equipment', 'delete', 'Equipment', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(35, 'equipment.export', 'equipment', 'export', 'Equipment', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(36, 'equipment.print', 'equipment', 'print', 'Equipment', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(37, 'equipment.manage', 'equipment', 'manage', 'Equipment', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(38, 'warranties.view', 'warranties', 'view', 'Warranties', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(39, 'warranties.create', 'warranties', 'create', 'Warranties', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(40, 'warranties.edit', 'warranties', 'edit', 'Warranties', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(41, 'warranties.delete', 'warranties', 'delete', 'Warranties', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(42, 'warranties.export', 'warranties', 'export', 'Warranties', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(43, 'amc_contracts.view', 'amc_contracts', 'view', 'AMC contracts', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(44, 'amc_contracts.create', 'amc_contracts', 'create', 'AMC contracts', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(45, 'amc_contracts.edit', 'amc_contracts', 'edit', 'AMC contracts', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(46, 'amc_contracts.delete', 'amc_contracts', 'delete', 'AMC contracts', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(47, 'amc_contracts.approve', 'amc_contracts', 'approve', 'AMC contracts', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(48, 'amc_contracts.export', 'amc_contracts', 'export', 'AMC contracts', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(49, 'amc_contracts.print', 'amc_contracts', 'print', 'AMC contracts', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(50, 'amc_contracts.manage', 'amc_contracts', 'manage', 'AMC contracts', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(51, 'amc_contracts.view_financials', 'amc_contracts', 'view_financials', 'AMC contracts', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(52, 'service_visits.view', 'service_visits', 'view', 'Service visits', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(53, 'service_visits.create', 'service_visits', 'create', 'Service visits', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(54, 'service_visits.edit', 'service_visits', 'edit', 'Service visits', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(55, 'service_visits.delete', 'service_visits', 'delete', 'Service visits', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(56, 'service_visits.assign', 'service_visits', 'assign', 'Service visits', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(57, 'service_visits.export', 'service_visits', 'export', 'Service visits', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(58, 'service_visits.print', 'service_visits', 'print', 'Service visits', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(59, 'service_visits.manage', 'service_visits', 'manage', 'Service visits', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(60, 'complaints.view', 'complaints', 'view', 'Complaints', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(61, 'complaints.create', 'complaints', 'create', 'Complaints', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(62, 'complaints.edit', 'complaints', 'edit', 'Complaints', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(63, 'complaints.delete', 'complaints', 'delete', 'Complaints', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(64, 'complaints.assign', 'complaints', 'assign', 'Complaints', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(65, 'complaints.export', 'complaints', 'export', 'Complaints', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(66, 'complaints.print', 'complaints', 'print', 'Complaints', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(67, 'complaints.manage', 'complaints', 'manage', 'Complaints', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(68, 'technicians.view', 'technicians', 'view', 'Technicians', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(69, 'technicians.assign', 'technicians', 'assign', 'Technicians', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(70, 'technicians.manage', 'technicians', 'manage', 'Technicians', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(71, 'checklists.view', 'checklists', 'view', 'Service checklists', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(72, 'checklists.create', 'checklists', 'create', 'Service checklists', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(73, 'checklists.edit', 'checklists', 'edit', 'Service checklists', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(74, 'checklists.delete', 'checklists', 'delete', 'Service checklists', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(75, 'checklists.manage', 'checklists', 'manage', 'Service checklists', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(76, 'service_reports.view', 'service_reports', 'view', 'Service reports', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(77, 'service_reports.create', 'service_reports', 'create', 'Service reports', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(78, 'service_reports.approve', 'service_reports', 'approve', 'Service reports', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(79, 'service_reports.export', 'service_reports', 'export', 'Service reports', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(80, 'service_reports.print', 'service_reports', 'print', 'Service reports', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(81, 'renewals.view', 'renewals', 'view', 'Renewals', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(82, 'renewals.create', 'renewals', 'create', 'Renewals', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(83, 'renewals.edit', 'renewals', 'edit', 'Renewals', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(84, 'renewals.assign', 'renewals', 'assign', 'Renewals', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(85, 'renewals.export', 'renewals', 'export', 'Renewals', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(86, 'renewals.manage', 'renewals', 'manage', 'Renewals', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(87, 'quotations.view', 'quotations', 'view', 'Quotations', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(88, 'quotations.create', 'quotations', 'create', 'Quotations', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(89, 'quotations.edit', 'quotations', 'edit', 'Quotations', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(90, 'quotations.delete', 'quotations', 'delete', 'Quotations', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(91, 'quotations.approve', 'quotations', 'approve', 'Quotations', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(92, 'quotations.export', 'quotations', 'export', 'Quotations', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(93, 'quotations.print', 'quotations', 'print', 'Quotations', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(94, 'customer_payments.view', 'customer_payments', 'view', 'Customer payments', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(95, 'customer_payments.create', 'customer_payments', 'create', 'Customer payments', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(96, 'customer_payments.edit', 'customer_payments', 'edit', 'Customer payments', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(97, 'customer_payments.delete', 'customer_payments', 'delete', 'Customer payments', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(98, 'customer_payments.export', 'customer_payments', 'export', 'Customer payments', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(99, 'customer_payments.print', 'customer_payments', 'print', 'Customer payments', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(100, 'notifications.view', 'notifications', 'view', 'Notifications', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(101, 'notifications.manage', 'notifications', 'manage', 'Notifications', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(102, 'reports.view', 'reports', 'view', 'Reports', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(103, 'reports.export', 'reports', 'export', 'Reports', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(104, 'reports.print', 'reports', 'print', 'Reports', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(105, 'reports.financial', 'reports', 'financial', 'Reports', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(106, 'imports.view', 'imports', 'view', 'Data import', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(107, 'imports.create', 'imports', 'create', 'Data import', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(108, 'imports.manage', 'imports', 'manage', 'Data import', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(109, 'subscription.view', 'subscription', 'view', 'Subscription & billing', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(110, 'subscription.manage', 'subscription', 'manage', 'Subscription & billing', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(111, 'audit_logs.view', 'audit_logs', 'view', 'Audit logs', 'company', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(112, 'platform.companies.view', 'platform.companies', 'view', 'Companies', 'platform', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(113, 'platform.companies.manage', 'platform.companies', 'manage', 'Companies', 'platform', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(114, 'platform.companies.suspend', 'platform.companies', 'suspend', 'Companies', 'platform', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(115, 'platform.plans.manage', 'platform.plans', 'manage', 'Plans', 'platform', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(116, 'platform.subscriptions.view', 'platform.subscriptions', 'view', 'Subscriptions', 'platform', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(117, 'platform.subscriptions.manage', 'platform.subscriptions', 'manage', 'Subscriptions', 'platform', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(118, 'platform.payments.view', 'platform.payments', 'view', 'Payments', 'platform', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(119, 'platform.payments.refund', 'platform.payments', 'refund', 'Payments', 'platform', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(120, 'platform.revenue.view', 'platform.revenue', 'view', 'Revenue', 'platform', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(121, 'platform.templates.manage', 'platform.templates', 'manage', 'Templates', 'platform', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(122, 'platform.settings.manage', 'platform.settings', 'manage', 'Settings', 'platform', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(123, 'platform.audit.view', 'platform.audit', 'view', 'Audit', 'platform', '2026-12-07 08:45:02', '2026-12-07 08:45:02');

-- --------------------------------------------------------

--
-- Table structure for table `plans`
--

DROP TABLE IF EXISTS `plans`;
CREATE TABLE IF NOT EXISTS `plans` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_custom` tinyint(1) NOT NULL DEFAULT '0',
  `is_public` tinyint(1) NOT NULL DEFAULT '1',
  `trial_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plans_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plans`
--

INSERT INTO `plans` (`id`, `code`, `name`, `description`, `is_custom`, `is_public`, `trial_eligible`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 'starter', 'Starter', 'For small service teams getting organised.', 0, 1, 1, 1, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(2, 'growth', 'Growth', 'Complaints, technicians, checklists and renewals.', 0, 1, 1, 2, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(3, 'business', 'Business', 'Multi-branch operations with automation and analytics.', 0, 1, 1, 3, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(4, 'enterprise', 'Enterprise', 'Custom pricing, limits and features.', 1, 1, 0, 4, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02');

-- --------------------------------------------------------

--
-- Table structure for table `plan_features`
--

DROP TABLE IF EXISTS `plan_features`;
CREATE TABLE IF NOT EXISTS `plan_features` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `plan_id` bigint UNSIGNED NOT NULL,
  `feature_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_features_plan_id_feature_key_unique` (`plan_id`,`feature_key`)
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plan_features`
--

INSERT INTO `plan_features` (`id`, `plan_id`, `feature_key`, `created_at`, `updated_at`) VALUES
(1, 1, 'customers', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(2, 1, 'equipment', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(3, 1, 'amc_contracts', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(4, 1, 'service_reminders', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(5, 1, 'basic_scheduling', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(6, 1, 'basic_reports', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(7, 1, 'technician_portal', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(8, 1, 'digital_service_report', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(9, 2, 'customers', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(10, 2, 'equipment', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(11, 2, 'amc_contracts', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(12, 2, 'service_reminders', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(13, 2, 'basic_scheduling', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(14, 2, 'basic_reports', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(15, 2, 'technician_portal', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(16, 2, 'digital_service_report', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(17, 2, 'complaints', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(18, 2, 'technician_assignment', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(19, 2, 'preventive_maintenance', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(20, 2, 'service_checklists', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(21, 2, 'renewal_pipeline', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(22, 2, 'quotations', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(23, 2, 'customer_payments', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(24, 2, 'excel_reports', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(25, 2, 'excel_import', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(26, 3, 'customers', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(27, 3, 'equipment', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(28, 3, 'amc_contracts', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(29, 3, 'service_reminders', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(30, 3, 'basic_scheduling', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(31, 3, 'basic_reports', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(32, 3, 'technician_portal', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(33, 3, 'digital_service_report', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(34, 3, 'complaints', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(35, 3, 'technician_assignment', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(36, 3, 'preventive_maintenance', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(37, 3, 'service_checklists', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(38, 3, 'renewal_pipeline', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(39, 3, 'quotations', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(40, 3, 'customer_payments', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(41, 3, 'excel_reports', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(42, 3, 'excel_import', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(43, 3, 'multi_branch', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(44, 3, 'advanced_analytics', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(45, 3, 'qr_equipment', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(46, 3, 'custom_checklists', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(47, 3, 'renewal_automation', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(48, 3, 'whatsapp', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(49, 3, 'advanced_reports', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(50, 3, 'api_integrations', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(51, 4, 'customers', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(52, 4, 'equipment', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(53, 4, 'amc_contracts', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(54, 4, 'service_reminders', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(55, 4, 'basic_scheduling', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(56, 4, 'basic_reports', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(57, 4, 'technician_portal', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(58, 4, 'digital_service_report', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(59, 4, 'complaints', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(60, 4, 'technician_assignment', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(61, 4, 'preventive_maintenance', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(62, 4, 'service_checklists', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(63, 4, 'renewal_pipeline', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(64, 4, 'quotations', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(65, 4, 'customer_payments', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(66, 4, 'excel_reports', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(67, 4, 'excel_import', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(68, 4, 'multi_branch', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(69, 4, 'advanced_analytics', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(70, 4, 'qr_equipment', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(71, 4, 'custom_checklists', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(72, 4, 'renewal_automation', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(73, 4, 'whatsapp', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(74, 4, 'advanced_reports', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(75, 4, 'api_integrations', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(76, 4, 'custom_limits', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(77, 4, 'priority_support', '2026-12-07 08:45:02', '2026-12-07 08:45:02');

-- --------------------------------------------------------

--
-- Table structure for table `plan_limits`
--

DROP TABLE IF EXISTS `plan_limits`;
CREATE TABLE IF NOT EXISTS `plan_limits` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `plan_id` bigint UNSIGNED NOT NULL,
  `limit_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_limits_plan_id_limit_key_unique` (`plan_id`,`limit_key`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plan_limits`
--

INSERT INTO `plan_limits` (`id`, `plan_id`, `limit_key`, `value`, `created_at`, `updated_at`) VALUES
(1, 1, 'active_amcs', 100, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(2, 1, 'customers', 500, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(3, 1, 'equipment', 500, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(4, 1, 'staff', 2, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(5, 1, 'technicians', -1, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(6, 1, 'branches', 1, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(7, 1, 'storage_mb', 1024, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(8, 2, 'active_amcs', 500, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(9, 2, 'customers', 2500, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(10, 2, 'equipment', 2500, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(11, 2, 'staff', 5, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(12, 2, 'technicians', -1, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(13, 2, 'branches', 2, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(14, 2, 'storage_mb', 5120, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(15, 3, 'active_amcs', 2000, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(16, 3, 'customers', 10000, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(17, 3, 'equipment', 10000, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(18, 3, 'staff', 15, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(19, 3, 'technicians', -1, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(20, 3, 'branches', -1, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(21, 3, 'storage_mb', 20480, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(22, 4, 'active_amcs', -1, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(23, 4, 'customers', -1, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(24, 4, 'equipment', -1, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(25, 4, 'staff', -1, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(26, 4, 'technicians', -1, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(27, 4, 'branches', -1, '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(28, 4, 'storage_mb', -1, '2026-12-07 08:45:02', '2026-12-07 08:45:02');

-- --------------------------------------------------------

--
-- Table structure for table `plan_prices`
--

DROP TABLE IF EXISTS `plan_prices`;
CREATE TABLE IF NOT EXISTS `plan_prices` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `plan_id` bigint UNSIGNED NOT NULL,
  `cycle` enum('monthly','days_180','annual','custom') COLLATE utf8mb4_unicode_ci NOT NULL,
  `duration_days` int UNSIGNED NOT NULL,
  `inclusive_price` decimal(12,2) NOT NULL,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT '18.00',
  `discount_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `razorpay_plan_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_prices_plan_id_cycle_unique` (`plan_id`,`cycle`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plan_prices`
--

INSERT INTO `plan_prices` (`id`, `plan_id`, `cycle`, `duration_days`, `inclusive_price`, `tax_rate`, `discount_eligible`, `razorpay_plan_id`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'monthly', 30, '799.00', '18.00', 1, NULL, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(2, 1, 'days_180', 180, '4499.00', '18.00', 1, NULL, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(3, 1, 'annual', 365, '7990.00', '18.00', 1, NULL, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(4, 2, 'monthly', 30, '1499.00', '18.00', 1, NULL, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(5, 2, 'days_180', 180, '8499.00', '18.00', 1, NULL, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(6, 2, 'annual', 365, '14990.00', '18.00', 1, NULL, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(7, 3, 'monthly', 30, '2999.00', '18.00', 1, NULL, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(8, 3, 'days_180', 180, '16999.00', '18.00', 1, NULL, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02'),
(9, 3, 'annual', 365, '29990.00', '18.00', 1, NULL, 'active', '2026-12-07 08:45:02', '2026-12-07 08:45:02');

-- --------------------------------------------------------

--
-- Table structure for table `platform_admins`
--

DROP TABLE IF EXISTS `platform_admins`;
CREATE TABLE IF NOT EXISTS `platform_admins` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','disabled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `platform_admins_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `platform_admins`
--

INSERT INTO `platform_admins` (`id`, `name`, `email`, `password`, `status`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 'Demo Super Admin', 'admin@apolloamc.test', '$2y$12$OXWJ7E8wvYBvd0uUT2Fd3eGF14LItcAYftD2ZKl7fgZ2OU5miPxOS', 'active', '2026-12-08 06:51:25', '2026-12-07 08:45:11', '2026-12-08 06:51:25');

-- --------------------------------------------------------

--
-- Table structure for table `quotations`
--

DROP TABLE IF EXISTS `quotations`;
CREATE TABLE IF NOT EXISTS `quotations` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_id` bigint UNSIGNED NOT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `quotation_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('new_amc','amc_renewal','chargeable_service','equipment_maintenance','spare_parts') COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `amc_contract_id` bigint UNSIGNED DEFAULT NULL,
  `complaint_id` bigint UNSIGNED DEFAULT NULL,
  `quotation_date` date NOT NULL,
  `valid_until` date NOT NULL,
  `pricing_mode` enum('exclusive','inclusive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'exclusive',
  `place_of_supply` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `taxable_amount` decimal(12,2) NOT NULL,
  `cgst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sgst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `igst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(12,2) NOT NULL,
  `grand_total` decimal(12,2) NOT NULL,
  `terms` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','sent','viewed','accepted','rejected','expired','converted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `sent_at` timestamp NULL DEFAULT NULL,
  `viewed_at` timestamp NULL DEFAULT NULL,
  `accepted_at` timestamp NULL DEFAULT NULL,
  `accepted_by_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accepted_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `converted_contract_id` bigint UNSIGNED DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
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
  KEY `quotations_created_by_foreign` (`created_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quotations`
--

INSERT INTO `quotations` (`id`, `public_id`, `company_id`, `branch_id`, `quotation_no`, `type`, `customer_id`, `amc_contract_id`, `complaint_id`, `quotation_date`, `valid_until`, `pricing_mode`, `place_of_supply`, `subtotal`, `discount`, `taxable_amount`, `cgst`, `sgst`, `igst`, `tax_amount`, `grand_total`, `terms`, `notes`, `status`, `sent_at`, `viewed_at`, `accepted_at`, `accepted_by_name`, `accepted_ip`, `rejected_at`, `rejection_reason`, `converted_contract_id`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, '01M9CY8KG4VZZJJMRYA804VQFW', 1, NULL, 'QT/2026-27/00001', 'chargeable_service', 1, NULL, NULL, '2026-12-09', '2027-01-08', 'exclusive', '24', '15200.00', '0.00', '15200.00', '1368.00', '1368.00', '0.00', '2736.00', '17936.00', 'test terms and condition', 'test notes', 'draft', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-12-09 02:51:04', '2026-12-09 02:51:04', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `quotation_items`
--

DROP TABLE IF EXISTS `quotation_items`;
CREATE TABLE IF NOT EXISTS `quotation_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `quotation_id` bigint UNSIGNED NOT NULL,
  `equipment_id` bigint UNSIGNED DEFAULT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hsn_sac` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT '1.00',
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rate` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_rate` decimal(5,2) NOT NULL DEFAULT '18.00',
  `taxable_amount` decimal(12,2) NOT NULL,
  `tax_amount` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `quotation_items_company_id_foreign` (`company_id`),
  KEY `quotation_items_quotation_id_foreign` (`quotation_id`),
  KEY `quotation_items_equipment_id_foreign` (`equipment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quotation_items`
--

INSERT INTO `quotation_items` (`id`, `company_id`, `quotation_id`, `equipment_id`, `description`, `hsn_sac`, `quantity`, `unit`, `rate`, `discount`, `tax_rate`, `taxable_amount`, `tax_amount`, `total`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, 'test line 1', '998719', '1.00', '12', '15200.00', '0.00', '18.00', '15200.00', '2736.00', '17936.00', 1, '2026-12-09 02:51:04', '2026-12-09 02:51:04');

-- --------------------------------------------------------

--
-- Table structure for table `refresh_tokens`
--

DROP TABLE IF EXISTS `refresh_tokens`;
CREATE TABLE IF NOT EXISTS `refresh_tokens` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_type` enum('user','admin') COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_id` bigint UNSIGNED NOT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `membership_id` bigint UNSIGNED DEFAULT NULL,
  `session_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `revoked_reason` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(512) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `device_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `client_type` enum('web','mobile') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'web',
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `refresh_tokens_token_hash_unique` (`token_hash`),
  KEY `refresh_tokens_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `refresh_tokens_session_id_index` (`session_id`),
  KEY `refresh_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=90 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `refresh_tokens`
--

INSERT INTO `refresh_tokens` (`id`, `subject_type`, `subject_id`, `company_id`, `membership_id`, `session_id`, `token_hash`, `expires_at`, `used_at`, `revoked_at`, `revoked_reason`, `ip`, `user_agent`, `device_name`, `client_type`, `last_used_at`, `created_at`, `updated_at`) VALUES
(1, 'user', 1, 1, 1, '01M9818NAKGSYJ14101TJ5NRHV', 'd73b07358de2f2873b251b8392a2357239223202c98e8937a80d8bd1f8a63708', '2027-01-06 05:07:19', NULL, '2026-12-07 05:07:26', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 05:07:19', '2026-12-07 05:07:19', '2026-12-07 05:07:26'),
(2, 'admin', 1, NULL, NULL, '01M9819YTMSCG7RFG1XAF75WG9', 'e40dcaa43e20fc844e9a4dd10d785aa83d1e22127be60856caa083da45fbb4bb', '2027-01-06 05:08:02', '2026-12-07 05:13:14', '2026-12-07 05:13:54', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 05:13:14', '2026-12-07 05:08:02', '2026-12-07 05:13:54'),
(3, 'user', 1, 1, 1, '01M981B8F4PC5559H6FKY1VJNS', '8caa5cfcbbefe61fab2019702eb5f170eef70f13ebf6fca877d136e67d2c67f7', '2027-01-06 05:08:44', '2026-12-07 05:13:10', '2026-12-07 05:13:52', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 05:13:10', '2026-12-07 05:08:44', '2026-12-07 05:13:52'),
(4, 'user', 1, 1, 1, '01M981B8F4PC5559H6FKY1VJNS', '006045af50daab4ff83c90863d5c2872a3d34544d6d12b39136b1a8e6dc5db5a', '2027-01-06 05:13:10', NULL, '2026-12-07 05:13:52', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 05:13:10', '2026-12-07 05:13:10', '2026-12-07 05:13:52'),
(5, 'admin', 1, NULL, NULL, '01M9819YTMSCG7RFG1XAF75WG9', 'fc5c88c83f0e54b8d8abc121870b1a236479a2bf7f38354e7d5ebca755e06462', '2027-01-06 05:13:14', NULL, '2026-12-07 05:13:54', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 05:13:14', '2026-12-07 05:13:14', '2026-12-07 05:13:54'),
(6, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', '68a1f40f931bfe8d2a61f6ae9584158093d3b123478270428ff5fd631debd48c', '2027-01-06 05:15:07', '2026-12-07 05:20:44', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 05:20:44', '2026-12-07 05:15:07', '2026-12-08 03:06:00'),
(7, 'admin', 1, NULL, NULL, '01M981QPZW2K8ZC6R3ZET6MCDR', 'fcd47201428c45828ca134c7404b9f8d287c4e10a3562dba5867127a05d1faf3', '2027-01-06 05:15:32', '2026-12-07 05:24:33', '2026-12-08 03:20:35', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 05:24:33', '2026-12-07 05:15:32', '2026-12-08 03:20:35'),
(8, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', '3e4ee5358cd672ae7a49af10e2127b604b3c003f99391c276a9f473126668581', '2027-01-06 05:20:44', '2026-12-07 05:21:04', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 05:21:04', '2026-12-07 05:20:44', '2026-12-08 03:06:00'),
(9, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', '6898de4aac22f8f903a5dfaa80602328acc52b9b95ddd6df381f85e1f1419fa8', '2027-01-06 05:21:04', '2026-12-07 05:21:17', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 05:21:17', '2026-12-07 05:21:04', '2026-12-08 03:06:00'),
(10, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', 'beeac076ef6dec2cf68764620d4c1e0ed72d1fe7d4c11c886e862983a4f5aa22', '2027-01-06 05:21:17', '2026-12-07 05:24:30', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 05:24:30', '2026-12-07 05:21:17', '2026-12-08 03:06:00'),
(11, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', '9380ed08c76306d5f53359a922739c3583232d13ae075b172cdd876535c19445', '2027-01-06 05:24:30', '2026-12-07 05:24:44', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 05:24:44', '2026-12-07 05:24:30', '2026-12-08 03:06:00'),
(12, 'admin', 1, NULL, NULL, '01M981QPZW2K8ZC6R3ZET6MCDR', '38fc11383f9ad79ac808334374cfe3004cc83744ba062a6ef74c8200f973ff37', '2027-01-06 05:24:33', '2026-12-07 05:24:42', '2026-12-08 03:20:35', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 05:24:42', '2026-12-07 05:24:34', '2026-12-08 03:20:35'),
(13, 'admin', 1, NULL, NULL, '01M981QPZW2K8ZC6R3ZET6MCDR', '7fe238c150311ce4b741f61ed92caa142d818e77010e9f7990ed7a8b9622831e', '2027-01-06 05:24:42', '2026-12-07 06:52:52', '2026-12-08 03:20:35', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 06:52:52', '2026-12-07 05:24:42', '2026-12-08 03:20:35'),
(14, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', '22d376f9d46ff8bef74a490c3e332c8a7b1209b5ea81db51dcbcdbc1307b927b', '2027-01-06 05:24:44', '2026-12-07 06:52:40', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 06:52:40', '2026-12-07 05:24:44', '2026-12-08 03:06:00'),
(15, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', '68c7c0c0cafabe3989c0c20c786cd12a130821ed583a45f70c8153e84371f884', '2027-01-06 06:52:40', '2026-12-07 06:57:38', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 06:57:38', '2026-12-07 06:52:40', '2026-12-08 03:06:00'),
(16, 'admin', 1, NULL, NULL, '01M981QPZW2K8ZC6R3ZET6MCDR', '549b39e5c6462d87515cdfe63551a065e058a59c4162f19ac3e6171272e5b11c', '2027-01-06 06:52:52', '2026-12-07 06:58:11', '2026-12-08 03:20:35', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 06:58:11', '2026-12-07 06:52:52', '2026-12-08 03:20:35'),
(17, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', 'b38dd65996fb9b6d290724f06aa2c06fbda4b1cf206333e4e0b7fe9abffbf436', '2027-01-06 06:57:38', '2026-12-07 06:58:12', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-07 06:58:12', '2026-12-07 06:57:38', '2026-12-08 03:06:00'),
(18, 'admin', 1, NULL, NULL, '01M981QPZW2K8ZC6R3ZET6MCDR', 'a082acf99e505d56dfaa5b2dac4ab6e84671c3e2c240440004b0ba3ea5217189', '2027-01-06 06:58:11', '2026-12-08 02:35:29', '2026-12-08 03:20:35', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 02:35:29', '2026-12-07 06:58:11', '2026-12-08 03:20:35'),
(19, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', 'ba8497f7b86dc32e0e7fbc70187a24b05cd21378487bdbdcfe252f91c369f4c0', '2027-01-06 06:58:12', '2026-12-08 02:35:16', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 02:35:16', '2026-12-07 06:58:12', '2026-12-08 03:06:00'),
(20, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', 'd53001bb8626580cceaa69faff41ad25d5373262434e186be1d30ea8b873acf5', '2027-01-07 02:35:16', '2026-12-08 02:35:47', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 02:35:47', '2026-12-08 02:35:16', '2026-12-08 03:06:00'),
(21, 'admin', 1, NULL, NULL, '01M981QPZW2K8ZC6R3ZET6MCDR', 'e0c863597ef9c8dfd7a4c81c215a038333e4d3d865a83d731b4ec2e024dd4202', '2027-01-07 02:35:29', '2026-12-08 02:35:46', '2026-12-08 03:20:35', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 02:35:46', '2026-12-08 02:35:29', '2026-12-08 03:20:35'),
(22, 'admin', 1, NULL, NULL, '01M981QPZW2K8ZC6R3ZET6MCDR', 'ec0e356c4f65488a763afc879245785f7004a6c757eaacec3d7811b65e0e1fe5', '2027-01-07 02:35:46', '2026-12-08 03:04:04', '2026-12-08 03:20:35', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:04:04', '2026-12-08 02:35:46', '2026-12-08 03:20:35'),
(23, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', 'c2badad3bd5a7b9698762efcd9a2a44db3d207591a53fc4ba5cd1a3ea0de7295', '2027-01-07 02:35:47', '2026-12-08 03:03:59', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:03:59', '2026-12-08 02:35:47', '2026-12-08 03:06:00'),
(24, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', 'bf4ad11aaa16d7f7072b0ad6b35a690da916344a109a54b3db444ea49b7b1894', '2027-01-07 03:03:59', '2026-12-08 03:05:29', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:05:29', '2026-12-08 03:03:59', '2026-12-08 03:06:00'),
(25, 'admin', 1, NULL, NULL, '01M981QPZW2K8ZC6R3ZET6MCDR', 'ffefca47c9d853b257f4298d11a84cb665c263aac9429c72b70729a7bac726dc', '2027-01-07 03:04:04', '2026-12-08 03:20:32', '2026-12-08 03:20:35', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:20:32', '2026-12-08 03:04:04', '2026-12-08 03:20:35'),
(26, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', '4e98324e13d6e588e6a1c90856f7b1a5be2ce2d284947f9857bef882fadd14d3', '2027-01-07 03:05:29', '2026-12-08 03:05:55', '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:05:55', '2026-12-08 03:05:29', '2026-12-08 03:06:00'),
(27, 'user', 1, 1, 1, '01M981PY3BKQRZF8KSPHKYC3P0', '3db1565c8d0552762c2277ae0742ffbbb7f8612f36b51f7401bbf33d1087a105', '2027-01-07 03:05:55', NULL, '2026-12-08 03:06:00', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:05:55', '2026-12-08 03:05:55', '2026-12-08 03:06:00'),
(28, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', 'be9d1d0d43140fbb3a917f5050e1f65cea363cecf90206b9687f8fa477353a2d', '2027-01-07 03:08:19', '2026-12-08 03:13:23', '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:13:23', '2026-12-08 03:08:19', '2026-12-08 05:04:50'),
(29, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', '916db9030187054a53b59646b8936066e69c9cf84ea1599b2d3684565008a7ef', '2027-01-07 03:13:23', '2026-12-08 03:20:38', '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:20:38', '2026-12-08 03:13:23', '2026-12-08 05:04:50'),
(30, 'admin', 1, NULL, NULL, '01M981QPZW2K8ZC6R3ZET6MCDR', 'e4ce7f8f1b1d2f2fe70922a95595aff6d95e8022a2947838b5eba90243f3a914', '2027-01-07 03:20:32', NULL, '2026-12-08 03:20:35', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:20:32', '2026-12-08 03:20:32', '2026-12-08 03:20:35'),
(31, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', 'b8779d1226d0788f2cf78af457c04b27a57d130af96d4f88536d8fcd92e32bd0', '2027-01-07 03:20:38', '2026-12-08 03:22:29', '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:22:29', '2026-12-08 03:20:38', '2026-12-08 05:04:50'),
(32, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', '9285b36a41e96b230a2afc89ac0c81b7cba0b748c0addc8892e3931491c396c3', '2027-01-07 03:22:29', '2026-12-08 03:32:08', '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:32:08', '2026-12-08 03:22:30', '2026-12-08 05:04:50'),
(33, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', 'fc678ea57f76113a73be2f16dc1b876521ddd09dbe7f3183ea8e0a12d218b8b4', '2027-01-07 03:32:08', '2026-12-08 03:34:04', '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:34:04', '2026-12-08 03:32:08', '2026-12-08 05:04:50'),
(34, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', '23fa399757764ec6a9825739a026ef8d0c5030a53a73b7a367058cf513052943', '2027-01-07 03:34:04', '2026-12-08 03:46:05', '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:46:05', '2026-12-08 03:34:04', '2026-12-08 05:04:50'),
(35, 'admin', 1, NULL, NULL, '01M9AEFK0TQ8F6YHBA87DHJX6M', 'a9aeb1135804d1650bd86a23de57fde27d5b7f17b640fe875e8e78d8e1f70275', '2027-01-07 03:36:46', '2026-12-08 03:46:05', '2026-12-08 06:17:08', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 03:46:05', '2026-12-08 03:36:46', '2026-12-08 06:17:08'),
(36, 'admin', 1, NULL, NULL, '01M9AEFK0TQ8F6YHBA87DHJX6M', 'b16f0e50fbdc276b0f2386326a9a888e681293f3a935aea1d20b49207494a10c', '2027-01-07 03:46:05', '2026-12-08 04:14:22', '2026-12-08 06:17:08', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 04:14:22', '2026-12-08 03:46:05', '2026-12-08 06:17:08'),
(37, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', '3050e3cc3a7e54c238e448763425fcf9cb9b7771184278c804044431a41f0cb8', '2027-01-07 03:46:05', '2026-12-08 04:16:36', '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 04:16:36', '2026-12-08 03:46:05', '2026-12-08 05:04:50'),
(38, 'admin', 1, NULL, NULL, '01M9AEFK0TQ8F6YHBA87DHJX6M', '1d72e64d7c3c56814fa385fdc2fbe86f79f1e786c0e0f6e71b6fc52111031cc6', '2027-01-07 04:14:22', '2026-12-08 04:16:36', '2026-12-08 06:17:08', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 04:16:36', '2026-12-08 04:14:22', '2026-12-08 06:17:08'),
(39, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', '670070c67208e80cf3bd1c1cdb91e3ade05b83ea9b0a6dfb1e92837fc1a7e023', '2027-01-07 04:16:36', '2026-12-08 04:25:44', '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 04:25:44', '2026-12-08 04:16:36', '2026-12-08 05:04:50'),
(40, 'admin', 1, NULL, NULL, '01M9AEFK0TQ8F6YHBA87DHJX6M', 'd5909c802926fa6e82bf9bdb49ba53eb72e7a234f62a72e4ec620ce8519723cb', '2027-01-07 04:16:36', '2026-12-08 04:17:04', '2026-12-08 06:17:08', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 04:17:04', '2026-12-08 04:16:36', '2026-12-08 06:17:08'),
(41, 'admin', 1, NULL, NULL, '01M9AEFK0TQ8F6YHBA87DHJX6M', '056bb73f365c1e722d3b5501ed57ad7bd0b28b5252388d20f34866b63c6ba1dc', '2027-01-07 04:17:04', '2026-12-08 04:25:47', '2026-12-08 06:17:08', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 04:25:47', '2026-12-08 04:17:04', '2026-12-08 06:17:08'),
(42, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', '77727be9ce6558f7670f39f111fb168f7274dc5369103cb8fb4bd304da875f8d', '2027-01-07 04:25:44', '2026-12-08 04:35:02', '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 04:35:02', '2026-12-08 04:25:44', '2026-12-08 05:04:50'),
(43, 'admin', 1, NULL, NULL, '01M9AEFK0TQ8F6YHBA87DHJX6M', '882e20de365c7182ff4cba716e06a976f6d9e422cfa7381fb8cb718fe8f489e5', '2027-01-07 04:25:47', '2026-12-08 04:36:20', '2026-12-08 06:17:08', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 04:36:20', '2026-12-08 04:25:47', '2026-12-08 06:17:08'),
(44, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', 'e103f387358ad02b92f9482fcd667340a40ab487168d20d00fcc91e16456ff85', '2027-01-07 04:35:02', '2026-12-08 04:49:20', '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 04:49:20', '2026-12-08 04:35:02', '2026-12-08 05:04:50'),
(45, 'admin', 1, NULL, NULL, '01M9AEFK0TQ8F6YHBA87DHJX6M', '9c9a22d7948838fe1456a54e2dd0cc9e1fdd46581bd3b3325e03692847fb18e6', '2027-01-07 04:36:20', '2026-12-08 05:04:28', '2026-12-08 06:17:08', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 05:04:28', '2026-12-08 04:36:20', '2026-12-08 06:17:08'),
(46, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', '859263f6712b2e00e2047c14ac03f6ad2af4bd93747197ee9aacaeaea79aa5ec', '2027-01-07 04:49:20', '2026-12-08 04:55:40', '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 04:55:40', '2026-12-08 04:49:20', '2026-12-08 05:04:50'),
(47, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', 'eafbb02ffc75825428fdd5cdb4f49f90d58f4471eb9d61e50c741afb27a96c44', '2027-01-07 04:55:40', '2026-12-08 05:04:23', '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 05:04:23', '2026-12-08 04:55:40', '2026-12-08 05:04:50'),
(48, 'user', 6, 3, 6, '01M9ACVFJGZDVR4P0ENVXDRXTB', '850efd06c0f45f29421738923b0c726009e3a7397d4d12bab283317fb084430a', '2027-01-07 05:04:23', NULL, '2026-12-08 05:04:50', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 05:04:23', '2026-12-08 05:04:23', '2026-12-08 05:04:50'),
(49, 'admin', 1, NULL, NULL, '01M9AEFK0TQ8F6YHBA87DHJX6M', '0483dc7b0c17480f45f553ea2a43d167342707bbbf287d388bf893e62a8a4565', '2027-01-07 05:04:28', '2026-12-08 05:14:23', '2026-12-08 06:17:08', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 05:14:23', '2026-12-08 05:04:28', '2026-12-08 06:17:08'),
(50, 'user', 1, 1, 1, '01M9AKHE574RKHG8EYTDMEJM1V', 'bcf66bc53d410ab376812ffe8f2d871417ac9602bd13d97bc5afb7b28d379fc2', '2027-01-07 05:05:10', '2026-12-08 05:14:10', '2026-12-08 06:17:07', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 05:14:10', '2026-12-08 05:05:10', '2026-12-08 06:17:07'),
(51, 'user', 1, 1, 1, '01M9AKHE574RKHG8EYTDMEJM1V', 'f3c42fec3e83a632c91da54f31f6a6b4fc2faae49150220c239266bafd62c0ad', '2027-01-07 05:14:10', '2026-12-08 05:14:24', '2026-12-08 06:17:07', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 05:14:24', '2026-12-08 05:14:10', '2026-12-08 06:17:07'),
(52, 'admin', 1, NULL, NULL, '01M9AEFK0TQ8F6YHBA87DHJX6M', '1746adcb11c1c2066b2a37dcb33e34f1eabefd2e32539cbbc959fb29d6e4ca6e', '2027-01-07 05:14:23', '2026-12-08 05:19:41', '2026-12-08 06:17:08', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 05:19:41', '2026-12-08 05:14:23', '2026-12-08 06:17:08'),
(53, 'user', 1, 1, 1, '01M9AKHE574RKHG8EYTDMEJM1V', '26e9072f6f789eba7ee1c5a402c73ac27276d28448ae04bbf6adff592a3ab4c1', '2027-01-07 05:14:24', '2026-12-08 05:19:41', '2026-12-08 06:17:07', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 05:19:41', '2026-12-08 05:14:24', '2026-12-08 06:17:07'),
(54, 'admin', 1, NULL, NULL, '01M9AEFK0TQ8F6YHBA87DHJX6M', 'c9fbf4107397bdb3eb1714bbe0f2b534f6ca4fba6bdd83400dfe491ebc742f53', '2027-01-07 05:19:41', '2026-12-08 05:30:50', '2026-12-08 06:17:08', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 05:30:50', '2026-12-08 05:19:41', '2026-12-08 06:17:08'),
(55, 'user', 1, 1, 1, '01M9AKHE574RKHG8EYTDMEJM1V', '95333a71d8dd0a31204cb3e8600b6632c3134735c7d11d7d9071be25e68534a9', '2027-01-07 05:19:41', '2026-12-08 05:30:48', '2026-12-08 06:17:07', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 05:30:48', '2026-12-08 05:19:41', '2026-12-08 06:17:07'),
(56, 'user', 1, 1, 1, '01M9AKHE574RKHG8EYTDMEJM1V', 'c1ed5ac251244c4c34a116da9414331c061b36eb401666c5de87899a8a33c409', '2027-01-07 05:30:48', NULL, '2026-12-08 06:17:07', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 05:30:48', '2026-12-08 05:30:48', '2026-12-08 06:17:07'),
(57, 'admin', 1, NULL, NULL, '01M9AEFK0TQ8F6YHBA87DHJX6M', '201a079b5fe21182ae6d2b382db2e72c1acc30d1f29633ab8ff1bc38abf4caa1', '2027-01-07 05:30:50', NULL, '2026-12-08 06:17:08', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 05:30:50', '2026-12-08 05:30:50', '2026-12-08 06:17:08'),
(58, 'user', 1, 1, 1, '01M9AQNQAP9XYVY3VAR0A8Z4W9', '5d918601bb4670246ddf79fe36fc9dc934df9a46d531619c23c1f6f14e281c9d', '2027-01-07 06:17:25', '2026-12-08 06:49:34', '2026-12-09 04:27:24', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 06:49:34', '2026-12-08 06:17:25', '2026-12-09 04:27:24'),
(59, 'user', 1, 1, 1, '01M9AQNQAP9XYVY3VAR0A8Z4W9', '80320eb5d61a4c17ff5aeea4ae52d12d5902a4c3a9817a0e95e28c6b330e9ae4', '2027-01-07 06:49:34', '2026-12-08 07:05:24', '2026-12-09 04:27:24', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-08 07:05:24', '2026-12-08 06:49:34', '2026-12-09 04:27:24'),
(60, 'admin', 1, NULL, NULL, '01M9ASKZNPR9YK8AKD6DJHRMEH', '7a8e5d9c58ab01c16c692f948169e4488ac1f3880df495d5cf37b44632ad13b0', '2027-01-07 06:51:25', '2026-12-22 04:29:49', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 04:29:49', '2026-12-08 06:51:25', '2026-12-22 04:29:49'),
(61, 'user', 1, 1, 1, '01M9AQNQAP9XYVY3VAR0A8Z4W9', '1914c58cdc614e31d66b6198c9c3240020e8fb69aaf8d813d3091379b934a93f', '2027-01-07 07:05:24', '2026-12-09 02:47:53', '2026-12-09 04:27:24', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-09 02:47:53', '2026-12-08 07:05:24', '2026-12-09 04:27:24'),
(62, 'user', 1, 1, 1, '01M9AQNQAP9XYVY3VAR0A8Z4W9', 'bbc281fe8eaace8c8af62fe2281e77d2eb8ffb9fee4b09c0fe1378aa363b3025', '2027-01-08 02:47:53', '2026-12-09 03:00:09', '2026-12-09 04:27:24', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-09 03:00:09', '2026-12-09 02:47:53', '2026-12-09 04:27:24'),
(63, 'user', 1, 1, 1, '01M9AQNQAP9XYVY3VAR0A8Z4W9', '21d86c27fb8d113e076e04feb8bba511bc987e4b5a7a94a8b513c63c70a97df1', '2027-01-08 03:00:09', '2026-12-09 03:05:28', '2026-12-09 04:27:24', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-09 03:05:28', '2026-12-09 03:00:09', '2026-12-09 04:27:24'),
(64, 'user', 1, 1, 1, '01M9AQNQAP9XYVY3VAR0A8Z4W9', 'db9a278fc206e3ee4b9ae5938dc6f9457278a5d7b1f2232555b8c95c55bb175a', '2027-01-08 03:05:28', '2026-12-09 03:25:44', '2026-12-09 04:27:24', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-09 03:25:44', '2026-12-09 03:05:28', '2026-12-09 04:27:24'),
(65, 'user', 1, 1, 1, '01M9AQNQAP9XYVY3VAR0A8Z4W9', '59f16ebebad2465ff16f7942128802e75ee2975a06edb37fba36c4bf04576c22', '2027-01-08 03:25:44', '2026-12-09 04:09:04', '2026-12-09 04:27:24', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-09 04:09:04', '2026-12-09 03:25:44', '2026-12-09 04:27:24'),
(66, 'user', 4, 1, 4, '01M9D1SR5MYYAK0SXFK737AF5N', 'cca5ad7864950b43eeeb07beec569523f7600632323db5c241da4cb01ef025c3', '2027-01-08 03:52:51', '2026-12-09 04:13:01', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-09 04:13:01', '2026-12-09 03:52:51', '2026-12-09 04:13:01'),
(67, 'user', 1, 1, 1, '01M9AQNQAP9XYVY3VAR0A8Z4W9', '09cae9551b418e7fff7d968eccd4f6f4d27e622b93a82ca174454d9e6d0e7f97', '2027-01-08 04:09:04', '2026-12-09 04:27:23', '2026-12-09 04:27:24', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-09 04:27:23', '2026-12-09 04:09:04', '2026-12-09 04:27:24'),
(68, 'user', 4, 1, 4, '01M9D1SR5MYYAK0SXFK737AF5N', 'd1ea50b43f203500b42298e61e882c2ee543f73aa92d161312fc752e45aa644e', '2027-01-08 04:13:01', '2026-12-09 04:29:48', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-09 04:29:48', '2026-12-09 04:13:01', '2026-12-09 04:29:48'),
(69, 'user', 1, 1, 1, '01M9AQNQAP9XYVY3VAR0A8Z4W9', '2236d7fb6ac5be222e994dcbb4e08de6b24cab8eec2c765f701b0e4eb560a8de', '2027-01-08 04:27:23', NULL, '2026-12-09 04:27:24', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-09 04:27:23', '2026-12-09 04:27:23', '2026-12-09 04:27:24'),
(70, 'user', 4, 1, 4, '01M9D1SR5MYYAK0SXFK737AF5N', 'faad436a31cc9338c2e3ece194fe4fbab4ba4c2193eb5ad920acb229f0a90669', '2027-01-08 04:29:48', NULL, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, 'web', '2026-12-09 04:29:48', '2026-12-09 04:29:48', '2026-12-09 04:29:48'),
(71, 'admin', 1, NULL, NULL, '01M9ASKZNPR9YK8AKD6DJHRMEH', 'fb3b1cbb6cd01d2a7799aee73be3fb6a0961ec045c37362fb5f681ed8a5552bb', '2027-01-21 04:29:49', '2026-12-22 05:33:18', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 05:33:18', '2026-12-22 04:29:50', '2026-12-22 05:33:18'),
(72, 'user', 4, 1, 4, '01MAEK5B5ATCSS9TK033D95W00', 'cc559029e3ddc209902941aaac593283b43d16bc0c54762a1205ce869478e5f2', '2027-01-21 04:31:13', '2026-12-22 05:16:44', '2026-12-22 10:51:13', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', NULL, 'web', '2026-12-22 05:16:44', '2026-12-22 04:31:13', '2026-12-22 10:51:13'),
(73, 'user', 4, 1, 4, '01MAEK6C2BQ1929XJ3AQH661GG', '5e58a2d3620898b37b6d920a07b4ad5b1eacc09bbb61356c27d3c449ea1099f2', '2027-01-21 04:31:47', NULL, '2026-12-22 04:33:19', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 04:31:47', '2026-12-22 04:31:47', '2026-12-22 04:33:19'),
(74, 'user', 2, 1, 2, '01MAEK9RD81TBSGJEHF4GQDB94', 'd28d96071daf40b15663fb8adc0f56b05a9a45374be72657f3f8b43037ec0935', '2027-01-21 04:33:38', NULL, '2026-12-22 04:48:17', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 04:33:38', '2026-12-22 04:33:38', '2026-12-22 04:48:17'),
(75, 'user', 1, 1, 1, '01MAEM4WD9P4N5E67ES3EDEFFP', '1bf281de5dc463ff3d9492529f324ebdd75348ab25dafb8f49469b5e034b13d3', '2027-01-21 04:48:27', '2026-12-22 05:04:04', '2026-12-22 05:07:06', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 05:04:04', '2026-12-22 04:48:27', '2026-12-22 05:07:06'),
(76, 'user', 1, 1, 1, '01MAEM4WD9P4N5E67ES3EDEFFP', '829d0fa043556130e57464f7dbb9e4480d63d7d50e635822d3bf814bd54e8ddd', '2027-01-21 05:04:04', NULL, '2026-12-22 05:07:06', 'logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 05:04:04', '2026-12-22 05:04:04', '2026-12-22 05:07:06'),
(77, 'user', 4, 1, 4, '01MAEN7PGQW5SKRGEAEX71XRTG', 'a0ae6928468f08a33e38f3b8196d6544481eda9c8ca5048b54c343bfad3380ce', '2027-01-21 05:07:27', '2026-12-22 05:19:42', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 05:19:42', '2026-12-22 05:07:27', '2026-12-22 05:19:42'),
(78, 'user', 4, 1, 4, '01MAEK5B5ATCSS9TK033D95W00', '8d4ecc1eed0001180e262759221fdf0f469e8ef29c5f5db15cad41b808c16aea', '2027-01-21 05:16:44', '2026-12-22 10:51:13', '2026-12-22 10:51:13', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', NULL, 'web', '2026-12-22 10:51:13', '2026-12-22 05:16:44', '2026-12-22 10:51:13'),
(79, 'user', 4, 1, 4, '01MAEN7PGQW5SKRGEAEX71XRTG', '136fc5bfb461d3b65379b11fc30c1514bee89f42b7ef4296820c3a04f8461da5', '2027-01-21 05:19:42', '2026-12-22 05:33:31', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 05:33:31', '2026-12-22 05:19:42', '2026-12-22 05:33:31'),
(80, 'admin', 1, NULL, NULL, '01M9ASKZNPR9YK8AKD6DJHRMEH', '965674e5e7cdf9cecd9cb312e50485beb75cc8af4fc7df5863541f37f7e1e3de', '2027-01-21 05:33:18', '2026-12-22 05:48:54', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 05:48:54', '2026-12-22 05:33:19', '2026-12-22 05:48:54'),
(81, 'user', 4, 1, 4, '01MAEN7PGQW5SKRGEAEX71XRTG', 'fc2ec9f8cab84e55e45ca7b13e1c156040aaeac9c65a71bb157976712611e68f', '2027-01-21 05:33:31', '2026-12-22 10:43:38', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 10:43:38', '2026-12-22 05:33:35', '2026-12-22 10:43:38'),
(82, 'admin', 1, NULL, NULL, '01M9ASKZNPR9YK8AKD6DJHRMEH', 'e2ecff1aec2703be899337cde38f60d9eed794d28dcd2e2afdb6753baa57beb2', '2027-01-21 05:48:54', '2026-12-22 05:56:34', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 05:56:34', '2026-12-22 05:48:54', '2026-12-22 05:56:34'),
(83, 'admin', 1, NULL, NULL, '01M9ASKZNPR9YK8AKD6DJHRMEH', 'b4d609821839676f76dd1f82c75cd1eebdb395b759cf4d76a4da4da52955c302', '2027-01-21 05:56:34', '2026-12-22 06:08:29', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 06:08:29', '2026-12-22 05:56:34', '2026-12-22 06:08:29'),
(84, 'admin', 1, NULL, NULL, '01M9ASKZNPR9YK8AKD6DJHRMEH', '84bc7c16ae68328c441433e3e2e93c516f78f9c7b30bfaabcae33423843ca328', '2027-01-21 06:08:29', '2026-12-22 06:15:59', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 06:15:59', '2026-12-22 06:08:29', '2026-12-22 06:15:59'),
(85, 'admin', 1, NULL, NULL, '01M9ASKZNPR9YK8AKD6DJHRMEH', '7b828cc74f20daaba0c01762db50aacf2f19ad8cfec657d9703dda7ecb360a7c', '2027-01-21 06:15:59', '2026-12-22 06:20:25', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 06:20:25', '2026-12-22 06:15:59', '2026-12-22 06:20:25'),
(86, 'admin', 1, NULL, NULL, '01M9ASKZNPR9YK8AKD6DJHRMEH', '9a4054150d7f2af070a461cc3ee8770fc28bf88aed013d570671de33848af2ec', '2027-01-21 06:20:25', '2026-12-22 10:43:41', NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 10:43:41', '2026-12-22 06:20:25', '2026-12-22 10:43:41'),
(87, 'user', 4, 1, 4, '01MAEN7PGQW5SKRGEAEX71XRTG', 'a758ae83a5c4ad669df736555cc94aa53b8c0be22458985fea23412e7bb25cb5', '2027-01-21 10:43:38', NULL, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 10:43:38', '2026-12-22 10:43:38', '2026-12-22 10:43:38'),
(88, 'admin', 1, NULL, NULL, '01M9ASKZNPR9YK8AKD6DJHRMEH', 'e3736a9ff5799bdc00a44eef59d7a7cafec7c15749e38ffbe68cd82cd9f27dee', '2027-01-21 10:43:41', NULL, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', NULL, 'web', '2026-12-22 10:43:41', '2026-12-22 10:43:41', '2026-12-22 10:43:41'),
(89, 'user', 4, 1, 4, '01MAEK5B5ATCSS9TK033D95W00', '49da41081768b9808f75c2723a9a252c1a58826110d693411b321689fa13f423', '2027-01-21 10:51:13', NULL, '2026-12-22 10:51:13', 'reuse_detected', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0', NULL, 'web', '2026-12-22 10:51:13', '2026-12-22 10:51:13', '2026-12-22 10:51:13');

-- --------------------------------------------------------

--
-- Table structure for table `refunds`
--

DROP TABLE IF EXISTS `refunds`;
CREATE TABLE IF NOT EXISTS `refunds` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `payment_id` bigint UNSIGNED NOT NULL,
  `gateway_refund_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','processed','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_by_admin_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `refunds_gateway_refund_id_unique` (`gateway_refund_id`),
  KEY `refunds_company_id_foreign` (`company_id`),
  KEY `refunds_payment_id_foreign` (`payment_id`),
  KEY `refunds_created_by_admin_id_foreign` (`created_by_admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `renewal_followups`
--

DROP TABLE IF EXISTS `renewal_followups`;
CREATE TABLE IF NOT EXISTS `renewal_followups` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `amc_renewal_id` bigint UNSIGNED NOT NULL,
  `followup_date` date NOT NULL,
  `channel` enum('call','email','whatsapp','visit','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'call',
  `outcome` text COLLATE utf8mb4_unicode_ci,
  `next_followup_date` date DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `renewal_followups_company_id_foreign` (`company_id`),
  KEY `renewal_followups_amc_renewal_id_foreign` (`amc_renewal_id`),
  KEY `renewal_followups_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
CREATE TABLE IF NOT EXISTS `roles` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_company_id_slug_unique` (`company_id`,`slug`),
  UNIQUE KEY `roles_company_id_name_unique` (`company_id`,`name`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `company_id`, `name`, `slug`, `description`, `is_system`, `created_at`, `updated_at`) VALUES
(1, 1, 'Company Admin', 'company_admin', 'Full access to the company.', 1, '2026-12-07 08:45:11', '2026-12-07 08:45:11'),
(2, 1, 'Service Manager', 'service_manager', 'Runs complaints, schedules and technicians.', 1, '2026-12-07 08:45:11', '2026-12-07 08:45:11'),
(3, 1, 'Office Employee', 'office_employee', 'Customers, contracts, renewals and quotations.', 1, '2026-12-07 08:45:11', '2026-12-07 08:45:11'),
(4, 1, 'Technician', 'technician', 'Executes assigned service visits and complaints.', 1, '2026-12-07 08:45:11', '2026-12-07 08:45:11'),
(5, 1, 'Accounts Clerk', 'accounts_clerk', NULL, 0, '2026-12-07 05:16:59', '2026-12-07 05:16:59'),
(6, 2, 'Company Admin', 'company_admin', 'Full access to the company.', 1, '2026-12-07 05:23:19', '2026-12-07 05:23:19'),
(7, 2, 'Service Manager', 'service_manager', 'Runs complaints, schedules and technicians.', 1, '2026-12-07 05:23:19', '2026-12-07 05:23:19'),
(8, 2, 'Office Employee', 'office_employee', 'Customers, contracts, renewals and quotations.', 1, '2026-12-07 05:23:19', '2026-12-07 05:23:19'),
(9, 2, 'Technician', 'technician', 'Executes assigned service visits and complaints.', 1, '2026-12-07 05:23:19', '2026-12-07 05:23:19'),
(10, 3, 'Company Admin', 'company_admin', 'Full access to the company.', 1, '2026-12-08 03:07:32', '2026-12-08 03:07:32'),
(11, 3, 'Service Manager', 'service_manager', 'Runs complaints, schedules and technicians.', 1, '2026-12-08 03:07:32', '2026-12-08 03:07:32'),
(12, 3, 'Office Employee', 'office_employee', 'Customers, contracts, renewals and quotations.', 1, '2026-12-08 03:07:32', '2026-12-08 03:07:32'),
(13, 3, 'Technician', 'technician', 'Executes assigned service visits and complaints.', 1, '2026-12-08 03:07:32', '2026-12-08 03:07:32');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` bigint UNSIGNED NOT NULL,
  `permission_id` bigint UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `role_permissions_permission_id_foreign` (`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1),
(2, 1),
(3, 1),
(5, 1),
(6, 1),
(7, 1),
(8, 1),
(10, 1),
(11, 1),
(12, 1),
(1, 2),
(2, 2),
(3, 2),
(6, 2),
(7, 2),
(8, 2),
(10, 2),
(11, 2),
(12, 2),
(1, 3),
(6, 3),
(10, 3),
(1, 4),
(6, 4),
(10, 4),
(1, 5),
(2, 5),
(3, 5),
(6, 5),
(7, 5),
(8, 5),
(10, 5),
(11, 5),
(12, 5),
(1, 6),
(6, 6),
(10, 6),
(1, 7),
(6, 7),
(10, 7),
(1, 8),
(6, 8),
(10, 8),
(1, 9),
(6, 9),
(10, 9),
(1, 10),
(2, 10),
(6, 10),
(7, 10),
(10, 10),
(11, 10),
(1, 11),
(6, 11),
(10, 11),
(1, 12),
(6, 12),
(10, 12),
(1, 13),
(6, 13),
(10, 13),
(1, 14),
(6, 14),
(10, 14),
(1, 15),
(6, 15),
(10, 15),
(1, 16),
(6, 16),
(10, 16),
(1, 17),
(6, 17),
(10, 17),
(1, 18),
(6, 18),
(10, 18),
(1, 19),
(6, 19),
(10, 19),
(1, 20),
(2, 20),
(3, 20),
(4, 20),
(6, 20),
(7, 20),
(8, 20),
(9, 20),
(10, 20),
(11, 20),
(12, 20),
(13, 20),
(1, 21),
(2, 21),
(3, 21),
(6, 21),
(7, 21),
(8, 21),
(10, 21),
(11, 21),
(12, 21),
(1, 22),
(2, 22),
(3, 22),
(6, 22),
(7, 22),
(8, 22),
(10, 22),
(11, 22),
(12, 22),
(1, 23),
(6, 23),
(10, 23),
(1, 24),
(2, 24),
(3, 24),
(6, 24),
(7, 24),
(8, 24),
(10, 24),
(11, 24),
(12, 24),
(1, 25),
(6, 25),
(10, 25),
(1, 26),
(6, 26),
(10, 26),
(1, 27),
(2, 27),
(3, 27),
(4, 27),
(6, 27),
(7, 27),
(8, 27),
(9, 27),
(10, 27),
(11, 27),
(12, 27),
(13, 27),
(1, 28),
(2, 28),
(3, 28),
(6, 28),
(7, 28),
(8, 28),
(10, 28),
(11, 28),
(12, 28),
(1, 29),
(2, 29),
(3, 29),
(6, 29),
(7, 29),
(8, 29),
(10, 29),
(11, 29),
(12, 29),
(1, 30),
(6, 30),
(10, 30),
(1, 31),
(2, 31),
(3, 31),
(4, 31),
(6, 31),
(7, 31),
(8, 31),
(9, 31),
(10, 31),
(11, 31),
(12, 31),
(13, 31),
(1, 32),
(2, 32),
(3, 32),
(6, 32),
(7, 32),
(8, 32),
(10, 32),
(11, 32),
(12, 32),
(1, 33),
(2, 33),
(3, 33),
(6, 33),
(7, 33),
(8, 33),
(10, 33),
(11, 33),
(12, 33),
(1, 34),
(6, 34),
(10, 34),
(1, 35),
(2, 35),
(3, 35),
(6, 35),
(7, 35),
(8, 35),
(10, 35),
(11, 35),
(12, 35),
(1, 36),
(2, 36),
(6, 36),
(7, 36),
(10, 36),
(11, 36),
(1, 37),
(6, 37),
(10, 37),
(1, 38),
(2, 38),
(3, 38),
(4, 38),
(6, 38),
(7, 38),
(8, 38),
(9, 38),
(10, 38),
(11, 38),
(12, 38),
(13, 38),
(1, 39),
(2, 39),
(3, 39),
(6, 39),
(7, 39),
(8, 39),
(10, 39),
(11, 39),
(12, 39),
(1, 40),
(2, 40),
(3, 40),
(6, 40),
(7, 40),
(8, 40),
(10, 40),
(11, 40),
(12, 40),
(1, 41),
(6, 41),
(10, 41),
(1, 42),
(6, 42),
(10, 42),
(1, 43),
(2, 43),
(3, 43),
(4, 43),
(6, 43),
(7, 43),
(8, 43),
(9, 43),
(10, 43),
(11, 43),
(12, 43),
(13, 43),
(1, 44),
(3, 44),
(6, 44),
(8, 44),
(10, 44),
(12, 44),
(1, 45),
(2, 45),
(3, 45),
(6, 45),
(7, 45),
(8, 45),
(10, 45),
(11, 45),
(12, 45),
(1, 46),
(6, 46),
(10, 46),
(1, 47),
(6, 47),
(10, 47),
(1, 48),
(2, 48),
(3, 48),
(6, 48),
(7, 48),
(8, 48),
(10, 48),
(11, 48),
(12, 48),
(1, 49),
(2, 49),
(3, 49),
(6, 49),
(7, 49),
(8, 49),
(10, 49),
(11, 49),
(12, 49),
(1, 50),
(6, 50),
(10, 50),
(1, 51),
(6, 51),
(10, 51),
(1, 52),
(2, 52),
(3, 52),
(4, 52),
(6, 52),
(7, 52),
(8, 52),
(9, 52),
(10, 52),
(11, 52),
(12, 52),
(13, 52),
(1, 53),
(2, 53),
(3, 53),
(6, 53),
(7, 53),
(8, 53),
(10, 53),
(11, 53),
(12, 53),
(1, 54),
(2, 54),
(4, 54),
(6, 54),
(7, 54),
(9, 54),
(10, 54),
(11, 54),
(13, 54),
(1, 55),
(6, 55),
(10, 55),
(1, 56),
(2, 56),
(6, 56),
(7, 56),
(10, 56),
(11, 56),
(1, 57),
(2, 57),
(6, 57),
(7, 57),
(10, 57),
(11, 57),
(1, 58),
(2, 58),
(6, 58),
(7, 58),
(10, 58),
(11, 58),
(1, 59),
(6, 59),
(10, 59),
(1, 60),
(2, 60),
(3, 60),
(4, 60),
(6, 60),
(7, 60),
(8, 60),
(9, 60),
(10, 60),
(11, 60),
(12, 60),
(13, 60),
(1, 61),
(2, 61),
(3, 61),
(6, 61),
(7, 61),
(8, 61),
(10, 61),
(11, 61),
(12, 61),
(1, 62),
(2, 62),
(3, 62),
(4, 62),
(6, 62),
(7, 62),
(8, 62),
(9, 62),
(10, 62),
(11, 62),
(12, 62),
(13, 62),
(1, 63),
(6, 63),
(10, 63),
(1, 64),
(2, 64),
(6, 64),
(7, 64),
(10, 64),
(11, 64),
(1, 65),
(2, 65),
(6, 65),
(7, 65),
(10, 65),
(11, 65),
(1, 66),
(2, 66),
(6, 66),
(7, 66),
(10, 66),
(11, 66),
(1, 67),
(6, 67),
(10, 67),
(1, 68),
(2, 68),
(3, 68),
(6, 68),
(7, 68),
(8, 68),
(10, 68),
(11, 68),
(12, 68),
(1, 69),
(2, 69),
(6, 69),
(7, 69),
(10, 69),
(11, 69),
(1, 70),
(6, 70),
(10, 70),
(1, 71),
(2, 71),
(3, 71),
(4, 71),
(6, 71),
(7, 71),
(8, 71),
(9, 71),
(10, 71),
(11, 71),
(12, 71),
(13, 71),
(1, 72),
(2, 72),
(6, 72),
(7, 72),
(10, 72),
(11, 72),
(1, 73),
(2, 73),
(6, 73),
(7, 73),
(10, 73),
(11, 73),
(1, 74),
(6, 74),
(10, 74),
(1, 75),
(6, 75),
(10, 75),
(1, 76),
(2, 76),
(3, 76),
(4, 76),
(6, 76),
(7, 76),
(8, 76),
(9, 76),
(10, 76),
(11, 76),
(12, 76),
(13, 76),
(1, 77),
(4, 77),
(6, 77),
(9, 77),
(10, 77),
(13, 77),
(1, 78),
(2, 78),
(6, 78),
(7, 78),
(10, 78),
(11, 78),
(1, 79),
(2, 79),
(6, 79),
(7, 79),
(10, 79),
(11, 79),
(1, 80),
(2, 80),
(3, 80),
(4, 80),
(6, 80),
(7, 80),
(8, 80),
(9, 80),
(10, 80),
(11, 80),
(12, 80),
(13, 80),
(1, 81),
(2, 81),
(3, 81),
(6, 81),
(7, 81),
(8, 81),
(10, 81),
(11, 81),
(12, 81),
(1, 82),
(3, 82),
(6, 82),
(8, 82),
(10, 82),
(12, 82),
(1, 83),
(3, 83),
(6, 83),
(8, 83),
(10, 83),
(12, 83),
(1, 84),
(6, 84),
(10, 84),
(1, 85),
(3, 85),
(6, 85),
(8, 85),
(10, 85),
(12, 85),
(1, 86),
(6, 86),
(10, 86),
(1, 87),
(2, 87),
(3, 87),
(6, 87),
(7, 87),
(8, 87),
(10, 87),
(11, 87),
(12, 87),
(1, 88),
(2, 88),
(3, 88),
(6, 88),
(7, 88),
(8, 88),
(10, 88),
(11, 88),
(12, 88),
(1, 89),
(3, 89),
(6, 89),
(8, 89),
(10, 89),
(12, 89),
(1, 90),
(6, 90),
(10, 90),
(1, 91),
(6, 91),
(10, 91),
(1, 92),
(3, 92),
(6, 92),
(8, 92),
(10, 92),
(12, 92),
(1, 93),
(3, 93),
(6, 93),
(8, 93),
(10, 93),
(12, 93),
(1, 94),
(3, 94),
(5, 94),
(6, 94),
(8, 94),
(10, 94),
(12, 94),
(1, 95),
(3, 95),
(5, 95),
(6, 95),
(8, 95),
(10, 95),
(12, 95),
(1, 96),
(5, 96),
(6, 96),
(10, 96),
(1, 97),
(5, 97),
(6, 97),
(10, 97),
(1, 98),
(3, 98),
(5, 98),
(6, 98),
(8, 98),
(10, 98),
(12, 98),
(1, 99),
(3, 99),
(5, 99),
(6, 99),
(8, 99),
(10, 99),
(12, 99),
(1, 100),
(2, 100),
(3, 100),
(4, 100),
(6, 100),
(7, 100),
(8, 100),
(9, 100),
(10, 100),
(11, 100),
(12, 100),
(13, 100),
(1, 101),
(6, 101),
(10, 101),
(1, 102),
(2, 102),
(3, 102),
(6, 102),
(7, 102),
(8, 102),
(10, 102),
(11, 102),
(12, 102),
(1, 103),
(2, 103),
(3, 103),
(6, 103),
(7, 103),
(8, 103),
(10, 103),
(11, 103),
(12, 103),
(1, 104),
(6, 104),
(10, 104),
(1, 105),
(6, 105),
(10, 105),
(1, 106),
(3, 106),
(6, 106),
(8, 106),
(10, 106),
(12, 106),
(1, 107),
(3, 107),
(6, 107),
(8, 107),
(10, 107),
(12, 107),
(1, 108),
(6, 108),
(10, 108),
(1, 109),
(6, 109),
(10, 109),
(1, 110),
(6, 110),
(10, 110),
(1, 111),
(6, 111),
(10, 111);

-- --------------------------------------------------------

--
-- Table structure for table `service_attachments`
--

DROP TABLE IF EXISTS `service_attachments`;
CREATE TABLE IF NOT EXISTS `service_attachments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `service_report_id` bigint UNSIGNED NOT NULL,
  `type` enum('before','after','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `disk` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'private',
  `path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_bytes` bigint UNSIGNED NOT NULL,
  `caption` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uploaded_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_attachments_company_id_foreign` (`company_id`),
  KEY `service_attachments_service_report_id_foreign` (`service_report_id`),
  KEY `service_attachments_uploaded_by_foreign` (`uploaded_by`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_attachments`
--

INSERT INTO `service_attachments` (`id`, `company_id`, `service_report_id`, `type`, `disk`, `path`, `mime`, `size_bytes`, `caption`, `uploaded_by`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'before', 'local', 'service/1/1/before-01MAENWDXEKNDKNPW7SPCFEHB5.webp', 'image/webp', 38400, NULL, 4, '2026-12-22 05:18:48', '2026-12-22 05:18:48'),
(2, 1, 1, 'after', 'local', 'service/1/1/after-01MAENWFBMMW16M36WV1DTN4VC.webp', 'image/webp', 39312, NULL, 4, '2026-12-22 05:18:48', '2026-12-22 05:18:48');

-- --------------------------------------------------------

--
-- Table structure for table `service_checklist_answers`
--

DROP TABLE IF EXISTS `service_checklist_answers`;
CREATE TABLE IF NOT EXISTS `service_checklist_answers` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `service_report_id` bigint UNSIGNED NOT NULL,
  `question_id` bigint UNSIGNED NOT NULL,
  `equipment_id` bigint UNSIGNED DEFAULT NULL,
  `answer_text` text COLLATE utf8mb4_unicode_ci,
  `answer_numeric` decimal(14,4) DEFAULT NULL,
  `answer_option` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_na` tinyint(1) NOT NULL DEFAULT '0',
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_checklist_answers_company_id_foreign` (`company_id`),
  KEY `service_checklist_answers_service_report_id_foreign` (`service_report_id`),
  KEY `service_checklist_answers_question_id_foreign` (`question_id`),
  KEY `service_checklist_answers_equipment_id_foreign` (`equipment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_parts_used`
--

DROP TABLE IF EXISTS `service_parts_used`;
CREATE TABLE IF NOT EXISTS `service_parts_used` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `service_report_id` bigint UNSIGNED NOT NULL,
  `equipment_id` bigint UNSIGNED DEFAULT NULL,
  `part_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `part_code` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT '1.00',
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_chargeable` tinyint(1) NOT NULL DEFAULT '0',
  `unit_price` decimal(12,2) DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_parts_used_company_id_foreign` (`company_id`),
  KEY `service_parts_used_service_report_id_foreign` (`service_report_id`),
  KEY `service_parts_used_equipment_id_foreign` (`equipment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_parts_used`
--

INSERT INTO `service_parts_used` (`id`, `company_id`, `service_report_id`, `equipment_id`, `part_name`, `part_code`, `quantity`, `unit`, `is_chargeable`, `unit_price`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, 'parts 1', NULL, '1.00', 'nos', 0, '200.00', NULL, '2026-12-22 05:18:47', '2026-12-22 05:18:47');

-- --------------------------------------------------------

--
-- Table structure for table `service_reports`
--

DROP TABLE IF EXISTS `service_reports`;
CREATE TABLE IF NOT EXISTS `service_reports` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_id` bigint UNSIGNED NOT NULL,
  `service_visit_id` bigint UNSIGNED NOT NULL,
  `report_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `checklist_version_id` bigint UNSIGNED DEFAULT NULL,
  `technician_id` bigint UNSIGNED DEFAULT NULL,
  `findings` text COLLATE utf8mb4_unicode_ci,
  `work_performed` text COLLATE utf8mb4_unicode_ci,
  `recommendations` text COLLATE utf8mb4_unicode_ci,
  `next_service_date` date DEFAULT NULL,
  `acknowledgment_method` enum('signature','otp','photo','verbal','none') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `acknowledged_by_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `revision` int UNSIGNED NOT NULL DEFAULT '1',
  `status` enum('submitted','approved','revised') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `pdf_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_reports_public_id_unique` (`public_id`),
  UNIQUE KEY `service_reports_service_visit_id_unique` (`service_visit_id`),
  UNIQUE KEY `service_reports_company_id_report_no_unique` (`company_id`,`report_no`),
  KEY `service_reports_checklist_version_id_foreign` (`checklist_version_id`),
  KEY `service_reports_technician_id_foreign` (`technician_id`),
  KEY `service_reports_approved_by_foreign` (`approved_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_reports`
--

INSERT INTO `service_reports` (`id`, `public_id`, `company_id`, `service_visit_id`, `report_no`, `checklist_version_id`, `technician_id`, `findings`, `work_performed`, `recommendations`, `next_service_date`, `acknowledgment_method`, `acknowledged_by_name`, `acknowledged_at`, `latitude`, `longitude`, `revision`, `status`, `approved_by`, `approved_at`, `pdf_path`, `created_at`, `updated_at`) VALUES
(1, '01MAENWDVHYPNGKBS5JTF35R5K', 1, 1, 'SR/2026-27/00001', NULL, 4, 'ljkaglkglgkalgklkg', 'ahkjglgjlgglk', 'lksglkglgkjglkglj', '2027-01-08', 'none', 'test', NULL, NULL, NULL, 1, 'submitted', NULL, NULL, NULL, '2026-12-22 05:18:47', '2026-12-22 05:18:47');

-- --------------------------------------------------------

--
-- Table structure for table `service_report_versions`
--

DROP TABLE IF EXISTS `service_report_versions`;
CREATE TABLE IF NOT EXISTS `service_report_versions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `service_report_id` bigint UNSIGNED NOT NULL,
  `revision` int UNSIGNED NOT NULL,
  `snapshot` json NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `revised_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_report_versions_service_report_id_revision_unique` (`service_report_id`,`revision`),
  KEY `service_report_versions_company_id_foreign` (`company_id`),
  KEY `service_report_versions_revised_by_foreign` (`revised_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_schedules`
--

DROP TABLE IF EXISTS `service_schedules`;
CREATE TABLE IF NOT EXISTS `service_schedules` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `amc_contract_id` bigint UNSIGNED NOT NULL,
  `frequency` enum('weekly','monthly','bi_monthly','quarterly','half_yearly','yearly','custom') COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_visit_date` date NOT NULL,
  `visits_count` int UNSIGNED NOT NULL,
  `custom_dates` json DEFAULT NULL,
  `default_technician_id` bigint UNSIGNED DEFAULT NULL,
  `service_type_id` bigint UNSIGNED DEFAULT NULL,
  `generated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_schedules_company_id_foreign` (`company_id`),
  KEY `service_schedules_amc_contract_id_foreign` (`amc_contract_id`),
  KEY `service_schedules_default_technician_id_foreign` (`default_technician_id`),
  KEY `service_schedules_service_type_id_foreign` (`service_type_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_schedules`
--

INSERT INTO `service_schedules` (`id`, `company_id`, `amc_contract_id`, `frequency`, `first_visit_date`, `visits_count`, `custom_dates`, `default_technician_id`, `service_type_id`, `generated_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'quarterly', '2027-02-05', 4, NULL, NULL, 5, '2026-12-22 05:06:52', '2026-12-22 05:06:52', '2026-12-22 05:06:52');

-- --------------------------------------------------------

--
-- Table structure for table `service_types`
--

DROP TABLE IF EXISTS `service_types`;
CREATE TABLE IF NOT EXISTS `service_types` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` enum('preventive','breakdown','installation','inspection','other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `default_duration_minutes` int UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_types_company_id_code_unique` (`company_id`,`code`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_types`
--

INSERT INTO `service_types` (`id`, `company_id`, `name`, `code`, `kind`, `default_duration_minutes`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 3, 'Preventive maintenance', 'PM', 'preventive', NULL, 1, '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(2, 3, 'Breakdown repair', 'BD', 'breakdown', NULL, 1, '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(3, 3, 'Installation', 'INST', 'installation', NULL, 1, '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(4, 3, 'Inspection', 'INSP', 'inspection', NULL, 1, '2026-12-08 03:07:33', '2026-12-08 03:07:33'),
(5, 1, 'test service 1', '123', 'preventive', 30, 1, '2026-12-22 05:00:39', '2026-12-22 05:00:39'),
(6, 1, 'test service 2', '456', 'breakdown', 60, 1, '2026-12-22 05:00:55', '2026-12-22 05:00:55'),
(7, 1, 'test service 3', '898', 'installation', 90, 1, '2026-12-22 05:01:30', '2026-12-22 05:01:30');

-- --------------------------------------------------------

--
-- Table structure for table `service_visits`
--

DROP TABLE IF EXISTS `service_visits`;
CREATE TABLE IF NOT EXISTS `service_visits` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_id` bigint UNSIGNED NOT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `visit_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` enum('preventive','breakdown','installation','inspection') COLLATE utf8mb4_unicode_ci NOT NULL,
  `service_schedule_id` bigint UNSIGNED DEFAULT NULL,
  `amc_contract_id` bigint UNSIGNED DEFAULT NULL,
  `complaint_id` bigint UNSIGNED DEFAULT NULL,
  `customer_id` bigint UNSIGNED NOT NULL,
  `location_id` bigint UNSIGNED DEFAULT NULL,
  `service_type_id` bigint UNSIGNED DEFAULT NULL,
  `sequence_no` int UNSIGNED DEFAULT NULL,
  `scheduled_date` date NOT NULL,
  `scheduled_time` time DEFAULT NULL,
  `status` enum('scheduled','assigned','customer_confirmed','in_progress','completed','rescheduled','cancelled','overdue','on_hold') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `technician_id` bigint UNSIGNED DEFAULT NULL,
  `customer_confirmed_at` timestamp NULL DEFAULT NULL,
  `arrived_at` timestamp NULL DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `duration_minutes` int UNSIGNED DEFAULT NULL,
  `follow_up_required` tinyint(1) NOT NULL DEFAULT '0',
  `cancellation_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idempotency_key` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_visits_public_id_unique` (`public_id`),
  UNIQUE KEY `service_visits_company_id_visit_no_unique` (`company_id`,`visit_no`),
  UNIQUE KEY `service_visits_idempotency_key_unique` (`idempotency_key`),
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
  KEY `service_visits_created_by_foreign` (`created_by`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_visits`
--

INSERT INTO `service_visits` (`id`, `public_id`, `company_id`, `branch_id`, `visit_no`, `kind`, `service_schedule_id`, `amc_contract_id`, `complaint_id`, `customer_id`, `location_id`, `service_type_id`, `sequence_no`, `scheduled_date`, `scheduled_time`, `status`, `technician_id`, `customer_confirmed_at`, `arrived_at`, `started_at`, `completed_at`, `duration_minutes`, `follow_up_required`, `cancellation_reason`, `idempotency_key`, `is_sample`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, '01M9ATDK29WRR8V9VC550BE61S', 1, NULL, 'SV/2026-27/00001', 'installation', NULL, NULL, NULL, 1, NULL, NULL, NULL, '2026-12-08', '19:00:00', 'completed', 4, NULL, '2026-12-22 05:07:43', '2026-12-22 05:07:43', '2026-12-22 05:18:48', 11, 0, NULL, NULL, 0, 1, '2026-12-08 07:05:24', '2026-12-22 05:18:48', NULL),
(2, '01MAEN6ME3K19YT2G94Q4ZFBQ5', 1, NULL, 'SV/2026-27/00002', 'preventive', 1, 1, NULL, 1, 1, 5, 1, '2027-02-05', NULL, 'scheduled', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, 1, '2026-12-22 05:06:53', '2026-12-22 05:06:53', NULL),
(3, '01MAEN6MH22CYGYBMW595AMFBD', 1, NULL, 'SV/2027-28/00001', 'preventive', 1, 1, NULL, 1, 1, 5, 2, '2027-05-05', NULL, 'scheduled', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, 1, '2026-12-22 05:06:53', '2026-12-22 05:06:53', NULL),
(4, '01MAEN6MJ71DH9R0M13MF03PS4', 1, NULL, 'SV/2027-28/00002', 'preventive', 1, 1, NULL, 1, 1, 5, 3, '2027-08-05', NULL, 'scheduled', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, 1, '2026-12-22 05:06:53', '2026-12-22 05:06:53', NULL),
(5, '01MAEN6MKDP19Y94R44D4W0GK1', 1, NULL, 'SV/2027-28/00003', 'preventive', 1, 1, NULL, 1, 1, 5, 4, '2027-11-05', NULL, 'scheduled', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, 1, '2026-12-22 05:06:53', '2026-12-22 05:06:53', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `service_visit_assignments`
--

DROP TABLE IF EXISTS `service_visit_assignments`;
CREATE TABLE IF NOT EXISTS `service_visit_assignments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `service_visit_id` bigint UNSIGNED NOT NULL,
  `technician_id` bigint UNSIGNED NOT NULL,
  `assigned_by` bigint UNSIGNED DEFAULT NULL,
  `assigned_at` timestamp NULL DEFAULT NULL,
  `unassigned_at` timestamp NULL DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `service_visit_assignments_company_id_foreign` (`company_id`),
  KEY `service_visit_assignments_service_visit_id_foreign` (`service_visit_id`),
  KEY `service_visit_assignments_technician_id_foreign` (`technician_id`),
  KEY `service_visit_assignments_assigned_by_foreign` (`assigned_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_visit_assignments`
--

INSERT INTO `service_visit_assignments` (`id`, `company_id`, `service_visit_id`, `technician_id`, `assigned_by`, `assigned_at`, `unassigned_at`, `note`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 4, 1, '2026-12-08 07:05:38', NULL, 'test', '2026-12-08 07:05:38', '2026-12-08 07:05:38');

-- --------------------------------------------------------

--
-- Table structure for table `service_visit_equipment`
--

DROP TABLE IF EXISTS `service_visit_equipment`;
CREATE TABLE IF NOT EXISTS `service_visit_equipment` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `service_visit_id` bigint UNSIGNED NOT NULL,
  `equipment_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_visit_equipment_service_visit_id_equipment_id_unique` (`service_visit_id`,`equipment_id`),
  KEY `service_visit_equipment_company_id_foreign` (`company_id`),
  KEY `service_visit_equipment_equipment_id_foreign` (`equipment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_visit_equipment`
--

INSERT INTO `service_visit_equipment` (`id`, `company_id`, `service_visit_id`, `equipment_id`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 1, '2026-12-22 05:06:53', '2026-12-22 05:06:53'),
(2, 1, 3, 1, '2026-12-22 05:06:53', '2026-12-22 05:06:53'),
(3, 1, 4, 1, '2026-12-22 05:06:53', '2026-12-22 05:06:53'),
(4, 1, 5, 1, '2026-12-22 05:06:53', '2026-12-22 05:06:53');

-- --------------------------------------------------------

--
-- Table structure for table `service_visit_status_logs`
--

DROP TABLE IF EXISTS `service_visit_status_logs`;
CREATE TABLE IF NOT EXISTS `service_visit_status_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `service_visit_id` bigint UNSIGNED NOT NULL,
  `from_status` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_date` date DEFAULT NULL,
  `new_date` date DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `changed_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `service_visit_status_logs_company_id_foreign` (`company_id`),
  KEY `service_visit_status_logs_service_visit_id_foreign` (`service_visit_id`),
  KEY `service_visit_status_logs_changed_by_foreign` (`changed_by`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_visit_status_logs`
--

INSERT INTO `service_visit_status_logs` (`id`, `company_id`, `service_visit_id`, `from_status`, `to_status`, `old_date`, `new_date`, `reason`, `changed_by`, `created_at`) VALUES
(1, 1, 1, NULL, 'scheduled', NULL, '2026-12-08', 'test', 1, '2026-12-08 07:05:24'),
(2, 1, 1, 'scheduled', 'assigned', NULL, NULL, 'test', 1, '2026-12-08 07:05:38'),
(3, 1, 1, NULL, 'overdue', NULL, NULL, 'Not completed on the planned date', NULL, '2026-12-09 02:48:00'),
(4, 1, 2, NULL, 'scheduled', NULL, '2027-02-05', 'Visit created', 1, '2026-12-22 05:06:53'),
(5, 1, 3, NULL, 'scheduled', NULL, '2027-05-05', 'Visit created', 1, '2026-12-22 05:06:53'),
(6, 1, 4, NULL, 'scheduled', NULL, '2027-08-05', 'Visit created', 1, '2026-12-22 05:06:53'),
(7, 1, 5, NULL, 'scheduled', NULL, '2027-11-05', 'Visit created', 1, '2026-12-22 05:06:53'),
(8, 1, 1, 'overdue', 'in_progress', NULL, NULL, 'Started', 4, '2026-12-22 05:07:43'),
(9, 1, 1, 'in_progress', 'completed', NULL, NULL, 'Report SR/2026-27/00001 submitted', 4, '2026-12-22 05:18:48');

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

DROP TABLE IF EXISTS `subscriptions`;
CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `plan_id` bigint UNSIGNED NOT NULL,
  `plan_price_id` bigint UNSIGNED DEFAULT NULL,
  `status` enum('trial','active','expiring_soon','payment_pending','payment_failed','grace_period','expired','cancelled','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'trial',
  `starts_on` date NOT NULL,
  `paid_through` date NOT NULL,
  `grace_until` date DEFAULT NULL,
  `auto_renew` tinyint(1) NOT NULL DEFAULT '0',
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `limits_snapshot` json DEFAULT NULL,
  `features_snapshot` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscriptions_company_id_status_index` (`company_id`,`status`),
  KEY `subscriptions_paid_through_index` (`paid_through`),
  KEY `subscriptions_plan_id_foreign` (`plan_id`),
  KEY `subscriptions_plan_price_id_foreign` (`plan_price_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `company_id`, `plan_id`, `plan_price_id`, `status`, `starts_on`, `paid_through`, `grace_until`, `auto_renew`, `cancelled_at`, `limits_snapshot`, `features_snapshot`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, 'trial', '2026-12-01', '2026-12-31', NULL, 0, NULL, '{\"staff\": 2, \"branches\": 1, \"customers\": 25, \"equipment\": 50, \"storage_mb\": 512, \"active_amcs\": 50, \"technicians\": -1, \"notifications_per_month\": 100}', '[\"customers\", \"equipment\", \"amc_contracts\", \"service_reminders\", \"basic_scheduling\", \"basic_reports\", \"technician_portal\", \"digital_service_report\", \"complaints\", \"technician_assignment\"]', '2026-12-07 08:45:11', '2026-12-07 08:45:11'),
(2, 2, 1, NULL, 'trial', '2026-12-08', '2026-12-21', NULL, 0, NULL, '{\"staff\": 2, \"branches\": 1, \"customers\": 25, \"equipment\": 50, \"storage_mb\": 512, \"active_amcs\": 50, \"technicians\": -1, \"notifications_per_month\": 100}', '[\"customers\", \"equipment\", \"amc_contracts\", \"service_reminders\", \"basic_scheduling\", \"basic_reports\", \"technician_portal\", \"digital_service_report\", \"complaints\", \"technician_assignment\"]', '2026-12-08 03:04:46', '2026-12-08 03:04:46'),
(3, 3, 1, 3, 'active', '2026-12-08', '2027-12-07', '2027-12-14', 0, NULL, '{\"staff\": 2, \"branches\": 1, \"customers\": 500, \"equipment\": 500, \"storage_mb\": 1024, \"active_amcs\": 100, \"technicians\": -1}', '[\"amc_contracts\", \"basic_reports\", \"basic_scheduling\", \"customers\", \"digital_service_report\", \"equipment\", \"service_reminders\", \"technician_portal\"]', '2026-12-08 03:08:07', '2026-12-08 03:36:07');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_invoices`
--

DROP TABLE IF EXISTS `subscription_invoices`;
CREATE TABLE IF NOT EXISTS `subscription_invoices` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `payment_id` bigint UNSIGNED DEFAULT NULL,
  `invoice_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_date` date NOT NULL,
  `financial_year` varchar(9) COLLATE utf8mb4_unicode_ci NOT NULL,
  `billing_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `billing_gstin` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `billing_address` json DEFAULT NULL,
  `place_of_supply` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_state` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `taxable_value` decimal(12,2) NOT NULL,
  `cgst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sgst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `igst` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_tax` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL,
  `payment_status` enum('paid','unpaid','refunded','partially_refunded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `pdf_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_invoices_invoice_no_unique` (`invoice_no`),
  KEY `subscription_invoices_company_id_invoice_date_index` (`company_id`,`invoice_date`),
  KEY `subscription_invoices_payment_id_foreign` (`payment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_invoices`
--

INSERT INTO `subscription_invoices` (`id`, `company_id`, `payment_id`, `invoice_no`, `invoice_date`, `financial_year`, `billing_name`, `billing_gstin`, `billing_address`, `place_of_supply`, `supplier_state`, `taxable_value`, `cgst`, `sgst`, `igst`, `total_tax`, `discount`, `total_amount`, `payment_status`, `pdf_path`, `created_at`, `updated_at`) VALUES
(1, 3, 1, 'AI/SAAS/2026-27/00001', '2026-12-08', '2026-27', 'Apollo Infotech', NULL, '{\"city\": \"Ahmedabad\", \"line1\": \"1, anurag flat,\", \"line2\": \"Bhairavnath Cross Road, Maninagar\", \"state\": \"Gujarat\", \"country\": \"IN\", \"pincode\": \"380060\"}', '24', '24', '6771.19', '609.41', '609.40', '0.00', '1218.81', '0.00', '7990.00', 'paid', NULL, '2026-12-08 03:36:07', '2026-12-08 03:36:07');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_invoice_items`
--

DROP TABLE IF EXISTS `subscription_invoice_items`;
CREATE TABLE IF NOT EXISTS `subscription_invoice_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint UNSIGNED NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sac_code` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` int UNSIGNED NOT NULL DEFAULT '1',
  `taxable_value` decimal(12,2) NOT NULL,
  `tax_rate` decimal(5,2) NOT NULL,
  `tax_amount` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscription_invoice_items_invoice_id_foreign` (`invoice_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_invoice_items`
--

INSERT INTO `subscription_invoice_items` (`id`, `invoice_id`, `description`, `sac_code`, `quantity`, `taxable_value`, `tax_rate`, `tax_amount`, `total`, `created_at`, `updated_at`) VALUES
(1, 1, 'Apollo AMC Starter plan — Annual subscription (08 Dec 2026 to 07 Dec 2027)', '998314', 1, '6771.19', '18.00', '1218.81', '7990.00', '2026-12-08 03:36:07', '2026-12-08 03:36:07');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_items`
--

DROP TABLE IF EXISTS `subscription_items`;
CREATE TABLE IF NOT EXISTS `subscription_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `subscription_id` bigint UNSIGNED NOT NULL,
  `addon_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int UNSIGNED NOT NULL DEFAULT '1',
  `unit_price` decimal(12,2) NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscription_items_company_id_foreign` (`company_id`),
  KEY `subscription_items_subscription_id_foreign` (`subscription_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_orders`
--

DROP TABLE IF EXISTS `subscription_orders`;
CREATE TABLE IF NOT EXISTS `subscription_orders` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_id` bigint UNSIGNED NOT NULL,
  `plan_price_id` bigint UNSIGNED NOT NULL,
  `coupon_id` bigint UNSIGNED DEFAULT NULL,
  `purpose` enum('new','renewal','upgrade','addon') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `gateway` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'razorpay',
  `gateway_order_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `list_price` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `amount` decimal(12,2) NOT NULL,
  `taxable_amount` decimal(12,2) NOT NULL,
  `tax_amount` decimal(12,2) NOT NULL,
  `tax_rate` decimal(5,2) NOT NULL,
  `auto_renew` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('created','attempted','paid','failed','cancelled','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'created',
  `idempotency_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_orders_public_id_unique` (`public_id`),
  UNIQUE KEY `subscription_orders_idempotency_key_unique` (`idempotency_key`),
  UNIQUE KEY `subscription_orders_gateway_order_id_unique` (`gateway_order_id`),
  KEY `subscription_orders_company_id_status_index` (`company_id`,`status`),
  KEY `subscription_orders_plan_price_id_foreign` (`plan_price_id`),
  KEY `subscription_orders_coupon_id_foreign` (`coupon_id`),
  KEY `subscription_orders_created_by_foreign` (`created_by`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_orders`
--

INSERT INTO `subscription_orders` (`id`, `public_id`, `company_id`, `plan_price_id`, `coupon_id`, `purpose`, `gateway`, `gateway_order_id`, `currency`, `list_price`, `discount`, `amount`, `taxable_amount`, `tax_amount`, `tax_rate`, `auto_renew`, `status`, `idempotency_key`, `paid_at`, `created_by`, `created_at`, `updated_at`) VALUES
(1, '01M9AD2WF73X975ME6BVXA3HXA', 3, 3, NULL, 'new', 'razorpay', NULL, 'INR', '7990.00', '0.00', '7990.00', '6771.19', '1218.81', '18.00', 0, 'created', '01M9AD2WEYYZ7WC8KBJ2P9V81K', NULL, 6, '2026-12-08 03:12:22', '2026-12-08 03:12:22'),
(2, '01M9AD4EKSZF5RKTM2YRPYC6Y5', 3, 3, NULL, 'new', 'razorpay', NULL, 'INR', '7990.00', '0.00', '7990.00', '6771.19', '1218.81', '18.00', 0, 'created', '01M9AD4EKH3K0ZY5WEZBJ9AJEV', NULL, 6, '2026-12-08 03:13:13', '2026-12-08 03:13:13'),
(3, '01M9AD4YPRZ2NXAKGSJV0J28MP', 3, 6, NULL, 'new', 'razorpay', NULL, 'INR', '14990.00', '0.00', '14990.00', '12703.39', '2286.61', '18.00', 0, 'created', '01M9AD4YPETXYK085EP0R2S67Q', NULL, 6, '2026-12-08 03:13:29', '2026-12-08 03:13:29'),
(4, '01M9AD59V26KYWRW81625SWJ3W', 3, 6, NULL, 'new', 'razorpay', NULL, 'INR', '14990.00', '0.00', '14990.00', '12703.39', '2286.61', '18.00', 0, 'created', '01M9AD59TK6VZSAXA4GRST1MAF', NULL, 6, '2026-12-08 03:13:41', '2026-12-08 03:13:41'),
(5, '01M9ADJBCK0F6EW6N75BWCNJ8Y', 3, 6, NULL, 'new', 'razorpay', NULL, 'INR', '14990.00', '0.00', '14990.00', '12703.39', '2286.61', '18.00', 0, 'created', '01M9ADJBC6DKNWC7EJZ6HPS18G', NULL, 6, '2026-12-08 03:20:48', '2026-12-08 03:20:48'),
(6, '01M9ADNRFCCQVX5GK338V6D2R2', 3, 6, NULL, 'new', 'razorpay', NULL, 'INR', '14990.00', '0.00', '14990.00', '12703.39', '2286.61', '18.00', 0, 'created', '01M9ADNREZW0B4V9R4DZRCHZ4T', NULL, 6, '2026-12-08 03:22:40', '2026-12-08 03:22:40'),
(7, '01M9AE7SXSFKJFKNGHXZGNPAJY', 3, 3, NULL, 'new', 'razorpay', NULL, 'INR', '7990.00', '0.00', '7990.00', '6771.19', '1218.81', '18.00', 0, 'created', '01M9AE7SXHAQ3A75WRXXS00P6Z', NULL, 6, '2026-12-08 03:32:31', '2026-12-08 03:32:31'),
(8, '01M9AEATX4X56XZXVE9VYJTQ04', 3, 6, NULL, 'new', 'razorpay', 'order_U9UpqVIPseLSqt', 'INR', '14990.00', '0.00', '14990.00', '12703.39', '2286.61', '18.00', 0, 'attempted', '01M9AEATX1CBSADFHDH8XBQETG', NULL, 6, '2026-12-08 03:34:11', '2026-12-08 03:34:11'),
(9, '01M9AEB9BQYPETCVJW1SSWD0N6', 3, 3, NULL, 'new', 'razorpay', 'order_U9Uq6beWG1e60A', 'INR', '7990.00', '0.00', '7990.00', '6771.19', '1218.81', '18.00', 0, 'paid', '01M9AEB9BNQK1GYR0MG7GNKSYS', '2026-12-08 03:36:07', 6, '2026-12-08 03:34:25', '2026-12-08 03:36:07');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_payments`
--

DROP TABLE IF EXISTS `subscription_payments`;
CREATE TABLE IF NOT EXISTS `subscription_payments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `gateway_payment_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gateway_signature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `method` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `status` enum('authorized','captured','failed','refunded','partially_refunded') COLLATE utf8mb4_unicode_ci NOT NULL,
  `failure_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `captured_at` timestamp NULL DEFAULT NULL,
  `raw` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_payments_gateway_payment_id_unique` (`gateway_payment_id`),
  KEY `subscription_payments_company_id_status_index` (`company_id`,`status`),
  KEY `subscription_payments_order_id_foreign` (`order_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_payments`
--

INSERT INTO `subscription_payments` (`id`, `company_id`, `order_id`, `gateway_payment_id`, `gateway_signature`, `method`, `amount`, `currency`, `status`, `failure_reason`, `captured_at`, `raw`, `created_at`, `updated_at`) VALUES
(1, 3, 9, 'pay_U9UrOE7ZFgjVLP', 'c98d3e8024b404595b3c618bc1352bbd9428da90b18b1df2f3693c343f1123ba', 'card', '7990.00', 'INR', 'captured', NULL, '2026-12-08 03:36:07', '{\"id\": \"pay_U9UrOE7ZFgjVLP\", \"fee\": 18856, \"tax\": 2876, \"vpa\": null, \"bank\": null, \"card\": {\"id\": \"card_U9UrOU4HjRkiJM\", \"emi\": false, \"name\": \"\", \"type\": \"debit\", \"last4\": \"1007\", \"entity\": \"card\", \"issuer\": \"DCBL\", \"network\": \"Visa\", \"sub_type\": \"consumer\", \"token_iin\": \"410028000\", \"international\": false}, \"email\": \"dev5.apolloinfotech@gmail.com\", \"notes\": {\"plan\": \"starter\", \"cycle\": \"annual\", \"company\": \"01M9ACT1EBSHSW0FMJQZ1GB944\"}, \"amount\": 799000, \"entity\": \"payment\", \"method\": \"card\", \"status\": \"captured\", \"wallet\": null, \"card_id\": \"card_U9UrOU4HjRkiJM\", \"contact\": \"+919824773136\", \"captured\": true, \"currency\": \"INR\", \"order_id\": \"order_U9Uq6beWG1e60A\", \"created_at\": 1796720739, \"error_code\": null, \"error_step\": null, \"invoice_id\": null, \"description\": \"Apollo AMC Starter — Annual (GST incl.)\", \"error_reason\": null, \"error_source\": null, \"acquirer_data\": {\"auth_code\": \"371268\"}, \"international\": false, \"refund_status\": null, \"amount_refunded\": 0, \"error_description\": null}', '2026-12-08 03:36:07', '2026-12-08 03:36:07');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_renewal_logs`
--

DROP TABLE IF EXISTS `subscription_renewal_logs`;
CREATE TABLE IF NOT EXISTS `subscription_renewal_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `subscription_id` bigint UNSIGNED NOT NULL,
  `action` enum('reminder_sent','renewed','auto_renew_charged','auto_renew_failed','expired','grace_started','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_paid_through` date DEFAULT NULL,
  `to_paid_through` date DEFAULT NULL,
  `order_id` bigint UNSIGNED DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `subscription_renewal_logs_company_id_foreign` (`company_id`),
  KEY `subscription_renewal_logs_subscription_id_foreign` (`subscription_id`),
  KEY `subscription_renewal_logs_order_id_foreign` (`order_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_renewal_logs`
--

INSERT INTO `subscription_renewal_logs` (`id`, `company_id`, `subscription_id`, `action`, `from_paid_through`, `to_paid_through`, `order_id`, `notes`, `created_at`) VALUES
(1, 3, 3, 'renewed', '2026-12-07', '2027-12-07', 9, 'new via razorpay', '2026-12-08 03:36:07');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_usage`
--

DROP TABLE IF EXISTS `subscription_usage`;
CREATE TABLE IF NOT EXISTS `subscription_usage` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `metric` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `used` int NOT NULL DEFAULT '0',
  `period_start` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_usage_company_id_metric_period_start_unique` (`company_id`,`metric`,`period_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` json DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `system_settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `key`, `value`, `description`, `created_at`, `updated_at`) VALUES
(7, 'trial', '{\"days\": 7, \"limits\": {\"staff\": 2, \"branches\": 1, \"customers\": 25, \"equipment\": 50, \"storage_mb\": 512, \"active_amcs\": 50, \"technicians\": -1, \"notifications_per_month\": 100}, \"features\": [\"customers\", \"equipment\", \"amc_contracts\", \"service_reminders\", \"basic_scheduling\", \"basic_reports\", \"technician_portal\", \"digital_service_report\", \"complaints\", \"technician_assignment\"], \"plan_code\": \"starter\"}', 'Free trial duration, limits and features', '2026-12-07 05:00:15', '2026-12-07 05:04:37'),
(8, 'subscription_grace_period_days', '7', 'Days of read-only grace after expiry (to be confirmed)', '2026-12-07 05:00:15', '2026-12-07 05:00:15'),
(9, 'subscription_reminder_days', '[15, 7, 3, 1, 0]', 'Days before expiry to send renewal reminders', '2026-12-07 05:00:15', '2026-12-07 05:00:15'),
(10, 'amc_expiry_windows', '[7, 15, 30, 60, 90]', 'Renewal pipeline windows (days)', '2026-12-07 05:00:15', '2026-12-07 05:00:15'),
(11, 'data_retention_days_after_expiry', '180', 'Days company data is retained after subscription expiry', '2026-12-07 05:00:15', '2026-12-07 05:00:15'),
(12, 'apollo_billing', '{\"gstin\": null, \"address\": null, \"sac_code\": \"998314\", \"legal_name\": \"Apollo Infotech\", \"state_code\": \"24\", \"invoice_prefix\": \"AI/SAAS\"}', 'Apollo Infotech SaaS billing identity (confirm GSTIN/state with accounts)', '2026-12-07 05:00:15', '2026-12-07 05:04:37');

-- --------------------------------------------------------

--
-- Table structure for table `tax_settings`
--

DROP TABLE IF EXISTS `tax_settings`;
CREATE TABLE IF NOT EXISTS `tax_settings` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rate` decimal(5,2) NOT NULL,
  `cgst_rate` decimal(5,2) NOT NULL,
  `sgst_rate` decimal(5,2) NOT NULL,
  `igst_rate` decimal(5,2) NOT NULL,
  `sac_code` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state_code` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tax_settings_company_id_foreign` (`company_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tax_settings`
--

INSERT INTO `tax_settings` (`id`, `company_id`, `name`, `rate`, `cgst_rate`, `sgst_rate`, `igst_rate`, `sac_code`, `state_code`, `is_default`, `created_at`, `updated_at`) VALUES
(1, NULL, 'GST 18%', '18.00', '9.00', '9.00', '18.00', '998314', '24', 1, '2026-12-07 08:45:02', '2026-12-07 08:45:02');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `mobile_verified_at` timestamp NULL DEFAULT NULL,
  `status` enum('active','disabled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `token_version` int UNSIGNED NOT NULL DEFAULT '1',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_mobile_index` (`mobile`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `mobile`, `password`, `email_verified_at`, `mobile_verified_at`, `status`, `token_version`, `last_login_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Demo Owner', 'owner@demo.apolloamc.test', '9800000001', '$2y$12$79wmp9lilxgFNVzGZDjere2I6nCAWqwWyTqGUfoIxjaDVuLWRPjgy', '2026-01-01 00:00:00', NULL, 'active', 1, '2026-12-22 04:48:27', '2026-12-07 08:45:11', '2026-12-22 04:48:27', NULL),
(2, 'Demo Manager', 'manager@demo.apolloamc.test', '9800000002', '$2y$12$TqN0BeocifcJiD9FWF5U2OYMfMYXsKHGuUkGPVKnbvzcM3szhnexa', '2026-01-01 00:00:00', NULL, 'active', 1, '2026-12-22 04:33:38', '2026-12-07 08:45:11', '2026-12-22 04:33:38', NULL),
(3, 'Demo Office', 'office@demo.apolloamc.test', '9800000003', '$2y$12$cr05RyFzzszeBPpIf0T17.r89vZvBye8zuGxKxCWG0JmgVz2DSofK', '2026-01-01 00:00:00', NULL, 'active', 1, NULL, '2026-12-07 08:45:11', '2026-12-07 08:45:11', NULL),
(4, 'Demo Technician', 'tech@demo.apolloamc.test', '9800000004', '$2y$12$oKE38T5LplVcueZ6t46x7eZwtryq25Z1rOyh520vGpKRj1Zp9WWIa', '2026-01-01 00:00:00', NULL, 'active', 1, '2026-12-22 05:07:27', '2026-12-07 08:45:11', '2026-12-22 05:07:27', NULL),
(5, 'Your Name', 'you@yourcompany.com', NULL, '$2y$12$QW0EXzKhp3tvWNmv0izxGuMhTBTX7OBkQ.8z8iF43Ww6vUdi41rwm', '2026-12-07 05:23:18', NULL, 'active', 1, NULL, '2026-12-07 05:23:19', '2026-12-07 05:23:19', NULL),
(6, 'Prerna Parekh', 'dev5.apolloinfotech@gmail.com', '9824773136', '$2y$12$ReOh0Lr2Xwk3OYkcTW5Jl.gOOVy3Z0CvDBj/2QNJ72ISM9qXLgZ3W', '2026-12-08 03:08:07', NULL, 'active', 1, '2026-12-08 03:08:19', '2026-12-08 03:07:32', '2026-12-08 03:08:19', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `warranties`
--

DROP TABLE IF EXISTS `warranties`;
CREATE TABLE IF NOT EXISTS `warranties` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `equipment_id` bigint UNSIGNED NOT NULL,
  `provider` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `terms` text COLLATE utf8mb4_unicode_ci,
  `document_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','expiring','expired','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `warranties_company_id_expiry_date_index` (`company_id`,`expiry_date`),
  KEY `warranties_company_id_status_index` (`company_id`,`status`),
  KEY `warranties_equipment_id_foreign` (`equipment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `warranties`
--

INSERT INTO `warranties` (`id`, `company_id`, `equipment_id`, `provider`, `start_date`, `expiry_date`, `terms`, `document_path`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 1, 'dealer', '2026-12-21', '2027-12-22', NULL, NULL, 'active', '2026-12-22 05:04:18', '2026-12-22 05:04:18', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `warranty_claims`
--

DROP TABLE IF EXISTS `warranty_claims`;
CREATE TABLE IF NOT EXISTS `warranty_claims` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED NOT NULL,
  `warranty_id` bigint UNSIGNED NOT NULL,
  `complaint_id` bigint UNSIGNED DEFAULT NULL,
  `claim_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `claim_date` date NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('submitted','approved','rejected','completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `resolution` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `warranty_claims_company_id_foreign` (`company_id`),
  KEY `warranty_claims_warranty_id_foreign` (`warranty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_message_logs`
--

DROP TABLE IF EXISTS `whatsapp_message_logs`;
CREATE TABLE IF NOT EXISTS `whatsapp_message_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `notification_log_id` bigint UNSIGNED DEFAULT NULL,
  `to_phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direction` enum('outbound','inbound') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'outbound',
  `status` enum('queued','sent','delivered','read','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `provider_message_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cost` decimal(10,4) NOT NULL DEFAULT '0.0000',
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `billable` tinyint(1) NOT NULL DEFAULT '1',
  `error` text COLLATE utf8mb4_unicode_ci,
  `payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `whatsapp_message_logs_provider_message_id_unique` (`provider_message_id`),
  KEY `whatsapp_message_logs_company_id_created_at_index` (`company_id`,`created_at`),
  KEY `whatsapp_message_logs_notification_log_id_foreign` (`notification_log_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `amc_contracts`
--
ALTER TABLE `amc_contracts`
  ADD CONSTRAINT `amc_contracts_amc_type_id_foreign` FOREIGN KEY (`amc_type_id`) REFERENCES `amc_types` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `amc_contracts_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `amc_contracts_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `amc_contracts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `amc_contracts_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `amc_contracts_renewed_from_id_foreign` FOREIGN KEY (`renewed_from_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `amc_contracts_service_manager_id_foreign` FOREIGN KEY (`service_manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `amc_contract_documents`
--
ALTER TABLE `amc_contract_documents`
  ADD CONSTRAINT `amc_contract_documents_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `amc_contract_documents_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `amc_contract_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `amc_contract_equipment`
--
ALTER TABLE `amc_contract_equipment`
  ADD CONSTRAINT `amc_contract_equipment_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `amc_contract_equipment_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `amc_contract_equipment_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `amc_contract_equipment_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `customer_locations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `amc_contract_equipment_overlap_approved_by_foreign` FOREIGN KEY (`overlap_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `amc_renewals`
--
ALTER TABLE `amc_renewals`
  ADD CONSTRAINT `amc_renewals_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `amc_renewals_assigned_user_id_foreign` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `amc_renewals_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `amc_renewals_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `amc_renewals_renewed_contract_id_foreign` FOREIGN KEY (`renewed_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `amc_types`
--
ALTER TABLE `amc_types`
  ADD CONSTRAINT `amc_types_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `branches`
--
ALTER TABLE `branches`
  ADD CONSTRAINT `branches_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `checklist_questions`
--
ALTER TABLE `checklist_questions`
  ADD CONSTRAINT `checklist_questions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `checklist_questions_version_id_foreign` FOREIGN KEY (`version_id`) REFERENCES `checklist_template_versions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `checklist_templates`
--
ALTER TABLE `checklist_templates`
  ADD CONSTRAINT `checklist_templates_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `checklist_templates_equipment_category_id_foreign` FOREIGN KEY (`equipment_category_id`) REFERENCES `equipment_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `checklist_templates_service_type_id_foreign` FOREIGN KEY (`service_type_id`) REFERENCES `service_types` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `checklist_template_versions`
--
ALTER TABLE `checklist_template_versions`
  ADD CONSTRAINT `checklist_template_versions_checklist_template_id_foreign` FOREIGN KEY (`checklist_template_id`) REFERENCES `checklist_templates` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `checklist_template_versions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `checklist_template_versions_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `company_memberships`
--
ALTER TABLE `company_memberships`
  ADD CONSTRAINT `company_memberships_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `company_memberships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `company_settings`
--
ALTER TABLE `company_settings`
  ADD CONSTRAINT `company_settings_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `complaints_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `complaints_assigned_technician_id_foreign` FOREIGN KEY (`assigned_technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `complaints_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `complaints_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `complaints_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `complaints_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `complaints_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `complaints_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `customer_locations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `complaint_assignments`
--
ALTER TABLE `complaint_assignments`
  ADD CONSTRAINT `complaint_assignments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `complaint_assignments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `complaint_assignments_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `complaint_assignments_technician_id_foreign` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `complaint_attachments`
--
ALTER TABLE `complaint_attachments`
  ADD CONSTRAINT `complaint_attachments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `complaint_attachments_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `complaint_attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `complaint_status_logs`
--
ALTER TABLE `complaint_status_logs`
  ADD CONSTRAINT `complaint_status_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `complaint_status_logs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `complaint_status_logs_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `customers_assigned_user_id_foreign` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customers_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_contacts`
--
ALTER TABLE `customer_contacts`
  ADD CONSTRAINT `customer_contacts_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_contacts_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_invoices`
--
ALTER TABLE `customer_invoices`
  ADD CONSTRAINT `customer_invoices_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customer_invoices_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customer_invoices_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_invoices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customer_invoices_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `customer_invoices_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_invoice_items`
--
ALTER TABLE `customer_invoice_items`
  ADD CONSTRAINT `customer_invoice_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_invoice_items_customer_invoice_id_foreign` FOREIGN KEY (`customer_invoice_id`) REFERENCES `customer_invoices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_invoice_items_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_locations`
--
ALTER TABLE `customer_locations`
  ADD CONSTRAINT `customer_locations_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_locations_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_payments`
--
ALTER TABLE `customer_payments`
  ADD CONSTRAINT `customer_payments_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customer_payments_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customer_payments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customer_payments_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `customer_payments_customer_invoice_id_foreign` FOREIGN KEY (`customer_invoice_id`) REFERENCES `customer_invoices` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customer_payments_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_signatures`
--
ALTER TABLE `customer_signatures`
  ADD CONSTRAINT `customer_signatures_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_signatures_service_report_id_foreign` FOREIGN KEY (`service_report_id`) REFERENCES `service_reports` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `device_tokens`
--
ALTER TABLE `device_tokens`
  ADD CONSTRAINT `device_tokens_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `device_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `email_verification_tokens`
--
ALTER TABLE `email_verification_tokens`
  ADD CONSTRAINT `email_verification_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `equipment`
--
ALTER TABLE `equipment`
  ADD CONSTRAINT `equipment_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `equipment_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `equipment_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `equipment_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `equipment_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `equipment_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `equipment_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `customer_locations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `equipment_categories`
--
ALTER TABLE `equipment_categories`
  ADD CONSTRAINT `equipment_categories_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `equipment_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `equipment_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `equipment_custom_fields`
--
ALTER TABLE `equipment_custom_fields`
  ADD CONSTRAINT `equipment_custom_fields_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `equipment_categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `equipment_custom_fields_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `equipment_custom_field_values`
--
ALTER TABLE `equipment_custom_field_values`
  ADD CONSTRAINT `equipment_custom_field_values_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `equipment_custom_field_values_custom_field_id_foreign` FOREIGN KEY (`custom_field_id`) REFERENCES `equipment_custom_fields` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `equipment_custom_field_values_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `equipment_documents`
--
ALTER TABLE `equipment_documents`
  ADD CONSTRAINT `equipment_documents_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `equipment_documents_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `equipment_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `equipment_qr_codes`
--
ALTER TABLE `equipment_qr_codes`
  ADD CONSTRAINT `equipment_qr_codes_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `equipment_qr_codes_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `export_jobs`
--
ALTER TABLE `export_jobs`
  ADD CONSTRAINT `export_jobs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `import_jobs`
--
ALTER TABLE `import_jobs`
  ADD CONSTRAINT `import_jobs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `import_jobs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `membership_roles`
--
ALTER TABLE `membership_roles`
  ADD CONSTRAINT `membership_roles_membership_id_foreign` FOREIGN KEY (`membership_id`) REFERENCES `company_memberships` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `membership_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notification_logs`
--
ALTER TABLE `notification_logs`
  ADD CONSTRAINT `notification_logs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notification_logs_notification_id_foreign` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notification_preferences`
--
ALTER TABLE `notification_preferences`
  ADD CONSTRAINT `notification_preferences_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notification_preferences_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notification_templates`
--
ALTER TABLE `notification_templates`
  ADD CONSTRAINT `notification_templates_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `number_sequences`
--
ALTER TABLE `number_sequences`
  ADD CONSTRAINT `number_sequences_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payment_mandates`
--
ALTER TABLE `payment_mandates`
  ADD CONSTRAINT `payment_mandates_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payment_mandates_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `plan_features`
--
ALTER TABLE `plan_features`
  ADD CONSTRAINT `plan_features_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `plan_limits`
--
ALTER TABLE `plan_limits`
  ADD CONSTRAINT `plan_limits_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `plan_prices`
--
ALTER TABLE `plan_prices`
  ADD CONSTRAINT `plan_prices_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quotations`
--
ALTER TABLE `quotations`
  ADD CONSTRAINT `quotations_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `quotations_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `quotations_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quotations_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `quotations_converted_contract_id_foreign` FOREIGN KEY (`converted_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `quotations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `quotations_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `quotation_items`
--
ALTER TABLE `quotation_items`
  ADD CONSTRAINT `quotation_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quotation_items_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `quotation_items_quotation_id_foreign` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `refunds`
--
ALTER TABLE `refunds`
  ADD CONSTRAINT `refunds_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `refunds_created_by_admin_id_foreign` FOREIGN KEY (`created_by_admin_id`) REFERENCES `platform_admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `refunds_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `subscription_payments` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `renewal_followups`
--
ALTER TABLE `renewal_followups`
  ADD CONSTRAINT `renewal_followups_amc_renewal_id_foreign` FOREIGN KEY (`amc_renewal_id`) REFERENCES `amc_renewals` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `renewal_followups_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `renewal_followups_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `roles`
--
ALTER TABLE `roles`
  ADD CONSTRAINT `roles_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_attachments`
--
ALTER TABLE `service_attachments`
  ADD CONSTRAINT `service_attachments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_attachments_service_report_id_foreign` FOREIGN KEY (`service_report_id`) REFERENCES `service_reports` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `service_checklist_answers`
--
ALTER TABLE `service_checklist_answers`
  ADD CONSTRAINT `service_checklist_answers_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_checklist_answers_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_checklist_answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `checklist_questions` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `service_checklist_answers_service_report_id_foreign` FOREIGN KEY (`service_report_id`) REFERENCES `service_reports` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_parts_used`
--
ALTER TABLE `service_parts_used`
  ADD CONSTRAINT `service_parts_used_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_parts_used_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_parts_used_service_report_id_foreign` FOREIGN KEY (`service_report_id`) REFERENCES `service_reports` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_reports`
--
ALTER TABLE `service_reports`
  ADD CONSTRAINT `service_reports_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_reports_checklist_version_id_foreign` FOREIGN KEY (`checklist_version_id`) REFERENCES `checklist_template_versions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_reports_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_reports_service_visit_id_foreign` FOREIGN KEY (`service_visit_id`) REFERENCES `service_visits` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `service_reports_technician_id_foreign` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `service_report_versions`
--
ALTER TABLE `service_report_versions`
  ADD CONSTRAINT `service_report_versions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_report_versions_revised_by_foreign` FOREIGN KEY (`revised_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_report_versions_service_report_id_foreign` FOREIGN KEY (`service_report_id`) REFERENCES `service_reports` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_schedules`
--
ALTER TABLE `service_schedules`
  ADD CONSTRAINT `service_schedules_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_schedules_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_schedules_default_technician_id_foreign` FOREIGN KEY (`default_technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_schedules_service_type_id_foreign` FOREIGN KEY (`service_type_id`) REFERENCES `service_types` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `service_types`
--
ALTER TABLE `service_types`
  ADD CONSTRAINT `service_types_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_visits`
--
ALTER TABLE `service_visits`
  ADD CONSTRAINT `service_visits_amc_contract_id_foreign` FOREIGN KEY (`amc_contract_id`) REFERENCES `amc_contracts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_visits_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_visits_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_visits_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_visits_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_visits_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `service_visits_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `customer_locations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_visits_service_schedule_id_foreign` FOREIGN KEY (`service_schedule_id`) REFERENCES `service_schedules` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_visits_service_type_id_foreign` FOREIGN KEY (`service_type_id`) REFERENCES `service_types` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_visits_technician_id_foreign` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `service_visit_assignments`
--
ALTER TABLE `service_visit_assignments`
  ADD CONSTRAINT `service_visit_assignments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_visit_assignments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_visit_assignments_service_visit_id_foreign` FOREIGN KEY (`service_visit_id`) REFERENCES `service_visits` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_visit_assignments_technician_id_foreign` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `service_visit_equipment`
--
ALTER TABLE `service_visit_equipment`
  ADD CONSTRAINT `service_visit_equipment_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_visit_equipment_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `service_visit_equipment_service_visit_id_foreign` FOREIGN KEY (`service_visit_id`) REFERENCES `service_visits` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `service_visit_status_logs`
--
ALTER TABLE `service_visit_status_logs`
  ADD CONSTRAINT `service_visit_status_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_visit_status_logs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_visit_status_logs_service_visit_id_foreign` FOREIGN KEY (`service_visit_id`) REFERENCES `service_visits` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `subscriptions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `subscriptions_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `subscriptions_plan_price_id_foreign` FOREIGN KEY (`plan_price_id`) REFERENCES `plan_prices` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `subscription_invoices`
--
ALTER TABLE `subscription_invoices`
  ADD CONSTRAINT `subscription_invoices_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `subscription_invoices_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `subscription_payments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `subscription_invoice_items`
--
ALTER TABLE `subscription_invoice_items`
  ADD CONSTRAINT `subscription_invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `subscription_invoices` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscription_items`
--
ALTER TABLE `subscription_items`
  ADD CONSTRAINT `subscription_items_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `subscription_items_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscription_orders`
--
ALTER TABLE `subscription_orders`
  ADD CONSTRAINT `subscription_orders_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `subscription_orders_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscription_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscription_orders_plan_price_id_foreign` FOREIGN KEY (`plan_price_id`) REFERENCES `plan_prices` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  ADD CONSTRAINT `subscription_payments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `subscription_payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `subscription_orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscription_renewal_logs`
--
ALTER TABLE `subscription_renewal_logs`
  ADD CONSTRAINT `subscription_renewal_logs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `subscription_renewal_logs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `subscription_orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscription_renewal_logs_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscription_usage`
--
ALTER TABLE `subscription_usage`
  ADD CONSTRAINT `subscription_usage_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tax_settings`
--
ALTER TABLE `tax_settings`
  ADD CONSTRAINT `tax_settings_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `warranties`
--
ALTER TABLE `warranties`
  ADD CONSTRAINT `warranties_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `warranties_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `warranty_claims`
--
ALTER TABLE `warranty_claims`
  ADD CONSTRAINT `warranty_claims_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `warranty_claims_warranty_id_foreign` FOREIGN KEY (`warranty_id`) REFERENCES `warranties` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `whatsapp_message_logs`
--
ALTER TABLE `whatsapp_message_logs`
  ADD CONSTRAINT `whatsapp_message_logs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `whatsapp_message_logs_notification_log_id_foreign` FOREIGN KEY (`notification_log_id`) REFERENCES `notification_logs` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
