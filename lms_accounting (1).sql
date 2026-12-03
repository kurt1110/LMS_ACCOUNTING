-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 30, 2026 at 06:01 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lms_accounting`
--

-- --------------------------------------------------------

--
-- Table structure for table `account_mappings`
--

CREATE TABLE `account_mappings` (
  `id` int(10) UNSIGNED NOT NULL,
  `event_key` varchar(60) NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `description` varchar(160) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `account_mappings`
--

INSERT INTO `account_mappings` (`id`, `event_key`, `account_id`, `description`) VALUES
(1, 'cash', 3, 'Cash/Bank for receipts and disbursements'),
(2, 'loans_receivable', 4, 'Loans receivable'),
(3, 'interest_receivable', 5, 'Interest receivable'),
(4, 'penalty_receivable', 6, 'Penalty receivable'),
(5, 'interest_income', 13, 'Interest income'),
(6, 'penalty_income', 14, 'Penalty income'),
(7, 'fee_income', 15, 'Processing fee income');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(40) NOT NULL,
  `entity` varchar(80) NOT NULL,
  `entity_id` varchar(40) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `entity`, `entity_id`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES
(1, NULL, 'login', 'auth', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.144.0 Chrome/150.0.7871.250 Electron/43.8.3 Safari/537.36', '{\"email\":\"admin@lms.local\",\"success\":false}', '2026-11-25 17:59:55'),
(2, 1, 'login', 'auth', '1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.144.0 Chrome/150.0.7871.250 Electron/43.8.3 Safari/537.36', '{\"success\":true}', '2026-11-25 18:00:02'),
(3, NULL, 'login', 'auth', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"email\":\"admin@lms.local\",\"success\":false}', '2026-11-25 18:18:22'),
(4, 1, 'login', 'auth', '1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"success\":true}', '2026-11-25 18:18:38'),
(5, 1, 'create', 'user', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', NULL, '2026-11-25 18:21:27'),
(6, 1, 'logout', 'auth', '1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', NULL, '2026-11-25 18:21:34'),
(7, 5, 'login', 'auth', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"success\":true}', '2026-11-25 18:21:45'),
(8, 1, 'login', 'auth', '1', '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.21996.1', '{\"success\":true}', '2026-11-25 20:17:01'),
(9, 1, 'login', 'auth', '1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"success\":true}', '2026-11-25 20:56:01'),
(10, 1, 'logout', 'auth', '1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', NULL, '2026-11-25 20:57:04'),
(11, 5, 'login', 'auth', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"success\":true}', '2026-11-25 20:57:17'),
(12, 5, 'logout', 'auth', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', NULL, '2026-11-25 21:01:37'),
(13, 1, 'login', 'auth', '1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"success\":true}', '2026-11-25 21:02:03'),
(14, 1, 'login', 'auth', '1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"success\":true}', '2026-11-25 21:03:35'),
(15, 1, 'delete', 'user', '5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', NULL, '2026-11-25 21:04:34'),
(16, 1, 'update', 'role', '3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', NULL, '2026-11-25 21:04:48'),
(17, 1, 'logout', 'auth', '1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', NULL, '2026-11-25 21:08:40'),
(18, 1, 'login', 'auth', '1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36', '{\"success\":true}', '2026-11-25 21:12:55'),
(19, NULL, 'login', 'auth', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"email\":\"admin@lms.local\",\"success\":false}', '2026-11-25 21:17:44'),
(20, NULL, 'login', 'auth', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"email\":\"admin@lms.local\",\"success\":false}', '2026-11-25 21:18:19'),
(21, NULL, 'login', 'auth', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"email\":\"admin@lms.local\",\"success\":false}', '2026-11-25 21:18:20'),
(22, NULL, 'login', 'auth', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"email\":\"admin@lms.local\",\"success\":false}', '2026-11-25 21:18:20'),
(23, NULL, 'login', 'auth', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"email\":\"admin@lms.local\",\"success\":false}', '2026-11-25 21:18:21'),
(24, NULL, 'login', 'auth', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"email\":\"admin@lms.local\",\"success\":false}', '2026-11-25 21:18:21'),
(25, NULL, 'login', 'auth', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"email\":\"admin@lms.local\",\"success\":false}', '2026-11-25 21:18:35'),
(26, NULL, 'login', 'auth', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"email\":\"admin@lms.local\",\"success\":false}', '2026-11-25 21:18:35'),
(27, 1, 'login', 'auth', '1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36', '{\"success\":true}', '2026-11-25 21:18:53');

-- --------------------------------------------------------

--
-- Table structure for table `chart_of_accounts`
--

CREATE TABLE `chart_of_accounts` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(160) NOT NULL,
  `type` enum('asset','liability','equity','income','expense') NOT NULL,
  `parent_id` int(10) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chart_of_accounts`
--

INSERT INTO `chart_of_accounts` (`id`, `code`, `name`, `type`, `parent_id`, `is_active`, `is_system`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, '1000', 'Assets', 'asset', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(2, '1100', 'Cash on Hand', 'asset', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(3, '1110', 'Cash in Bank', 'asset', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(4, '1200', 'Loans Receivable', 'asset', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(5, '1210', 'Interest Receivable', 'asset', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(6, '1220', 'Penalty Receivable', 'asset', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(7, '2000', 'Liabilities', 'liability', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(8, '2100', 'Accounts Payable', 'liability', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(9, '3000', 'Equity', 'equity', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(10, '3100', 'Owner\'s Capital', 'equity', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(11, '3200', 'Retained Earnings', 'equity', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(12, '4000', 'Income', 'income', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(13, '4100', 'Interest Income', 'income', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(14, '4200', 'Penalty Income', 'income', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(15, '4300', 'Processing Fee Income', 'income', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(16, '5000', 'Expenses', 'expense', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL),
(17, '5100', 'Operating Expenses', 'expense', NULL, 1, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(160) NOT NULL,
  `address` text DEFAULT NULL,
  `contact` varchar(40) DEFAULT NULL,
  `tin` varchar(30) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`id`, `full_name`, `address`, `contact`, `tin`, `email`, `status`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Juan Dela Cruz', 'Blk 5 Lot 12, Quezon City', '09171234567', '123-456-789-000', 'juan@example.com', 'active', '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `interest_accruals`
--

CREATE TABLE `interest_accruals` (
  `id` int(10) UNSIGNED NOT NULL,
  `loan_id` int(10) UNSIGNED NOT NULL,
  `accrual_date` date NOT NULL,
  `amount` decimal(18,2) NOT NULL,
  `journal_entry_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `settled_amount` decimal(18,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `journal_entries`
--

CREATE TABLE `journal_entries` (
  `id` int(10) UNSIGNED NOT NULL,
  `entry_no` varchar(30) NOT NULL,
  `entry_date` date NOT NULL,
  `description` varchar(255) NOT NULL,
  `source_type` enum('manual','lms') NOT NULL DEFAULT 'manual',
  `source_ref` varchar(80) DEFAULT NULL,
  `status` enum('draft','posted','queued') NOT NULL DEFAULT 'posted',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `journal_lines`
--

CREATE TABLE `journal_lines` (
  `id` int(10) UNSIGNED NOT NULL,
  `journal_entry_id` int(10) UNSIGNED NOT NULL,
  `account_id` int(10) UNSIGNED NOT NULL,
  `debit` decimal(18,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(18,2) NOT NULL DEFAULT 0.00,
  `loan_id` int(10) UNSIGNED DEFAULT NULL,
  `client_id` int(10) UNSIGNED DEFAULT NULL,
  `memo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

CREATE TABLE `loans` (
  `id` int(10) UNSIGNED NOT NULL,
  `loan_no` varchar(30) NOT NULL,
  `client_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `principal` decimal(18,2) NOT NULL,
  `interest_rate` decimal(8,4) NOT NULL,
  `interest_method` enum('declining_balance','flat_rate','simple_interest') NOT NULL,
  `payment_frequency` enum('monthly','weekly') NOT NULL,
  `term` int(10) UNSIGNED NOT NULL,
  `processing_fee` decimal(18,2) NOT NULL DEFAULT 0.00,
  `penalty_rate` decimal(8,4) NOT NULL DEFAULT 0.0000,
  `status` enum('draft','submitted','approved','rejected','disbursed','closed','written_off') NOT NULL DEFAULT 'draft',
  `reject_reason` text DEFAULT NULL,
  `application_date` date NOT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `approved_by` int(10) UNSIGNED DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `disbursed_at` date DEFAULT NULL,
  `closed_at` date DEFAULT NULL,
  `writeoff_at` date DEFAULT NULL,
  `remaining_principal` decimal(18,2) NOT NULL DEFAULT 0.00,
  `accrued_interest` decimal(18,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `disbursed_amount` decimal(18,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loan_payments`
--

CREATE TABLE `loan_payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `loan_id` int(10) UNSIGNED NOT NULL,
  `payment_no` varchar(30) NOT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(18,2) NOT NULL,
  `method` varchar(40) NOT NULL DEFAULT 'cash',
  `notes` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loan_payment_allocations`
--

CREATE TABLE `loan_payment_allocations` (
  `id` int(10) UNSIGNED NOT NULL,
  `payment_id` int(10) UNSIGNED NOT NULL,
  `schedule_id` int(10) UNSIGNED DEFAULT NULL,
  `alloc_type` enum('fee','interest','principal','penalty') NOT NULL,
  `amount` decimal(18,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loan_products`
--

CREATE TABLE `loan_products` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(160) NOT NULL,
  `interest_rate` decimal(8,4) NOT NULL,
  `interest_method` enum('declining_balance','flat_rate','simple_interest') NOT NULL,
  `payment_frequency` enum('monthly','weekly') NOT NULL DEFAULT 'monthly',
  `default_term` int(10) UNSIGNED NOT NULL,
  `processing_fee` decimal(18,2) NOT NULL DEFAULT 0.00,
  `penalty_rate` decimal(8,4) NOT NULL DEFAULT 0.0000,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loan_products`
--

INSERT INTO `loan_products` (`id`, `name`, `interest_rate`, `interest_method`, `payment_frequency`, `default_term`, `processing_fee`, `penalty_rate`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Standard Salary Loan', 12.0000, 'declining_balance', 'monthly', 12, 0.00, 5.0000, 1, '2026-11-25 17:43:57', '2026-11-25 17:43:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `loan_schedules`
--

CREATE TABLE `loan_schedules` (
  `id` int(10) UNSIGNED NOT NULL,
  `loan_id` int(10) UNSIGNED NOT NULL,
  `installment_no` int(10) UNSIGNED NOT NULL,
  `due_date` date NOT NULL,
  `principal_due` decimal(18,2) NOT NULL,
  `interest_due` decimal(18,2) NOT NULL,
  `total_due` decimal(18,2) NOT NULL,
  `principal_paid` decimal(18,2) NOT NULL DEFAULT 0.00,
  `interest_paid` decimal(18,2) NOT NULL DEFAULT 0.00,
  `status` enum('upcoming','partial','paid','overdue') NOT NULL DEFAULT 'upcoming'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(80) NOT NULL,
  `name` varchar(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `slug`, `name`) VALUES
(1, 'users.manage', 'Manage users'),
(2, 'settings.manage', 'Manage settings'),
(3, 'audit.view', 'View audit logs'),
(4, 'lms.manage', 'Manage LMS records'),
(5, 'lms.view', 'View LMS'),
(6, 'accounting.manage', 'Manage accounting'),
(7, 'accounting.view', 'View accounting'),
(8, 'reports.view', 'View reports'),
(9, 'reports.export', 'Export reports'),
(10, 'lms.approve', 'Approve, reject, disburse, and write off loans'),
(11, 'roles.manage', 'Manage roles and permissions');

-- --------------------------------------------------------

--
-- Table structure for table `rate_limits`
--

CREATE TABLE `rate_limits` (
  `id` bigint(20) NOT NULL,
  `identifier` varchar(150) NOT NULL,
  `action` varchar(50) NOT NULL,
  `attempted_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rate_limit_hits`
--

CREATE TABLE `rate_limit_hits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `identifier` varchar(80) NOT NULL,
  `window_start` datetime NOT NULL,
  `hits` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rate_limit_hits`
--

INSERT INTO `rate_limit_hits` (`id`, `identifier`, `window_start`, `hits`) VALUES
(1, 'ip:127.0.0.1', '2026-11-26 02:54:00', 2),
(2, 'ip:127.0.0.1', '2026-11-26 02:58:00', 2),
(3, 'ip:::1', '2026-11-26 02:59:00', 22),
(4, 'ip:::1', '2026-11-26 03:00:00', 30),
(5, 'u:1', '2026-11-26 03:00:00', 10),
(6, 'ip:::1', '2026-11-26 03:17:00', 12),
(7, 'ip:::1', '2026-11-26 03:18:00', 54),
(8, 'u:1', '2026-11-26 03:18:00', 42),
(9, 'u:1', '2026-11-26 03:19:00', 44),
(10, 'ip:::1', '2026-11-26 03:19:00', 44),
(11, 'u:1', '2026-11-26 03:20:00', 30),
(12, 'ip:::1', '2026-11-26 03:20:00', 30),
(13, 'u:1', '2026-11-26 03:21:00', 5),
(14, 'ip:::1', '2026-11-26 03:21:00', 63),
(15, 'u:5', '2026-11-26 03:21:00', 46),
(16, 'u:5', '2026-11-26 03:22:00', 74),
(17, 'ip:::1', '2026-11-26 03:22:00', 74),
(18, 'u:5', '2026-11-26 03:43:00', 16),
(19, 'ip:::1', '2026-11-26 03:43:00', 16),
(20, 'u:5', '2026-11-26 03:44:00', 36),
(21, 'ip:::1', '2026-11-26 03:44:00', 36),
(22, 'u:5', '2026-11-26 04:00:00', 8),
(23, 'ip:::1', '2026-11-26 04:00:00', 21),
(24, 'u:1', '2026-11-26 04:00:00', 3),
(25, 'u:5', '2026-11-26 04:13:00', 6),
(26, 'ip:::1', '2026-11-26 04:13:00', 6),
(27, 'ip:::1', '2026-11-26 04:17:00', 22),
(28, 'u:5', '2026-11-26 04:17:00', 6),
(29, 'ip:127.0.0.1', '2026-11-26 04:56:00', 2),
(31, 'ip:127.0.0.1', '2026-11-26 05:16:00', 1),
(32, 'ip:127.0.0.1', '2026-11-26 05:17:00', 3),
(34, 'u:1', '2026-11-26 05:17:00', 1),
(36, 'ip:::1', '2026-11-26 05:21:00', 6),
(42, 'ip:::1', '2026-11-26 05:22:00', 4),
(46, 'u:5', '2026-11-26 05:54:00', 3),
(47, 'ip:::1', '2026-11-26 05:54:00', 4),
(53, 'ip:::1', '2026-11-26 05:56:00', 66),
(55, 'u:1', '2026-11-26 05:56:00', 64),
(183, 'u:1', '2026-11-26 05:57:00', 1),
(184, 'ip:::1', '2026-11-26 05:57:00', 37),
(191, 'u:5', '2026-11-26 05:57:00', 30),
(251, 'u:5', '2026-11-26 06:01:00', 23),
(252, 'ip:::1', '2026-11-26 06:01:00', 27),
(301, 'ip:::1', '2026-11-26 06:02:00', 122),
(303, 'u:1', '2026-11-26 06:02:00', 122),
(545, 'u:1', '2026-11-26 06:03:00', 50),
(546, 'ip:::1', '2026-11-26 06:03:00', 50),
(645, 'u:1', '2026-11-26 06:04:00', 14),
(646, 'ip:::1', '2026-11-26 06:04:00', 14),
(673, 'u:1', '2026-11-26 06:08:00', 1),
(674, 'ip:::1', '2026-11-26 06:08:00', 5),
(679, 'ip:::1', '2026-11-26 06:11:00', 8),
(687, 'ip:::1', '2026-11-26 06:12:00', 17),
(694, 'u:1', '2026-11-26 06:12:00', 10),
(714, 'u:1', '2026-11-26 06:13:00', 22),
(715, 'ip:::1', '2026-11-26 06:13:00', 22),
(758, 'u:1', '2026-11-26 06:15:00', 8),
(759, 'ip:::1', '2026-11-26 06:15:00', 16),
(782, 'ip:::1', '2026-11-26 06:17:00', 2),
(784, 'ip:::1', '2026-11-26 06:18:00', 26),
(800, 'u:1', '2026-11-26 06:18:00', 10),
(820, 'u:1', '2026-11-26 07:05:00', 3),
(821, 'ip:::1', '2026-11-26 07:05:00', 8);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `slug` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `slug`) VALUES
(1, 'Super Admin', 'super_admin'),
(2, 'Administrator', 'administrator'),
(3, 'Loan Officer', 'loan_officer'),
(4, 'Accountant', 'accountant'),
(5, 'Viewer', 'viewer'),
(6, 'Super Admin', '');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int(10) UNSIGNED NOT NULL,
  `permission_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(1, 8),
(1, 9),
(1, 10),
(1, 11),
(2, 1),
(2, 2),
(2, 3),
(2, 4),
(2, 5),
(2, 6),
(2, 7),
(2, 8),
(2, 9),
(2, 10),
(3, 4),
(3, 5),
(3, 8),
(3, 9),
(4, 6),
(4, 7),
(4, 8),
(4, 9),
(5, 5),
(5, 7),
(5, 8);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('accounting_enabled', '1'),
('allocation_order', 'fee,interest,principal,penalty'),
('company_address', '123 Ayala Avenue, Makati City, Metro Manila'),
('company_name', 'Bayanihan Lending Corp.'),
('company_tin', '000-123-456-000'),
('default_currency', 'PHP'),
('fiscal_year_start', '01-01'),
('lms_enabled', '1'),
('session_timeout_minutes', '30');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `role_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('active','inactive','trial') NOT NULL DEFAULT 'active',
  `trial_expires_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role_id`, `name`, `email`, `password`, `status`, `trial_expires_at`, `last_login_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'Super Admin', 'admin@lms.local', '$2y$10$AEEkFsE9iKkAzA09BzoRt.aqYLqUzCHHe4jiFzfgviLidwMFWF2HO', 'active', NULL, '2026-11-25 21:18:53', '2026-11-25 17:43:57', '2026-11-25 21:18:53', NULL),
(2, 3, 'Loan Officer', 'officer@lms.local', '$2y$10$cl62vEWA2k3tHbny2fBKW.ZMeLz0cnYLslUSLMfEw44gIwLy/jXB6', 'active', NULL, NULL, '2026-11-25 17:43:57', '2026-11-25 17:43:58', NULL),
(3, 4, 'Accountant', 'accountant@lms.local', '$2y$10$bZzsO5Gns9.LpxL2H4jhuuzoL6MEXRtxI7bUFWPTiC7eDHo4IjmWm', 'active', NULL, NULL, '2026-11-25 17:43:57', '2026-11-25 17:43:58', NULL),
(4, 5, 'Viewer', 'viewer@lms.local', '$2y$10$.Ge/PnNrJqHzQ44DUMT7c.S2RWhxWfxpfQLh1lgZP0KwjMe9spNX2', 'active', NULL, NULL, '2026-11-25 17:43:57', '2026-11-25 17:43:58', NULL),
(5, 5, 'sam', 'sample@example.com', '$2y$10$Cl2nlAIbHGcCtEqv6OblWO4GfeOQSCtG.RvWWwE/fzmTiP1.yWJmi', 'inactive', NULL, '2026-11-25 20:57:17', '2026-11-25 18:21:27', '2026-11-25 21:04:34', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `account_mappings`
--
ALTER TABLE `account_mappings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `event_key` (`event_key`),
  ADD KEY `fk_map_acct` (`account_id`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_user` (`user_id`),
  ADD KEY `idx_audit_created` (`created_at`);

--
-- Indexes for table `chart_of_accounts`
--
ALTER TABLE `chart_of_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `fk_coa_parent` (`parent_id`);

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_client_name` (`full_name`);

--
-- Indexes for table `interest_accruals`
--
ALTER TABLE `interest_accruals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_acc_loan` (`loan_id`,`accrual_date`);

--
-- Indexes for table `journal_entries`
--
ALTER TABLE `journal_entries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `entry_no` (`entry_no`),
  ADD UNIQUE KEY `idx_je_source` (`source_type`,`source_ref`),
  ADD KEY `idx_je_date` (`entry_date`);

--
-- Indexes for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_jl_account` (`account_id`),
  ADD KEY `idx_jl_loan` (`loan_id`),
  ADD KEY `fk_jl_je` (`journal_entry_id`),
  ADD KEY `idx_jl_client` (`client_id`);

--
-- Indexes for table `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `loan_no` (`loan_no`),
  ADD KEY `idx_loans_client` (`client_id`),
  ADD KEY `idx_loans_status` (`status`),
  ADD KEY `fk_loans_product` (`product_id`);

--
-- Indexes for table `loan_payments`
--
ALTER TABLE `loan_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_no` (`payment_no`),
  ADD KEY `idx_pay_loan` (`loan_id`),
  ADD KEY `idx_pay_date` (`payment_date`);

--
-- Indexes for table `loan_payment_allocations`
--
ALTER TABLE `loan_payment_allocations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_alloc_pay` (`payment_id`);

--
-- Indexes for table `loan_products`
--
ALTER TABLE `loan_products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `loan_schedules`
--
ALTER TABLE `loan_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sched_loan` (`loan_id`),
  ADD KEY `idx_sched_due` (`due_date`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `rate_limits`
--
ALTER TABLE `rate_limits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `rate_limits_lookup_idx` (`identifier`,`action`,`attempted_at`);

--
-- Indexes for table `rate_limit_hits`
--
ALTER TABLE `rate_limit_hits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_rl` (`identifier`,`window_start`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `fk_rp_perm` (`permission_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_users_role` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `account_mappings`
--
ALTER TABLE `account_mappings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `chart_of_accounts`
--
ALTER TABLE `chart_of_accounts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `interest_accruals`
--
ALTER TABLE `interest_accruals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `journal_entries`
--
ALTER TABLE `journal_entries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `journal_lines`
--
ALTER TABLE `journal_lines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loans`
--
ALTER TABLE `loans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loan_payments`
--
ALTER TABLE `loan_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loan_payment_allocations`
--
ALTER TABLE `loan_payment_allocations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loan_products`
--
ALTER TABLE `loan_products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `loan_schedules`
--
ALTER TABLE `loan_schedules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `rate_limits`
--
ALTER TABLE `rate_limits`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rate_limit_hits`
--
ALTER TABLE `rate_limit_hits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=831;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `account_mappings`
--
ALTER TABLE `account_mappings`
  ADD CONSTRAINT `fk_map_acct` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`);

--
-- Constraints for table `chart_of_accounts`
--
ALTER TABLE `chart_of_accounts`
  ADD CONSTRAINT `fk_coa_parent` FOREIGN KEY (`parent_id`) REFERENCES `chart_of_accounts` (`id`);

--
-- Constraints for table `interest_accruals`
--
ALTER TABLE `interest_accruals`
  ADD CONSTRAINT `fk_acc_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`);

--
-- Constraints for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD CONSTRAINT `fk_jl_acct` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`),
  ADD CONSTRAINT `fk_jl_je` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`);

--
-- Constraints for table `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `fk_loans_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`),
  ADD CONSTRAINT `fk_loans_product` FOREIGN KEY (`product_id`) REFERENCES `loan_products` (`id`);

--
-- Constraints for table `loan_payments`
--
ALTER TABLE `loan_payments`
  ADD CONSTRAINT `fk_pay_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`);

--
-- Constraints for table `loan_payment_allocations`
--
ALTER TABLE `loan_payment_allocations`
  ADD CONSTRAINT `fk_alloc_pay` FOREIGN KEY (`payment_id`) REFERENCES `loan_payments` (`id`);

--
-- Constraints for table `loan_schedules`
--
ALTER TABLE `loan_schedules`
  ADD CONSTRAINT `fk_sched_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`);

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`),
  ADD CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
