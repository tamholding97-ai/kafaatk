-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Feb 19, 2026 at 08:50 AM
-- Server version: 8.4.4
-- PHP Version: 8.4.5

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `codecanyon_hrm`
--

-- --------------------------------------------------------

--
-- Table structure for table `addon_settings`
--

CREATE TABLE `addon_settings` (
  `id` bigint UNSIGNED NOT NULL,
  `module` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `has_permission` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `value` longtext COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `input_info` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date` date DEFAULT NULL,
  `start_time` time NOT NULL DEFAULT '00:00:00',
  `appointment_with` bigint UNSIGNED NOT NULL,
  `add_attendee` tinyint(1) NOT NULL DEFAULT '0',
  `attendee_member_ids` json DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','approved','completed','rejected','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `appointment_notes`
--

CREATE TABLE `appointment_notes` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `appointment_id` bigint UNSIGNED NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendances`
--

CREATE TABLE `attendances` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `check_in` timestamp NULL DEFAULT NULL,
  `check_out` timestamp NULL DEFAULT NULL,
  `stay_time` time DEFAULT NULL,
  `worked_time` time DEFAULT NULL,
  `break_time` time DEFAULT NULL,
  `over_time` time DEFAULT NULL,
  `late_duration` time DEFAULT NULL,
  `early_exit_duration` time DEFAULT NULL,
  `checkin_status` enum('on_time','late') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `checkout_status` enum('left_timely','left_early','left_later','auto_check_out') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `check_in_info` json DEFAULT NULL,
  `check_out_info` json DEFAULT NULL,
  `attendance_log` json DEFAULT NULL,
  `duty_schedule_id` bigint UNSIGNED DEFAULT NULL,
  `status` enum('check_in','break','check_out') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'check_in',
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `check_in_image` json DEFAULT NULL,
  `check_out_image` json DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance_configurations`
--

CREATE TABLE `attendance_configurations` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `time_zone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attendance_method` json DEFAULT NULL,
  `weekends` json DEFAULT NULL,
  `is_free_ip` tinyint(1) NOT NULL DEFAULT '0',
  `is_free_location` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_configurations`
--

INSERT INTO `attendance_configurations` (`id`, `user_id`, `time_zone`, `attendance_method`, `weekends`, `is_free_ip`, `is_free_location`, `created_at`, `updated_at`) VALUES
(1, 1, 'Asia/Dhaka', '[\"normal_attendance\", \"qr_based_attendance\"]', '[\"saturday\", \"sunday\"]', 1, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(2, 2, 'Asia/Dhaka', '[\"normal_attendance\", \"qr_based_attendance\"]', '[\"saturday\", \"sunday\"]', 1, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(3, 3, 'Asia/Dhaka', '[\"normal_attendance\", \"qr_based_attendance\"]', '[\"saturday\", \"sunday\"]', 1, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(4, 4, 'Asia/Dhaka', '[\"normal_attendance\", \"qr_based_attendance\"]', '[\"saturday\", \"sunday\"]', 1, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(5, 5, 'Asia/Dhaka', '[\"normal_attendance\", \"qr_based_attendance\"]', '[\"saturday\", \"sunday\"]', 1, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54');

-- --------------------------------------------------------

--
-- Table structure for table `awards`
--

CREATE TABLE `awards` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `award_type_id` bigint UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','hold','executed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `show_popup` tinyint(1) NOT NULL DEFAULT '1',
  `expire_date` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `award_types`
--

CREATE TABLE `award_types` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `duration` double DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci,
  `badge` json DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `branches`
--

CREATE TABLE `branches` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_id` bigint UNSIGNED NOT NULL,
  `image` json DEFAULT NULL,
  `is_main` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `branches`
--

INSERT INTO `branches` (`id`, `name`, `address`, `phone`, `email`, `company_id`, `image`, `is_main`, `status`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 'Head Office', 'Unknown Street, Texas, USA', '01234567890', 'headoffice@gmail.test', 1, NULL, 1, 'active', NULL, '2026-02-19 02:49:53', '2026-02-19 02:49:53');

-- --------------------------------------------------------

--
-- Table structure for table `brand_settings`
--

CREATE TABLE `brand_settings` (
  `id` bigint UNSIGNED NOT NULL,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `platform` enum('web','app') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'web',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `input_info` json DEFAULT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `brand_settings`
--

INSERT INTO `brand_settings` (`id`, `key`, `value`, `platform`, `status`, `input_info`, `company_id`, `created_at`, `updated_at`) VALUES
(1, 'web_primary_color', '#5641f3', 'web', 'active', '{\"type\": \"color\", \"label\": \"Web primary color\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Web primary color\"}', NULL, NULL, NULL),
(2, 'web_secondary_color', '#f26522', 'web', 'active', '{\"type\": \"color\", \"label\": \"Web secondary color\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Web secondary color\"}', NULL, NULL, NULL),
(3, 'web_text_primary', '#161F2B', 'web', 'active', '{\"type\": \"color\", \"label\": \"Web text primary\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Web text primary\"}', NULL, NULL, NULL),
(4, 'web_text_secondary', '#3D454F', 'web', 'active', '{\"type\": \"color\", \"label\": \"Web text secondary\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Web text secondary\"}', NULL, NULL, NULL),
(5, 'web_text_tertiary', '#FF991A', 'web', 'active', '{\"type\": \"color\", \"label\": \"Web text tertiary\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Web text tertiary\"}', NULL, NULL, NULL),
(6, 'web_text_sub_title', '#545C66', 'web', 'active', '{\"type\": \"color\", \"label\": \"Web text sub title\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Web text sub title\"}', NULL, NULL, NULL),
(7, 'web_button_primary', '#5641f3', 'web', 'active', '{\"type\": \"color\", \"label\": \"Web button primary\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Web button primary\"}', NULL, NULL, NULL),
(8, 'web_button_text_color', '#ffffff', 'web', 'active', '{\"type\": \"color\", \"label\": \"Web button text color\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Web button text color\"}', NULL, NULL, NULL),
(9, 'web_border_primary', '#eaeaea', 'web', 'active', '{\"type\": \"color\", \"label\": \"Web border primary\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Web border primary\"}', NULL, NULL, NULL),
(10, 'web_border_secondary', '#BDC7D2', 'web', 'active', '{\"type\": \"color\", \"label\": \"Web border secondary\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Web border secondary\"}', NULL, NULL, NULL),
(11, 'web_bg_primary', '#f0f3f5', 'web', 'active', '{\"type\": \"color\", \"label\": \"Web bg primary\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Web bg primary\"}', NULL, NULL, NULL),
(12, 'web_bg_secondary', '#ffffff', 'web', 'active', '{\"type\": \"color\", \"label\": \"Web bg secondary\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Web bg secondary\"}', NULL, NULL, NULL),
(13, 'logo', '{\"disk\":\"public\",\"files\":[\"seeder\\/brand\\/dark-logo.png\"]}', 'web', 'active', '{\"type\": \"image\", \"label\": \"Logo\", \"column\": \"col-md-6\", \"placeholder\": \"Upload Logo\"}', NULL, NULL, NULL),
(14, 'logo_white', '{\"disk\":\"public\",\"files\":[\"seeder\\/brand\\/white-logo.png\"]}', 'web', 'active', '{\"type\": \"image\", \"label\": \"White Logo\", \"column\": \"col-md-6\", \"placeholder\": \"Upload White Logo\"}', NULL, NULL, NULL),
(15, 'favicon', '{\"disk\":\"public\",\"files\":[\"seeder\\/brand\\/fav.png\"]}', 'web', 'active', '{\"type\": \"image\", \"label\": \"Favicon\", \"column\": \"col-md-6\", \"placeholder\": \"Upload Favicon\"}', NULL, NULL, NULL),
(16, 'web_font_family', 'Open Sans', 'web', 'active', '{\"type\": \"select\", \"label\": \"Google Font\", \"column\": \"col-md-6\", \"doc_text\": \"You have to integrate google font first. Go to Settings > Integrations > Then integrate Google Font\", \"placeholder\": \"Select Font\"}', NULL, NULL, NULL),
(17, 'company_name', 'TrustedHRM', 'web', 'active', '{\"type\": \"text\", \"label\": \"Company Name\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Company Name\"}', NULL, NULL, NULL),
(18, 'company_description', 'Partner up with TrustedHRM and have your ideas crafted with care and compassion.', 'web', 'active', '{\"type\": \"textarea\", \"label\": \"Company Description\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Company Description\"}', NULL, NULL, NULL),
(19, 'company_phone', '+1920000000', 'web', 'active', '{\"type\": \"text\", \"label\": \"Phone\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Phone Number\"}', NULL, NULL, NULL),
(20, 'company_email', 'yourmail@yourdomain.com', 'web', 'active', '{\"type\": \"text\", \"label\": \"Email\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Email Address\"}', NULL, NULL, NULL),
(21, 'company_domain', 'TrustedHRM', 'web', 'active', '{\"type\": \"text\", \"label\": \"Domain\", \"column\": \"col-md-6\", \"placeholder\": \"TrustedHRM\"}', NULL, NULL, NULL),
(22, 'company_address', 'Abc 668 67428 Glens, Connellymouth, IA 99042', 'web', 'active', '{\"type\": \"textarea\", \"label\": \"Address\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Address\"}', NULL, NULL, NULL),
(23, 'meta_title', 'TrustedHRM – Your Partner in Workforce Excellence.', 'web', 'active', '{\"type\": \"text\", \"label\": \"Meta Title\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Meta Title\"}', NULL, NULL, NULL),
(24, 'meta_description', 'Trusted HRM - Borderless Dynamic Duty Schedule Management with Employee, Lifecycle, Asset, Credentials, Multi-Level Leave, Activity Timeline, Evaluation, Timesheet Management and more.', 'web', 'active', '{\"type\": \"textarea\", \"label\": \"Meta Description\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Meta Description\"}', NULL, NULL, NULL),
(25, 'meta_keywords', 'attendance, finance, hr management, employee, human, laravel, leave,office, office-attendance, php, report, resource', 'web', 'active', '{\"type\": \"textarea\", \"label\": \"Meta Keywords\", \"column\": \"col-md-6\", \"doc_text\": \"Enter keywords separated by comma (,) for better SEO results.\", \"placeholder\": \"Enter Meta Keywords\"}', NULL, NULL, NULL),
(26, 'meta_image', '{\"disk\":\"public\",\"files\":[\"seeder\\/brand\\/dark-logo.png\"]}', 'web', 'active', '{\"type\": \"image\", \"label\": \"Meta Image\", \"column\": \"col-md-6\", \"placeholder\": \"Upload Meta Image\"}', NULL, NULL, NULL),
(27, 'android_url', '', 'web', 'active', '{\"type\": \"text\", \"label\": \"Android App URL\", \"column\": \"col-md-6\", \"placeholder\": \"Enter Android App URL\"}', NULL, NULL, NULL),
(28, 'ios_url', '', 'web', 'active', '{\"type\": \"text\", \"label\": \"IOS App URL\", \"column\": \"col-md-6\", \"placeholder\": \"Enter IOS App URL\"}', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `bulletins`
--

CREATE TABLE `bulletins` (
  `id` bigint UNSIGNED NOT NULL,
  `title` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_type` enum('all','department_wise') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `department_id` bigint UNSIGNED DEFAULT NULL,
  `start_at` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `end_at` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive','completed','cancelled','deleted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `companies`
--

CREATE TABLE `companies` (
  `id` bigint UNSIGNED NOT NULL,
  `country_id` bigint UNSIGNED DEFAULT NULL,
  `company_uid` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_employee` int DEFAULT NULL,
  `business_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `trade_licence_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subdomain` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `trade_licence_id` bigint UNSIGNED DEFAULT NULL,
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_subscription` tinyint DEFAULT '0',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_by` bigint UNSIGNED DEFAULT NULL,
  `restored_at` timestamp NULL DEFAULT NULL,
  `restored_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `companies`
--

INSERT INTO `companies` (`id`, `country_id`, `company_uid`, `name`, `company_name`, `email`, `phone`, `total_employee`, `business_type`, `trade_licence_number`, `subdomain`, `trade_licence_id`, `status`, `is_subscription`, `deleted_at`, `created_at`, `updated_at`, `deleted_by`, `restored_at`, `restored_by`) VALUES
(1, 4, NULL, 'Mr Owner', 'Main Company', 'hello@demo.com', '0XXXXXXXXXX', 100, 'Service', NULL, NULL, NULL, 'active', 0, NULL, '2026-02-19 02:49:53', '2026-02-19 02:49:53', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `countries`
--

CREATE TABLE `countries` (
  `id` bigint UNSIGNED NOT NULL,
  `country_code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `currency_code` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `currency_symbol` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `currency_name` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `countries`
--

INSERT INTO `countries` (`id`, `country_code`, `name`, `currency_code`, `currency_symbol`, `currency_name`, `created_at`, `updated_at`) VALUES
(1, 'AF', 'Afghanistan', 'AFN', '؋', 'Afghan Afghani', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(2, 'AL', 'Albania', 'ALL', 'L', 'Albanian Lek', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(3, 'DZ', 'Algeria', 'DZD', 'د.ج', 'Algerian Dinar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(4, 'AD', 'Andorra', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(5, 'AO', 'Angola', 'AOA', 'Kz', 'Angolan Kwanza', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(6, 'AG', 'Antigua and Barbuda', 'XCD', '$', 'East Caribbean Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(7, 'AR', 'Argentina', 'ARS', '$', 'Argentine Peso', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(8, 'AM', 'Armenia', 'AMD', '֏', 'Armenian Dram', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(9, 'AU', 'Australia', 'AUD', '$', 'Australian Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(10, 'AT', 'Austria', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(11, 'AZ', 'Azerbaijan', 'AZN', '₼', 'Azerbaijani Manat', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(12, 'BS', 'Bahamas', 'BSD', '$', 'Bahamian Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(13, 'BH', 'Bahrain', 'BHD', '.د.ب', 'Bahraini Dinar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(14, 'BD', 'Bangladesh', 'BDT', '৳', 'Bangladeshi Taka', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(15, 'BB', 'Barbados', 'BBD', '$', 'Barbadian Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(16, 'BY', 'Belarus', 'BYN', 'Br', 'Belarusian Ruble', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(17, 'BE', 'Belgium', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(18, 'BZ', 'Belize', 'BZD', '$', 'Belize Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(19, 'BJ', 'Benin', 'XOF', 'CFA', 'West African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(20, 'BT', 'Bhutan', 'BTN', 'Nu.', 'Bhutanese Ngultrum', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(21, 'BO', 'Bolivia', 'BOB', 'Bs.', 'Bolivian Boliviano', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(22, 'BA', 'Bosnia and Herzegovina', 'BAM', 'KM', 'Bosnia and Herzegovina Convertible Mark', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(23, 'BW', 'Botswana', 'BWP', 'P', 'Botswana Pula', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(24, 'BR', 'Brazil', 'BRL', 'R$', 'Brazilian Real', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(25, 'BN', 'Brunei Darussalam', 'BND', '$', 'Brunei Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(26, 'BG', 'Bulgaria', 'BGN', 'лв', 'Bulgarian Lev', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(27, 'BF', 'Burkina Faso', 'XOF', 'CFA', 'West African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(28, 'BI', 'Burundi', 'BIF', 'FBu', 'Burundian Franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(29, 'KH', 'Cambodia', 'KHR', '៛', 'Cambodian Riel', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(30, 'CM', 'Cameroon', 'XAF', 'FCFA', 'Central African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(31, 'CA', 'Canada', 'CAD', '$', 'Canadian Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(32, 'CV', 'Cape Verde', 'CVE', '$', 'Cape Verdean Escudo', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(33, 'CF', 'Central African Republic', 'XAF', 'FCFA', 'Central African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(34, 'TD', 'Chad', 'XAF', 'FCFA', 'Central African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(35, 'CL', 'Chile', 'CLP', '$', 'Chilean Peso', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(36, 'CN', 'China', 'CNY', '¥', 'Chinese Yuan', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(37, 'CO', 'Colombia', 'COP', '$', 'Colombian Peso', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(38, 'KM', 'Comoros', 'KMF', 'CF', 'Comorian Franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(39, 'CD', 'Democratic Republic of the Congo', 'CDF', 'FC', 'Congolese Franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(40, 'CG', 'Republic of Congo', 'XAF', 'FCFA', 'Central African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(41, 'CR', 'Costa Rica', 'CRC', '₡', 'Costa Rican Colón', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(42, 'HR', 'Croatia', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(43, 'CU', 'Cuba', 'CUP', '$', 'Cuban Peso', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(44, 'CY', 'Cyprus', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(45, 'CZ', 'Czech Republic', 'CZK', 'Kč', 'Czech Koruna', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(46, 'DK', 'Denmark', 'DKK', 'kr', 'Danish Krone', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(47, 'DJ', 'Djibouti', 'DJF', 'Fdj', 'Djiboutian Franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(48, 'DM', 'Dominica', 'XCD', '$', 'East Caribbean Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(49, 'DO', 'Dominican Republic', 'DOP', 'RD$', 'Dominican Peso', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(50, 'EC', 'Ecuador', 'USD', '$', 'United States Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(51, 'EG', 'Egypt', 'EGP', '£', 'Egyptian Pound', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(52, 'SV', 'El Salvador', 'USD', '$', 'United States Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(53, 'GQ', 'Equatorial Guinea', 'XAF', 'FCFA', 'Central African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(54, 'ER', 'Eritrea', 'ERN', 'Nfk', 'Eritrean Nakfa', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(55, 'EE', 'Estonia', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(56, 'ET', 'Ethiopia', 'ETB', 'Br', 'Ethiopian Birr', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(57, 'FJ', 'Fiji', 'FJD', '$', 'Fijian Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(58, 'FI', 'Finland', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(59, 'FR', 'France', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(60, 'GA', 'Gabon', 'XAF', 'FCFA', 'Central African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(61, 'GM', 'Gambia', 'GMD', 'D', 'Gambian Dalasi', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(62, 'GE', 'Georgia', 'GEL', '₾', 'Georgian Lari', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(63, 'DE', 'Germany', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(64, 'GH', 'Ghana', 'GHS', '₵', 'Ghanaian Cedi', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(65, 'GR', 'Greece', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(66, 'GD', 'Grenada', 'XCD', '$', 'East Caribbean Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(67, 'GT', 'Guatemala', 'GTQ', 'Q', 'Guatemalan Quetzal', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(68, 'GN', 'Guinea', 'GNF', 'FG', 'Guinean Franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(69, 'GW', 'Guinea-Bissau', 'XOF', 'CFA', 'West African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(70, 'GY', 'Guyana', 'GYD', '$', 'Guyanese Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(71, 'HT', 'Haiti', 'HTG', 'G', 'Haitian Gourde', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(72, 'HN', 'Honduras', 'HNL', 'L', 'Honduran Lempira', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(73, 'HK', 'Hong Kong', 'HKD', '$', 'Hong Kong Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(74, 'HU', 'Hungary', 'HUF', 'Ft', 'Hungarian Forint', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(75, 'IS', 'Iceland', 'ISK', 'kr', 'Icelandic Króna', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(76, 'IN', 'India', 'INR', '₹', 'Indian Rupee', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(77, 'ID', 'Indonesia', 'IDR', 'Rp', 'Indonesian Rupiah', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(78, 'IR', 'Iran', 'IRR', '﷼', 'Iranian Rial', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(79, 'IQ', 'Iraq', 'IQD', 'ع.د', 'Iraqi Dinar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(80, 'IE', 'Ireland', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(81, 'IL', 'Israel', 'ILS', '₪', 'Israeli New Shekel', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(82, 'IT', 'Italy', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(83, 'JM', 'Jamaica', 'JMD', '$', 'Jamaican Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(84, 'JP', 'Japan', 'JPY', '¥', 'Japanese Yen', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(85, 'JO', 'Jordan', 'JOD', 'د.ا', 'Jordanian Dinar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(86, 'KZ', 'Kazakhstan', 'KZT', '₸', 'Kazakhstani Tenge', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(87, 'KE', 'Kenya', 'KES', 'Sh', 'Kenyan Shilling', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(88, 'KI', 'Kiribati', 'AUD', '$', 'Australian Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(89, 'KP', 'North Korea', 'KPW', '₩', 'North Korean Won', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(90, 'KR', 'South Korea', 'KRW', '₩', 'South Korean Won', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(91, 'KW', 'Kuwait', 'KWD', 'د.ك', 'Kuwaiti Dinar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(92, 'KG', 'Kyrgyzstan', 'KGS', 'с', 'Kyrgyzstani Som', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(93, 'LA', 'Laos', 'LAK', '₭', 'Lao Kip', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(94, 'LV', 'Latvia', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(95, 'LB', 'Lebanon', 'LBP', 'ل.ل', 'Lebanese Pound', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(96, 'LS', 'Lesotho', 'LSL', 'L', 'Lesotho Loti', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(97, 'LR', 'Liberia', 'LRD', '$', 'Liberian Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(98, 'LY', 'Libya', 'LYD', 'ل.د', 'Libyan Dinar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(99, 'LI', 'Liechtenstein', 'CHF', 'Fr', 'Swiss Franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(100, 'LT', 'Lithuania', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(101, 'LU', 'Luxembourg', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(102, 'MG', 'Madagascar', 'MGA', 'Ar', 'Malagasy Ariary', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(103, 'MW', 'Malawi', 'MWK', 'MK', 'Malawian Kwacha', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(104, 'MY', 'Malaysia', 'MYR', 'RM', 'Malaysian Ringgit', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(105, 'MV', 'Maldives', 'MVR', 'Rf', 'Maldivian Rufiyaa', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(106, 'ML', 'Mali', 'XOF', 'CFA', 'West African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(107, 'MT', 'Malta', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(108, 'MH', 'Marshall Islands', 'USD', '$', 'United States Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(109, 'MR', 'Mauritania', 'MRU', 'UM', 'Mauritanian Ouguiya', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(110, 'MU', 'Mauritius', 'MUR', '₨', 'Mauritian Rupee', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(111, 'MX', 'Mexico', 'MXN', '$', 'Mexican Peso', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(112, 'FM', 'Micronesia', 'USD', '$', 'United States Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(113, 'MD', 'Moldova', 'MDL', 'L', 'Moldovan Leu', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(114, 'MC', 'Monaco', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(115, 'MN', 'Mongolia', 'MNT', '₮', 'Mongolian Tögrög', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(116, 'ME', 'Montenegro', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(117, 'MA', 'Morocco', 'MAD', 'د.م.', 'Moroccan Dirham', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(118, 'MZ', 'Mozambique', 'MZN', 'MT', 'Mozambican Metical', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(119, 'MM', 'Myanmar', 'MMK', 'Ks', 'Burmese Kyat', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(120, 'NA', 'Namibia', 'NAD', '$', 'Namibian Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(121, 'NR', 'Nauru', 'AUD', '$', 'Australian Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(122, 'NP', 'Nepal', 'NPR', '₨', 'Nepalese Rupee', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(123, 'NL', 'Netherlands', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(124, 'NZ', 'New Zealand', 'NZD', '$', 'New Zealand Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(125, 'NI', 'Nicaragua', 'NIO', 'C$', 'Nicaraguan Córdoba', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(126, 'NE', 'Niger', 'XOF', 'CFA', 'West African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(127, 'NG', 'Nigeria', 'NGN', '₦', 'Nigerian Naira', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(128, 'NO', 'Norway', 'NOK', 'kr', 'Norwegian Krone', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(129, 'OM', 'Oman', 'OMR', 'ر.ع.', 'Omani Rial', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(130, 'PK', 'Pakistan', 'PKR', '₨', 'Pakistani Rupee', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(131, 'PW', 'Palau', 'USD', '$', 'United States Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(132, 'PA', 'Panama', 'PAB', 'B/.', 'Panamanian Balboa', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(133, 'PG', 'Papua New Guinea', 'PGK', 'K', 'Papua New Guinean Kina', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(134, 'PY', 'Paraguay', 'PYG', '₲', 'Paraguayan Guaraní', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(135, 'PE', 'Peru', 'PEN', 'S/.', 'Peruvian Sol', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(136, 'PH', 'Philippines', 'PHP', '₱', 'Philippine Peso', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(137, 'PL', 'Poland', 'PLN', 'zł', 'Polish Złoty', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(138, 'PT', 'Portugal', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(139, 'QA', 'Qatar', 'QAR', 'ر.ق', 'Qatari Riyal', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(140, 'RO', 'Romania', 'RON', 'lei', 'Romanian Leu', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(141, 'RU', 'Russia', 'RUB', '₽', 'Russian Ruble', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(142, 'RW', 'Rwanda', 'RWF', 'FRw', 'Rwandan Franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(143, 'KN', 'Saint Kitts and Nevis', 'XCD', '$', 'East Caribbean Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(144, 'LC', 'Saint Lucia', 'XCD', '$', 'East Caribbean Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(145, 'VC', 'Saint Vincent and the Grenadines', 'XCD', '$', 'East Caribbean Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(146, 'WS', 'Samoa', 'WST', 'T', 'Samoan Tālā', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(147, 'SM', 'San Marino', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(148, 'ST', 'Sao Tome and Principe', 'STN', 'Db', 'São Tomé and Príncipe Dobra', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(149, 'SA', 'Saudi Arabia', 'SAR', 'ر.س', 'Saudi Riyal', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(150, 'SN', 'Senegal', 'XOF', 'CFA', 'West African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(151, 'RS', 'Serbia', 'RSD', 'дин.', 'Serbian Dinar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(152, 'SC', 'Seychelles', 'SCR', '₨', 'Seychellois Rupee', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(153, 'SL', 'Sierra Leone', 'SLL', 'Le', 'Sierra Leonean Leone', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(154, 'SG', 'Singapore', 'SGD', '$', 'Singapore Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(155, 'SK', 'Slovakia', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(156, 'SI', 'Slovenia', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(157, 'SB', 'Solomon Islands', 'SBD', '$', 'Solomon Islands Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(158, 'SO', 'Somalia', 'SOS', 'Sh', 'Somali Shilling', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(159, 'ZA', 'South Africa', 'ZAR', 'R', 'South African Rand', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(160, 'SS', 'South Sudan', 'SSP', '£', 'South Sudanese Pound', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(161, 'ES', 'Spain', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(162, 'LK', 'Sri Lanka', 'LKR', '₨', 'Sri Lankan Rupee', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(163, 'SD', 'Sudan', 'SDG', 'ج.س', 'Sudanese Pound', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(164, 'SR', 'Suriname', 'SRD', '$', 'Surinamese Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(165, 'SZ', 'Eswatini', 'SZL', 'L', 'Swazi Lilangeni', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(166, 'SE', 'Sweden', 'SEK', 'kr', 'Swedish Krona', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(167, 'CH', 'Switzerland', 'CHF', 'Fr', 'Swiss Franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(168, 'SY', 'Syria', 'SYP', '£', 'Syrian Pound', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(169, 'TW', 'Taiwan', 'TWD', 'NT$', 'New Taiwan Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(170, 'TJ', 'Tajikistan', 'TJS', 'SM', 'Tajikistani Somoni', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(171, 'TZ', 'Tanzania', 'TZS', 'Sh', 'Tanzanian Shilling', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(172, 'TH', 'Thailand', 'THB', '฿', 'Thai Baht', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(173, 'TG', 'Togo', 'XOF', 'CFA', 'West African CFA franc', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(174, 'TO', 'Tonga', 'TOP', 'T$', 'Tongan Paʻanga', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(175, 'TT', 'Trinidad and Tobago', 'TTD', '$', 'Trinidad and Tobago Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(176, 'TN', 'Tunisia', 'TND', 'د.ت', 'Tunisian Dinar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(177, 'TR', 'Turkey', 'TRY', '₺', 'Turkish Lira', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(178, 'TM', 'Turkmenistan', 'TMT', 'm', 'Turkmenistani Manat', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(179, 'UG', 'Uganda', 'UGX', 'USh', 'Ugandan Shilling', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(180, 'UA', 'Ukraine', 'UAH', '₴', 'Ukrainian Hryvnia', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(181, 'AE', 'United Arab Emirates', 'AED', 'د.إ', 'United Arab Emirates Dirham', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(182, 'GB', 'United Kingdom', 'GBP', '£', 'British Pound Sterling', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(183, 'US', 'United States', 'USD', '$', 'United States Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(184, 'UY', 'Uruguay', 'UYU', '$U', 'Uruguayan Peso', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(185, 'UZ', 'Uzbekistan', 'UZS', 'лв', 'Uzbekistani Som', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(186, 'VU', 'Vanuatu', 'VUV', 'Vt', 'Vanuatu Vatu', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(187, 'VA', 'Vatican City', 'EUR', '€', 'Euro', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(188, 'VE', 'Venezuela', 'VES', 'Bs.', 'Venezuelan Bolívar', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(189, 'VN', 'Vietnam', 'VND', '₫', 'Vietnamese Đồng', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(190, 'YE', 'Yemen', 'YER', '﷼', 'Yemeni Rial', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(191, 'ZM', 'Zambia', 'ZMW', 'ZK', 'Zambian Kwacha', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(192, 'ZW', 'Zimbabwe', 'ZWL', '$', 'Zimbabwean Dollar', '2026-02-19 02:49:53', '2026-02-19 02:49:53');

-- --------------------------------------------------------

--
-- Table structure for table `database_backups`
--

CREATE TABLE `database_backups` (
  `id` bigint UNSIGNED NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` bigint NOT NULL COMMENT 'File size in bytes',
  `status` enum('pending','processing','completed','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `date_formats`
--

CREATE TABLE `date_formats` (
  `id` bigint UNSIGNED NOT NULL,
  `format` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `normal_view` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint NOT NULL DEFAULT '1',
  `created_by` int DEFAULT '1',
  `updated_by` int DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `date_formats`
--

INSERT INTO `date_formats` (`id`, `format`, `normal_view`, `status`, `created_by`, `updated_by`, `created_at`, `updated_at`, `company_id`, `branch_id`) VALUES
(1, 'jS M, Y', '17th May, 2019', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(2, 'Y-m-d', '2019-05-17', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(3, 'Y-d-m', '2019-17-05', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(4, 'd-m-Y', '17-05-2019', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(5, 'm-d-Y', '05-17-2019', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(6, 'Y/m/d', '2019/05/17', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(7, 'Y/d/m', '2019/17/05', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(8, 'd/m/Y', '17/05/2019', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(9, 'm/d/Y', '05/17/2019', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(10, 'l jS \\of F Y', 'Monday 17th of May 2019', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(11, 'jS \\of F Y', '17th of May 2019', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(12, 'g:ia \\o\\n l jS F Y', '12:00am on Monday 17th May 2019', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(13, 'F j, Y, g:i a', 'May 7, 2019, 6:20 pm', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(14, 'F j, Y', 'May 17, 2019', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL),
(15, '\\i\\t \\i\\s \\t\\h\\e jS \\d\\a\\y', 'it is the 17th day', 1, 1, 1, '2026-02-19 02:49:51', '2026-02-19 02:49:51', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_reason_required` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `title`, `is_reason_required`, `status`, `deleted_at`, `company_id`, `branch_id`, `created_at`, `updated_at`) VALUES
(1, 'Admin', 0, 'active', NULL, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(2, 'Operation', 0, 'active', NULL, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(3, 'Executive', 0, 'active', NULL, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(4, 'IT', 0, 'active', NULL, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53');

-- --------------------------------------------------------

--
-- Table structure for table `designations`
--

CREATE TABLE `designations` (
  `id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `designations`
--

INSERT INTO `designations` (`id`, `title`, `description`, `status`, `deleted_at`, `company_id`, `branch_id`, `created_at`, `updated_at`) VALUES
(1, 'CEO', NULL, 'active', NULL, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(2, 'HR Manager', NULL, 'active', NULL, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(3, 'Operations Manager', NULL, 'active', NULL, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(4, 'Sales Manager', NULL, 'active', NULL, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53');

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id` bigint UNSIGNED NOT NULL,
  `document_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_optional` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `document_settings`
--

CREATE TABLE `document_settings` (
  `id` bigint UNSIGNED NOT NULL,
  `key` varchar(91) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_boolean` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0=No,1=Yes',
  `company_id` bigint UNSIGNED NOT NULL,
  `branch_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `duty_schedules`
--

CREATE TABLE `duty_schedules` (
  `id` bigint UNSIGNED NOT NULL,
  `shift` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `checkin_consider_time` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '0',
  `checkout_consider_time` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '0',
  `hour` int NOT NULL DEFAULT '0',
  `max_over_time` int NOT NULL DEFAULT '0',
  `early_checkin_buffer` int NOT NULL DEFAULT '0',
  `is_tardy_applicable` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `end_on_same_date` tinyint(1) NOT NULL DEFAULT '1',
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `duty_schedules`
--

INSERT INTO `duty_schedules` (`id`, `shift`, `start_time`, `end_time`, `checkin_consider_time`, `checkout_consider_time`, `hour`, `max_over_time`, `early_checkin_buffer`, `is_tardy_applicable`, `status`, `end_on_same_date`, `company_id`, `branch_id`, `created_at`, `updated_at`) VALUES
(1, 'Morning Shift', '04:00:00', '12:00:00', '15', '20', 8, 60, 29, 1, 'active', 1, 1, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(2, 'Day Shift', '08:00:00', '14:00:00', '10', '10', 9, 120, 30, 1, 'active', 1, 1, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(3, 'Evening Shift', '11:00:00', '17:30:00', '20', '20', 7, 29, 15, 1, 'active', 1, 1, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54');

-- --------------------------------------------------------

--
-- Table structure for table `employee_lifecycles`
--

CREATE TABLE `employee_lifecycles` (
  `id` bigint UNSIGNED NOT NULL,
  `logged_by` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expense_claims`
--

CREATE TABLE `expense_claims` (
  `id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` date NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachments` json DEFAULT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','approved','collected','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

CREATE TABLE `holidays` (
  `id` bigint UNSIGNED NOT NULL,
  `title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` date NOT NULL,
  `short_description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `holiday_applied_departments`
--

CREATE TABLE `holiday_applied_departments` (
  `id` bigint UNSIGNED NOT NULL,
  `holiday_id` bigint UNSIGNED NOT NULL,
  `department_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `integrations`
--

CREATE TABLE `integrations` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `has_permission` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `short_description` text COLLATE utf8mb4_unicode_ci,
  `integration_steps` json DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `integrations`
--

INSERT INTO `integrations` (`id`, `name`, `slug`, `has_permission`, `image`, `short_description`, `integration_steps`, `status`, `company_id`, `created_at`, `updated_at`) VALUES
(1, 'Storage', 'storage', NULL, '{\"disk\":\"public\",\"file\":\"seeder\\/integration\\/storage.png\"}', 'Configure file storage options for your application, including local storage or cloud storage like AWS S3.', '{\"Step 1\": \"Choose your preferred default storage option (Local or S3).\", \"Step 2\": \"If using AWS S3, enter your access key, secret key, region, and bucket information.\", \"Step 3\": \"Save the configuration and test file uploads to ensure connectivity.\"}', 'active', 1, NULL, NULL),
(2, 'Mail', 'mail', NULL, '{\"disk\":\"public\",\"file\":\"seeder\\/integration\\/mail.png\"}', 'Configure your outgoing email service using SMTP.', '{\"Step 1\": \"Enter your SMTP host, port, and credentials.\", \"Step 2\": \"Choose encryption method (TLS or SSL).\", \"Step 3\": \"Specify sender address and name.\", \"Step 4\": \"Save the configuration and send a test email to verify setup.\"}', 'active', 1, NULL, NULL),
(3, 'Google Font', 'google_font', NULL, '{\"disk\":\"public\",\"file\":\"seeder\\/integration\\/google-font.png\"}', 'Integrate Google Fonts to customize the typography of your application.', '{\"Step 1\": \"Generate your API key from Google Fonts Developer Console.\", \"Step 2\": \"Enter the API key below.\", \"Step 3\": \"Save and apply fonts in your theme settings.\"}', 'active', 1, NULL, NULL),
(4, 'Google Map', 'google_map', NULL, '{\"disk\":\"public\",\"file\":\"seeder\\/integration\\/google-map.png\"}', 'Integrate Google Maps to enable location features in your application.', '{\"Step 1\": \"Go to Google Cloud Console and create a project.\", \"Step 2\": \"Enable Maps JavaScript API.\", \"Step 3\": \"Generate an API key and paste it below.\", \"Step 4\": \"Save and test the map functionality.\"}', 'active', 1, NULL, NULL),
(5, 'Google Calendar', 'google_calendar', NULL, '{\"disk\":\"public\",\"file\":\"seeder\\/integration\\/google-calendar.png\"}', 'Create calendar events with Google Meet links automatically included.', '{\"Step 1\": \"Go to Google Cloud Console and create or select a project.\", \"Step 2\": \"Enable the Google Calendar API.\", \"Step 3\": \"Create OAuth 2.0 Client ID credentials.\", \"Step 4\": \"Add Redirect URL: https://your-domain.com/auth/google/callback (use your actual domain).\", \"Step 5\": \"Download the credentials JSON and copy Client ID and Secret.\", \"Step 6\": \"Paste the credentials below and click \\\"Authorize\\\" to connect.\"}', 'active', 1, NULL, NULL),
(6, 'Zoom', 'zoom', NULL, '{\"disk\":\"public\",\"file\":\"seeder\\/integration\\/zoom.png\"}', 'Create Zoom meeting links directly using OAuth API credentials.', '{\"Step 1\": \"Go to Zoom Marketplace (marketplace.zoom.us) and create an OAuth app.\", \"Step 2\": \"Set App Type to \\\"OAuth\\\" and Category to \\\"Business\\\".\", \"Step 3\": \"Add Redirect URL: {your-domain}/auth/zoom/callback (must match your app URL exactly).\", \"Step 4\": \"Add required scope: meeting:write:meeting:admin (for creating meetings).\", \"Step 5\": \"For Development apps: Add test users in the \\\"Test\\\" section who will authorize the app.\", \"Step 6\": \"Copy your Client ID and Client Secret from the app credentials page.\", \"Step 7\": \"Paste the credentials below and click \\\"Authorize\\\" to connect (must use a test user account).\"}', 'active', 1, NULL, NULL),
(7, 'Pusher', 'pusher', NULL, '{\"disk\":\"public\",\"file\":\"seeder\\/integration\\/pusher.png\"}', 'Enable real-time communication in your app using Pusher Channels.', '{\"Step 1\": \"Log in to your Pusher account and create an app.\", \"Step 2\": \"Copy your App ID, Key, Secret, and Cluster.\", \"Step 3\": \"Paste the credentials into the fields below.\"}', 'active', 1, NULL, NULL),
(8, 'reCAPTCHA', 'recaptcha', NULL, '{\"disk\":\"public\",\"file\":\"seeder\\/integration\\/recaptcha.png\"}', 'Add Google reCAPTCHA to your forms for enhanced security against bots.', '{\"Step 1\": \"Go to https://www.google.com/recaptcha/admin/create and register your domain.\", \"Step 2\": \"Copy the Site Key and Secret Key.\", \"Step 3\": \"Paste both keys below and enable reCAPTCHA.\"}', 'active', 1, NULL, NULL),
(9, 'Tawk', 'tawk', NULL, '{\"disk\":\"public\",\"file\":\"seeder\\/integration\\/tawk.png\"}', 'Integrate Tawk.to to enable live chat support on your platform.', '{\"Step 1\": \"Log in to your Tawk.to dashboard.\", \"Step 2\": \"Copy the unique path (https://embed.tawk.to/[Copy This Section of URL]) from the JavaScript widget script.\", \"Step 3\": \"Paste it below and enable the integration.\"}', 'active', 1, NULL, NULL),
(10, 'PWA', 'pwa', NULL, '{\"disk\":\"public\",\"file\":\"seeder\\/integration\\/pwa.png\"}', 'Progressive Web App (PWA) enables your web application to work like a native app with offline support, push notifications, and home screen installation.', '{\"Step 1\": \"Configure basic PWA settings like name, description, and colors.\", \"Step 2\": \"Upload or specify paths to PWA icons in various sizes.\", \"Step 3\": \"Enable desired PWA features like offline support and push notifications.\", \"Step 4\": \"Test your PWA installation and functionality.\"}', 'active', 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `integration_settings`
--

CREATE TABLE `integration_settings` (
  `id` bigint UNSIGNED NOT NULL,
  `integration_slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `value` longtext COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `input_info` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `integration_settings`
--

INSERT INTO `integration_settings` (`id`, `integration_slug`, `key`, `value`, `status`, `input_info`, `created_at`, `updated_at`) VALUES
(1, 'storage', 'default_storage', 'public', 'active', '{\"type\": \"select\", \"label\": \"Default Storage\", \"column\": \"col-md-12\", \"options\": {\"s3\": \"S3\", \"public\": \"Local\"}, \"doc_link\": \"https://laravel.com/docs/filesystem\", \"doc_text\": \"Choose your preferred storage driver (e.g., Local, S3).\", \"validation\": \"required\", \"placeholder\": \"Choose storage type\"}', NULL, NULL),
(2, 'storage', 'aws_access_key_id', '', 'active', '{\"type\": \"text\", \"label\": \"AWS Access Key ID\", \"column\": \"col-md-12\", \"options\": [], \"validation\": \"required|max:255\", \"placeholder\": \"Enter AWS Access Key ID\"}', NULL, NULL),
(3, 'storage', 'aws_secret_access_key', '', 'active', '{\"type\": \"text\", \"label\": \"AWS Secret Access Key\", \"column\": \"col-md-12\", \"options\": [], \"validation\": \"required|max:255\", \"placeholder\": \"Enter AWS Secret Access Key\"}', NULL, NULL),
(4, 'storage', 'aws_default_region', '', 'active', '{\"type\": \"text\", \"label\": \"AWS Default Region\", \"column\": \"col-md-12\", \"options\": [], \"validation\": \"required|max:255\", \"placeholder\": \"e.g. us-east-1\"}', NULL, NULL),
(5, 'storage', 'aws_bucket', '', 'active', '{\"type\": \"text\", \"label\": \"AWS Bucket Name\", \"column\": \"col-md-12\", \"options\": [], \"validation\": \"required|max:255\", \"placeholder\": \"Enter your S3 bucket name\"}', NULL, NULL),
(6, 'storage', 'aws_endpoint_url', '', 'active', '{\"type\": \"text\", \"label\": \"S3 or S3 Compatible Endpoint URL\", \"column\": \"col-md-12\", \"options\": [], \"doc_text\": \"If you have a custom endpoint URL for S3 or S3-compatible services, enter it here. Leave blank for default endpoints.\", \"validation\": \"nullable|max:255\", \"placeholder\": \"Enter your S3 or S3 compatible endpoint URL (https://s3.amazonaws.com)\"}', NULL, NULL),
(7, 'storage', 'aws_use_path_style_endpoint', '', 'active', '{\"type\": \"select\", \"label\": \"Use Path Style Endpoint\", \"column\": \"col-md-12\", \"options\": {\"0\": \"No\", \"1\": \"Yes\"}, \"doc_link\": \"https://docs.aws.amazon.com/AmazonS3/latest/userguide/VirtualHosting.html\", \"doc_text\": \"Enable this if your provider requires path-style access for S3.\", \"validation\": \"required\", \"placeholder\": \"Select path style usage\"}', NULL, NULL),
(8, 'mail', 'mail_host', '', 'active', '{\"type\": \"text\", \"label\": \"Mail host\", \"column\": \"col-md-12\", \"validation\": \"required|max:255\", \"placeholder\": \"smtp.example.com\"}', NULL, NULL),
(9, 'mail', 'mail_port', '', 'active', '{\"type\": \"text\", \"label\": \"Mail port\", \"column\": \"col-md-12\", \"validation\": \"required|numeric\", \"placeholder\": \"587\"}', NULL, NULL),
(10, 'mail', 'mail_username', '', 'active', '{\"type\": \"text\", \"label\": \"Mail username\", \"column\": \"col-md-12\", \"validation\": \"required|max:255\", \"placeholder\": \"Enter SMTP username\"}', NULL, NULL),
(11, 'mail', 'mail_password', '', 'active', '{\"type\": \"password\", \"label\": \"Mail password\", \"column\": \"col-md-12\", \"validation\": \"required|max:255\", \"placeholder\": \"Enter SMTP password\"}', NULL, NULL),
(12, 'mail', 'mail_encryption', 'tls', 'active', '{\"type\": \"select\", \"label\": \"Mail encryption\", \"column\": \"col-md-12\", \"options\": {\"ssl\": \"SSL\", \"tls\": \"TLS\"}, \"doc_link\": \"https://laravel.com/docs/mail\", \"doc_text\": \"Choose encryption method for your SMTP connection.\", \"validation\": \"required|in:tls,ssl\", \"placeholder\": \"Select encryption\"}', NULL, NULL),
(13, 'mail', 'mail_from_address', '', 'active', '{\"type\": \"text\", \"label\": \"Mail from address\", \"column\": \"col-md-12\", \"validation\": \"required|email|max:255\", \"placeholder\": \"no-reply@example.com\"}', NULL, NULL),
(14, 'mail', 'mail_from_name', '', 'active', '{\"type\": \"text\", \"label\": \"Mail from name\", \"column\": \"col-md-12\", \"validation\": \"required|max:255\", \"placeholder\": \"Your App Name\"}', NULL, NULL),
(15, 'mail', 'mail_send_method', 'default', 'active', '{\"type\": \"select\", \"label\": \"Mail Send Method\", \"column\": \"col-md-12\", \"options\": {\"queue\": \"Queue\", \"default\": \"Default\"}, \"doc_text\": \"By default, emails are sent immediately, which may cause slight delays. To improve performance, you can choose the \\\"Queue\\\" option to send emails in the background.\\n⚠️ Important: If you select \\\"Queue\\\" but the job queue is not running, the email will not be sent.\", \"validation\": \"required|in:default,queue\", \"placeholder\": \"Select Method\"}', NULL, NULL),
(16, 'google_font', 'google_font_app_key', '', 'active', '{\"type\": \"text\", \"label\": \"Google font app key\", \"column\": \"col-md-12\", \"doc_link\": \"https://developers.google.com/fonts/docs/developer_api\", \"doc_text\": \"You can find your API key in the Google Fonts Developer API documentation.\", \"validation\": \"required|max:255\", \"placeholder\": \"Enter Google Fonts API key\"}', NULL, NULL),
(17, 'google_map', 'google_map_key', '', 'active', '{\"type\": \"text\", \"label\": \"Google map key\", \"column\": \"col-md-12\", \"doc_link\": \"https://developers.google.com/maps/documentation/javascript/get-api-key\", \"doc_text\": \"Use this key to load Google Maps in your application.\", \"validation\": \"required|max:255\", \"placeholder\": \"Enter Google Maps API key\"}', NULL, NULL),
(18, 'google_calendar', 'google_calendar_client_id', '', 'active', '{\"type\": \"text\", \"label\": \"Google Calendar Client ID\", \"column\": \"col-md-12\", \"doc_link\": \"https://console.cloud.google.com/apis/credentials\", \"doc_text\": \"OAuth 2.0 Client ID from Google Cloud Console.\", \"validation\": \"required|max:255\", \"placeholder\": \"Enter your Google OAuth 2.0 Client ID\"}', NULL, NULL),
(19, 'google_calendar', 'google_calendar_client_secret', '', 'active', '{\"type\": \"text\", \"label\": \"Google Calendar Client Secret\", \"column\": \"col-md-12\", \"doc_text\": \"OAuth 2.0 Client Secret from Google Cloud Console.\", \"validation\": \"required|max:255\", \"placeholder\": \"Enter your Google OAuth 2.0 Client Secret\"}', NULL, NULL),
(20, 'google_calendar', 'google_calendar_project_id', '', 'active', '{\"type\": \"text\", \"label\": \"Google Project ID\", \"column\": \"col-md-12\", \"doc_text\": \"Google Cloud Project ID where Calendar API is enabled.\", \"validation\": \"required|max:255\", \"placeholder\": \"Enter your Google Cloud Project ID\"}', NULL, NULL),
(21, 'google_calendar', 'google_access_token', '', 'active', '{\"type\": \"text\", \"label\": \"Access Token\", \"column\": \"col-md-12\", \"doc_text\": \"OAuth access token (automatically set during authorization).\", \"readonly\": true, \"placeholder\": \"OAuth access token (automatically set during authorization)\"}', NULL, NULL),
(22, 'google_calendar', 'google_refresh_token', '', 'active', '{\"type\": \"text\", \"label\": \"Refresh Token\", \"column\": \"col-md-12\", \"doc_text\": \"OAuth refresh token (automatically set during authorization).\", \"readonly\": true, \"placeholder\": \"OAuth refresh token (automatically set during authorization)\"}', NULL, NULL),
(23, 'google_calendar', 'google_token_expires_at', '', 'active', '{\"type\": \"text\", \"label\": \"Token Expires At\", \"column\": \"col-md-12\", \"doc_text\": \"Token expiration timestamp.\", \"readonly\": true, \"placeholder\": \"Token expiration timestamp (automatically set)\"}', NULL, NULL),
(24, 'zoom', 'zoom_client_id', '', 'active', '{\"type\": \"text\", \"label\": \"Zoom Client ID\", \"column\": \"col-md-12\", \"doc_link\": \"https://marketplace.zoom.us/develop/create\", \"doc_text\": \"Client ID from your Zoom OAuth app.\", \"validation\": \"required|max:255\", \"placeholder\": \"Enter your Zoom Client ID\"}', NULL, NULL),
(25, 'zoom', 'zoom_client_secret', '', 'active', '{\"type\": \"text\", \"label\": \"Zoom Client Secret\", \"column\": \"col-md-12\", \"doc_text\": \"Client Secret from your Zoom OAuth app.\", \"validation\": \"required|max:255\", \"placeholder\": \"Enter your Zoom Client Secret\"}', NULL, NULL),
(26, 'zoom', 'zoom_access_token', '', 'active', '{\"type\": \"text\", \"label\": \"Access Token\", \"column\": \"col-md-12\", \"doc_text\": \"OAuth access token (automatically set during authorization).\", \"readonly\": true, \"placeholder\": \"OAuth access token (automatically set during authorization)\"}', NULL, NULL),
(27, 'zoom', 'zoom_refresh_token', '', 'active', '{\"type\": \"text\", \"label\": \"Refresh Token\", \"column\": \"col-md-12\", \"doc_text\": \"OAuth refresh token (automatically set during authorization).\", \"readonly\": true, \"placeholder\": \"OAuth refresh token (automatically set during authorization)\"}', NULL, NULL),
(28, 'zoom', 'zoom_token_expires_at', '', 'active', '{\"type\": \"text\", \"label\": \"Token Expires At\", \"column\": \"col-md-12\", \"doc_text\": \"Token expiration timestamp.\", \"readonly\": true, \"placeholder\": \"Token expiration timestamp\"}', NULL, NULL),
(29, 'pusher', 'pusher_app_id', '', 'active', '{\"type\": \"text\", \"label\": \"Pusher App ID\", \"column\": \"col-md-12\", \"options\": [], \"doc_link\": \"https://pusher.com/docs/channels/getting_started\", \"doc_text\": \"Used to identify your Pusher app.\", \"validation\": \"required|max:255\", \"placeholder\": \"Enter your Pusher App ID\"}', NULL, NULL),
(30, 'pusher', 'pusher_app_key', '', 'active', '{\"type\": \"text\", \"label\": \"Pusher App Key\", \"column\": \"col-md-12\", \"options\": [], \"validation\": \"required|max:255\", \"placeholder\": \"Enter your Pusher App Key\"}', NULL, NULL),
(31, 'pusher', 'pusher_app_secret', '', 'active', '{\"type\": \"text\", \"label\": \"Pusher App Secret\", \"column\": \"col-md-12\", \"options\": [], \"validation\": \"required|max:255\", \"placeholder\": \"Enter your Pusher App Secret\"}', NULL, NULL),
(32, 'pusher', 'pusher_app_cluster', '', 'active', '{\"type\": \"text\", \"label\": \"Pusher App Cluster\", \"column\": \"col-md-12\", \"options\": [], \"validation\": \"required|max:255\", \"placeholder\": \"e.g. mt1\"}', NULL, NULL),
(33, 'recaptcha', 'is_recaptcha_enable', '0', 'active', '{\"type\": \"select\", \"label\": \"Enable recaptcha\", \"column\": \"col-md-12\", \"options\": {\"0\": \"No\", \"1\": \"Yes\"}, \"doc_link\": \"https://developers.google.com/recaptcha/docs/v3\", \"doc_text\": \"Enable Google reCAPTCHA to protect your forms from bots.\", \"validation\": \"required|in:0,1\", \"placeholder\": \"Select to enable or disable\"}', NULL, NULL),
(34, 'recaptcha', 'recaptcha_sitekey', '', 'active', '{\"type\": \"text\", \"label\": \"Recaptcha sitekey\", \"column\": \"col-md-12\", \"validation\": \"required|max:255\", \"placeholder\": \"Enter your reCAPTCHA Site Key\"}', NULL, NULL),
(35, 'recaptcha', 'recaptcha_secret', '', 'active', '{\"type\": \"text\", \"label\": \"Recaptcha secret\", \"column\": \"col-md-12\", \"validation\": \"required|max:255\", \"placeholder\": \"Enter your reCAPTCHA Secret Key\"}', NULL, NULL),
(36, 'tawk', 'is_tawk_enable', '0', 'active', '{\"type\": \"select\", \"label\": \"Enable tawk\", \"column\": \"col-md-12\", \"options\": {\"0\": \"No\", \"1\": \"Yes\"}, \"doc_link\": \"https://www.tawk.to\", \"doc_text\": \"Enable or disable live chat by toggling this option.\", \"validation\": \"required|in:0,1\", \"placeholder\": \"Enable or disable Tawk integration\"}', NULL, NULL),
(37, 'tawk', 'tawk_chat_widget_script', '', 'active', '{\"type\": \"textarea\", \"label\": \"Tawk widget script\", \"column\": \"col-md-12\", \"doc_text\": \"https://embed.tawk.to/[Copy This Section of URL]\", \"validation\": \"required\", \"placeholder\": \"e.g. 68c7bd4785491925b62dc9/1j5wwrro1d\"}', NULL, NULL),
(38, 'pwa', 'pwa_enabled', '1', 'active', '{\"type\": \"select\", \"label\": \"PWA Enabled\", \"column\": \"col-md-12\", \"options\": {\"0\": \"No\", \"1\": \"Yes\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Enable Progressive Web App features for your application.\", \"validation\": \"required|in:0,1\", \"placeholder\": \"Enable or disable PWA functionality\"}', NULL, NULL),
(39, 'pwa', 'pwa_name', 'HRM Application', 'active', '{\"type\": \"text\", \"label\": \"App Name\", \"column\": \"col-md-12\", \"options\": [], \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Full name of your PWA application that appears in the app launcher.\", \"validation\": \"required|string|max:255\", \"placeholder\": \"Enter your PWA application name\"}', NULL, NULL),
(40, 'pwa', 'pwa_short_name', 'HRM', 'active', '{\"type\": \"text\", \"label\": \"Short Name\", \"column\": \"col-md-12\", \"options\": [], \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Short name for your PWA (maximum 12 characters for home screen display).\", \"validation\": \"required|string|max:12\", \"placeholder\": \"Enter short name (max 12 characters)\"}', NULL, NULL),
(41, 'pwa', 'pwa_description', 'Human Resource Management System', 'active', '{\"type\": \"textarea\", \"label\": \"Description\", \"column\": \"col-md-12\", \"options\": [], \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Description of your PWA application for app stores and browsers.\", \"validation\": \"required|string|max:500\", \"placeholder\": \"Enter your PWA description\"}', NULL, NULL),
(42, 'pwa', 'pwa_theme_color', '#2978E5', 'active', '{\"type\": \"color\", \"label\": \"Theme Color\", \"column\": \"col-md-12\", \"options\": [], \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Primary theme color for your PWA (used in browser UI and system bars).\", \"validation\": \"required|regex:/^#[0-9A-F]{6}$/i\", \"placeholder\": \"Select theme color\"}', NULL, NULL),
(43, 'pwa', 'pwa_background_color', '#ffffff', 'active', '{\"type\": \"color\", \"label\": \"Background Color\", \"column\": \"col-md-12\", \"options\": [], \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Background color for your PWA (used during app launch and loading).\", \"validation\": \"required|regex:/^#[0-9A-F]{6}$/i\", \"placeholder\": \"Select background color\"}', NULL, NULL),
(44, 'pwa', 'pwa_display', 'standalone', 'active', '{\"type\": \"select\", \"label\": \"Display Mode\", \"column\": \"col-md-12\", \"options\": {\"browser\": \"Browser\", \"fullscreen\": \"Fullscreen\", \"minimal-ui\": \"Minimal UI\", \"standalone\": \"Standalone (App-like)\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"How your PWA should be displayed when launched from the home screen.\", \"validation\": \"required|in:standalone,minimal-ui,browser,fullscreen\", \"placeholder\": \"Select display mode\"}', NULL, NULL),
(45, 'pwa', 'pwa_orientation', 'portrait-primary', 'active', '{\"type\": \"select\", \"label\": \"Orientation\", \"column\": \"col-md-12\", \"options\": {\"any\": \"Any\", \"portrait-primary\": \"Portrait Primary\", \"landscape-primary\": \"Landscape Primary\", \"portrait-secondary\": \"Portrait Secondary\", \"landscape-secondary\": \"Landscape Secondary\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Preferred orientation for your PWA on mobile devices.\", \"validation\": \"required|in:portrait-primary,portrait-secondary,landscape-primary,landscape-secondary,any\", \"placeholder\": \"Select orientation\"}', NULL, NULL),
(46, 'pwa', 'pwa_start_url', '/', 'active', '{\"type\": \"text\", \"label\": \"Start URL\", \"column\": \"col-md-12\", \"options\": [], \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"URL where your PWA should start when launched from the home screen.\", \"validation\": \"required|string|max:255\", \"placeholder\": \"Enter start URL (e.g., /)\"}', NULL, NULL),
(47, 'pwa', 'pwa_scope', '/', 'active', '{\"type\": \"text\", \"label\": \"Scope\", \"column\": \"col-md-12\", \"options\": [], \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Scope of your PWA (usually root / for full app access).\", \"validation\": \"required|string|max:255\", \"placeholder\": \"Enter scope (e.g., /)\"}', NULL, NULL),
(48, 'pwa', 'pwa_status_bar_style', 'default', 'active', '{\"type\": \"select\", \"label\": \"Status Bar Style\", \"column\": \"col-md-12\", \"options\": {\"black\": \"Black\", \"default\": \"Default\", \"black-translucent\": \"Black Translucent\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Status bar style for iOS devices when PWA is launched.\", \"validation\": \"required|in:default,black,black-translucent\", \"placeholder\": \"Select status bar style\"}', NULL, NULL),
(49, 'pwa', 'pwa_icon_72x72', '/pwa-icons/icon-72x72.png', 'active', '{\"type\": \"file\", \"label\": \"72x72 Icon\", \"column\": \"col-md-12\", \"options\": {\"accept\": \"image/png,image/jpeg,image/svg+xml\", \"max_size\": \"2048\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Upload 72x72 pixel icon for your PWA. Recommended: PNG format.\", \"validation\": \"required|image|mimes:png,jpg,jpeg,svg|max:2048\", \"placeholder\": \"Upload 72x72 pixel icon (PNG, JPG, SVG)\"}', NULL, NULL),
(50, 'pwa', 'pwa_icon_96x96', '/pwa-icons/icon-96x96.png', 'active', '{\"type\": \"file\", \"label\": \"96x96 Icon\", \"column\": \"col-md-12\", \"options\": {\"accept\": \"image/png,image/jpeg,image/svg+xml\", \"max_size\": \"2048\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Upload 96x96 pixel icon for your PWA. Recommended: PNG format.\", \"validation\": \"required|image|mimes:png,jpg,jpeg,svg|max:2048\", \"placeholder\": \"Upload 96x96 pixel icon (PNG, JPG, SVG)\"}', NULL, NULL),
(51, 'pwa', 'pwa_icon_128x128', '/pwa-icons/icon-128x128.png', 'active', '{\"type\": \"file\", \"label\": \"128x128 Icon\", \"column\": \"col-md-12\", \"options\": {\"accept\": \"image/png,image/jpeg,image/svg+xml\", \"max_size\": \"2048\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Upload 128x128 pixel icon for your PWA. Recommended: PNG format.\", \"validation\": \"required|image|mimes:png,jpg,jpeg,svg|max:2048\", \"placeholder\": \"Upload 128x128 pixel icon (PNG, JPG, SVG)\"}', NULL, NULL),
(52, 'pwa', 'pwa_icon_144x144', '/pwa-icons/icon-144x144.png', 'active', '{\"type\": \"file\", \"label\": \"144x144 Icon\", \"column\": \"col-md-12\", \"options\": {\"accept\": \"image/png,image/jpeg,image/svg+xml\", \"max_size\": \"2048\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Upload 144x144 pixel icon for your PWA. Recommended: PNG format.\", \"validation\": \"required|image|mimes:png,jpg,jpeg,svg|max:2048\", \"placeholder\": \"Upload 144x144 pixel icon (PNG, JPG, SVG)\"}', NULL, NULL),
(53, 'pwa', 'pwa_icon_152x152', '/pwa-icons/icon-152x152.png', 'active', '{\"type\": \"file\", \"label\": \"152x152 Icon\", \"column\": \"col-md-12\", \"options\": {\"accept\": \"image/png,image/jpeg,image/svg+xml\", \"max_size\": \"2048\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Upload 152x152 pixel icon (Apple Touch Icon). Recommended: PNG format.\", \"validation\": \"required|image|mimes:png,jpg,jpeg,svg|max:2048\", \"placeholder\": \"Upload 152x152 pixel icon (PNG, JPG, SVG)\"}', NULL, NULL),
(54, 'pwa', 'pwa_icon_192x192', '/pwa-icons/icon-192x192.png', 'active', '{\"type\": \"file\", \"label\": \"192x192 Icon\", \"column\": \"col-md-12\", \"options\": {\"accept\": \"image/png,image/jpeg,image/svg+xml\", \"max_size\": \"2048\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Upload 192x192 pixel icon for your PWA. Recommended: PNG format.\", \"validation\": \"required|image|mimes:png,jpg,jpeg,svg|max:2048\", \"placeholder\": \"Upload 192x192 pixel icon (PNG, JPG, SVG)\"}', NULL, NULL),
(55, 'pwa', 'pwa_icon_384x384', '/pwa-icons/icon-384x384.png', 'active', '{\"type\": \"file\", \"label\": \"384x384 Icon\", \"column\": \"col-md-12\", \"options\": {\"accept\": \"image/png,image/jpeg,image/svg+xml\", \"max_size\": \"2048\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Upload 384x384 pixel icon for your PWA. Recommended: PNG format.\", \"validation\": \"required|image|mimes:png,jpg,jpeg,svg|max:2048\", \"placeholder\": \"Upload 384x384 pixel icon (PNG, JPG, SVG)\"}', NULL, NULL),
(56, 'pwa', 'pwa_icon_512x512', '/pwa-icons/icon-512x512.png', 'active', '{\"type\": \"file\", \"label\": \"512x512 Icon\", \"column\": \"col-md-12\", \"options\": {\"accept\": \"image/png,image/jpeg,image/svg+xml\", \"max_size\": \"2048\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Upload 512x512 pixel icon for your PWA. Recommended: PNG format.\", \"validation\": \"required|image|mimes:png,jpg,jpeg,svg|max:2048\", \"placeholder\": \"Upload 512x512 pixel icon (PNG, JPG, SVG)\"}', NULL, NULL),
(57, 'pwa', 'pwa_apple_touch_icon', '/pwa-icons/icon-152x152.png', 'active', '{\"type\": \"file\", \"label\": \"Apple Touch Icon\", \"column\": \"col-md-12\", \"options\": {\"accept\": \"image/png,image/jpeg,image/svg+xml\", \"max_size\": \"2048\"}, \"doc_link\": \"https://web.dev/progressive-web-apps/\", \"doc_text\": \"Upload Apple touch icon for iOS devices. Recommended: PNG format.\", \"validation\": \"required|image|mimes:png,jpg,jpeg,svg|max:2048\", \"placeholder\": \"Upload Apple touch icon (PNG, JPG, SVG)\"}', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `languages`
--

CREATE TABLE `languages` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `native` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rtl` tinyint DEFAULT '0',
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `json_exist` tinyint DEFAULT '0',
  `is_default` tinyint DEFAULT '0',
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `languages`
--

INSERT INTO `languages` (`id`, `code`, `name`, `native`, `rtl`, `status`, `json_exist`, `is_default`, `company_id`, `branch_id`, `created_at`, `updated_at`) VALUES
(1, 'af', 'Afrikaans', 'Afrikaans', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(2, 'am', 'Amharic', 'አማርኛ', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(3, 'ar', 'Arabic', 'العربية', 1, 'active', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(4, 'ay', 'Aymara', 'Aymar', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(5, 'az', 'Azerbaijani', 'Azərbaycanca / آذربايجان', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(6, 'be', 'Belarusian', 'Беларуская', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(7, 'bg', 'Bulgarian', 'Български', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(8, 'bi', 'Bislama', 'Bislama', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(9, 'bn', 'Bengali', 'বাংলা', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(10, 'bs', 'Bosnian', 'Bosanski', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(11, 'ca', 'Catalan', 'Català', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(12, 'ch', 'Chamorro', 'Chamoru', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(13, 'cs', 'Czech', 'Česky', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(14, 'da', 'Danish', 'Dansk', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(15, 'de', 'German', 'Deutsch', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(16, 'dv', 'Divehi', 'ދިވެހިބަސް', 1, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(17, 'dz', 'Dzongkha', 'ཇོང་ཁ', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(18, 'el', 'Greek', 'Ελληνικά', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(19, 'en', 'English', 'English', 0, 'active', 0, 1, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(20, 'es', 'Spanish', 'Español', 0, 'active', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(21, 'et', 'Estonian', 'Eesti', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(22, 'eu', 'Basque', 'Euskara', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(23, 'fa', 'Persian', 'فارسی', 1, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(24, 'ff', 'Peul', 'Fulfulde', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(25, 'fi', 'Finnish', 'Suomi', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(26, 'fj', 'Fijian', 'Na Vosa Vakaviti', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(27, 'fo', 'Faroese', 'Føroyskt', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(28, 'fr', 'French', 'Français', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(29, 'ga', 'Irish', 'Gaeilge', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(30, 'gl', 'Galician', 'Galego', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(31, 'gn', 'Guarani', 'Avañe\'ẽ', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(32, 'gv', 'Manx', 'Gaelg', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(33, 'he', 'Hebrew', 'עברית', 1, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(34, 'hi', 'Hindi', 'हिन्दी', 0, 'active', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(35, 'hr', 'Croatian', 'Hrvatski', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(36, 'ht', 'Haitian', 'Krèyol ayisyen', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(37, 'hu', 'Hungarian', 'Magyar', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(38, 'hy', 'Armenian', 'Հայերեն', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(39, 'indo', 'Indonesian', 'Bahasa Indonesia', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(40, 'is', 'Icelandic', 'Íslenska', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(41, 'it', 'Italian', 'Italiano', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(42, 'ja', 'Japanese', '日本語', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(43, 'ka', 'Georgian', 'ქართული', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(44, 'kg', 'Kongo', 'KiKongo', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(45, 'kk', 'Kazakh', 'Қазақша', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(46, 'kl', 'Greenlandic', 'Kalaallisut', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(47, 'km', 'Cambodian', 'ភាសាខ្មែរ', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(48, 'ko', 'Korean', '한국어', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(49, 'ku', 'Kurdish', 'Kurdî / كوردی', 1, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(50, 'ky', 'Kirghiz', 'Kırgızca / Кыргызча', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(51, 'la', 'Latin', 'Latina', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(52, 'lb', 'Luxembourgish', 'Lëtzebuergesch', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(53, 'ln', 'Lingala', 'Lingála', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(54, 'lo', 'Laotian', 'ລາວ / Pha xa lao', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(55, 'lt', 'Lithuanian', 'Lietuvių', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(56, 'lu', 'Luxembourg', 'Luxembourg', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(57, 'lv', 'Latvian', 'Latviešu', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(58, 'mg', 'Malagasy', 'Malagasy', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(59, 'mh', 'Marshallese', 'Kajin Majel / Ebon', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(60, 'mi', 'Maori', 'Māori', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(61, 'mk', 'Macedonian', 'Македонски', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(62, 'mn', 'Mongolian', 'Монгол', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(63, 'ms', 'Malay', 'Bahasa Melayu', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(64, 'mt', 'Maltese', 'bil-Malti', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(65, 'my', 'Burmese', 'မြန်မာစာ', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(66, 'na', 'Nauruan', 'Dorerin Naoero', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(67, 'nb', 'Bokmål', 'Bokmål', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(68, 'nd', 'North Ndebele', 'Sindebele', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(69, 'ne', 'Nepali', 'नेपाली', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(70, 'nl', 'Dutch', 'Nederlands', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(71, 'nn', 'Norwegian Nynorsk', 'Norsk (nynorsk)', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(72, 'no', 'Norwegian', 'Norsk (bokmål / riksmål)', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(73, 'nr', 'South Ndebele', 'isiNdebele', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(74, 'ny', 'Chichewa', 'Chi-Chewa', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(75, 'oc', 'Occitan', 'Occitan', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(76, 'pa', 'Panjabi / Punjabi', 'ਪੰਜਾਬੀ / पंजाबी / پنجابي', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(77, 'pl', 'Polish', 'Polski', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(78, 'ps', 'Pashto', 'پښتو', 1, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(79, 'pt', 'Portuguese', 'Português', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(80, 'qu', 'Quechua', 'Runa Simi', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(81, 'rn', 'Kirundi', 'Kirundi', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(82, 'ro', 'Romanian', 'Română', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(83, 'ru', 'Russian', 'Русский', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(84, 'rw', 'Rwandi', 'Kinyarwandi', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(85, 'sg', 'Sango', 'Sängö', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(86, 'si', 'Sinhalese', 'සිංහල', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(87, 'sk', 'Slovak', 'Slovenčina', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(88, 'sl', 'Slovenian', 'Slovenščina', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(89, 'sm', 'Samoan', 'Gagana Samoa', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(90, 'sn', 'Shona', 'chiShona', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(91, 'so', 'Somalia', 'Soomaaliga', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(92, 'sq', 'Albanian', 'Shqip', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(93, 'sr', 'Serbian', 'Српски', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(94, 'ss', 'Swati', 'SiSwati', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(95, 'st', 'Southern Sotho', 'Sesotho', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(96, 'sv', 'Swedish', 'Svenska', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(97, 'sw', 'Swahili', 'Kiswahili', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(98, 'ta', 'Tamil', 'தமிழ்', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(99, 'tg', 'Tajik', 'Тоҷикӣ', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(100, 'th', 'Thai', 'ไทย / Phasa Thai', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(101, 'ti', 'Tigrinya', 'ትግርኛ', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(102, 'tk', 'Turkmen', 'Туркмен /تركمن ', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(103, 'tn', 'Tswana', 'Setswana', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(104, 'to', 'Tonga', 'Lea Faka-Tonga', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(105, 'tr', 'Turkish', 'Türkçe', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(106, 'ts', 'Tsonga', 'Xitsonga', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(107, 'uk', 'Ukrainian', 'Українська', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(108, 'ur', 'Urdu', 'اردو', 1, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(109, 'uz', 'Uzbek', 'Ўзбек', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(110, 've', 'Venda', 'Tshivenḓa', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(111, 'vi', 'Vietnamese', 'Tiếng Việt', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(112, 'xh', 'Xhosa', 'isiXhosa', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(113, 'zh', 'Chinese Simplified', '中文', 0, 'active', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(114, 'zu', 'Zulu', 'isiZulu', 0, 'inactive', 0, 0, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53');

-- --------------------------------------------------------

--
-- Table structure for table `leave_assigns`
--

CREATE TABLE `leave_assigns` (
  `id` bigint UNSIGNED NOT NULL,
  `type_id` bigint UNSIGNED NOT NULL,
  `days` int NOT NULL,
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `department_id` bigint UNSIGNED DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_assigns`
--

INSERT INTO `leave_assigns` (`id`, `type_id`, `days`, `status`, `user_id`, `department_id`, `created_by`, `updated_by`, `company_id`, `branch_id`, `created_at`, `updated_at`) VALUES
(1, 1, 365, 'active', NULL, 1, 1, 1, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(2, 1, 365, 'active', NULL, 2, 1, 1, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(3, 1, 365, 'active', NULL, 3, 1, 1, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(4, 1, 365, 'active', NULL, 4, 1, 1, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53');

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

CREATE TABLE `leave_requests` (
  `id` bigint UNSIGNED NOT NULL,
  `leave_assign_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `apply_date` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `leave_from` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `leave_to` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `days` int NOT NULL,
  `reason` longtext COLLATE utf8mb4_unicode_ci,
  `response` longtext COLLATE utf8mb4_unicode_ci COMMENT 'admin response',
  `substitute_id` bigint UNSIGNED DEFAULT NULL,
  `attachments` json DEFAULT NULL,
  `status` enum('approved','pending','rejected','cancelled','referred') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'approved',
  `manager_id` bigint UNSIGNED DEFAULT NULL,
  `referred_to` bigint UNSIGNED DEFAULT NULL,
  `action_log` json DEFAULT NULL,
  `force_paid_leave` tinyint(1) NOT NULL DEFAULT '0',
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leave_types`
--

CREATE TABLE `leave_types` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_paid` tinyint DEFAULT NULL,
  `primary_assign` int DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `gender` enum('Male','Female','Unisex','Others','All') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_types`
--

INSERT INTO `leave_types` (`id`, `name`, `status`, `is_paid`, `primary_assign`, `created_by`, `updated_by`, `gender`, `company_id`, `branch_id`, `created_at`, `updated_at`) VALUES
(1, 'Unpaid Leave', 'active', 0, 0, NULL, NULL, 'All', 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2013_10_11_000000_create_countries_table', 1),
(2, '2014_09_11_000003_create_companies_table', 1),
(3, '2014_10_11_000001_create_branches_table', 1),
(4, '2014_10_11_000004_create_roles_table', 1),
(5, '2014_10_11_000005_create_role_wise_permissions_table', 1),
(6, '2014_10_11_000015_create_departments_table', 1),
(7, '2014_10_11_000015_create_designations_table', 1),
(8, '2014_10_12_000000_create_users_table', 1),
(9, '2014_10_12_100000_create_password_resets_table', 1),
(10, '2019_08_19_000000_create_failed_jobs_table', 1),
(11, '2019_12_14_000001_create_personal_access_tokens_table', 1),
(12, '2020_06_01_130821_create_settings_table', 1),
(13, '2022_01_05_105820_create_leave_types_table', 1),
(14, '2022_01_05_111318_create_leave_assigns_table', 1),
(15, '2022_01_05_112116_create_leave_requests_table', 1),
(16, '2022_01_23_165353_create_weekends_table', 1),
(17, '2022_01_26_104953_create_duty_schedules_table', 1),
(18, '2022_02_07_144952_create_attendances_table', 1),
(19, '2022_03_10_114654_create_support_tickets_table', 1),
(20, '2022_03_10_114655_create_ticket_replies_table', 1),
(21, '2022_03_10_131726_create_notices_table', 1),
(22, '2022_03_13_112853_create_appointments_table', 1),
(23, '2022_05_19_055538_create_notice_departments_table', 1),
(24, '2022_06_11_075042_create_date_formats_table', 1),
(25, '2022_06_18_154114_create_languages_table', 1),
(26, '2023_09_21_155520_create_jobs_table', 1),
(27, '2024_03_21_000000_create_holidays_table', 1),
(28, '2024_03_21_000001_create_holiday_applied_departments_table', 1),
(29, '2024_06_24_181403_create_performances_table', 1),
(30, '2024_06_26_120750_create_brand_settings_table', 1),
(31, '2024_09_03_161027_add_softdelete_to_companies_table', 1),
(32, '2025_05_14_183118_create_promotions_table', 1),
(33, '2025_05_15_170704_create_resignations_table', 1),
(34, '2025_05_15_184042_create_terminations_table', 1),
(35, '2025_05_16_180817_create_award_types_table', 1),
(36, '2025_05_16_181504_create_awards_table', 1),
(37, '2025_05_26_121732_create_user_personal_documents_table', 1),
(38, '2025_06_02_110830_create_salary_configurations_table', 1),
(39, '2025_06_02_110943_create_user_infos_table', 1),
(40, '2025_06_02_111037_create_attendance_configurations_table', 1),
(41, '2025_06_03_164414_create_sticky_notes_table', 1),
(42, '2025_06_04_190638_create_user_wise_permissions_table', 1),
(43, '2025_06_16_122343_create_employee_lifecycles_table', 1),
(44, '2025_06_17_104915_create_user_duty_schedules_table', 1),
(45, '2025_07_14_145223_create_addon_settings_table', 1),
(46, '2025_07_17_165802_create_integrations_table', 1),
(47, '2025_07_17_171544_create_integration_settings_table', 1),
(48, '2025_07_24_120457_create_notifications_table', 1),
(49, '2025_08_25_122556_create_expense_claims_table', 1),
(50, '2025_09_22_091914_add_indexes_for_attendance_report', 1),
(51, '2025_10_08_063601_create_sessions_table', 1),
(52, '2025_10_08_064145_create_cache_table', 1),
(53, '2025_10_10_090231_create_bulletins_table', 1),
(54, '2025_10_13_064519_create_user_document_types_table', 1),
(55, '2025_10_13_064520_create_documents_table', 1),
(56, '2025_10_13_064537_create_user_documents_table', 1),
(57, '2025_10_13_064644_create_user_document_requests_table', 1),
(58, '2025_10_13_064645_create_document_settings_table', 1),
(59, '2025_10_27_055730_create_salary_generates_table', 1),
(60, '2025_10_27_055757_create_pay_slips_table', 1),
(61, '2025_10_28_061101_add_images_to_attendances_table', 1),
(62, '2025_10_31_000001_create_appointment_notes_table', 1),
(63, '2025_11_04_055417_create_database_backups_table', 1),
(64, '2026_01_02_125001_add_salary_reminder_column_to_salary_configurations_table', 1),
(65, '2026_02_16_045842_add_reason_required_to_departments_table', 1);

-- --------------------------------------------------------

--
-- Table structure for table `notices`
--

CREATE TABLE `notices` (
  `id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date` date DEFAULT NULL,
  `expire_date` date DEFAULT NULL,
  `attachment` json DEFAULT NULL,
  `signature` json DEFAULT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notice_departments`
--

CREATE TABLE `notice_departments` (
  `id` bigint UNSIGNED NOT NULL,
  `notice_id` bigint UNSIGNED NOT NULL,
  `department_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint UNSIGNED NOT NULL,
  `receiver_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci,
  `is_seen` tinyint(1) NOT NULL DEFAULT '0',
  `seen_at` timestamp NULL DEFAULT NULL,
  `web_redirect_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile_redirect_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_data` json DEFAULT NULL,
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pay_slips`
--

CREATE TABLE `pay_slips` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `salary_generate_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `type` enum('monthly','weekly','daily','hourly') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'monthly',
  `basic_salary` decimal(12,2) NOT NULL DEFAULT '0.00',
  `adjusted_basic` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gross_salary` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_allowance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_deduction` decimal(12,2) NOT NULL DEFAULT '0.00',
  `net_salary` decimal(12,2) NOT NULL DEFAULT '0.00',
  `allowance_summary` json DEFAULT NULL,
  `deduction_summary` json DEFAULT NULL,
  `attendance_summary` json DEFAULT NULL,
  `total_hours` decimal(8,2) DEFAULT NULL,
  `status` enum('pending','reviewed','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `performances`
--

CREATE TABLE `performances` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `team_leader_or_rep` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `shift` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employment_status` enum('Permanent','On Probation') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `overall_performance` enum('Below Average','Average','Good') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `leave_status` enum('Less','Moderate','High','Excessive') COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Less / Moderate ( 1 every month) / High (more than 1 every month) / Excessive (too many leaves without proper reasoning)',
  `leaves_on_monday_or_friday` tinyint(1) DEFAULT NULL,
  `verbal_warning_count` int DEFAULT NULL,
  `write_up_count` int DEFAULT NULL,
  `tl_ranking` enum('Below Average','Average','Good') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tl_review` text COLLATE utf8mb4_unicode_ci,
  `hr_ranking` enum('Below Average','Average','Good') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hr_review` text COLLATE utf8mb4_unicode_ci,
  `date` date DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `promotions`
--

CREATE TABLE `promotions` (
  `id` bigint UNSIGNED NOT NULL,
  `employee_id` bigint UNSIGNED NOT NULL,
  `promotion_from_id` bigint UNSIGNED NOT NULL,
  `promotion_to_id` bigint UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `type` enum('promotion','demotion','transfer') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'promotion',
  `is_executed` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resignations`
--

CREATE TABLE `resignations` (
  `id` bigint UNSIGNED NOT NULL,
  `employee_id` bigint UNSIGNED NOT NULL,
  `notice_date` date NOT NULL,
  `date` date NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `is_executed` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `app_login` tinyint(1) DEFAULT '0',
  `web_login` tinyint(1) DEFAULT '0',
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `slug`, `status`, `app_login`, `web_login`, `company_id`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Super admin', 'super-admin', 'active', 1, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53', NULL),
(2, 'HR', 'hr', 'active', 1, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53', NULL),
(3, 'Staff', 'staff', 'active', 1, 1, 1, '2026-02-19 02:49:53', '2026-02-19 02:49:53', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `role_wise_permissions`
--

CREATE TABLE `role_wise_permissions` (
  `id` bigint UNSIGNED NOT NULL,
  `role_id` bigint UNSIGNED NOT NULL,
  `permissions` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_wise_permissions`
--

INSERT INTO `role_wise_permissions` (`id`, `role_id`, `permissions`, `created_at`, `updated_at`) VALUES
(1, 1, '[\"admin_dashboard\", \"hr_dashboard\", \"staff_dashboard\", \"support_ticket_create\", \"support_ticket_delete\", \"support_ticket_manage\", \"support_ticket_view_all\", \"configuration_read\", \"communication_settings_update\", \"expense_claim_read\", \"expense_claim_create\", \"expense_claim_update\", \"expense_claim_delete\", \"expense_claim_requests\", \"note_read\", \"note_create\", \"note_update\", \"note_delete\", \"branch_read\", \"branch_create\", \"branch_update\", \"branch_delete\", \"branch_switch\", \"role_read\", \"role_create\", \"role_update\", \"role_delete\", \"department_read\", \"department_create\", \"department_update\", \"department_delete\", \"designation_read\", \"designation_create\", \"designation_update\", \"designation_delete\", \"notice_read\", \"notice_create\", \"notice_update\", \"notice_delete\", \"employee_list_read\", \"profile_read\", \"user_create\", \"user_update\", \"user_delete\", \"user_restore\", \"password_update\", \"user_permanent_delete\", \"user_permission_update\", \"password_reset_mail\", \"promotion_read\", \"promotion_create\", \"promotion_update\", \"promotion_delete\", \"resignation_read\", \"resignation_create\", \"resignation_update\", \"resignation_delete\", \"termination_read\", \"termination_create\", \"termination_update\", \"termination_delete\", \"attendance_read\", \"attendance_create\", \"absent_attendance_read\", \"manual_attendance_create\", \"see_others_attendance\", \"leave_type_read\", \"leave_type_create\", \"leave_type_update\", \"leave_type_delete\", \"leave_assign_read\", \"leave_assign_create\", \"leave_assign_update\", \"leave_assign_delete\", \"leave_request_read\", \"leave_request_create\", \"leave_request_update\", \"leave_request_delete\", \"leave_request_approve\", \"leave_request_reject\", \"leave_request_refer\", \"weekend_read\", \"weekend_update\", \"holiday_read\", \"holiday_create\", \"holiday_update\", \"holiday_delete\", \"schedule_read\", \"schedule_create\", \"schedule_update\", \"schedule_delete\", \"leave_report_read\", \"tally_attendance_report_read\", \"monthly_worksheet_report_read\", \"monthly_timesheet_read\", \"general_settings_read\", \"general_settings_update\", \"addon_settings_read\", \"addon_settings_update\", \"addons_read\", \"branding_settings_read\", \"branding_settings_update\", \"integration_settings_read\", \"integration_settings_update\", \"currency_read\", \"currency_create\", \"currency_update\", \"currency_delete\", \"language_read\", \"language_create\", \"language_update\", \"language_delete\", \"language_setup\", \"language_make_default\", \"activation_read\", \"activation_update\", \"attendance_profile\", \"contract_profile\", \"notice_profile\", \"html_component_read\", \"duty_calendar_read\", \"notification_read\", \"notification_create\", \"notification_update\", \"notification_delete\", \"employee_directory_read\", \"handsfree_read\", \"handsfree_update\", \"user_device_read\", \"reset_device\", \"appointment_create\", \"appointment_read\", \"appointment_update\", \"appointment_delete\", \"database_backup_read\", \"database_backup_create\", \"database_backup_download\", \"database_backup_delete\", \"payroll_read\", \"payroll_create\", \"payroll_update\", \"payroll_delete\", \"bulletin_read\", \"bulletin_create\", \"bulletin_update\", \"bulletin_delete\", \"official_document_type_read\", \"official_document_type_create\", \"official_document_type_update\", \"official_document_type_delete\", \"official_document_request_read\", \"official_document_request_show\", \"official_document_request_read_all\", \"official_document_request_create\", \"official_document_request_update\", \"official_document_request_delete\", \"employee_documents_read\", \"employee_documents_create\", \"employee_documents_update\", \"employee_documents_delete\", \"performance_read\", \"performance_create\", \"performance_update\", \"performance_delete\", \"award_type_read\", \"award_type_create\", \"award_type_update\", \"award_type_delete\", \"award_read\", \"award_create\", \"award_update\", \"award_delete\", \"selfie_based_attendance_read\", \"selfie_based_attendance_create\", \"selfie_based_attendance_update\", \"selfie_based_attendance_delete\"]', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(2, 2, '[\"hr_dashboard\", \"staff_dashboard\", \"support_ticket_create\", \"support_ticket_delete\", \"support_ticket_manage\", \"expense_claim_read\", \"expense_claim_create\", \"expense_claim_update\", \"expense_claim_delete\", \"expense_claim_requests\", \"note_read\", \"note_create\", \"note_update\", \"note_delete\", \"role_read\", \"role_create\", \"role_update\", \"role_delete\", \"department_read\", \"department_create\", \"department_update\", \"department_delete\", \"designation_read\", \"designation_create\", \"designation_update\", \"designation_delete\", \"notice_read\", \"notice_create\", \"notice_update\", \"notice_delete\", \"employee_list_read\", \"profile_read\", \"user_create\", \"user_update\", \"user_delete\", \"user_restore\", \"password_update\", \"user_permission_update\", \"password_reset_mail\", \"promotion_read\", \"promotion_create\", \"promotion_update\", \"promotion_delete\", \"resignation_read\", \"resignation_create\", \"resignation_update\", \"resignation_delete\", \"termination_read\", \"duty_calendar_read\", \"termination_create\", \"termination_update\", \"termination_delete\", \"attendance_read\", \"attendance_create\", \"absent_attendance_read\", \"manual_attendance_create\", \"see_others_attendance\", \"leave_type_read\", \"leave_type_create\", \"leave_type_update\", \"leave_type_delete\", \"leave_assign_read\", \"leave_assign_create\", \"leave_assign_update\", \"leave_assign_delete\", \"leave_request_read\", \"leave_request_create\", \"leave_request_update\", \"leave_request_delete\", \"leave_request_approve\", \"leave_request_reject\", \"leave_request_refer\", \"weekend_read\", \"weekend_update\", \"holiday_read\", \"holiday_create\", \"holiday_update\", \"holiday_delete\", \"schedule_read\", \"schedule_create\", \"schedule_update\", \"schedule_delete\", \"leave_report_read\", \"tally_attendance_report_read\", \"monthly_worksheet_report_read\", \"monthly_timesheet_read\", \"general_settings_read\", \"general_settings_update\", \"activation_read\", \"activation_update\", \"branding_read\", \"branding_update\", \"attendance_profile\", \"contract_profile\", \"notice_profile\", \"user_device_read\", \"reset_device\", \"appointment_create\", \"appointment_read\", \"appointment_update\", \"appointment_delete\"]', '2026-02-19 02:49:53', '2026-02-19 02:49:53'),
(3, 3, '[\"staff_dashboard\", \"support_ticket_create\", \"support_ticket_delete\", \"support_ticket_manage\", \"expense_claim_read\", \"expense_claim_create\", \"expense_claim_update\", \"expense_claim_delete\", \"note_read\", \"note_create\", \"note_update\", \"note_delete\", \"duty_calendar_read\", \"notice_read\", \"password_update\", \"attendance_read\", \"attendance_create\", \"leave_request_read\", \"leave_request_create\", \"leave_request_delete\", \"attendance_profile\", \"contract_profile\", \"notice_profile\", \"notification_read\", \"notification_create\", \"notification_update\", \"notification_delete\", \"appointment_create\", \"appointment_read\", \"appointment_update\", \"appointment_delete\"]', '2026-02-19 02:49:53', '2026-02-19 02:49:53');

-- --------------------------------------------------------

--
-- Table structure for table `salary_configurations`
--

CREATE TABLE `salary_configurations` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `joining_date` date NOT NULL,
  `contract_start_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `payslip_type` enum('monthly','weekly','daily','hourly') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'monthly',
  `basic_salary` decimal(10,2) DEFAULT NULL,
  `gross_salary` decimal(10,2) DEFAULT NULL,
  `payment_method` enum('cash','bank','cheque') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash',
  `bank_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_account` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `exit_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `next_reminder_date` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `salary_configurations`
--

INSERT INTO `salary_configurations` (`id`, `user_id`, `joining_date`, `contract_start_date`, `contract_end_date`, `payslip_type`, `basic_salary`, `gross_salary`, `payment_method`, `bank_name`, `bank_account`, `exit_date`, `created_at`, `updated_at`, `next_reminder_date`) VALUES
(1, 1, '2020-01-01', NULL, NULL, 'monthly', 60000.00, 120000.00, 'bank', 'Bank of America', '4399806431', NULL, '2026-02-19 02:49:54', '2026-02-19 02:49:54', NULL),
(2, 2, '2020-01-01', NULL, NULL, 'monthly', 40000.00, 80000.00, 'bank', 'Bank of America', '5749401536', NULL, '2026-02-19 02:49:54', '2026-02-19 02:49:54', NULL),
(3, 3, '2020-01-01', NULL, NULL, 'monthly', 30000.00, 60000.00, 'bank', 'Bank of America', '1039667057', NULL, '2026-02-19 02:49:54', '2026-02-19 02:49:54', NULL),
(4, 4, '2020-01-01', NULL, NULL, 'monthly', 30000.00, 60000.00, 'bank', 'Bank of America', '5916581352', NULL, '2026-02-19 02:49:54', '2026-02-19 02:49:54', NULL),
(5, 5, '2020-01-01', NULL, NULL, 'monthly', 30000.00, 60000.00, 'bank', 'Bank of America', '1040908209', NULL, '2026-02-19 02:49:54', '2026-02-19 02:49:54', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `salary_generates`
--

CREATE TABLE `salary_generates` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `department_id` bigint UNSIGNED NOT NULL,
  `payslip_type` enum('monthly','weekly','daily','hourly') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'monthly',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `force_generated` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint UNSIGNED NOT NULL,
  `assigned_to` bigint UNSIGNED DEFAULT NULL,
  `action_log` json DEFAULT NULL,
  `status` enum('draft','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` bigint UNSIGNED NOT NULL,
  `group` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `value` longtext COLLATE utf8mb4_unicode_ci,
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `visibility` enum('hidden','visible') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'visible',
  `input_info` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `group`, `key`, `value`, `company_id`, `status`, `visibility`, `input_info`, `created_at`, `updated_at`) VALUES
(1, 'General', 'date_format', 'd/m/Y', 1, 'active', 'visible', '{\"type\": \"select\", \"label\": \"Date Format\", \"column\": \"col-md-3\", \"options\": {\"Y-m-d\": \"YYYY-MM-DD\", \"Y/m/d\": \"YYYY/MM/DD\", \"d M Y\": \"DD Mon YYYY\", \"d-m-Y\": \"DD-MM-YYYY\", \"d.M.Y\": \"DD.MM.YYYY\", \"d/m/Y\": \"DD/MM/YYYY\", \"j F Y\": \"DD Month YYYY\", \"m-d-Y\": \"MM-DD-YYYY\", \"m/d/Y\": \"MM/DD/YYYY\", \"F j, Y\": \"Month DD, YYYY\", \"M d, Y\": \"Mon DD, YYYY\", \"D, d M Y\": \"Abbr-Day, DD Mon YYYY\", \"l, d M Y\": \"Day, DD Mon YYYY\"}, \"validation\": \"required\", \"placeholder\": \"Select Format\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(2, 'General', 'time_format', 'h:i A', 1, 'active', 'visible', '{\"type\": \"select\", \"label\": \"Time Format\", \"column\": \"col-md-3\", \"options\": {\"H:i\": \"24-hour (HH:MM)\", \"H:i:s\": \"24-hour (HH:MM:SS)\", \"g:i A\": \"12-hour (H:MM AM/PM, no leading 0)\", \"h:i A\": \"12-hour (HH:MM AM/PM)\", \"g:i:s A\": \"12-hour (H:MM:SS AM/PM, no leading 0)\", \"h:i:s A\": \"12-hour (HH:MM:SS AM/PM)\"}, \"validation\": \"required\", \"placeholder\": \"Select Format\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(3, 'General', 'fiscal_year', '1', 1, 'active', 'visible', '{\"type\": \"select\", \"label\": \"Fiscal Year\", \"column\": \"col-md-3\", \"options\": {\"1\": \"January - December\", \"2\": \"February - January\", \"3\": \"March - February\", \"4\": \"April - March\", \"5\": \"May - April\", \"6\": \"June - May\", \"7\": \"July - June\", \"8\": \"August - July\", \"9\": \"September - August\", \"10\": \"October - September\", \"11\": \"November - October\", \"12\": \"December - November\"}, \"validation\": \"required\", \"placeholder\": \"Select Fiscal Year\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(4, 'General', 'salary_deduction_from', 'basic_salary', 1, 'active', 'visible', '{\"type\": \"select\", \"label\": \"Salary Deduction From\", \"column\": \"col-md-3\", \"options\": {\"basic_salary\": \"Basic Salary\", \"gross_salary\": \"Gross Salary\"}, \"validation\": \"required\", \"placeholder\": \"Salary Deduction From\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(5, 'General', 'show_language_switcher_on_header', '1', 1, 'active', 'visible', '{\"type\": \"select_switcher\", \"label\": \"Show Language On Header\", \"column\": \"col-md-3\", \"options\": {\"0\": \"No\", \"1\": \"Yes\"}, \"validation\": \"required\", \"placeholder\": \"Select Status\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(6, 'General', 'skip_mail_configuration', '0', 1, 'active', 'visible', '{\"type\": \"select_switcher\", \"label\": \"Skip Mail Configuration.\", \"column\": \"col-md-3\", \"options\": {\"0\": \"No\", \"1\": \"Yes\"}, \"validation\": \"required\", \"placeholder\": \"Select Status\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(7, 'General', 'default_latitude', '23.8040930', 1, 'active', 'visible', '{\"type\": \"number\", \"label\": \"Default Latitude\", \"column\": \"col-md-2\", \"validation\": \"required\", \"placeholder\": \"Default Latitude\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(8, 'General', 'default_longitude', '90.4152376', 1, 'active', 'visible', '{\"type\": \"number\", \"label\": \"Default Longitude\", \"column\": \"col-md-2\", \"validation\": \"required\", \"placeholder\": \"Default Longitude\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(9, 'General', 'default_map_zoom', '12', 1, 'active', 'visible', '{\"type\": \"number\", \"label\": \"Default Map Zoom\", \"column\": \"col-md-2\", \"validation\": \"required\", \"placeholder\": \"Default Map Zoom\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(10, 'Currency', 'currency', '2', 1, 'active', 'visible', '{\"type\": \"select\", \"label\": \"Default Currency\", \"column\": \"col-md-4\", \"options\": {\"1\": \"BDT\", \"2\": \"USD\", \"3\": \"INR\"}, \"validation\": \"required\", \"placeholder\": \"Select Currency\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(11, 'Currency', 'currency_symbol', '$', 1, 'active', 'visible', '{\"type\": \"text\", \"label\": \"Currency Symbol\", \"column\": \"col-md-4\", \"validation\": \"required|string|max:3\", \"placeholder\": \"Enter Symbol (e.g. $)\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(12, 'Currency', 'currency_code', 'USD', 1, 'active', 'visible', '{\"type\": \"text\", \"label\": \"Currency Code\", \"column\": \"col-md-4\", \"validation\": \"required|string|max:3\", \"placeholder\": \"Enter Code (e.g. USD)\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(13, 'Pages', 'terms_and_conditions', 'By downloading or using the Trusted HRM app, you agree to use the app as provided by Onesttech (“Service Provider”) for commercial purposes. Unauthorized copying, modification, or redistribution of the app is prohibited. The Service Provider may update, modify, or discontinue the app at any time. Users are responsible for their device’s security, maintaining updates, and complying with applicable laws. Continued use of the app constitutes acceptance of these terms.', 1, 'active', 'visible', '{\"type\": \"editor\", \"label\": \"Terms and Conditions\", \"column\": \"col-md-12\", \"validation\": \"nullable\", \"placeholder\": \"Enter Terms & Conditions\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(14, 'Pages', 'privacy_policy', 'The Trusted HRM app collects device and usage information such as IP address, operating system, pages visited, and location data to provide personalized services and improve app functionality. Aggregated and anonymized data may be shared with third-party services for analytics. Personal data is retained only as long as necessary. The app does not knowingly collect information from children under 13. Users may opt out by uninstalling the app. Safeguards are implemented to protect your data, and continued use indicates consent to this policy. For inquiries, contact sales@onesttech.com.', 1, 'active', 'visible', '{\"type\": \"editor\", \"label\": \"Privacy Policy\", \"column\": \"col-md-12\", \"validation\": \"nullable\", \"placeholder\": \"Enter Privacy Policy\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(15, 'Pages', '247_support', '8801959335555', 1, 'active', 'visible', '{\"type\": \"editor\", \"label\": \"247 Support\", \"column\": \"col-md-12\", \"validation\": \"nullable\", \"placeholder\": \"Enter 247 Support\"}', '2026-02-19 02:49:54', '2026-02-19 02:49:54');

-- --------------------------------------------------------

--
-- Table structure for table `sticky_notes`
--

CREATE TABLE `sticky_notes` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` text COLLATE utf8mb4_unicode_ci,
  `color` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#ffff88',
  `priority` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `is_pinned` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` bigint UNSIGNED NOT NULL,
  `date` date DEFAULT NULL,
  `code` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `assigned_id` bigint UNSIGNED DEFAULT NULL,
  `attachment_file` json DEFAULT NULL,
  `subject` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('open','in_progress','resolved','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `type` enum('issue','request','query','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'issue',
  `priority` enum('high','medium','low') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `terminations`
--

CREATE TABLE `terminations` (
  `id` bigint UNSIGNED NOT NULL,
  `employee_id` bigint UNSIGNED NOT NULL,
  `type` enum('retirement','layoff','insubordination','lack_of_skills','others') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'retirement',
  `notice_date` date NOT NULL,
  `date` date NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `is_executed` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ticket_replies`
--

CREATE TABLE `ticket_replies` (
  `id` bigint UNSIGNED NOT NULL,
  `support_ticket_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `message` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachment_file` json DEFAULT NULL,
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image` json DEFAULT NULL,
  `gender` enum('male','female','other') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role_id` bigint UNSIGNED DEFAULT NULL,
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `department_id` bigint UNSIGNED DEFAULT NULL,
  `designation_id` bigint UNSIGNED DEFAULT NULL,
  `status` enum('permanent','probition','contract','suspended','terminated','retired','layoff','resigned') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'probition',
  `job_type` enum('full_time','part_time') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `employee_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `lang` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `manager_id` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `image`, `gender`, `role_id`, `company_id`, `branch_id`, `department_id`, `designation_id`, `status`, `job_type`, `employee_id`, `password`, `email_verified_at`, `lang`, `remember_token`, `deleted_at`, `created_at`, `updated_at`, `manager_id`) VALUES
(1, 'Super Admin', 'admin@example.com', '+1234567890', '{\"disk\": \"public\", \"file\": \"uploads/2026/02/19/avatar/images/1771490993-6996ceb1a1525.webp\"}', 'male', 1, 1, 1, 1, 1, 'permanent', 'full_time', 'ADM-0001', '$2y$12$1V33ZTwsM2BOs7IGkq5pbem86HATsSd0GVFGBGqSuddGQ327Eus1i', '2026-02-19 02:49:53', 'en', NULL, NULL, '2026-02-19 02:49:53', '2026-02-19 02:49:53', NULL),
(2, 'HR Manager', 'hr@example.com', '+1234567891', '{\"disk\": \"public\", \"file\": \"uploads/2026/02/19/avatar/images/1771490993-6996ceb1dfb7f.webp\"}', 'male', 2, 1, 1, 2, 3, 'permanent', 'full_time', 'HR-0001', '$2y$12$jbR5h.GuS8tRUZjAqDUIp.DXbnLvFYnhl1nS.OO.hL0Q2KET2FWjy', '2026-02-19 02:49:53', 'en', NULL, NULL, '2026-02-19 02:49:54', '2026-02-19 02:49:54', NULL),
(3, 'Staff Member', 'staff@example.com', '+1234567892', '{\"disk\": \"public\", \"file\": \"uploads/2026/02/19/avatar/images/1771490994-6996ceb228f56.webp\"}', 'male', 3, 1, 1, 3, 5, 'permanent', 'full_time', 'STF-0001', '$2y$12$sUgWyO5a4JjJb7s0U3qm4uRhmF8dgls1tqEUvL0sLIbiTDH4bZ1Mu', '2026-02-19 02:49:54', 'en', NULL, NULL, '2026-02-19 02:49:54', '2026-02-19 02:49:54', NULL),
(4, 'John Doe', 'john.doe@example.com', '+1234567893', '{\"disk\": \"public\", \"file\": \"uploads/2026/02/19/avatar/images/1771490994-6996ceb26562a.webp\"}', 'male', 2, 1, 1, 2, 3, 'permanent', 'full_time', 'STF-0002', '$2y$12$6RjWesWCaN46/oO9MEgeBeYF0psI/EeBElC1jmNxZ1eZF3VbjqbAK', '2026-02-19 02:49:54', 'en', NULL, NULL, '2026-02-19 02:49:54', '2026-02-19 02:49:54', NULL),
(5, 'Jane Smith', 'jane.smith@example.com', '+1234567894', '{\"disk\": \"public\", \"file\": \"uploads/2026/02/19/avatar/images/1771490994-6996ceb2a2004.webp\"}', 'male', 3, 1, 1, 4, 8, 'permanent', 'full_time', 'STF-0003', '$2y$12$C59ICZ/yGaFX0Iwpu3NrCu6s0sKV28J1f18DoMQpR8XmS/2KAhjNq', '2026-02-19 02:49:54', 'en', NULL, NULL, '2026-02-19 02:49:54', '2026-02-19 02:49:54', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_documents`
--

CREATE TABLE `user_documents` (
  `id` bigint UNSIGNED NOT NULL,
  `document_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_expiration` date DEFAULT NULL,
  `document_request_description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','active','inactive','approved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `document_request_date` date DEFAULT NULL,
  `document_notification_date` date DEFAULT NULL,
  `attachment` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `document_id` bigint UNSIGNED NOT NULL,
  `submitted_date` date DEFAULT NULL,
  `document_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_document_requests`
--

CREATE TABLE `user_document_requests` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `user_document_type_id` bigint UNSIGNED NOT NULL,
  `response_description` text COLLATE utf8mb4_unicode_ci,
  `response_date` date DEFAULT NULL,
  `response_by` bigint UNSIGNED DEFAULT NULL,
  `request_by` bigint UNSIGNED DEFAULT NULL,
  `request_description` text COLLATE utf8mb4_unicode_ci,
  `request_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `request_date` date DEFAULT NULL,
  `authorized_person` bigint UNSIGNED DEFAULT NULL,
  `official_seal` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `informed_to` bigint UNSIGNED DEFAULT NULL,
  `forward_person` bigint UNSIGNED DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','approved','rejected','forward') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejected_by` bigint UNSIGNED DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_document_types`
--

CREATE TABLE `user_document_types` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(91) COLLATE utf8mb4_unicode_ci NOT NULL,
  `request_template` text COLLATE utf8mb4_unicode_ci COMMENT 'HTML markup for request template',
  `response_template` text COLLATE utf8mb4_unicode_ci COMMENT 'HTML markup for response template',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_duty_schedules`
--

CREATE TABLE `user_duty_schedules` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `duty_schedule_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_duty_schedules`
--

INSERT INTO `user_duty_schedules` (`id`, `user_id`, `duty_schedule_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(2, 2, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(3, 3, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(4, 4, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(5, 5, 1, '2026-02-19 02:49:54', '2026-02-19 02:49:54');

-- --------------------------------------------------------

--
-- Table structure for table `user_infos`
--

CREATE TABLE `user_infos` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `blood_group` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `religion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `marital_status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_relation` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `speak_language` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_percentage` int NOT NULL DEFAULT '0',
  `country_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_infos`
--

INSERT INTO `user_infos` (`id`, `user_id`, `address`, `birth_date`, `blood_group`, `religion`, `marital_status`, `emergency_contact`, `emergency_contact_number`, `emergency_contact_relation`, `speak_language`, `profile_percentage`, `country_id`, `created_at`, `updated_at`) VALUES
(1, 1, '3234 Kaylee Green\nKrystinafort, IL 11289', '1981-03-01', 'AB+', 'Buddhism', 'Married', 'Prof. Dana Kohler', '+15512306396', 'Sibling', 'Spanish', 61, 164, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(2, 2, '31063 Schuster Groves Suite 178\nZboncakfort, RI 68131-2379', '1982-11-11', 'B+', 'None', 'Married', 'Prof. Michale Kling', '+1-301-867-8320', 'Friend', 'Arabic', 61, 9, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(3, 3, '13995 Ebert Park Apt. 974\nSouth Modestaborough, MO 41174-9274', '1978-08-18', 'A-', 'Islam', 'Divorced', 'Jordy Rolfson I', '657.584.8321', 'Friend', 'Spanish', 61, 155, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(4, 4, '4757 Doyle Glen\nNew Eddie, AK 30673', '1976-10-30', 'O-', 'Christianity', 'Divorced', 'Baron Bernhard', '901.329.8354', 'Parent', 'English', 61, 86, '2026-02-19 02:49:54', '2026-02-19 02:49:54'),
(5, 5, '87175 Boyer Gateway Suite 183\nWisokychester, IL 05063', '1972-08-16', 'A+', 'Buddhism', 'Single', 'Jennie Oberbrunner I', '201-475-5296', 'Parent', 'Arabic', 61, 74, '2026-02-19 02:49:54', '2026-02-19 02:49:54');

-- --------------------------------------------------------

--
-- Table structure for table `user_personal_documents`
--

CREATE TABLE `user_personal_documents` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `passport_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `passport_file` json DEFAULT NULL,
  `passport_expire_date` date DEFAULT NULL,
  `labour_identification_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `labour_identification_file` json DEFAULT NULL,
  `labour_identification_expire_date` date DEFAULT NULL,
  `social_security_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `social_security_file` json DEFAULT NULL,
  `nid_card_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nid_card_file` json DEFAULT NULL,
  `tin_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tin_file` json DEFAULT NULL,
  `company_id` bigint UNSIGNED DEFAULT NULL,
  `branch_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_wise_permissions`
--

CREATE TABLE `user_wise_permissions` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `permissions` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_wise_permissions`
--

INSERT INTO `user_wise_permissions` (`id`, `user_id`, `permissions`, `created_at`, `updated_at`) VALUES
(1, 1, '[\"admin_dashboard\", \"hr_dashboard\", \"staff_dashboard\", \"support_ticket_create\", \"support_ticket_delete\", \"support_ticket_manage\", \"support_ticket_view_all\", \"configuration_read\", \"communication_settings_update\", \"expense_claim_read\", \"expense_claim_create\", \"expense_claim_update\", \"expense_claim_delete\", \"expense_claim_requests\", \"note_read\", \"note_create\", \"note_update\", \"note_delete\", \"branch_read\", \"branch_create\", \"branch_update\", \"branch_delete\", \"branch_switch\", \"role_read\", \"role_create\", \"role_update\", \"role_delete\", \"department_read\", \"department_create\", \"department_update\", \"department_delete\", \"designation_read\", \"designation_create\", \"designation_update\", \"designation_delete\", \"notice_read\", \"notice_create\", \"notice_update\", \"notice_delete\", \"employee_list_read\", \"profile_read\", \"user_create\", \"user_update\", \"user_delete\", \"user_restore\", \"password_update\", \"user_permanent_delete\", \"user_permission_update\", \"password_reset_mail\", \"promotion_read\", \"promotion_create\", \"promotion_update\", \"promotion_delete\", \"resignation_read\", \"resignation_create\", \"resignation_update\", \"resignation_delete\", \"termination_read\", \"termination_create\", \"termination_update\", \"termination_delete\", \"attendance_read\", \"attendance_create\", \"absent_attendance_read\", \"manual_attendance_create\", \"see_others_attendance\", \"leave_type_read\", \"leave_type_create\", \"leave_type_update\", \"leave_type_delete\", \"leave_assign_read\", \"leave_assign_create\", \"leave_assign_update\", \"leave_assign_delete\", \"leave_request_read\", \"leave_request_create\", \"leave_request_update\", \"leave_request_delete\", \"leave_request_approve\", \"leave_request_reject\", \"leave_request_refer\", \"weekend_read\", \"weekend_update\", \"holiday_read\", \"holiday_create\", \"holiday_update\", \"holiday_delete\", \"schedule_read\", \"schedule_create\", \"schedule_update\", \"schedule_delete\", \"leave_report_read\", \"tally_attendance_report_read\", \"monthly_worksheet_report_read\", \"monthly_timesheet_read\", \"general_settings_read\", \"general_settings_update\", \"addon_settings_read\", \"addon_settings_update\", \"addons_read\", \"branding_settings_read\", \"branding_settings_update\", \"integration_settings_read\", \"integration_settings_update\", \"currency_read\", \"currency_create\", \"currency_update\", \"currency_delete\", \"language_read\", \"language_create\", \"language_update\", \"language_delete\", \"language_setup\", \"language_make_default\", \"activation_read\", \"activation_update\", \"attendance_profile\", \"contract_profile\", \"notice_profile\", \"html_component_read\", \"duty_calendar_read\", \"notification_read\", \"notification_create\", \"notification_update\", \"notification_delete\", \"employee_directory_read\", \"handsfree_read\", \"handsfree_update\", \"user_device_read\", \"reset_device\", \"appointment_create\", \"appointment_read\", \"appointment_update\", \"appointment_delete\", \"database_backup_read\", \"database_backup_create\", \"database_backup_download\", \"database_backup_delete\", \"payroll_read\", \"payroll_create\", \"payroll_update\", \"payroll_delete\", \"bulletin_read\", \"bulletin_create\", \"bulletin_update\", \"bulletin_delete\", \"official_document_type_read\", \"official_document_type_create\", \"official_document_type_update\", \"official_document_type_delete\", \"official_document_request_read\", \"official_document_request_show\", \"official_document_request_read_all\", \"official_document_request_create\", \"official_document_request_update\", \"official_document_request_delete\", \"employee_documents_read\", \"employee_documents_create\", \"employee_documents_update\", \"employee_documents_delete\", \"performance_read\", \"performance_create\", \"performance_update\", \"performance_delete\", \"award_type_read\", \"award_type_create\", \"award_type_update\", \"award_type_delete\", \"award_read\", \"award_create\", \"award_update\", \"award_delete\", \"selfie_based_attendance_read\", \"selfie_based_attendance_create\", \"selfie_based_attendance_update\", \"selfie_based_attendance_delete\"]', NULL, NULL),
(2, 2, '[\"hr_dashboard\", \"staff_dashboard\", \"support_ticket_create\", \"support_ticket_delete\", \"support_ticket_manage\", \"expense_claim_read\", \"expense_claim_create\", \"expense_claim_update\", \"expense_claim_delete\", \"expense_claim_requests\", \"note_read\", \"note_create\", \"note_update\", \"note_delete\", \"role_read\", \"role_create\", \"role_update\", \"role_delete\", \"department_read\", \"department_create\", \"department_update\", \"department_delete\", \"designation_read\", \"designation_create\", \"designation_update\", \"designation_delete\", \"notice_read\", \"notice_create\", \"notice_update\", \"notice_delete\", \"employee_list_read\", \"profile_read\", \"user_create\", \"user_update\", \"user_delete\", \"user_restore\", \"password_update\", \"user_permission_update\", \"password_reset_mail\", \"promotion_read\", \"promotion_create\", \"promotion_update\", \"promotion_delete\", \"resignation_read\", \"resignation_create\", \"resignation_update\", \"resignation_delete\", \"termination_read\", \"duty_calendar_read\", \"termination_create\", \"termination_update\", \"termination_delete\", \"attendance_read\", \"attendance_create\", \"absent_attendance_read\", \"manual_attendance_create\", \"see_others_attendance\", \"leave_type_read\", \"leave_type_create\", \"leave_type_update\", \"leave_type_delete\", \"leave_assign_read\", \"leave_assign_create\", \"leave_assign_update\", \"leave_assign_delete\", \"leave_request_read\", \"leave_request_create\", \"leave_request_update\", \"leave_request_delete\", \"leave_request_approve\", \"leave_request_reject\", \"leave_request_refer\", \"weekend_read\", \"weekend_update\", \"holiday_read\", \"holiday_create\", \"holiday_update\", \"holiday_delete\", \"schedule_read\", \"schedule_create\", \"schedule_update\", \"schedule_delete\", \"leave_report_read\", \"tally_attendance_report_read\", \"monthly_worksheet_report_read\", \"monthly_timesheet_read\", \"general_settings_read\", \"general_settings_update\", \"activation_read\", \"activation_update\", \"branding_read\", \"branding_update\", \"attendance_profile\", \"contract_profile\", \"notice_profile\", \"user_device_read\", \"reset_device\", \"appointment_create\", \"appointment_read\", \"appointment_update\", \"appointment_delete\"]', NULL, NULL),
(3, 3, '[\"staff_dashboard\", \"support_ticket_create\", \"support_ticket_delete\", \"support_ticket_manage\", \"expense_claim_read\", \"expense_claim_create\", \"expense_claim_update\", \"expense_claim_delete\", \"note_read\", \"note_create\", \"note_update\", \"note_delete\", \"duty_calendar_read\", \"notice_read\", \"password_update\", \"attendance_read\", \"attendance_create\", \"leave_request_read\", \"leave_request_create\", \"leave_request_delete\", \"attendance_profile\", \"contract_profile\", \"notice_profile\", \"notification_read\", \"notification_create\", \"notification_update\", \"notification_delete\", \"appointment_create\", \"appointment_read\", \"appointment_update\", \"appointment_delete\"]', NULL, NULL),
(4, 4, '[\"hr_dashboard\", \"staff_dashboard\", \"support_ticket_create\", \"support_ticket_delete\", \"support_ticket_manage\", \"expense_claim_read\", \"expense_claim_create\", \"expense_claim_update\", \"expense_claim_delete\", \"expense_claim_requests\", \"note_read\", \"note_create\", \"note_update\", \"note_delete\", \"role_read\", \"role_create\", \"role_update\", \"role_delete\", \"department_read\", \"department_create\", \"department_update\", \"department_delete\", \"designation_read\", \"designation_create\", \"designation_update\", \"designation_delete\", \"notice_read\", \"notice_create\", \"notice_update\", \"notice_delete\", \"employee_list_read\", \"profile_read\", \"user_create\", \"user_update\", \"user_delete\", \"user_restore\", \"password_update\", \"user_permission_update\", \"password_reset_mail\", \"promotion_read\", \"promotion_create\", \"promotion_update\", \"promotion_delete\", \"resignation_read\", \"resignation_create\", \"resignation_update\", \"resignation_delete\", \"termination_read\", \"duty_calendar_read\", \"termination_create\", \"termination_update\", \"termination_delete\", \"attendance_read\", \"attendance_create\", \"absent_attendance_read\", \"manual_attendance_create\", \"see_others_attendance\", \"leave_type_read\", \"leave_type_create\", \"leave_type_update\", \"leave_type_delete\", \"leave_assign_read\", \"leave_assign_create\", \"leave_assign_update\", \"leave_assign_delete\", \"leave_request_read\", \"leave_request_create\", \"leave_request_update\", \"leave_request_delete\", \"leave_request_approve\", \"leave_request_reject\", \"leave_request_refer\", \"weekend_read\", \"weekend_update\", \"holiday_read\", \"holiday_create\", \"holiday_update\", \"holiday_delete\", \"schedule_read\", \"schedule_create\", \"schedule_update\", \"schedule_delete\", \"leave_report_read\", \"tally_attendance_report_read\", \"monthly_worksheet_report_read\", \"monthly_timesheet_read\", \"general_settings_read\", \"general_settings_update\", \"activation_read\", \"activation_update\", \"branding_read\", \"branding_update\", \"attendance_profile\", \"contract_profile\", \"notice_profile\", \"user_device_read\", \"reset_device\", \"appointment_create\", \"appointment_read\", \"appointment_update\", \"appointment_delete\"]', NULL, NULL),
(5, 5, '[\"staff_dashboard\", \"support_ticket_create\", \"support_ticket_delete\", \"support_ticket_manage\", \"expense_claim_read\", \"expense_claim_create\", \"expense_claim_update\", \"expense_claim_delete\", \"note_read\", \"note_create\", \"note_update\", \"note_delete\", \"duty_calendar_read\", \"notice_read\", \"password_update\", \"attendance_read\", \"attendance_create\", \"leave_request_read\", \"leave_request_create\", \"leave_request_delete\", \"attendance_profile\", \"contract_profile\", \"notice_profile\", \"notification_read\", \"notification_create\", \"notification_update\", \"notification_delete\", \"appointment_create\", \"appointment_read\", \"appointment_update\", \"appointment_delete\"]', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `weekends`
--

CREATE TABLE `weekends` (
  `id` bigint UNSIGNED NOT NULL,
  `name` enum('saturday','sunday','monday','tuesday','wednesday','thursday','friday') COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_weekend` tinyint(1) NOT NULL DEFAULT '0',
  `company_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `branch_id` bigint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `weekends`
--

INSERT INTO `weekends` (`id`, `name`, `is_weekend`, `company_id`, `branch_id`, `created_at`, `updated_at`) VALUES
(1, 'saturday', 1, 1, 1, NULL, NULL),
(2, 'sunday', 1, 1, 1, NULL, NULL),
(3, 'monday', 0, 1, 1, NULL, NULL),
(4, 'tuesday', 0, 1, 1, NULL, NULL),
(5, 'wednesday', 0, 1, 1, NULL, NULL),
(6, 'thursday', 0, 1, 1, NULL, NULL),
(7, 'friday', 0, 1, 1, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `addon_settings`
--
ALTER TABLE `addon_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appointments_appointment_with_foreign` (`appointment_with`),
  ADD KEY `appointments_created_by_foreign` (`created_by`),
  ADD KEY `appointments_company_id_foreign` (`company_id`),
  ADD KEY `appointments_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `appointment_notes`
--
ALTER TABLE `appointment_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appointment_notes_user_id_foreign` (`user_id`),
  ADD KEY `appointment_notes_appointment_id_foreign` (`appointment_id`);

--
-- Indexes for table `attendances`
--
ALTER TABLE `attendances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `attendances_duty_schedule_id_foreign` (`duty_schedule_id`),
  ADD KEY `attendances_company_id_foreign` (`company_id`),
  ADD KEY `attendances_branch_id_foreign` (`branch_id`),
  ADD KEY `attendances_user_date_index` (`user_id`,`date`);

--
-- Indexes for table `attendance_configurations`
--
ALTER TABLE `attendance_configurations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `attendance_configurations_user_id_foreign` (`user_id`);

--
-- Indexes for table `awards`
--
ALTER TABLE `awards`
  ADD PRIMARY KEY (`id`),
  ADD KEY `awards_user_id_foreign` (`user_id`),
  ADD KEY `awards_award_type_id_foreign` (`award_type_id`),
  ADD KEY `awards_created_by_foreign` (`created_by`),
  ADD KEY `awards_updated_by_foreign` (`updated_by`),
  ADD KEY `awards_company_id_foreign` (`company_id`),
  ADD KEY `awards_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `award_types`
--
ALTER TABLE `award_types`
  ADD PRIMARY KEY (`id`),
  ADD KEY `award_types_created_by_foreign` (`created_by`),
  ADD KEY `award_types_updated_by_foreign` (`updated_by`),
  ADD KEY `award_types_company_id_foreign` (`company_id`),
  ADD KEY `award_types_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `branches_company_id_foreign` (`company_id`);

--
-- Indexes for table `brand_settings`
--
ALTER TABLE `brand_settings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `brand_settings_company_id_foreign` (`company_id`);

--
-- Indexes for table `bulletins`
--
ALTER TABLE `bulletins`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bulletins_department_id_foreign` (`department_id`),
  ADD KEY `bulletins_created_by_foreign` (`created_by`),
  ADD KEY `bulletins_updated_by_foreign` (`updated_by`),
  ADD KEY `bulletins_company_id_foreign` (`company_id`),
  ADD KEY `bulletins_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `companies`
--
ALTER TABLE `companies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `companies_email_unique` (`email`),
  ADD UNIQUE KEY `companies_phone_unique` (`phone`),
  ADD KEY `companies_country_id_foreign` (`country_id`),
  ADD KEY `companies_deleted_by_foreign` (`deleted_by`),
  ADD KEY `companies_restored_by_foreign` (`restored_by`);

--
-- Indexes for table `countries`
--
ALTER TABLE `countries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `countries_country_code_unique` (`country_code`),
  ADD UNIQUE KEY `countries_name_unique` (`name`);

--
-- Indexes for table `database_backups`
--
ALTER TABLE `database_backups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `database_backups_created_by_foreign` (`created_by`),
  ADD KEY `database_backups_company_id_foreign` (`company_id`),
  ADD KEY `database_backups_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `date_formats`
--
ALTER TABLE `date_formats`
  ADD PRIMARY KEY (`id`),
  ADD KEY `date_formats_company_id_foreign` (`company_id`),
  ADD KEY `date_formats_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `departments_company_id_foreign` (`company_id`),
  ADD KEY `departments_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `designations`
--
ALTER TABLE `designations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `designations_company_id_foreign` (`company_id`),
  ADD KEY `designations_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `documents_company_id_foreign` (`company_id`),
  ADD KEY `documents_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `document_settings`
--
ALTER TABLE `document_settings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_settings_company_id_foreign` (`company_id`),
  ADD KEY `document_settings_branch_id_foreign` (`branch_id`),
  ADD KEY `document_settings_key_index` (`key`);

--
-- Indexes for table `duty_schedules`
--
ALTER TABLE `duty_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `duty_schedules_company_id_foreign` (`company_id`),
  ADD KEY `duty_schedules_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `employee_lifecycles`
--
ALTER TABLE `employee_lifecycles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_lifecycles_logged_by_foreign` (`logged_by`),
  ADD KEY `employee_lifecycles_user_id_foreign` (`user_id`),
  ADD KEY `employee_lifecycles_key_index` (`key`);

--
-- Indexes for table `expense_claims`
--
ALTER TABLE `expense_claims`
  ADD PRIMARY KEY (`id`),
  ADD KEY `expense_claims_user_id_foreign` (`user_id`),
  ADD KEY `expense_claims_company_id_foreign` (`company_id`),
  ADD KEY `expense_claims_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_company_id_foreign` (`company_id`),
  ADD KEY `failed_jobs_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`id`),
  ADD KEY `holidays_created_by_foreign` (`created_by`),
  ADD KEY `holidays_updated_by_foreign` (`updated_by`),
  ADD KEY `holidays_company_id_foreign` (`company_id`),
  ADD KEY `holidays_branch_id_foreign` (`branch_id`),
  ADD KEY `holidays_title_index` (`title`),
  ADD KEY `holidays_date_index` (`date`);

--
-- Indexes for table `holiday_applied_departments`
--
ALTER TABLE `holiday_applied_departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `holiday_applied_departments_holiday_id_department_id_unique` (`holiday_id`,`department_id`),
  ADD KEY `holiday_applied_departments_department_id_foreign` (`department_id`);

--
-- Indexes for table `integrations`
--
ALTER TABLE `integrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `integrations_slug_unique` (`slug`),
  ADD KEY `integrations_company_id_foreign` (`company_id`);

--
-- Indexes for table `integration_settings`
--
ALTER TABLE `integration_settings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `integration_settings_integration_slug_foreign` (`integration_slug`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_company_id_foreign` (`company_id`),
  ADD KEY `jobs_branch_id_foreign` (`branch_id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `languages`
--
ALTER TABLE `languages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `languages_company_id_foreign` (`company_id`),
  ADD KEY `languages_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `leave_assigns`
--
ALTER TABLE `leave_assigns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `leave_assigns_type_id_foreign` (`type_id`),
  ADD KEY `leave_assigns_user_id_foreign` (`user_id`),
  ADD KEY `leave_assigns_department_id_foreign` (`department_id`),
  ADD KEY `leave_assigns_company_id_foreign` (`company_id`),
  ADD KEY `leave_assigns_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `leave_requests_leave_assign_id_foreign` (`leave_assign_id`),
  ADD KEY `leave_requests_substitute_id_foreign` (`substitute_id`),
  ADD KEY `leave_requests_manager_id_foreign` (`manager_id`),
  ADD KEY `leave_requests_referred_to_foreign` (`referred_to`),
  ADD KEY `leave_requests_company_id_foreign` (`company_id`),
  ADD KEY `leave_requests_branch_id_foreign` (`branch_id`),
  ADD KEY `leave_requests_user_status_index` (`user_id`,`status`),
  ADD KEY `leave_requests_date_range_index` (`leave_from`,`leave_to`);

--
-- Indexes for table `leave_types`
--
ALTER TABLE `leave_types`
  ADD PRIMARY KEY (`id`),
  ADD KEY `leave_types_company_id_foreign` (`company_id`),
  ADD KEY `leave_types_branch_id_foreign` (`branch_id`),
  ADD KEY `leave_types_name_index` (`name`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notices`
--
ALTER TABLE `notices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notices_company_id_foreign` (`company_id`),
  ADD KEY `notices_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `notice_departments`
--
ALTER TABLE `notice_departments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notice_departments_notice_id_foreign` (`notice_id`),
  ADD KEY `notice_departments_department_id_foreign` (`department_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notifications_receiver_id_foreign` (`receiver_id`),
  ADD KEY `notifications_company_id_foreign` (`company_id`),
  ADD KEY `notifications_branch_id_foreign` (`branch_id`);
ALTER TABLE `notifications` ADD FULLTEXT KEY `notifications_title_message_fulltext` (`title`,`message`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD KEY `password_resets_email_index` (`email`);

--
-- Indexes for table `pay_slips`
--
ALTER TABLE `pay_slips`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_payslip_per_salary_generate` (`user_id`,`salary_generate_id`),
  ADD UNIQUE KEY `pay_slips_uuid_unique` (`uuid`),
  ADD KEY `pay_slips_salary_generate_id_foreign` (`salary_generate_id`),
  ADD KEY `pay_slips_company_id_foreign` (`company_id`),
  ADD KEY `pay_slips_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `performances`
--
ALTER TABLE `performances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `performances_user_id_foreign` (`user_id`),
  ADD KEY `performances_created_by_foreign` (`created_by`),
  ADD KEY `performances_updated_by_foreign` (`updated_by`),
  ADD KEY `performances_company_id_foreign` (`company_id`),
  ADD KEY `performances_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`);

--
-- Indexes for table `promotions`
--
ALTER TABLE `promotions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `promotions_employee_id_foreign` (`employee_id`),
  ADD KEY `promotions_promotion_from_id_foreign` (`promotion_from_id`),
  ADD KEY `promotions_promotion_to_id_foreign` (`promotion_to_id`),
  ADD KEY `promotions_created_by_foreign` (`created_by`),
  ADD KEY `promotions_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `resignations`
--
ALTER TABLE `resignations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `resignations_employee_id_foreign` (`employee_id`),
  ADD KEY `resignations_created_by_foreign` (`created_by`),
  ADD KEY `resignations_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `roles_company_id_foreign` (`company_id`);

--
-- Indexes for table `role_wise_permissions`
--
ALTER TABLE `role_wise_permissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `role_wise_permissions_role_id_foreign` (`role_id`);

--
-- Indexes for table `salary_configurations`
--
ALTER TABLE `salary_configurations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `salary_configurations_user_id_foreign` (`user_id`);

--
-- Indexes for table `salary_generates`
--
ALTER TABLE `salary_generates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `salary_generates_uuid_unique` (`uuid`),
  ADD KEY `salary_generates_department_id_foreign` (`department_id`),
  ADD KEY `salary_generates_created_by_foreign` (`created_by`),
  ADD KEY `salary_generates_assigned_to_foreign` (`assigned_to`),
  ADD KEY `salary_generates_company_id_foreign` (`company_id`),
  ADD KEY `salary_generates_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `settings_company_id_foreign` (`company_id`);

--
-- Indexes for table `sticky_notes`
--
ALTER TABLE `sticky_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sticky_notes_user_id_foreign` (`user_id`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `support_tickets_code_unique` (`code`),
  ADD KEY `support_tickets_user_id_foreign` (`user_id`),
  ADD KEY `support_tickets_assigned_id_foreign` (`assigned_id`),
  ADD KEY `support_tickets_company_id_foreign` (`company_id`),
  ADD KEY `support_tickets_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `terminations`
--
ALTER TABLE `terminations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `terminations_employee_id_foreign` (`employee_id`),
  ADD KEY `terminations_created_by_foreign` (`created_by`),
  ADD KEY `terminations_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `ticket_replies`
--
ALTER TABLE `ticket_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_replies_support_ticket_id_foreign` (`support_ticket_id`),
  ADD KEY `ticket_replies_user_id_foreign` (`user_id`),
  ADD KEY `ticket_replies_company_id_foreign` (`company_id`),
  ADD KEY `ticket_replies_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD KEY `users_role_id_foreign` (`role_id`),
  ADD KEY `users_company_id_foreign` (`company_id`),
  ADD KEY `users_branch_id_foreign` (`branch_id`),
  ADD KEY `users_department_id_foreign` (`department_id`),
  ADD KEY `users_designation_id_foreign` (`designation_id`),
  ADD KEY `users_manager_id_foreign` (`manager_id`),
  ADD KEY `users_status_designation_index` (`status`,`designation_id`);

--
-- Indexes for table `user_documents`
--
ALTER TABLE `user_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_documents_user_id_foreign` (`user_id`),
  ADD KEY `user_documents_document_id_foreign` (`document_id`),
  ADD KEY `user_documents_company_id_foreign` (`company_id`),
  ADD KEY `user_documents_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `user_document_requests`
--
ALTER TABLE `user_document_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_document_requests_user_id_foreign` (`user_id`),
  ADD KEY `user_document_requests_user_document_type_id_foreign` (`user_document_type_id`),
  ADD KEY `user_document_requests_response_by_foreign` (`response_by`),
  ADD KEY `user_document_requests_request_by_foreign` (`request_by`),
  ADD KEY `user_document_requests_authorized_person_foreign` (`authorized_person`),
  ADD KEY `user_document_requests_informed_to_foreign` (`informed_to`),
  ADD KEY `user_document_requests_forward_person_foreign` (`forward_person`),
  ADD KEY `user_document_requests_created_by_foreign` (`created_by`),
  ADD KEY `user_document_requests_updated_by_foreign` (`updated_by`),
  ADD KEY `user_document_requests_approved_by_foreign` (`approved_by`),
  ADD KEY `user_document_requests_rejected_by_foreign` (`rejected_by`),
  ADD KEY `user_document_requests_company_id_foreign` (`company_id`),
  ADD KEY `user_document_requests_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `user_document_types`
--
ALTER TABLE `user_document_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_document_types_name_unique` (`name`),
  ADD KEY `user_document_types_company_id_foreign` (`company_id`),
  ADD KEY `user_document_types_branch_id_foreign` (`branch_id`),
  ADD KEY `user_document_types_created_by_foreign` (`created_by`),
  ADD KEY `user_document_types_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `user_duty_schedules`
--
ALTER TABLE `user_duty_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_duty_schedules_user_id_foreign` (`user_id`),
  ADD KEY `user_duty_schedules_duty_schedule_id_foreign` (`duty_schedule_id`);

--
-- Indexes for table `user_infos`
--
ALTER TABLE `user_infos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_infos_user_id_foreign` (`user_id`),
  ADD KEY `user_infos_country_id_foreign` (`country_id`);

--
-- Indexes for table `user_personal_documents`
--
ALTER TABLE `user_personal_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_personal_documents_user_id_foreign` (`user_id`),
  ADD KEY `user_personal_documents_company_id_foreign` (`company_id`),
  ADD KEY `user_personal_documents_branch_id_foreign` (`branch_id`);

--
-- Indexes for table `user_wise_permissions`
--
ALTER TABLE `user_wise_permissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_wise_permissions_user_id_foreign` (`user_id`);

--
-- Indexes for table `weekends`
--
ALTER TABLE `weekends`
  ADD PRIMARY KEY (`id`),
  ADD KEY `weekends_company_id_foreign` (`company_id`),
  ADD KEY `weekends_branch_id_foreign` (`branch_id`),
  ADD KEY `weekends_is_weekend_index` (`is_weekend`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `addon_settings`
--
ALTER TABLE `addon_settings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `appointment_notes`
--
ALTER TABLE `appointment_notes`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendances`
--
ALTER TABLE `attendances`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance_configurations`
--
ALTER TABLE `attendance_configurations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `awards`
--
ALTER TABLE `awards`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `award_types`
--
ALTER TABLE `award_types`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `branches`
--
ALTER TABLE `branches`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `brand_settings`
--
ALTER TABLE `brand_settings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `bulletins`
--
ALTER TABLE `bulletins`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `companies`
--
ALTER TABLE `companies`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `countries`
--
ALTER TABLE `countries`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=193;

--
-- AUTO_INCREMENT for table `database_backups`
--
ALTER TABLE `database_backups`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `date_formats`
--
ALTER TABLE `date_formats`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `designations`
--
ALTER TABLE `designations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `document_settings`
--
ALTER TABLE `document_settings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `duty_schedules`
--
ALTER TABLE `duty_schedules`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `employee_lifecycles`
--
ALTER TABLE `employee_lifecycles`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expense_claims`
--
ALTER TABLE `expense_claims`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `holidays`
--
ALTER TABLE `holidays`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `holiday_applied_departments`
--
ALTER TABLE `holiday_applied_departments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `integrations`
--
ALTER TABLE `integrations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `integration_settings`
--
ALTER TABLE `integration_settings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `languages`
--
ALTER TABLE `languages`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT for table `leave_assigns`
--
ALTER TABLE `leave_assigns`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `leave_requests`
--
ALTER TABLE `leave_requests`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leave_types`
--
ALTER TABLE `leave_types`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `notices`
--
ALTER TABLE `notices`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notice_departments`
--
ALTER TABLE `notice_departments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pay_slips`
--
ALTER TABLE `pay_slips`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `performances`
--
ALTER TABLE `performances`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `promotions`
--
ALTER TABLE `promotions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resignations`
--
ALTER TABLE `resignations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `role_wise_permissions`
--
ALTER TABLE `role_wise_permissions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `salary_configurations`
--
ALTER TABLE `salary_configurations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `salary_generates`
--
ALTER TABLE `salary_generates`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `sticky_notes`
--
ALTER TABLE `sticky_notes`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `terminations`
--
ALTER TABLE `terminations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ticket_replies`
--
ALTER TABLE `ticket_replies`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_documents`
--
ALTER TABLE `user_documents`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_document_requests`
--
ALTER TABLE `user_document_requests`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_document_types`
--
ALTER TABLE `user_document_types`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_duty_schedules`
--
ALTER TABLE `user_duty_schedules`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_infos`
--
ALTER TABLE `user_infos`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_personal_documents`
--
ALTER TABLE `user_personal_documents`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_wise_permissions`
--
ALTER TABLE `user_wise_permissions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `weekends`
--
ALTER TABLE `weekends`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_appointment_with_foreign` FOREIGN KEY (`appointment_with`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `appointments_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `appointments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `appointments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `appointment_notes`
--
ALTER TABLE `appointment_notes`
  ADD CONSTRAINT `appointment_notes_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointment_notes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendances`
--
ALTER TABLE `attendances`
  ADD CONSTRAINT `attendances_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `attendances_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `attendances_duty_schedule_id_foreign` FOREIGN KEY (`duty_schedule_id`) REFERENCES `duty_schedules` (`id`),
  ADD CONSTRAINT `attendances_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance_configurations`
--
ALTER TABLE `attendance_configurations`
  ADD CONSTRAINT `attendance_configurations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `awards`
--
ALTER TABLE `awards`
  ADD CONSTRAINT `awards_award_type_id_foreign` FOREIGN KEY (`award_type_id`) REFERENCES `award_types` (`id`),
  ADD CONSTRAINT `awards_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `awards_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `awards_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `awards_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `awards_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `award_types`
--
ALTER TABLE `award_types`
  ADD CONSTRAINT `award_types_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `award_types_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `award_types_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `award_types_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `branches`
--
ALTER TABLE `branches`
  ADD CONSTRAINT `branches_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `brand_settings`
--
ALTER TABLE `brand_settings`
  ADD CONSTRAINT `brand_settings_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `bulletins`
--
ALTER TABLE `bulletins`
  ADD CONSTRAINT `bulletins_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `bulletins_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `bulletins_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bulletins_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bulletins_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `companies`
--
ALTER TABLE `companies`
  ADD CONSTRAINT `companies_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`),
  ADD CONSTRAINT `companies_deleted_by_foreign` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `companies_restored_by_foreign` FOREIGN KEY (`restored_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `database_backups`
--
ALTER TABLE `database_backups`
  ADD CONSTRAINT `database_backups_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `database_backups_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `database_backups_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `date_formats`
--
ALTER TABLE `date_formats`
  ADD CONSTRAINT `date_formats_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `date_formats_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `departments`
--
ALTER TABLE `departments`
  ADD CONSTRAINT `departments_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `departments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `designations`
--
ALTER TABLE `designations`
  ADD CONSTRAINT `designations_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `designations_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `documents_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `document_settings`
--
ALTER TABLE `document_settings`
  ADD CONSTRAINT `document_settings_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `document_settings_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `duty_schedules`
--
ALTER TABLE `duty_schedules`
  ADD CONSTRAINT `duty_schedules_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `duty_schedules_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `employee_lifecycles`
--
ALTER TABLE `employee_lifecycles`
  ADD CONSTRAINT `employee_lifecycles_logged_by_foreign` FOREIGN KEY (`logged_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `employee_lifecycles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `expense_claims`
--
ALTER TABLE `expense_claims`
  ADD CONSTRAINT `expense_claims_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `expense_claims_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `expense_claims_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD CONSTRAINT `failed_jobs_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `failed_jobs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `holidays`
--
ALTER TABLE `holidays`
  ADD CONSTRAINT `holidays_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `holidays_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `holidays_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `holidays_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `holiday_applied_departments`
--
ALTER TABLE `holiday_applied_departments`
  ADD CONSTRAINT `holiday_applied_departments_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `holiday_applied_departments_holiday_id_foreign` FOREIGN KEY (`holiday_id`) REFERENCES `holidays` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `integrations`
--
ALTER TABLE `integrations`
  ADD CONSTRAINT `integrations_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `integration_settings`
--
ALTER TABLE `integration_settings`
  ADD CONSTRAINT `integration_settings_integration_slug_foreign` FOREIGN KEY (`integration_slug`) REFERENCES `integrations` (`slug`) ON DELETE CASCADE;

--
-- Constraints for table `jobs`
--
ALTER TABLE `jobs`
  ADD CONSTRAINT `jobs_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `jobs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `languages`
--
ALTER TABLE `languages`
  ADD CONSTRAINT `languages_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `languages_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `leave_assigns`
--
ALTER TABLE `leave_assigns`
  ADD CONSTRAINT `leave_assigns_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `leave_assigns_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `leave_assigns_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `leave_assigns_type_id_foreign` FOREIGN KEY (`type_id`) REFERENCES `leave_types` (`id`),
  ADD CONSTRAINT `leave_assigns_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD CONSTRAINT `leave_requests_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `leave_requests_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `leave_requests_leave_assign_id_foreign` FOREIGN KEY (`leave_assign_id`) REFERENCES `leave_assigns` (`id`),
  ADD CONSTRAINT `leave_requests_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `leave_requests_referred_to_foreign` FOREIGN KEY (`referred_to`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `leave_requests_substitute_id_foreign` FOREIGN KEY (`substitute_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `leave_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `leave_types`
--
ALTER TABLE `leave_types`
  ADD CONSTRAINT `leave_types_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `leave_types_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `notices`
--
ALTER TABLE `notices`
  ADD CONSTRAINT `notices_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `notices_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `notice_departments`
--
ALTER TABLE `notice_departments`
  ADD CONSTRAINT `notice_departments_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notice_departments_notice_id_foreign` FOREIGN KEY (`notice_id`) REFERENCES `notices` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `notifications_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `notifications_receiver_id_foreign` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pay_slips`
--
ALTER TABLE `pay_slips`
  ADD CONSTRAINT `pay_slips_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `pay_slips_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `pay_slips_salary_generate_id_foreign` FOREIGN KEY (`salary_generate_id`) REFERENCES `salary_generates` (`id`),
  ADD CONSTRAINT `pay_slips_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `performances`
--
ALTER TABLE `performances`
  ADD CONSTRAINT `performances_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `performances_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `performances_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `performances_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `performances_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `promotions`
--
ALTER TABLE `promotions`
  ADD CONSTRAINT `promotions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `promotions_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `promotions_promotion_from_id_foreign` FOREIGN KEY (`promotion_from_id`) REFERENCES `designations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `promotions_promotion_to_id_foreign` FOREIGN KEY (`promotion_to_id`) REFERENCES `designations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `promotions_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `resignations`
--
ALTER TABLE `resignations`
  ADD CONSTRAINT `resignations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `resignations_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `resignations_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `roles`
--
ALTER TABLE `roles`
  ADD CONSTRAINT `roles_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `role_wise_permissions`
--
ALTER TABLE `role_wise_permissions`
  ADD CONSTRAINT `role_wise_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `salary_configurations`
--
ALTER TABLE `salary_configurations`
  ADD CONSTRAINT `salary_configurations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `salary_generates`
--
ALTER TABLE `salary_generates`
  ADD CONSTRAINT `salary_generates_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `salary_generates_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `salary_generates_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `salary_generates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `salary_generates_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);

--
-- Constraints for table `settings`
--
ALTER TABLE `settings`
  ADD CONSTRAINT `settings_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `sticky_notes`
--
ALTER TABLE `sticky_notes`
  ADD CONSTRAINT `sticky_notes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `support_tickets_assigned_id_foreign` FOREIGN KEY (`assigned_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `support_tickets_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `support_tickets_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `support_tickets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `terminations`
--
ALTER TABLE `terminations`
  ADD CONSTRAINT `terminations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `terminations_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `terminations_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ticket_replies`
--
ALTER TABLE `ticket_replies`
  ADD CONSTRAINT `ticket_replies_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `ticket_replies_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `ticket_replies_support_ticket_id_foreign` FOREIGN KEY (`support_ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ticket_replies_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `users_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `users_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `users_designation_id_foreign` FOREIGN KEY (`designation_id`) REFERENCES `designations` (`id`),
  ADD CONSTRAINT `users_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `user_documents`
--
ALTER TABLE `user_documents`
  ADD CONSTRAINT `user_documents_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `user_documents_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `user_documents_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_documents_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `user_document_requests`
--
ALTER TABLE `user_document_requests`
  ADD CONSTRAINT `user_document_requests_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_document_requests_authorized_person_foreign` FOREIGN KEY (`authorized_person`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_document_requests_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `user_document_requests_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `user_document_requests_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_document_requests_forward_person_foreign` FOREIGN KEY (`forward_person`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_document_requests_informed_to_foreign` FOREIGN KEY (`informed_to`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_document_requests_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_document_requests_request_by_foreign` FOREIGN KEY (`request_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_document_requests_response_by_foreign` FOREIGN KEY (`response_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_document_requests_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_document_requests_user_document_type_id_foreign` FOREIGN KEY (`user_document_type_id`) REFERENCES `user_document_types` (`id`),
  ADD CONSTRAINT `user_document_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `user_document_types`
--
ALTER TABLE `user_document_types`
  ADD CONSTRAINT `user_document_types_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `user_document_types_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `user_document_types_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_document_types_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `user_duty_schedules`
--
ALTER TABLE `user_duty_schedules`
  ADD CONSTRAINT `user_duty_schedules_duty_schedule_id_foreign` FOREIGN KEY (`duty_schedule_id`) REFERENCES `duty_schedules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_duty_schedules_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_infos`
--
ALTER TABLE `user_infos`
  ADD CONSTRAINT `user_infos_country_id_foreign` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `user_infos_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_personal_documents`
--
ALTER TABLE `user_personal_documents`
  ADD CONSTRAINT `user_personal_documents_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `user_personal_documents_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  ADD CONSTRAINT `user_personal_documents_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_wise_permissions`
--
ALTER TABLE `user_wise_permissions`
  ADD CONSTRAINT `user_wise_permissions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `weekends`
--
ALTER TABLE `weekends`
  ADD CONSTRAINT `weekends_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `weekends_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
