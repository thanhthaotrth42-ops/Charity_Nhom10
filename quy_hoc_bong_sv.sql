-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2026 at 11:24 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `quy_hoc_bong_sv`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `table_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `record_id` int(11) NOT NULL,
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `table_name`, `record_id`, `old_data`, `new_data`, `created_at`) VALUES
(1, 5, 'confirm_donation', 'donations', 1, '{\"status\": \"pending\", \"bank_transaction_id\": null}', '{\"status\": \"confirmed\", \"bank_transaction_id\": 1}', '2026-11-13 03:04:45'),
(2, 2, 'reject_campaign', 'campaigns', 2, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '2026-11-17 12:49:54'),
(3, 2, 'approve_campaign', 'campaigns', 3, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-17 12:59:49'),
(4, 2, 'reject_campaign', 'campaigns', 4, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '2026-11-17 13:19:31'),
(5, 2, 'approve_campaign', 'campaigns', 5, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-17 13:25:22'),
(6, 5, 'confirm_donation', 'donations', 2, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-17 13:28:58'),
(7, 5, 'verify_voucher', 'financial_ledger', 2, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-17 13:43:32'),
(8, 5, 'verify_voucher', 'financial_ledger', 1, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-17 13:43:35'),
(9, 5, 'approve_disbursement', 'disbursements', 2, '{\"disbursed\":false}', '{\"application_id\":2,\"scholarship_id\":1,\"amount\":5000000,\"disbursement_date\":\"2026-11-17\"}', '2026-11-17 14:09:40'),
(10, 5, 'verify_voucher', 'financial_ledger', 3, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-17 14:11:12'),
(11, 5, 'reconcile_expense', 'bank_transactions', 3, '{\"reconciled\":false}', '{\"reconciled\":true,\"transaction_code\":\"CK-20261117-151121\"}', '2026-11-17 14:28:27'),
(12, 2, 'approve_campaign', 'campaigns', 9, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-19 06:56:25'),
(13, 2, 'approve_campaign', 'campaigns', 8, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-19 06:56:26'),
(14, 2, 'approve_campaign', 'campaigns', 7, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-19 06:56:27'),
(15, 2, 'approve_campaign', 'campaigns', 6, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-19 06:56:28'),
(16, 2, 'approve_campaign', 'campaigns', 12, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-19 07:10:20'),
(17, 2, 'approve_campaign', 'campaigns', 11, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-19 07:10:21'),
(18, 2, 'approve_campaign', 'campaigns', 10, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-19 07:10:22'),
(19, 5, 'confirm_donation', 'donations', 3, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:14:21'),
(20, 5, 'confirm_donation', 'donations', 4, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:14:23'),
(21, 5, 'confirm_donation', 'donations', 5, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:14:25'),
(22, 5, 'confirm_donation', 'donations', 6, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:14:26'),
(23, 5, 'reconcile_donation', 'donations', 4, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":5,\"transaction_code\":\"CK-20261119-081624\"}', '2026-11-19 07:18:42'),
(24, 5, 'reconcile_donation', 'donations', 6, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":7,\"transaction_code\":\"CK-20261119-081752\"}', '2026-11-19 07:18:46'),
(25, 5, 'reconcile_donation', 'donations', 3, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":4,\"transaction_code\":\"CK-20261119-081511\"}', '2026-11-19 07:18:49'),
(26, 5, 'reconcile_donation', 'donations', 5, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":6,\"transaction_code\":\"CK-20261119-081659\"}', '2026-11-19 07:18:51'),
(27, 5, 'confirm_donation', 'donations', 7, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:23:45'),
(28, 5, 'confirm_donation', 'donations', 8, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:23:47'),
(29, 5, 'confirm_donation', 'donations', 9, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:23:49'),
(30, 5, 'confirm_donation', 'donations', 10, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:23:51'),
(31, 5, 'confirm_donation', 'donations', 11, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:23:53'),
(32, 5, 'confirm_donation', 'donations', 12, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:27:12'),
(33, 5, 'confirm_donation', 'donations', 13, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:27:14'),
(34, 5, 'confirm_donation', 'donations', 14, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:27:16'),
(35, 5, 'confirm_donation', 'donations', 15, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:27:18'),
(36, 5, 'confirm_donation', 'donations', 16, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:27:20'),
(37, 5, 'confirm_donation', 'donations', 17, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:29:59'),
(38, 5, 'confirm_donation', 'donations', 18, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:30:01'),
(39, 5, 'confirm_donation', 'donations', 19, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:30:03'),
(40, 5, 'confirm_donation', 'donations', 20, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:30:05'),
(41, 5, 'confirm_donation', 'donations', 21, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:30:07'),
(42, 5, 'reconcile_donation', 'donations', 18, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":19,\"transaction_code\":\"CK-20261119-083911\"}', '2026-11-19 07:41:22'),
(43, 5, 'reconcile_donation', 'donations', 21, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":22,\"transaction_code\":\"CK-20261119-084048\"}', '2026-11-19 07:41:29'),
(44, 5, 'reconcile_donation', 'donations', 17, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":18,\"transaction_code\":\"CK-20261119-083816\"}', '2026-11-19 07:41:33'),
(45, 5, 'reconcile_donation', 'donations', 16, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":17,\"transaction_code\":\"CK-20261119-083732\"}', '2026-11-19 07:41:36'),
(46, 5, 'reconcile_donation', 'donations', 15, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":16,\"transaction_code\":\"CK-20261119-083710\"}', '2026-11-19 07:41:40'),
(47, 5, 'reconcile_donation', 'donations', 14, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":15,\"transaction_code\":\"CK-20261119-083624\"}', '2026-11-19 07:41:45'),
(48, 5, 'reconcile_donation', 'donations', 12, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":13,\"transaction_code\":\"CK-20261119-083437\"}', '2026-11-19 07:41:48'),
(49, 5, 'reconcile_donation', 'donations', 11, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":12,\"transaction_code\":\"CK-20261119-083356\"}', '2026-11-19 07:41:52'),
(50, 5, 'reconcile_donation', 'donations', 8, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":11,\"transaction_code\":\"CK-20261119-083254\"}', '2026-11-19 07:41:55'),
(51, 5, 'reconcile_donation', 'donations', 9, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":10,\"transaction_code\":\"CK-20261119-083225\"}', '2026-11-19 07:41:58'),
(52, 5, 'reconcile_donation', 'donations', 10, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":9,\"transaction_code\":\"CK-20261119-083147\"}', '2026-11-19 07:42:01'),
(53, 5, 'reconcile_donation', 'donations', 7, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":8,\"transaction_code\":\"CK-20261119-083021\"}', '2026-11-19 07:42:04'),
(54, 5, 'reconcile_donation', 'donations', 20, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":21,\"transaction_code\":\"CK-20261119-084011\"}', '2026-11-19 07:42:07'),
(55, 5, 'reconcile_donation', 'donations', 19, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":20,\"transaction_code\":\"CK-20261119-083933\"}', '2026-11-19 07:42:09'),
(56, 5, 'reconcile_donation', 'donations', 13, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":14,\"transaction_code\":\"CK-20261119-083545\"}', '2026-11-19 07:42:12'),
(57, 5, 'confirm_donation', 'donations', 22, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:48:39'),
(58, 5, 'confirm_donation', 'donations', 23, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:48:41'),
(59, 5, 'confirm_donation', 'donations', 24, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:48:42'),
(60, 5, 'confirm_donation', 'donations', 25, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:48:44'),
(61, 5, 'confirm_donation', 'donations', 26, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-19 07:48:47'),
(62, 5, 'approve_disbursement', 'disbursements', 3, '{\"disbursed\":false}', '{\"application_id\":3,\"scholarship_id\":3,\"amount\":2000000,\"disbursement_date\":\"2026-11-19\"}', '2026-11-19 07:54:51'),
(63, 2, 'approve_campaign', 'campaigns', 19, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-23 03:40:48'),
(64, 2, 'approve_campaign', 'campaigns', 18, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-23 03:40:52'),
(65, 2, 'approve_campaign', 'campaigns', 17, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-23 03:40:54'),
(66, 2, 'approve_campaign', 'campaigns', 16, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-23 03:40:56'),
(67, 2, 'approve_campaign', 'campaigns', 15, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-23 03:40:57'),
(68, 2, 'approve_campaign', 'campaigns', 14, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-23 03:40:59'),
(69, 2, 'approve_campaign', 'campaigns', 13, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-23 03:43:56'),
(70, 5, 'confirm_donation', 'donations', 27, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-23 03:47:01'),
(71, 5, 'reconcile_donation', 'donations', 27, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":28,\"transaction_code\":\"CK-20261123-045721\"}', '2026-11-23 03:58:29'),
(72, 5, 'reconcile_donation', 'donations', 26, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":27,\"transaction_code\":\"CK-20261123-045651\"}', '2026-11-23 03:58:33'),
(73, 5, 'reconcile_donation', 'donations', 25, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":26,\"transaction_code\":\"CK-20261123-045611\"}', '2026-11-23 03:58:36'),
(74, 5, 'reconcile_donation', 'donations', 24, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":25,\"transaction_code\":\"CK-20261123-045534\"}', '2026-11-23 03:58:43'),
(75, 5, 'reconcile_donation', 'donations', 23, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":24,\"transaction_code\":\"CK-20261123-045432\"}', '2026-11-23 03:58:46'),
(76, 5, 'reconcile_donation', 'donations', 22, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":23,\"transaction_code\":\"CK-20261123-044904\"}', '2026-11-23 03:58:49'),
(77, 2, 'approve_campaign', 'campaigns', 20, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-26 00:55:36'),
(78, 2, 'approve_campaign', 'campaigns', 21, '{\"status\":\"pending\"}', '{\"status\":\"approved\"}', '2026-11-26 01:00:27'),
(79, 5, 'reject_donation', 'donations', 28, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '2026-11-26 01:10:25'),
(80, 5, 'confirm_donation', 'donations', 29, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:28'),
(81, 5, 'confirm_donation', 'donations', 30, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:30'),
(82, 5, 'confirm_donation', 'donations', 31, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:32'),
(83, 5, 'confirm_donation', 'donations', 32, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:33'),
(84, 5, 'confirm_donation', 'donations', 33, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:35'),
(85, 5, 'confirm_donation', 'donations', 34, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:37'),
(86, 5, 'confirm_donation', 'donations', 35, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:39'),
(87, 5, 'confirm_donation', 'donations', 36, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:41'),
(88, 5, 'confirm_donation', 'donations', 37, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:42'),
(89, 5, 'confirm_donation', 'donations', 38, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:44'),
(90, 5, 'confirm_donation', 'donations', 39, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:46'),
(91, 5, 'confirm_donation', 'donations', 40, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:48'),
(92, 5, 'confirm_donation', 'donations', 41, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:49'),
(93, 5, 'confirm_donation', 'donations', 42, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:51'),
(94, 5, 'confirm_donation', 'donations', 43, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:10:53'),
(95, 5, 'reconcile_donation', 'donations', 35, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":35,\"transaction_code\":\"CK-20261126-021537\"}', '2026-11-26 01:16:11'),
(96, 5, 'reconcile_donation', 'donations', 34, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":34,\"transaction_code\":\"CK-20261126-021514\"}', '2026-11-26 01:16:14'),
(97, 5, 'reconcile_donation', 'donations', 33, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":33,\"transaction_code\":\"CK-20261126-021450\"}', '2026-11-26 01:16:19'),
(98, 5, 'reconcile_donation', 'donations', 32, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":32,\"transaction_code\":\"CK-20261126-021416\"}', '2026-11-26 01:16:22'),
(99, 5, 'reconcile_donation', 'donations', 31, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":31,\"transaction_code\":\"CK-20261126-021350\"}', '2026-11-26 01:16:26'),
(100, 5, 'reconcile_donation', 'donations', 30, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":30,\"transaction_code\":\"CK-20261126-021330\"}', '2026-11-26 01:16:30'),
(101, 5, 'reconcile_donation', 'donations', 29, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":29,\"transaction_code\":\"CK-20261126-021223\"}', '2026-11-26 01:16:33'),
(102, 5, 'reconcile_donation', 'donations', 43, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":43,\"transaction_code\":\"CK-20261126-021907\"}', '2026-11-26 01:19:36'),
(103, 5, 'reconcile_donation', 'donations', 42, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":42,\"transaction_code\":\"CK-20261126-021847\"}', '2026-11-26 01:19:40'),
(104, 5, 'reconcile_donation', 'donations', 41, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":41,\"transaction_code\":\"CK-20261126-021828\"}', '2026-11-26 01:19:43'),
(105, 5, 'reconcile_donation', 'donations', 40, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":40,\"transaction_code\":\"CK-20261126-021810\"}', '2026-11-26 01:19:46'),
(106, 5, 'reconcile_donation', 'donations', 39, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":39,\"transaction_code\":\"CK-20261126-021745\"}', '2026-11-26 01:19:49'),
(107, 5, 'reconcile_donation', 'donations', 38, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":38,\"transaction_code\":\"CK-20261126-021725\"}', '2026-11-26 01:19:52'),
(108, 5, 'reconcile_donation', 'donations', 37, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":37,\"transaction_code\":\"CK-20261126-021703\"}', '2026-11-26 01:19:55'),
(109, 5, 'reconcile_donation', 'donations', 36, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":36,\"transaction_code\":\"CK-20261126-021633\"}', '2026-11-26 01:19:58'),
(110, 5, 'confirm_donation', 'donations', 44, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:34:52'),
(111, 5, 'confirm_donation', 'donations', 45, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:34:54'),
(112, 5, 'confirm_donation', 'donations', 46, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:34:56'),
(113, 5, 'confirm_donation', 'donations', 47, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:34:58'),
(114, 5, 'confirm_donation', 'donations', 48, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:35:01'),
(115, 5, 'confirm_donation', 'donations', 49, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:35:02'),
(116, 5, 'confirm_donation', 'donations', 50, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:35:04'),
(117, 5, 'reconcile_donation', 'donations', 50, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":50,\"transaction_code\":\"CK-20261126-024743\"}', '2026-11-26 01:48:07'),
(118, 5, 'reconcile_donation', 'donations', 49, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":49,\"transaction_code\":\"CK-20261126-024724\"}', '2026-11-26 01:48:10'),
(119, 5, 'reconcile_donation', 'donations', 48, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":48,\"transaction_code\":\"CK-20261126-024702\"}', '2026-11-26 01:48:13'),
(120, 5, 'reconcile_donation', 'donations', 47, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":47,\"transaction_code\":\"CK-20261126-024638\"}', '2026-11-26 01:48:15'),
(121, 5, 'reconcile_donation', 'donations', 46, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":46,\"transaction_code\":\"CK-20261126-024615\"}', '2026-11-26 01:48:18'),
(122, 5, 'reconcile_donation', 'donations', 45, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":45,\"transaction_code\":\"CK-20261126-024554\"}', '2026-11-26 01:48:22'),
(123, 5, 'reconcile_donation', 'donations', 44, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":44,\"transaction_code\":\"CK-20261126-024500\"}', '2026-11-26 01:48:24'),
(124, 5, 'reject_donation', 'donations', 51, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '2026-11-26 01:52:08'),
(125, 5, 'confirm_donation', 'donations', 52, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:56:01'),
(126, 5, 'confirm_donation', 'donations', 53, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:56:03'),
(127, 5, 'confirm_donation', 'donations', 54, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:56:05'),
(128, 5, 'confirm_donation', 'donations', 55, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:56:06'),
(129, 5, 'confirm_donation', 'donations', 56, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:56:08'),
(130, 5, 'confirm_donation', 'donations', 57, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:56:10'),
(131, 5, 'confirm_donation', 'donations', 58, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 01:56:12'),
(132, 5, 'reconcile_donation', 'donations', 58, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":57,\"transaction_code\":\"CK-20261126-025932\"}', '2026-11-26 02:00:03'),
(133, 5, 'reconcile_donation', 'donations', 57, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":56,\"transaction_code\":\"CK-20261126-025906\"}', '2026-11-26 02:00:05'),
(134, 5, 'reconcile_donation', 'donations', 56, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":55,\"transaction_code\":\"CK-20261126-025847\"}', '2026-11-26 02:00:07'),
(135, 5, 'reconcile_donation', 'donations', 55, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":54,\"transaction_code\":\"CK-20261126-025828\"}', '2026-11-26 02:00:09'),
(136, 5, 'reconcile_donation', 'donations', 54, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":53,\"transaction_code\":\"CK-20261126-025728\"}', '2026-11-26 02:00:12'),
(137, 5, 'reconcile_donation', 'donations', 53, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":52,\"transaction_code\":\"CK-20261126-025652\"}', '2026-11-26 02:00:14'),
(138, 5, 'reconcile_donation', 'donations', 52, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":51,\"transaction_code\":\"CK-20261126-025615\"}', '2026-11-26 02:00:16'),
(139, 5, 'confirm_donation', 'donations', 59, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 07:50:21'),
(140, 5, 'confirm_donation', 'donations', 60, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 07:50:24'),
(141, 5, 'confirm_donation', 'donations', 61, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 07:50:27'),
(142, 5, 'confirm_donation', 'donations', 62, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 07:50:29'),
(143, 5, 'confirm_donation', 'donations', 63, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 07:50:31'),
(144, 5, 'confirm_donation', 'donations', 64, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 07:50:34'),
(145, 5, 'confirm_donation', 'donations', 65, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 07:50:36'),
(146, 5, 'confirm_donation', 'donations', 66, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 07:50:39'),
(147, 5, 'confirm_donation', 'donations', 67, '{\"status\":\"pending\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '2026-11-26 07:50:41'),
(148, 5, 'reconcile_donation', 'donations', 67, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":66,\"transaction_code\":\"CK-20261126-075629\"}', '2026-11-26 07:56:58'),
(149, 5, 'reconcile_donation', 'donations', 66, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":65,\"transaction_code\":\"CK-20261126-075602\"}', '2026-11-26 07:57:01'),
(150, 5, 'reconcile_donation', 'donations', 65, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":64,\"transaction_code\":\"CK-20261126-075530\"}', '2026-11-26 07:57:04'),
(151, 5, 'reconcile_donation', 'donations', 64, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":63,\"transaction_code\":\"CK-20261126-075453\"}', '2026-11-26 07:57:08'),
(152, 5, 'reconcile_donation', 'donations', 63, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":62,\"transaction_code\":\"CK-20261126-075425\"}', '2026-11-26 07:57:10'),
(153, 5, 'reconcile_donation', 'donations', 62, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":61,\"transaction_code\":\"CK-20261126-075356\"}', '2026-11-26 07:57:14'),
(154, 5, 'reconcile_donation', 'donations', 61, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":60,\"transaction_code\":\"CK-20261126-075311\"}', '2026-11-26 07:57:17'),
(155, 5, 'reconcile_donation', 'donations', 60, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":59,\"transaction_code\":\"CK-20261126-075156\"}', '2026-11-26 07:57:19'),
(156, 5, 'reconcile_donation', 'donations', 59, '{\"status\":\"confirmed\",\"bank_transaction_id\":null}', '{\"status\":\"confirmed\",\"bank_transaction_id\":58,\"transaction_code\":\"CK-20261126-075046\"}', '2026-11-26 07:57:22'),
(157, 5, 'verify_voucher', 'financial_ledger', 67, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:57:33'),
(158, 5, 'verify_voucher', 'financial_ledger', 66, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:57:36'),
(159, 5, 'verify_voucher', 'financial_ledger', 65, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:57:40'),
(160, 5, 'verify_voucher', 'financial_ledger', 64, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:57:43'),
(161, 5, 'verify_voucher', 'financial_ledger', 63, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:57:45'),
(162, 5, 'verify_voucher', 'financial_ledger', 62, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:57:47'),
(163, 5, 'verify_voucher', 'financial_ledger', 61, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:57:50'),
(164, 5, 'verify_voucher', 'financial_ledger', 60, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:57:53'),
(165, 5, 'verify_voucher', 'financial_ledger', 59, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:57:56'),
(166, 5, 'verify_voucher', 'financial_ledger', 58, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:57:59'),
(167, 5, 'verify_voucher', 'financial_ledger', 57, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:02'),
(168, 5, 'verify_voucher', 'financial_ledger', 56, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:06'),
(169, 5, 'verify_voucher', 'financial_ledger', 55, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:08'),
(170, 5, 'verify_voucher', 'financial_ledger', 54, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:13'),
(171, 5, 'verify_voucher', 'financial_ledger', 53, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:22'),
(172, 5, 'verify_voucher', 'financial_ledger', 52, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:28'),
(173, 5, 'verify_voucher', 'financial_ledger', 51, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:32'),
(174, 5, 'verify_voucher', 'financial_ledger', 50, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:35'),
(175, 5, 'verify_voucher', 'financial_ledger', 49, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:40'),
(176, 5, 'verify_voucher', 'financial_ledger', 48, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:43'),
(177, 5, 'verify_voucher', 'financial_ledger', 47, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:46'),
(178, 5, 'verify_voucher', 'financial_ledger', 46, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:50'),
(179, 5, 'verify_voucher', 'financial_ledger', 45, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:53'),
(180, 5, 'verify_voucher', 'financial_ledger', 44, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:58:57'),
(181, 5, 'verify_voucher', 'financial_ledger', 43, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:00'),
(182, 5, 'verify_voucher', 'financial_ledger', 42, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:03'),
(183, 5, 'verify_voucher', 'financial_ledger', 41, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:07'),
(184, 5, 'verify_voucher', 'financial_ledger', 40, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:10'),
(185, 5, 'verify_voucher', 'financial_ledger', 39, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:14'),
(186, 5, 'verify_voucher', 'financial_ledger', 38, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:17'),
(187, 5, 'verify_voucher', 'financial_ledger', 37, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:21'),
(188, 5, 'verify_voucher', 'financial_ledger', 36, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:27'),
(189, 5, 'verify_voucher', 'financial_ledger', 35, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:35'),
(190, 5, 'verify_voucher', 'financial_ledger', 34, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:39'),
(191, 5, 'verify_voucher', 'financial_ledger', 33, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:44'),
(192, 5, 'verify_voucher', 'financial_ledger', 32, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:48'),
(193, 5, 'verify_voucher', 'financial_ledger', 31, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:54'),
(194, 5, 'verify_voucher', 'financial_ledger', 30, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 07:59:58'),
(195, 5, 'verify_voucher', 'financial_ledger', 29, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:00:03'),
(196, 5, 'verify_voucher', 'financial_ledger', 28, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:00:17'),
(197, 5, 'verify_voucher', 'financial_ledger', 27, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:00:22'),
(198, 5, 'verify_voucher', 'financial_ledger', 26, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:00:26'),
(199, 5, 'verify_voucher', 'financial_ledger', 25, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:00:33'),
(200, 5, 'verify_voucher', 'financial_ledger', 24, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:00:40'),
(201, 5, 'verify_voucher', 'financial_ledger', 23, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:00:47'),
(202, 5, 'verify_voucher', 'financial_ledger', 22, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:00:52'),
(203, 5, 'verify_voucher', 'financial_ledger', 21, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:00:59'),
(204, 5, 'verify_voucher', 'financial_ledger', 20, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:01:05'),
(205, 5, 'verify_voucher', 'financial_ledger', 19, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:01:10'),
(206, 5, 'verify_voucher', 'financial_ledger', 18, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:01:14'),
(207, 5, 'verify_voucher', 'financial_ledger', 17, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:01:19'),
(208, 5, 'verify_voucher', 'financial_ledger', 16, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:01:23'),
(209, 5, 'verify_voucher', 'financial_ledger', 15, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:01:29'),
(210, 5, 'verify_voucher', 'financial_ledger', 14, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:01:34'),
(211, 5, 'verify_voucher', 'financial_ledger', 13, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:01:39'),
(212, 5, 'verify_voucher', 'financial_ledger', 12, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:01:43'),
(213, 5, 'verify_voucher', 'financial_ledger', 11, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:01:50'),
(214, 5, 'verify_voucher', 'financial_ledger', 10, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:01:56'),
(215, 5, 'verify_voucher', 'financial_ledger', 9, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:02:02'),
(216, 5, 'verify_voucher', 'financial_ledger', 8, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:02:07'),
(217, 5, 'verify_voucher', 'financial_ledger', 7, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:02:16'),
(218, 5, 'verify_voucher', 'financial_ledger', 4, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:02:22'),
(219, 5, 'verify_voucher', 'financial_ledger', 5, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:02:26'),
(220, 5, 'verify_voucher', 'financial_ledger', 6, '{\"verified\":false}', '{\"verified\":true,\"verified_by\":5}', '2026-11-26 08:02:30'),
(221, 5, 'reject_donation', 'donations', 68, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '2026-12-09 09:41:49'),
(222, 5, 'reject_donation', 'donations', 69, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '2026-12-09 10:19:53'),
(223, 5, 'reject_donation', 'donations', 70, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '2026-12-09 10:19:55'),
(224, 5, 'reject_donation', 'donations', 71, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '2026-12-09 10:19:57'),
(225, 5, 'reject_donation', 'donations', 72, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '2026-12-09 10:19:58'),
(226, 5, 'reject_donation', 'donations', 73, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '2026-12-09 10:20:00'),
(227, 5, 'reject_donation', 'donations', 74, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '2026-12-09 10:20:02'),
(228, 5, 'reject_donation', 'donations', 75, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '2026-12-09 10:20:04'),
(229, 5, 'reconcile_expense', 'bank_transactions', 67, '{\"reconciled\":false}', '{\"reconciled\":true,\"transaction_code\":\"CK-20261209-112032\"}', '2026-12-09 10:21:22');

-- --------------------------------------------------------

--
-- Table structure for table `bank_transactions`
--

CREATE TABLE `bank_transactions` (
  `id` int(11) NOT NULL,
  `transaction_code` varchar(100) NOT NULL,
  `transaction_date` datetime NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `description` text DEFAULT NULL,
  `bank_account` varchar(100) DEFAULT NULL,
  `transaction_type` enum('income','expense') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bank_transactions`
--

INSERT INTO `bank_transactions` (`id`, `transaction_code`, `transaction_date`, `amount`, `description`, `bank_account`, `transaction_type`, `created_at`) VALUES
(1, 'DEMO-CK-20261113-001', '2026-11-13 09:40:59', 50000000.00, 'Trần Văn Mạnh dong gop hoc bong - DEMO', 'TAI-KHOAN-MO-PHONG', 'income', '2026-11-13 03:00:05'),
(2, 'CK-20261117-144656', '2026-11-17 20:26:00', 1000000.00, 'QHB DONATION 2', '0123 456 789 999', 'income', '2026-11-17 13:47:15'),
(3, 'CK-20261117-151121', '2026-11-17 21:09:00', 5000000.00, 'Giải ngân học bổng cho sinh viên Nguyễn Văn A', '0123 456 789 999', 'expense', '2026-11-17 14:11:53'),
(4, 'CK-20261119-081511', '2026-11-19 14:12:00', 100000000.00, 'Nguyễn Hoàng Thọ đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:16:24'),
(5, 'CK-20261119-081624', '2026-11-19 14:14:00', 75000000.00, 'Nguyễn Hoàng Thọ đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:16:59'),
(6, 'CK-20261119-081659', '2026-11-19 02:13:00', 30000000.00, 'Nguyễn Hoàng Thọ đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:17:52'),
(7, 'CK-20261119-081752', '2026-11-19 14:13:00', 4998000.00, 'Nguyễn Hoàng Thọ đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:18:37'),
(8, 'CK-20261119-083021', '2026-11-19 14:21:00', 20000000.00, 'Lê Thị Lụa đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:31:47'),
(9, 'CK-20261119-083147', '2026-11-19 14:22:00', 5000000.00, 'Lê Thị Lụa đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:32:25'),
(10, 'CK-20261119-083225', '2026-11-19 14:22:00', 10000000.00, 'Lê Thị Lụa đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:32:54'),
(11, 'CK-20261119-083254', '2026-11-19 14:23:00', 5000000.00, 'Lê Thị Lụa đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:33:56'),
(12, 'CK-20261119-083356', '2026-11-19 14:23:00', 10000000.00, 'Lê Thị Lụa đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:34:37'),
(13, 'CK-20261119-083437', '2026-11-19 14:25:00', 5002000.00, 'Nguyễn Khiết Lam đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:35:45'),
(14, 'CK-20261119-083545', '2026-11-19 02:25:00', 10000000.00, 'Nguyễn Khiết Lam đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:36:24'),
(15, 'CK-20261119-083624', '2026-11-19 14:25:00', 15000000.00, 'Nguyễn Khiết Lam đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:37:10'),
(16, 'CK-20261119-083710', '2026-11-19 14:26:00', 10000000.00, 'Nguyễn Khiết Lam đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:37:32'),
(17, 'CK-20261119-083732', '2026-11-19 14:26:00', 4000000.00, 'Nguyễn Khiết Lam đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:38:16'),
(18, 'CK-20261119-083816', '2026-11-19 14:28:00', 20000000.00, 'Đồng Nguyễn Minh Quân đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:39:11'),
(19, 'CK-20261119-083911', '2026-11-19 14:28:00', 25000000.00, 'Đồng Nguyễn Minh Quân đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:39:33'),
(20, 'CK-20261119-083933', '2026-11-19 02:29:00', 10000000.00, 'Đồng Nguyễn Minh Quân đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:40:11'),
(21, 'CK-20261119-084011', '2026-11-19 02:29:00', 15000000.00, 'Đồng Nguyễn Minh Quân đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:40:48'),
(22, 'CK-20261119-084048', '2026-11-19 14:29:00', 15000000.00, 'Đồng Nguyễn Minh Quân đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-19 07:41:10'),
(23, 'CK-20261123-044904', '2026-11-19 14:46:00', 65000000.00, 'Phạm Thanh Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-23 03:54:32'),
(24, 'CK-20261123-045432', '2026-11-19 14:47:00', 5000000.00, 'Phạm Thanh Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-23 03:55:34'),
(25, 'CK-20261123-045534', '2026-11-19 14:47:00', 15000000.00, 'Phạm Thanh Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-23 03:56:11'),
(26, 'CK-20261123-045611', '2026-11-19 14:47:00', 20000000.00, 'Phạm Thanh Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-23 03:56:51'),
(27, 'CK-20261123-045651', '2026-11-19 14:48:00', 15000000.00, 'Phạm Thanh Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-23 03:57:21'),
(28, 'CK-20261123-045721', '2026-11-23 10:46:00', 10000000.00, 'Phạm Thanh Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-23 03:57:47'),
(29, 'CK-20261126-021223', '2026-11-26 08:02:00', 23000000.00, 'Nguyễn Thị Kim Nhung đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:13:30'),
(30, 'CK-20261126-021330', '2026-11-26 08:03:00', 10000000.00, 'Nguyễn Thị Kim Nhung đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:13:50'),
(31, 'CK-20261126-021350', '2026-11-26 08:04:00', 30000000.00, 'Nguyễn Thị Kim Nhung đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:14:16'),
(32, 'CK-20261126-021416', '2026-11-26 08:04:00', 20000000.00, 'Nguyễn Thị Kim Nhung đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:14:50'),
(33, 'CK-20261126-021450', '2026-11-26 08:04:00', 15000000.00, 'Nguyễn Thị Kim Nhung đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:15:14'),
(34, 'CK-20261126-021514', '2026-11-26 08:05:00', 5000000.00, 'Nguyễn Thị Kim Nhung đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:15:37'),
(35, 'CK-20261126-021537', '2026-11-26 08:05:00', 12000000.00, 'Nguyễn Thị Kim Nhung đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:16:03'),
(36, 'CK-20261126-021633', '2026-11-26 08:06:00', 25000000.00, 'Lâm Yến Nhi đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:17:03'),
(37, 'CK-20261126-021703', '2026-11-26 08:06:00', 35000000.00, 'Lâm Yến Nhi đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:17:25'),
(38, 'CK-20261126-021725', '2026-11-26 08:07:00', 15000000.00, 'Lâm Yến Nhi đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:17:45'),
(39, 'CK-20261126-021745', '2026-11-26 08:07:00', 8000000.00, 'Lâm Yến Nhi đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:18:10'),
(40, 'CK-20261126-021810', '2026-11-26 08:07:00', 10000000.00, 'Lâm Yến Nhi đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:18:28'),
(41, 'CK-20261126-021828', '2026-11-26 08:08:00', 3000000.00, 'Lâm Yến Nhi đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:18:47'),
(42, 'CK-20261126-021847', '2026-11-26 08:08:00', 50000000.00, 'Lâm Yến Nhi đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:19:07'),
(43, 'CK-20261126-021907', '2026-11-26 08:09:00', 30000000.00, 'Lâm Yến Nhi đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:19:32'),
(44, 'CK-20261126-024500', '2026-11-26 08:31:00', 42000000.00, 'Tạ Thị Huyền Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:45:54'),
(45, 'CK-20261126-024554', '2026-11-26 08:31:00', 37500000.00, 'Tạ Thị Huyền Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:46:15'),
(46, 'CK-20261126-024615', '2026-11-26 08:32:00', 22000000.00, 'Tạ Thị Huyền Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:46:38'),
(47, 'CK-20261126-024638', '2026-11-26 08:32:00', 4000000.00, 'Tạ Thị Huyền Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:47:02'),
(48, 'CK-20261126-024702', '2026-11-26 08:33:00', 18000000.00, 'Tạ Thị Huyền Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:47:24'),
(49, 'CK-20261126-024724', '2026-11-26 08:33:00', 17000000.00, 'Tạ Thị Huyền Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:47:43'),
(50, 'CK-20261126-024743', '2026-11-26 08:34:00', 4000000.00, 'Tạ Thị Huyền Vy đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:48:01'),
(51, 'CK-20261126-025615', '2026-11-26 08:53:00', 32000000.00, 'Hồ Ngọc Minh Thư đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:56:52'),
(52, 'CK-20261126-025652', '2026-11-26 08:53:00', 25050000.00, 'Hồ Ngọc Minh Thư đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:57:28'),
(53, 'CK-20261126-025728', '2026-11-26 08:54:00', 13000000.00, 'Hồ Ngọc Minh Thư đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:58:28'),
(54, 'CK-20261126-025828', '2026-11-26 08:54:00', 34000000.00, 'Hồ Ngọc Minh Thư đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:58:47'),
(55, 'CK-20261126-025847', '2026-11-26 08:54:00', 12000000.00, 'Hồ Ngọc Minh Thư đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:59:06'),
(56, 'CK-20261126-025906', '2026-11-26 08:55:00', 36250000.00, 'Hồ Ngọc Minh Thư đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 01:59:32'),
(57, 'CK-20261126-025932', '2026-11-26 08:55:00', 41000000.00, 'Hồ Ngọc Minh Thư đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 02:00:00'),
(58, 'CK-20261126-075046', '2026-11-26 14:45:00', 23000000.00, 'Nguyễn Ngọc Thúy Vi', '0123 456 789 999', 'income', '2026-11-26 07:51:56'),
(59, 'CK-20261126-075156', '2026-11-26 14:46:00', 18000000.00, 'Nguyễn Ngọc Thúy Vi đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 07:53:11'),
(60, 'CK-20261126-075311', '2026-11-26 14:46:00', 6000000.00, 'Nguyễn Ngọc Thúy Vi đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 07:53:56'),
(61, 'CK-20261126-075356', '2026-11-26 14:46:00', 3000000.00, 'Nguyễn Ngọc Thúy Vi đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 07:54:25'),
(62, 'CK-20261126-075425', '2026-11-26 14:47:00', 31000000.00, 'Nguyễn Ngọc Thúy Vi đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 07:54:53'),
(63, 'CK-20261126-075453', '2026-11-26 14:48:00', 37000000.00, 'Hoàng Phương Anh đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 07:55:30'),
(64, 'CK-20261126-075530', '2026-11-26 14:48:00', 21100000.00, 'Hoàng Phương Anh đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 07:56:02'),
(65, 'CK-20261126-075602', '2026-11-26 14:49:00', 13000000.00, 'Hoàng Phương Anh đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 07:56:29'),
(66, 'CK-20261126-075629', '2026-11-26 14:50:00', 12000000.00, 'Hoàng Phương Anh đã đóng góp học bổng', '0123 456 789 999', 'income', '2026-11-26 07:56:51'),
(67, 'CK-20261209-112032', '2026-12-09 11:20:00', 2000000.00, 'Giải ngân học bổng', '0123 456 789 999', 'expense', '2026-12-09 10:21:02');

-- --------------------------------------------------------

--
-- Table structure for table `campaigns`
--

CREATE TABLE `campaigns` (
  `id` int(11) NOT NULL,
  `organization_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `target_amount` decimal(15,2) NOT NULL,
  `bank_name` varchar(50) NOT NULL DEFAULT 'VCB',
  `bank_account` varchar(50) DEFAULT NULL,
  `account_holder` varchar(100) NOT NULL DEFAULT 'QUY HOC BONG DONG HANH',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('pending','approved','rejected','closed') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `campaigns`
--

INSERT INTO `campaigns` (`id`, `organization_id`, `title`, `description`, `image`, `target_amount`, `bank_name`, `bank_account`, `account_holder`, `start_date`, `end_date`, `status`, `created_at`) VALUES
(1, 3, 'Học bổng Tiếp Sức Đến Trường 2026', 'Hỗ trợ học phí cho 10 sinh viên có hoàn cảnh khó khăn, mỗi suất 5 triệu đồng.', NULL, 50000000.00, 'VCB', '1049999687', 'QUY HOC BONG DONG HANH', '2026-11-13', '2026-12-31', 'approved', '2026-11-13 02:11:35'),
(2, 3, 'Chuyến Xe Mùa Xuân – Đưa Sinh Viên Nghèo Về Nhà', 'Gom góp yêu thương để trao tặng 100 tấm vé xe Tết khứ hồi ấm áp, giúp những bạn sinh viên xa quê có hoàn cảnh khó khăn được đoàn tụ cùng gia đình sau một năm miệt mài đèn sách và làm thêm.', NULL, 49998000.00, 'BIDV', '0706863608', 'QUY HOC BONG DONG HANH', '2026-12-01', '2027-01-27', 'rejected', '2026-11-17 12:47:06'),
(3, 3, 'Chuyến Xe Mùa Xuân – Đưa Sinh Viên Nghèo Về Nhà', 'Gom góp yêu thương để trao tặng 100 tấm vé xe Tết khứ hồi ấm áp, giúp những bạn sinh viên xa quê có hoàn cảnh khó khăn được đoàn tụ cùng gia đình sau một năm miệt mài đèn sách và làm thêm.', NULL, 50000000.00, 'VCB', '9816972243', 'QUY HOC BONG DONG HANH', '2026-12-01', '2027-01-27', 'rejected', '2026-11-17 12:59:38'),
(4, 3, 'Chuyến Xe Mùa Xuân – Đưa Sinh Viên Nghèo Về Nhà', 'Giữa bộn bề lo toan nơi phố thị, một tấm vé xe về quê ăn Tết đôi khi là ước mơ xa xỉ với nhiều bạn sinh viên nghèo làm thêm xa nhà. Chiến dịch gây quỹ trao tặng 100 vé xe khứ hồi miễn phí, mang đến cái Tết đoàn viên trọn vẹn và ấm áp tình thân cho các bạn trẻ trước thềm năm mới.', NULL, 50000000.00, 'MB', '0365365800', 'QUY HOC BONG DONG HANH', '2026-12-01', '2027-01-27', 'rejected', '2026-11-17 13:19:17'),
(5, 3, 'Chuyến Xe Mùa Xuân – Đưa Sinh Viên Nghèo Về Nhà', 'Giữa bộn bề lo toan nơi phố thị, một tấm vé xe về quê ăn Tết đôi khi là ước mơ xa xỉ với nhiều bạn sinh viên nghèo làm thêm xa nhà. Chiến dịch gây quỹ trao tặng 100 vé xe khứ hồi miễn phí, mang đến cái Tết đoàn viên trọn vẹn và ấm áp tình thân cho các bạn trẻ trước thềm năm mới.', NULL, 50000000.00, 'MB', '0937582185', 'QUY HOC BONG DONG HANH', '2026-12-01', '2027-01-27', 'approved', '2026-11-17 13:25:13'),
(6, 3, 'Quỹ Hỗ Trợ Chỗ Ở Ký Túc Xá 2027 - 2028', 'Chi trả toàn bộ lệ phí ở ký túc xá trong 1 năm học cho 25 sinh viên vùng sâu, vùng xa có hoàn cảnh gia đình khó khăn.', NULL, 100000000.00, 'VCB', '1039446814', 'QUY HOC BONG DONG HANH', '2026-11-19', '2027-09-01', 'approved', '2026-11-19 06:44:42'),
(7, 3, 'Học bổng Khuyến Khích Tài Năng Trẻ 2027', 'Vinh danh và trao thưởng cho 10 sinh viên nghèo đạt thành tích học tập xuất sắc hoặc có giải thưởng nghiên cứu khoa học cấp trường/quốc gia.', NULL, 125000000.00, 'TCB', '19073834391013', 'QUY HOC BONG DONG HANH', '2026-09-02', '2027-01-27', 'approved', '2026-11-19 06:50:40'),
(8, 3, 'Quỹ Bảo Hiểm Y Tế & Chăm Sóc Sức Khỏe Sinh Viên', 'Tài trợ 100% chi phí mua thẻ Bảo hiểm Y tế (BHYT) trong 1 năm cho 100 sinh viên có hoàn cảnh khó khăn tại khu vực ký túc xá.', NULL, 80000000.00, 'VCB', '1065723774', 'QUY HOC BONG DONG HANH', '2026-05-11', '2027-01-01', 'approved', '2026-11-19 06:53:38'),
(9, 3, 'Quỹ Học Bổng Trao Đổi Sinh Viên Quốc Tế', 'Hỗ trợ vé máy bay và lệ phí làm visa cho 5 sinh viên xuất sắc có hoàn cảnh khó khăn giành được suất học bổng trao đổi ngắn hạn tại nước ngoài.', NULL, 75000000.00, 'TCB', '19077261887014', 'QUY HOC BONG DONG HANH', '2027-03-08', '2027-12-27', 'approved', '2026-11-19 06:56:06'),
(10, 3, 'Quỹ Tết Ấm Tình Sinh Viên 2027', 'Tặng quà Tết và lì xì đầu năm cho 50 sinh viên có hoàn cảnh khó khăn không có điều kiện về quê đón Tết cùng gia đình.', NULL, 25000000.00, 'VCB', '1045009601', 'QUY HOC BONG DONG HANH', '2026-06-01', '2027-01-27', 'approved', '2026-11-19 07:02:35'),
(11, 3, 'Quỹ Chia Sẻ Yêu Thương - Hỗ Trợ Sinh Viên Vùng Bão Lũ', 'Quyên góp khẩn cấp nhằm hỗ trợ sinh hoạt phí và sách vở cho các bạn sinh viên có gia đình ở khu vực miền Trung vừa chịu ảnh hưởng nặng nề bởi thiên tai.', NULL, 150000000.00, 'TPB', '10002814958', 'QUY HOC BONG DONG HANH', '2026-08-17', '2027-10-20', 'approved', '2026-11-19 07:06:57'),
(12, 3, 'Quỹ Tiếp Sức Mùa Thi 2027', 'Quyên góp kinh phí mua nước uống, suất ăn nhẹ, văn phòng phẩm và hỗ trợ chỗ ở miễn phí cho các thí sinh nghèo từ tỉnh xa về thành phố dự thi.', NULL, 100000000.00, 'VCB', '3942860306', 'QUY HOC BONG DONG HANH', '2027-01-01', '2027-04-30', 'approved', '2026-11-19 07:10:08'),
(13, 3, 'Học bổng Khuyến Học Khuyến Tài', 'Hỗ trợ học phí và khen thưởng kịp thời cho 15 sinh viên nghèo có thành tích học tập tiến bộ vượt bậc trong học kỳ vừa qua.', NULL, 30000000.00, 'VCB', '1027524122', 'QUY HOC BONG DONG HANH', '2027-02-22', '2027-09-15', 'approved', '2026-11-19 08:13:25'),
(14, 3, 'Học bổng Chắp Cánh Ước Mơ', 'Các chương trình an sinh xã hội thường niên của khối ngân hàng nhà nước dành tặng học bổng đầu năm học mới cho sinh viên các trường đại học trên cả nước.', NULL, 250000000.00, 'MB', '0392151484', 'QUY HOC BONG DONG HANH', '2027-03-14', '2027-08-22', 'approved', '2026-11-23 02:55:19'),
(15, 3, 'Học bổng Hành Trang Vững Bước Vào Đời', 'Tài trợ khóa đào tạo kỹ năng mềm, kỹ năng phỏng vấn và hỗ trợ chi phí đi lại trong thời gian thực tập không lương cho 100 sinh viên năm cuối.', NULL, 300000000.00, 'VCB', '1392151484', 'QUY HOC BONG DONG HANH', '2026-01-10', '2027-04-18', 'approved', '2026-11-23 03:10:35'),
(16, 3, 'Học bổng Vượt Sóng Kỳ Hè', 'Tài trợ học phí tín chỉ học kỳ hè cho 20 sinh viên nghèo có nỗ lực học vượt để tốt nghiệp sớm và giảm bớt chi phí sinh hoạt tại thành phố.', NULL, 110000000.00, 'MB', '0852834856', 'QUY HOC BONG DONG HANH', '2026-12-01', '2027-04-12', 'approved', '2026-11-23 03:13:59'),
(17, 3, 'Quỹ Ngọn Lửa Thể Thao Học Đường', 'Tài trợ trang phục, dụng cụ tập luyện và thưởng nóng cho 50 vận động viên sinh viên đạt huy chương tại các giải thể thao sinh viên toàn quốc.', NULL, 60000000.00, 'TCB', '3621081976', 'QUY HOC BONG DONG HANH', '2026-06-03', '2027-08-21', 'approved', '2026-11-23 03:22:18'),
(18, 3, 'Quỹ Tri Thức Mở – Học Bổng Ngoại Ngữ & Hội Nhập', 'Tài trợ lệ phí thi các chứng chỉ ngoại ngữ quốc tế (IELTS, TOEFL, JLPT, TOPIK) cho 30 sinh viên có hoàn cảnh khó khăn đạt chuẩn đầu ra xuất sắc.', NULL, 135000000.00, 'VCB', '1060420378', 'QUY HOC BONG DONG HANH', '2027-04-15', '2027-10-07', 'approved', '2026-11-23 03:25:48'),
(19, 3, 'Học bổng Tinh Hoa Thủ Khoa', 'Phần thưởng danh giá chào đón và vinh danh 100 tân sinh viên xuất sắc đạt danh hiệu Thủ khoa đầu vào các ngành đến từ nhiều trường đại học, học viện trọng điểm trên cả nước.', NULL, 1000000000.00, 'VCB', '1060420378', 'QUY HOC BONG DONG HANH', '2026-07-09', '2027-08-08', 'approved', '2026-11-23 03:35:08'),
(20, 3, 'Học bổng Người Gieo Chữ Vùng Cao', 'Trao học bổng khuyến khích và trang bị giáo cụ trực quan cho 50 sinh viên ngành Sư phạm cam kết về công tác tại vùng khó khăn.', NULL, 500000000.00, 'VCB', '1060420378', 'QUY HOC BONG DONG HANH', '2026-07-01', '2026-12-31', 'approved', '2026-11-26 00:42:48'),
(21, 3, 'Học bổng Thắp Sáng Niềm Tin', 'Hỗ trợ trọn gói chi phí học tập và sinh hoạt suốt 4–5 năm đại học cho 150 tân sinh viên có hoàn cảnh đặc biệt khó khăn cho đến khi tốt nghiệp.', NULL, 15000000000.00, 'VCB', '1060420378', 'QUY HOC BONG DONG HANH', '2026-05-01', '2027-07-05', 'approved', '2026-11-26 01:00:02');

-- --------------------------------------------------------

--
-- Table structure for table `challenges`
--

CREATE TABLE `challenges` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `reward_points` int(11) NOT NULL DEFAULT 10,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `challenges`
--

INSERT INTO `challenges` (`id`, `title`, `description`, `reward_points`, `is_active`, `created_by`, `created_at`) VALUES
(1, 'Hoàn thiện hồ sơ cá nhân đầy đủ', 'Cập nhật đầy đủ thông tin cá nhân và trường học trên hệ thống.', 20, 1, NULL, '2026-11-17 12:38:50'),
(2, 'Chia sẻ chiến dịch học bổng lan tỏa', 'Gửi liên kết chiến dịch đang mở cho bạn bè cùng biết đến quỹ.', 20, 1, NULL, '2026-11-17 12:38:50'),
(3, 'Tham gia khảo sát nhu cầu học tập', 'Hoàn thành biểu mẫu khảo sát định hướng học tập kỳ này.', 30, 1, NULL, '2026-11-17 12:38:50');

-- --------------------------------------------------------

--
-- Table structure for table `disbursements`
--

CREATE TABLE `disbursements` (
  `id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `scholarship_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `disbursement_date` date NOT NULL,
  `proof_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `disbursed_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `disbursements`
--

INSERT INTO `disbursements` (`id`, `application_id`, `scholarship_id`, `amount`, `disbursement_date`, `proof_file`, `created_at`, `disbursed_at`) VALUES
(1, 1, 1, 5000000.00, '2026-11-13', NULL, '2026-11-13 03:23:22', '2026-11-14 21:43:07'),
(2, 2, 1, 5000000.00, '2026-11-17', NULL, '2026-11-17 14:09:40', '2026-11-17 21:09:40'),
(3, 3, 3, 2000000.00, '2026-11-19', NULL, '2026-11-19 07:54:51', '2026-11-19 14:54:51');

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `id` int(11) NOT NULL,
  `donor_id` int(11) NOT NULL,
  `campaign_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT 'Chuyen khoan',
  `status` enum('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
  `donated_at` timestamp NULL DEFAULT current_timestamp(),
  `bank_transaction_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `donations`
--

INSERT INTO `donations` (`id`, `donor_id`, `campaign_id`, `amount`, `payment_method`, `status`, `donated_at`, `bank_transaction_id`) VALUES
(1, 4, 1, 50000000.00, 'Chuyen khoan', 'confirmed', '2026-11-13 02:40:59', 1),
(2, 4, 5, 1000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-17 13:26:30', 2),
(3, 7, 11, 100000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:12:14', 4),
(4, 7, 7, 75000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:12:50', 5),
(5, 7, 6, 30000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:13:26', 6),
(6, 7, 10, 4998000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:13:50', 7),
(7, 8, 12, 20000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:21:50', 8),
(8, 8, 10, 5000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:22:17', 11),
(9, 8, 9, 10000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:22:35', 10),
(10, 8, 9, 5000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:23:09', 9),
(11, 8, 8, 10000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:23:25', 12),
(12, 9, 10, 5002000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:25:29', 13),
(13, 9, 8, 10000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:25:45', 14),
(14, 9, 12, 15000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:26:01', 15),
(15, 9, 8, 10000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:26:22', 16),
(16, 9, 5, 4000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:26:47', 17),
(17, 10, 9, 20000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:28:28', 18),
(18, 10, 5, 25000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:28:55', 19),
(19, 10, 8, 10000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:29:09', 20),
(20, 10, 9, 15000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:29:24', 21),
(21, 10, 6, 15000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:29:38', 22),
(22, 11, 12, 65000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:46:50', 23),
(23, 11, 10, 5000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:47:15', 24),
(24, 11, 5, 15000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:47:37', 25),
(25, 11, 11, 20000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:47:59', 26),
(26, 11, 6, 15000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-19 07:48:16', 27),
(27, 11, 10, 10000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-23 03:46:14', 28),
(28, 13, 6, 23000000.00, 'Chuyen khoan QR', 'rejected', '2026-11-26 01:01:51', NULL),
(29, 13, 6, 23000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:02:57', 29),
(30, 13, 13, 10000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:03:49', 30),
(31, 13, 19, 30000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:04:06', 31),
(32, 13, 21, 20000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:04:21', 32),
(33, 13, 18, 15000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:04:39', 33),
(34, 13, 17, 5000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:05:00', 34),
(35, 13, 15, 12000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:05:24', 35),
(36, 14, 20, 25000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:06:36', 36),
(37, 14, 21, 35000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:06:56', 37),
(38, 14, 19, 15000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:07:12', 38),
(39, 14, 18, 8000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:07:30', 39),
(40, 14, 11, 10000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:07:55', 40),
(41, 14, 13, 3000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:08:12', 41),
(42, 14, 14, 50000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:08:31', 42),
(43, 14, 8, 30000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:09:04', 43),
(44, 15, 16, 42000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:31:22', 44),
(45, 15, 20, 37500000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:31:58', 45),
(46, 15, 21, 22000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:32:18', 46),
(47, 15, 6, 4000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:32:48', 47),
(48, 15, 19, 18000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:33:17', 48),
(49, 15, 15, 17000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:33:51', 49),
(50, 15, 17, 4000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:34:27', 50),
(51, 16, 21, 32000000.00, 'Chuyen khoan QR', 'rejected', '2026-11-26 01:51:30', NULL),
(52, 17, 21, 32000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:53:05', 51),
(53, 17, 19, 25050000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:53:34', 52),
(54, 17, 6, 13000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:54:03', 53),
(55, 17, 18, 34000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:54:25', 54),
(56, 17, 17, 12000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:54:45', 55),
(57, 17, 14, 36250000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:55:09', 56),
(58, 17, 15, 41000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 01:55:33', 57),
(59, 18, 21, 23000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 07:45:00', 58),
(60, 18, 20, 18000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 07:46:02', 59),
(61, 18, 18, 6000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 07:46:20', 60),
(62, 18, 17, 3000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 07:46:39', 61),
(63, 18, 14, 31000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 07:47:10', 62),
(64, 19, 21, 37000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 07:48:18', 63),
(65, 19, 19, 21100000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 07:48:37', 64),
(66, 19, 18, 13000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 07:49:36', 65),
(67, 19, 16, 12000000.00, 'Chuyen khoan QR', 'confirmed', '2026-11-26 07:50:00', 66),
(68, 5, 21, 50000.00, 'Chuyen khoan QR', 'rejected', '2026-12-09 09:39:40', NULL),
(69, 5, 21, 50000.00, 'Chuyen khoan QR', 'rejected', '2026-12-09 10:15:15', NULL),
(70, 5, 21, 50000.00, 'Chuyen khoan QR', 'rejected', '2026-12-09 10:17:22', NULL),
(71, 5, 20, 50000.00, 'Chuyen khoan QR', 'rejected', '2026-12-09 10:17:53', NULL),
(72, 5, 21, 100000.00, 'Chuyen khoan QR', 'rejected', '2026-12-09 10:18:09', NULL),
(73, 5, 19, 200000.00, 'Chuyen khoan QR', 'rejected', '2026-12-09 10:18:20', NULL),
(74, 5, 19, 100000.00, 'Chuyen khoan QR', 'rejected', '2026-12-09 10:19:31', NULL),
(75, 5, 17, 500000.00, 'Chuyen khoan QR', 'rejected', '2026-12-09 10:19:45', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `campaign_id` int(11) NOT NULL,
  `description` varchar(255) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `expense_date` date NOT NULL,
  `proof_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `financial_documents`
--

CREATE TABLE `financial_documents` (
  `id` int(11) NOT NULL,
  `bank_transaction_id` int(11) DEFAULT NULL,
  `document_type` enum('bank_statement','receipt','payment_proof','other') NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `uploaded_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `financial_ledger`
--

CREATE TABLE `financial_ledger` (
  `id` int(11) NOT NULL,
  `bank_transaction_id` int(11) DEFAULT NULL,
  `donation_id` int(11) DEFAULT NULL,
  `entry_type` enum('income','expense') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `description` text DEFAULT NULL,
  `recorded_by` int(11) NOT NULL,
  `recorded_at` timestamp NULL DEFAULT current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `financial_ledger`
--

INSERT INTO `financial_ledger` (`id`, `bank_transaction_id`, `donation_id`, `entry_type`, `amount`, `description`, `recorded_by`, `recorded_at`, `created_at`) VALUES
(1, 1, 1, 'income', 50000000.00, 'Đối soát đóng góp - DEMO-CK-20261113-001', 5, '2026-11-13 03:04:45', '2026-11-14 21:21:27'),
(2, NULL, 2, 'income', 1000000.00, 'Xác nhận đóng góp #2 - Trần Văn Mạnh', 5, '2026-11-17 13:28:58', '2026-11-17 20:28:58'),
(3, 3, NULL, 'expense', 5000000.00, 'Giải ngân học bổng HS #2 (Học bổng Tiếp Sức Đến Trường 2026) - SV: Nguyễn Văn A - Ngày 2026-11-17', 5, '2026-11-17 14:09:40', '2026-11-17 21:09:40'),
(4, 4, 3, 'income', 100000000.00, 'Xác nhận đóng góp #3 - Nguyễn Hoàng Thọ', 5, '2026-11-19 07:14:21', '2026-11-19 14:14:21'),
(5, 5, 4, 'income', 75000000.00, 'Xác nhận đóng góp #4 - Nguyễn Hoàng Thọ', 5, '2026-11-19 07:14:23', '2026-11-19 14:14:23'),
(6, 6, 5, 'income', 30000000.00, 'Xác nhận đóng góp #5 - Nguyễn Hoàng Thọ', 5, '2026-11-19 07:14:25', '2026-11-19 14:14:25'),
(7, 7, 6, 'income', 4998000.00, 'Xác nhận đóng góp #6 - Nguyễn Hoàng Thọ', 5, '2026-11-19 07:14:26', '2026-11-19 14:14:26'),
(8, 8, 7, 'income', 20000000.00, 'Xác nhận đóng góp #7 - Lê Thị Lụa', 5, '2026-11-19 07:23:45', '2026-11-19 14:23:45'),
(9, 11, 8, 'income', 5000000.00, 'Xác nhận đóng góp #8 - Lê Thị Lụa', 5, '2026-11-19 07:23:47', '2026-11-19 14:23:47'),
(10, 10, 9, 'income', 10000000.00, 'Xác nhận đóng góp #9 - Lê Thị Lụa', 5, '2026-11-19 07:23:49', '2026-11-19 14:23:49'),
(11, 9, 10, 'income', 5000000.00, 'Xác nhận đóng góp #10 - Lê Thị Lụa', 5, '2026-11-19 07:23:51', '2026-11-19 14:23:51'),
(12, 12, 11, 'income', 10000000.00, 'Xác nhận đóng góp #11 - Lê Thị Lụa', 5, '2026-11-19 07:23:53', '2026-11-19 14:23:53'),
(13, 13, 12, 'income', 5002000.00, 'Xác nhận đóng góp #12 - Nguyễn Khiết Lam', 5, '2026-11-19 07:27:12', '2026-11-19 14:27:12'),
(14, 14, 13, 'income', 10000000.00, 'Xác nhận đóng góp #13 - Nguyễn Khiết Lam', 5, '2026-11-19 07:27:14', '2026-11-19 14:27:14'),
(15, 15, 14, 'income', 15000000.00, 'Xác nhận đóng góp #14 - Nguyễn Khiết Lam', 5, '2026-11-19 07:27:16', '2026-11-19 14:27:16'),
(16, 16, 15, 'income', 10000000.00, 'Xác nhận đóng góp #15 - Nguyễn Khiết Lam', 5, '2026-11-19 07:27:18', '2026-11-19 14:27:18'),
(17, 17, 16, 'income', 4000000.00, 'Xác nhận đóng góp #16 - Nguyễn Khiết Lam', 5, '2026-11-19 07:27:20', '2026-11-19 14:27:20'),
(18, 18, 17, 'income', 20000000.00, 'Xác nhận đóng góp #17 - Đồng Nguyễn Minh Quân', 5, '2026-11-19 07:29:59', '2026-11-19 14:29:59'),
(19, 19, 18, 'income', 25000000.00, 'Xác nhận đóng góp #18 - Đồng Nguyễn Minh Quân', 5, '2026-11-19 07:30:01', '2026-11-19 14:30:01'),
(20, 20, 19, 'income', 10000000.00, 'Xác nhận đóng góp #19 - Đồng Nguyễn Minh Quân', 5, '2026-11-19 07:30:03', '2026-11-19 14:30:03'),
(21, 21, 20, 'income', 15000000.00, 'Xác nhận đóng góp #20 - Đồng Nguyễn Minh Quân', 5, '2026-11-19 07:30:05', '2026-11-19 14:30:05'),
(22, 22, 21, 'income', 15000000.00, 'Xác nhận đóng góp #21 - Đồng Nguyễn Minh Quân', 5, '2026-11-19 07:30:07', '2026-11-19 14:30:07'),
(23, 23, 22, 'income', 65000000.00, 'Xác nhận đóng góp #22 - Phạm Thanh Vy', 5, '2026-11-19 07:48:39', '2026-11-19 14:48:39'),
(24, 24, 23, 'income', 5000000.00, 'Xác nhận đóng góp #23 - Phạm Thanh Vy', 5, '2026-11-19 07:48:41', '2026-11-19 14:48:41'),
(25, 25, 24, 'income', 15000000.00, 'Xác nhận đóng góp #24 - Phạm Thanh Vy', 5, '2026-11-19 07:48:42', '2026-11-19 14:48:42'),
(26, 26, 25, 'income', 20000000.00, 'Xác nhận đóng góp #25 - Phạm Thanh Vy', 5, '2026-11-19 07:48:44', '2026-11-19 14:48:44'),
(27, 27, 26, 'income', 15000000.00, 'Xác nhận đóng góp #26 - Phạm Thanh Vy', 5, '2026-11-19 07:48:47', '2026-11-19 14:48:47'),
(28, 67, NULL, 'expense', 2000000.00, 'Giải ngân học bổng HS #3 (Học bổng Quỹ Hỗ Trợ Chỗ Ở Ký Túc Xá 2027 - 2028) - SV: Phạm Cẩm Quyên - Ngày 2026-11-19', 5, '2026-11-19 07:54:51', '2026-11-19 14:54:51'),
(29, 28, 27, 'income', 10000000.00, 'Xác nhận đóng góp #27 - Phạm Thanh Vy', 5, '2026-11-23 03:47:01', '2026-11-23 10:47:01'),
(30, 29, 29, 'income', 23000000.00, 'Xác nhận đóng góp #29 - Nguyễn Thị Kim Nhung', 5, '2026-11-26 01:10:28', '2026-11-26 08:10:28'),
(31, 30, 30, 'income', 10000000.00, 'Xác nhận đóng góp #30 - Nguyễn Thị Kim Nhung', 5, '2026-11-26 01:10:30', '2026-11-26 08:10:30'),
(32, 31, 31, 'income', 30000000.00, 'Xác nhận đóng góp #31 - Nguyễn Thị Kim Nhung', 5, '2026-11-26 01:10:32', '2026-11-26 08:10:32'),
(33, 32, 32, 'income', 20000000.00, 'Xác nhận đóng góp #32 - Nguyễn Thị Kim Nhung', 5, '2026-11-26 01:10:33', '2026-11-26 08:10:33'),
(34, 33, 33, 'income', 15000000.00, 'Xác nhận đóng góp #33 - Nguyễn Thị Kim Nhung', 5, '2026-11-26 01:10:35', '2026-11-26 08:10:35'),
(35, 34, 34, 'income', 5000000.00, 'Xác nhận đóng góp #34 - Nguyễn Thị Kim Nhung', 5, '2026-11-26 01:10:37', '2026-11-26 08:10:37'),
(36, 35, 35, 'income', 12000000.00, 'Xác nhận đóng góp #35 - Nguyễn Thị Kim Nhung', 5, '2026-11-26 01:10:39', '2026-11-26 08:10:39'),
(37, 36, 36, 'income', 25000000.00, 'Xác nhận đóng góp #36 - Lâm Yến Nhi', 5, '2026-11-26 01:10:41', '2026-11-26 08:10:41'),
(38, 37, 37, 'income', 35000000.00, 'Xác nhận đóng góp #37 - Lâm Yến Nhi', 5, '2026-11-26 01:10:42', '2026-11-26 08:10:42'),
(39, 38, 38, 'income', 15000000.00, 'Xác nhận đóng góp #38 - Lâm Yến Nhi', 5, '2026-11-26 01:10:44', '2026-11-26 08:10:44'),
(40, 39, 39, 'income', 8000000.00, 'Xác nhận đóng góp #39 - Lâm Yến Nhi', 5, '2026-11-26 01:10:46', '2026-11-26 08:10:46'),
(41, 40, 40, 'income', 10000000.00, 'Xác nhận đóng góp #40 - Lâm Yến Nhi', 5, '2026-11-26 01:10:48', '2026-11-26 08:10:48'),
(42, 41, 41, 'income', 3000000.00, 'Xác nhận đóng góp #41 - Lâm Yến Nhi', 5, '2026-11-26 01:10:49', '2026-11-26 08:10:49'),
(43, 42, 42, 'income', 50000000.00, 'Xác nhận đóng góp #42 - Lâm Yến Nhi', 5, '2026-11-26 01:10:51', '2026-11-26 08:10:51'),
(44, 43, 43, 'income', 30000000.00, 'Xác nhận đóng góp #43 - Lâm Yến Nhi', 5, '2026-11-26 01:10:53', '2026-11-26 08:10:53'),
(45, 44, 44, 'income', 42000000.00, 'Xác nhận đóng góp #44 - Tạ Thị Huyền Vy', 5, '2026-11-26 01:34:52', '2026-11-26 08:34:52'),
(46, 45, 45, 'income', 37500000.00, 'Xác nhận đóng góp #45 - Tạ Thị Huyền Vy', 5, '2026-11-26 01:34:54', '2026-11-26 08:34:54'),
(47, 46, 46, 'income', 22000000.00, 'Xác nhận đóng góp #46 - Tạ Thị Huyền Vy', 5, '2026-11-26 01:34:56', '2026-11-26 08:34:56'),
(48, 47, 47, 'income', 4000000.00, 'Xác nhận đóng góp #47 - Tạ Thị Huyền Vy', 5, '2026-11-26 01:34:58', '2026-11-26 08:34:58'),
(49, 48, 48, 'income', 18000000.00, 'Xác nhận đóng góp #48 - Tạ Thị Huyền Vy', 5, '2026-11-26 01:35:01', '2026-11-26 08:35:01'),
(50, 49, 49, 'income', 17000000.00, 'Xác nhận đóng góp #49 - Tạ Thị Huyền Vy', 5, '2026-11-26 01:35:02', '2026-11-26 08:35:02'),
(51, 50, 50, 'income', 4000000.00, 'Xác nhận đóng góp #50 - Tạ Thị Huyền Vy', 5, '2026-11-26 01:35:04', '2026-11-26 08:35:04'),
(52, 51, 52, 'income', 32000000.00, 'Xác nhận đóng góp #52 - Hồ Ngọc Minh Thư', 5, '2026-11-26 01:56:01', '2026-11-26 08:56:01'),
(53, 52, 53, 'income', 25050000.00, 'Xác nhận đóng góp #53 - Hồ Ngọc Minh Thư', 5, '2026-11-26 01:56:03', '2026-11-26 08:56:03'),
(54, 53, 54, 'income', 13000000.00, 'Xác nhận đóng góp #54 - Hồ Ngọc Minh Thư', 5, '2026-11-26 01:56:05', '2026-11-26 08:56:05'),
(55, 54, 55, 'income', 34000000.00, 'Xác nhận đóng góp #55 - Hồ Ngọc Minh Thư', 5, '2026-11-26 01:56:06', '2026-11-26 08:56:06'),
(56, 55, 56, 'income', 12000000.00, 'Xác nhận đóng góp #56 - Hồ Ngọc Minh Thư', 5, '2026-11-26 01:56:08', '2026-11-26 08:56:08'),
(57, 56, 57, 'income', 36250000.00, 'Xác nhận đóng góp #57 - Hồ Ngọc Minh Thư', 5, '2026-11-26 01:56:10', '2026-11-26 08:56:10'),
(58, 57, 58, 'income', 41000000.00, 'Xác nhận đóng góp #58 - Hồ Ngọc Minh Thư', 5, '2026-11-26 01:56:12', '2026-11-26 08:56:12'),
(59, 58, 59, 'income', 23000000.00, 'Xác nhận đóng góp #59 - Nguyễn Ngọc Thúy Vi', 5, '2026-11-26 07:50:21', '2026-11-26 14:50:21'),
(60, 59, 60, 'income', 18000000.00, 'Xác nhận đóng góp #60 - Nguyễn Ngọc Thúy Vi', 5, '2026-11-26 07:50:24', '2026-11-26 14:50:24'),
(61, 60, 61, 'income', 6000000.00, 'Xác nhận đóng góp #61 - Nguyễn Ngọc Thúy Vi', 5, '2026-11-26 07:50:27', '2026-11-26 14:50:27'),
(62, 61, 62, 'income', 3000000.00, 'Xác nhận đóng góp #62 - Nguyễn Ngọc Thúy Vi', 5, '2026-11-26 07:50:29', '2026-11-26 14:50:29'),
(63, 62, 63, 'income', 31000000.00, 'Xác nhận đóng góp #63 - Nguyễn Ngọc Thúy Vi', 5, '2026-11-26 07:50:31', '2026-11-26 14:50:31'),
(64, 63, 64, 'income', 37000000.00, 'Xác nhận đóng góp #64 - Hoàng Phương Anh', 5, '2026-11-26 07:50:34', '2026-11-26 14:50:34'),
(65, 64, 65, 'income', 21100000.00, 'Xác nhận đóng góp #65 - Hoàng Phương Anh', 5, '2026-11-26 07:50:36', '2026-11-26 14:50:36'),
(66, 65, 66, 'income', 13000000.00, 'Xác nhận đóng góp #66 - Hoàng Phương Anh', 5, '2026-11-26 07:50:39', '2026-11-26 14:50:39'),
(67, 66, 67, 'income', 12000000.00, 'Xác nhận đóng góp #67 - Hoàng Phương Anh', 5, '2026-11-26 07:50:41', '2026-11-26 14:50:41');

-- --------------------------------------------------------

--
-- Table structure for table `scholarships`
--

CREATE TABLE `scholarships` (
  `id` int(11) NOT NULL,
  `campaign_id` int(11) NOT NULL,
  `scholarship_name` varchar(200) NOT NULL,
  `scholarship_amount` decimal(15,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `scholarships`
--

INSERT INTO `scholarships` (`id`, `campaign_id`, `scholarship_name`, `scholarship_amount`, `quantity`, `description`) VALUES
(1, 1, 'Học bổng Tiếp Sức Đến Trường 2026', 5000000.00, 10, 'Hỗ trợ 10 sinh viên có hoàn cảnh khó khăn, mỗi suất 5 triệu đồng.'),
(2, 2, 'Suất hỗ trợ - Chuyến Xe Mùa Xuân – Đưa Sinh Viên Nghèo Về Nhà', 500000.00, 100, 'Học bổng thuộc chiến dịch: Chuyến Xe Mùa Xuân – Đưa Sinh Viên Nghèo Về Nhà'),
(3, 6, 'Học bổng Quỹ Hỗ Trợ Chỗ Ở Ký Túc Xá 2027 - 2028', 2000000.00, 50, 'Suất học bổng thuộc chiến dịch: Quỹ Hỗ Trợ Chỗ Ở Ký Túc Xá 2027 - 2028'),
(4, 7, 'Học bổng Học bổng Khuyến Khích Tài Năng Trẻ 2027', 5000000.00, 25, 'Suất học bổng thuộc chiến dịch: Học bổng Khuyến Khích Tài Năng Trẻ 2027'),
(5, 8, 'Học bổng Quỹ Bảo Hiểm Y Tế & Chăm Sóc Sức Khỏe Sinh Viên', 800000.00, 100, 'Suất học bổng thuộc chiến dịch: Quỹ Bảo Hiểm Y Tế & Chăm Sóc Sức Khỏe Sinh Viên'),
(6, 9, 'Học bổng Quỹ Học Bổng Trao Đổi Sinh Viên Quốc Tế', 15000000.00, 5, 'Suất học bổng thuộc chiến dịch: Quỹ Học Bổng Trao Đổi Sinh Viên Quốc Tế'),
(7, 10, 'Học bổng Quỹ Tết Ấm Tình Sinh Viên 2027', 500000.00, 50, 'Suất học bổng thuộc chiến dịch: Quỹ Tết Ấm Tình Sinh Viên 2027'),
(8, 11, 'Học bổng Quỹ Chia Sẻ Yêu Thương - Hỗ Trợ Sinh Viên Vùng Bão Lũ', 3000000.00, 50, 'Suất học bổng thuộc chiến dịch: Quỹ Chia Sẻ Yêu Thương - Hỗ Trợ Sinh Viên Vùng Bão Lũ'),
(9, 12, 'Học bổng Quỹ Tiếp Sức Mùa Thi 2027', 50000.00, 2000, 'Suất học bổng thuộc chiến dịch: Quỹ Tiếp Sức Mùa Thi 2027'),
(10, 13, 'Học bổng Học bổng Khuyến Học Khuyến Tài', 2000000.00, 15, 'Suất học bổng thuộc chiến dịch: Học bổng Khuyến Học Khuyến Tài'),
(11, 14, 'Học bổng Học bổng Chắp Cánh Ước Mơ', 5000000.00, 50, 'Suất học bổng thuộc chiến dịch: Học bổng Chắp Cánh Ước Mơ'),
(12, 15, 'Học bổng Học bổng Hành Trang Vững Bước Vào Đời', 3000000.00, 100, 'Suất học bổng thuộc chiến dịch: Học bổng Hành Trang Vững Bước Vào Đời'),
(13, 16, 'Học bổng Học bổng Vượt Sóng Kỳ Hè', 5500000.00, 20, 'Suất học bổng thuộc chiến dịch: Học bổng Vượt Sóng Kỳ Hè'),
(14, 17, 'Học bổng Quỹ Ngọn Lửa Thể Thao Học Đường', 1200000.00, 50, 'Suất học bổng thuộc chiến dịch: Quỹ Ngọn Lửa Thể Thao Học Đường'),
(15, 18, 'Học bổng Quỹ Tri Thức Mở – Học Bổng Ngoại Ngữ & Hội Nhập', 4500000.00, 30, 'Suất học bổng thuộc chiến dịch: Quỹ Tri Thức Mở – Học Bổng Ngoại Ngữ & Hội Nhập'),
(16, 19, 'Học bổng Học bổng Tinh Hoa Thủ Khoa', 10000000.00, 100, 'Suất học bổng thuộc chiến dịch: Học bổng Tinh Hoa Thủ Khoa'),
(17, 20, 'Học bổng Học bổng Người Gieo Chữ Vùng Cao', 10000000.00, 50, 'Suất học bổng thuộc chiến dịch: Học bổng Người Gieo Chữ Vùng Cao'),
(18, 21, 'Học bổng Học bổng Thắp Sáng Niềm Tin', 100000000.00, 150, 'Suất học bổng thuộc chiến dịch: Học bổng Thắp Sáng Niềm Tin');

-- --------------------------------------------------------

--
-- Table structure for table `scholarship_applications`
--

CREATE TABLE `scholarship_applications` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `campaign_id` int(11) NOT NULL,
  `school_name` varchar(200) NOT NULL,
  `major` varchar(150) DEFAULT NULL,
  `family_situation` text NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `scholarship_applications`
--

INSERT INTO `scholarship_applications` (`id`, `student_id`, `campaign_id`, `school_name`, `major`, `family_situation`, `reason`, `status`, `created_at`) VALUES
(1, 1, 1, 'Cao đẳng Công nghệ Thủ Đức', 'Công nghệ thông tin', 'Gia đình có hoàn cảnh khó khăn, thu nhập không ổn định, gặp khó khăn trong việc chi trả học phí.', 'Mong muốn nhận được sự hỗ trợ để tiếp tục học tập và hoàn thành chương trình cao đẳng.', 'approved', '2026-11-13 03:09:30'),
(2, 6, 1, 'Cao đẳng Công nghệ Thủ Đức', 'Công nghệ thông tin - Khóa 2025', '', 'Gia đình em thuộc diện hộ nghèo tại địa phương, thu nhập chính chỉ trông chờ vào mấy sào ruộng của bố mẹ nên không đủ trang trải học phí đại học. Em xin đăng ký nhận học bổng để có thể đóng học phí học kỳ II và tiếp tục theo đuổi việc học.', 'approved', '2026-11-17 14:06:57'),
(3, 12, 6, 'Trường Đại Học Sư Phạm TPHCM', 'Sư phạm Anh-k52', '', 'gia đình không có điều kiện, muốn xin học bổng để được trợ cấp', 'approved', '2026-11-19 07:53:16');

-- --------------------------------------------------------

--
-- Table structure for table `spin_history`
--

CREATE TABLE `spin_history` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `prize_id` int(11) NOT NULL,
  `prize_name` varchar(150) NOT NULL,
  `points_spent` int(11) NOT NULL DEFAULT 20,
  `status` enum('unclaimed','claimed') NOT NULL DEFAULT 'unclaimed',
  `spun_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `spin_history`
--

INSERT INTO `spin_history` (`id`, `student_id`, `prize_id`, `prize_name`, `points_spent`, `status`, `spun_at`) VALUES
(1, 6, 5, 'Chúc bạn may mắn lần sau', 20, 'unclaimed', '2026-11-17 14:00:07'),
(2, 6, 5, 'Chúc bạn may mắn lần sau', 20, 'unclaimed', '2026-11-17 14:00:44'),
(3, 6, 3, 'Bộ sổ tay & bút ký', 20, 'claimed', '2026-11-17 14:00:50'),
(4, 12, 5, 'Chúc bạn may mắn lần sau', 20, 'unclaimed', '2026-11-19 08:08:13'),
(5, 12, 3, 'Bộ sổ tay & bút ký', 20, 'unclaimed', '2026-11-19 08:08:39'),
(6, 12, 4, 'Cộng thêm 30 điểm', 20, 'unclaimed', '2026-11-19 08:08:50'),
(7, 12, 4, 'Cộng thêm 30 điểm', 20, 'unclaimed', '2026-11-19 08:08:58'),
(8, 12, 6, 'Laptop ASUS Vivobook 14 X1404VA-EB2372W', 20, 'unclaimed', '2026-11-19 08:09:08'),
(9, 12, 5, 'Chúc bạn may mắn lần sau', 20, 'unclaimed', '2026-11-19 08:09:24');

-- --------------------------------------------------------

--
-- Table structure for table `student_challenges`
--

CREATE TABLE `student_challenges` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `challenge_id` int(11) NOT NULL,
  `proof_note` varchar(255) DEFAULT NULL,
  `status` enum('pending','completed','rejected') NOT NULL DEFAULT 'completed',
  `completed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_challenges`
--

INSERT INTO `student_challenges` (`id`, `student_id`, `challenge_id`, `proof_note`, `status`, `completed_at`) VALUES
(1, 6, 3, 'Đã hoàn thành phiếu khảo sát định hướng học tập kỳ 1', 'completed', '2026-11-17 14:00:01'),
(2, 6, 2, 'Đã chia sẻ liên kết chiến dịch lên Facebook cá nhân', 'completed', '2026-11-17 14:00:31'),
(3, 6, 1, 'Đã cập nhật đầy đủ họ tên, số điện thoại và thông tin trường học trên hệ thống', 'completed', '2026-11-17 14:00:42'),
(4, 12, 3, 'Đã hoàn thành phiếu khảo sát định hướng học tập kỳ 1', 'completed', '2026-11-19 08:08:04'),
(5, 12, 2, 'Đã cập nhật đầy đủ họ tên, số điện thoại và thông tin trường học trên hệ thống', 'completed', '2026-11-19 08:08:25'),
(6, 12, 1, 'Đã chia sẻ liên kết chiến dịch lên Facebook cá nhân', 'completed', '2026-11-19 08:08:29');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','donor','organization','admin','auditor') NOT NULL DEFAULT 'donor',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `points` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `created_at`, `points`) VALUES
(1, 'Trần Thị Thanh Thảo', 'thanhthao.trth42@gmail.com', '123456', 'student', '2026-11-13 01:55:39', 0),
(2, 'Admin', 'admin@quyhocbong.local', '123456', 'admin', '2026-11-13 02:00:59', 0),
(3, 'Quỹ Đồng Hành Ước Mơ', 'tochuc@quyhocbong.local', '123456', 'organization', '2026-11-13 02:06:00', 0),
(4, 'Trần Văn Mạnh', 'mtq.minh@gmail.com', '123456', 'donor', '2026-11-13 02:33:41', 0),
(5, 'Bùi Thảo Vy', 'auditor.demo@example.com', '123456', 'auditor', '2026-11-13 02:50:53', 0),
(6, 'Nguyễn Văn A', 'sva@gmail.com', '$2y$10$EDfKHgTmzr48LxuFRBroUOBiKMjHvoDI4xmYZcPf9yXMduwtKm/3a', 'student', '2026-11-17 13:58:48', 10),
(7, 'Nguyễn Hoàng Thọ', 'tho@gmail.com', '$2y$10$VYVsHrmR.vLLT.fAbVzsIeAbfwKxdDHlxouW6YMDTAJnIPJlkSKRK', 'donor', '2026-11-19 07:11:28', 0),
(8, 'Lê Thị Lụa', 'lua@gmail.com', '$2y$10$rDNv1dbh3GnbscWPSXMKaOGvGuQ.o.fL.13VuFDMeSKFaYxYrAmp2', 'donor', '2026-11-19 07:21:15', 0),
(9, 'Nguyễn Khiết Lam', 'lam@gmail.com', '$2y$10$tsI3euNBC79EG9w00pY2x.03.MVDn/AIbUIOMoYH8Vd04FhuAXKvu', 'donor', '2026-11-19 07:24:53', 0),
(10, 'Đồng Nguyễn Minh Quân', 'quan@gmail.com', '$2y$10$Pv..mZs9aINkoINNsyoADuuZDe1nEykZF/ZGF/vUvQVaxjGrKORf.', 'donor', '2026-11-19 07:27:59', 0),
(11, 'Phạm Thanh Vy', 'tvy@gmail.com', '$2y$10$3/IIFgbyE8RpYN6pedkhPuah/a6M2kzemMVllnfEaXk7NLbRfUix6', 'donor', '2026-11-19 07:46:11', 0),
(12, 'Phạm Cẩm Quyên', 'quyen@gmail.com', '$2y$10$kDnYXPmmcM3JJOG1IBqmKeXpXek1HxkQenGSxfgtTz5yNhvgwFYjG', 'student', '2026-11-19 07:49:32', 10),
(13, 'Nguyễn Thị Kim Nhung', 'knhung@gmail.com', '$2y$10$UXnF.IwLjhMIAseoppbONOFJyfbZqkt2eTWXqMnbYGkpFspXxI5te', 'donor', '2026-11-26 01:01:11', 0),
(14, 'Lâm Yến Nhi', 'ynhi@gmail.com', '$2y$10$rvn7w1VcRHCWMH2nlZrmY.B0y2nLSSjiASy3LvuE9Y/WeQ3AqdLcq', 'donor', '2026-11-26 01:06:11', 0),
(15, 'Tạ Thị Huyền Vy', 'hvy@gmail.com', '$2y$10$w3Oyb0BeTlt3IHRywlESROswER9AwiQJHwRPg8OoeQ29lNlnuqL1y', 'donor', '2026-11-26 01:30:29', 0),
(16, 'Hồ Ngọc Minh Thư', 'mthu@gmail.com', '$2y$10$2pf6s89ce5Vwm/dTbycs5OocdbL2u6ZFW6M2SFt4wESBaBuFmt8Ny', 'student', '2026-11-26 01:50:59', 0),
(17, 'Hồ Ngọc Minh Thư', 'thu@gmail.com', '$2y$10$JoaIhn1VTxTmN6HRAd5jB.P0aOXhxfJfnpH8k/m6vRquonCxDWEOq', 'donor', '2026-11-26 01:52:36', 0),
(18, 'Nguyễn Ngọc Thúy Vi', 'tvi@gmail.com', '$2y$10$ldFv3Yw/pnpgREQKbq.plurepuUwah3soIku5flCWOTF0rSfk2.5i', 'donor', '2026-11-26 07:44:29', 0),
(19, 'Hoàng Phương Anh', 'panh@gmail.com', '$2y$10$wu8pvdQiGle88MfsEdrytOVRaAK1ZWfc3C5RM65ku396mDSTnxnFq', 'donor', '2026-11-26 07:47:47', 0);

-- --------------------------------------------------------

--
-- Table structure for table `wheel_prizes`
--

CREATE TABLE `wheel_prizes` (
  `id` int(11) NOT NULL,
  `prize_name` varchar(150) NOT NULL,
  `prize_type` enum('voucher','gift','points','luck') NOT NULL DEFAULT 'gift',
  `weight` int(11) NOT NULL DEFAULT 10,
  `quantity` int(11) NOT NULL DEFAULT -1,
  `color_hex` varchar(20) NOT NULL DEFAULT '#18a3c2',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wheel_prizes`
--

INSERT INTO `wheel_prizes` (`id`, `prize_name`, `prize_type`, `weight`, `quantity`, `color_hex`, `is_active`, `updated_at`) VALUES
(1, 'Học bổng mini 200.000đ', 'voucher', 4, 10, '#18a3c2', 1, '2026-11-19 08:07:32'),
(2, 'Balo Quỹ Đồng Hành', 'gift', 15, 20, '#164d7a', 1, '2026-11-19 07:56:40'),
(3, 'Bộ sổ tay & bút ký', 'gift', 25, 50, '#18a3c2', 1, '2026-11-19 08:10:54'),
(4, 'Cộng thêm 30 điểm', 'points', 25, -1, '#164d7a', 1, '2026-11-19 07:56:53'),
(5, 'Chúc bạn may mắn lần sau', 'luck', 30, -1, '#18a3c2', 1, '2026-11-19 07:56:58'),
(6, 'Laptop ASUS Vivobook 14 X1404VA-EB2372W', 'gift', 1, 2, '#164d7a', 1, '2026-11-19 08:09:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_audit_user` (`user_id`);

--
-- Indexes for table `bank_transactions`
--
ALTER TABLE `bank_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_code` (`transaction_code`);

--
-- Indexes for table `campaigns`
--
ALTER TABLE `campaigns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `organization_id` (`organization_id`);

--
-- Indexes for table `challenges`
--
ALTER TABLE `challenges`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `disbursements`
--
ALTER TABLE `disbursements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`),
  ADD KEY `scholarship_id` (`scholarship_id`);

--
-- Indexes for table `donations`
--
ALTER TABLE `donations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_donation_bank_transaction` (`bank_transaction_id`),
  ADD KEY `donor_id` (`donor_id`),
  ADD KEY `campaign_id` (`campaign_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `campaign_id` (`campaign_id`);

--
-- Indexes for table `financial_documents`
--
ALTER TABLE `financial_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_document_bank` (`bank_transaction_id`),
  ADD KEY `fk_document_user` (`uploaded_by`);

--
-- Indexes for table `financial_ledger`
--
ALTER TABLE `financial_ledger`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bank_transaction` (`bank_transaction_id`),
  ADD KEY `fk_ledger_donation` (`donation_id`),
  ADD KEY `fk_ledger_user` (`recorded_by`);

--
-- Indexes for table `scholarships`
--
ALTER TABLE `scholarships`
  ADD PRIMARY KEY (`id`),
  ADD KEY `campaign_id` (`campaign_id`);

--
-- Indexes for table `scholarship_applications`
--
ALTER TABLE `scholarship_applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`,`campaign_id`),
  ADD KEY `campaign_id` (`campaign_id`);

--
-- Indexes for table `spin_history`
--
ALTER TABLE `spin_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_challenges`
--
ALTER TABLE `student_challenges`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_student_challenge` (`student_id`,`challenge_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wheel_prizes`
--
ALTER TABLE `wheel_prizes`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=230;

--
-- AUTO_INCREMENT for table `bank_transactions`
--
ALTER TABLE `bank_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `campaigns`
--
ALTER TABLE `campaigns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `challenges`
--
ALTER TABLE `challenges`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `disbursements`
--
ALTER TABLE `disbursements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `donations`
--
ALTER TABLE `donations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=76;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `financial_documents`
--
ALTER TABLE `financial_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `financial_ledger`
--
ALTER TABLE `financial_ledger`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `scholarships`
--
ALTER TABLE `scholarships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `scholarship_applications`
--
ALTER TABLE `scholarship_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `spin_history`
--
ALTER TABLE `spin_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `student_challenges`
--
ALTER TABLE `student_challenges`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `wheel_prizes`
--
ALTER TABLE `wheel_prizes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `campaigns`
--
ALTER TABLE `campaigns`
  ADD CONSTRAINT `campaigns_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `disbursements`
--
ALTER TABLE `disbursements`
  ADD CONSTRAINT `disbursements_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `scholarship_applications` (`id`),
  ADD CONSTRAINT `disbursements_ibfk_2` FOREIGN KEY (`scholarship_id`) REFERENCES `scholarships` (`id`);

--
-- Constraints for table `donations`
--
ALTER TABLE `donations`
  ADD CONSTRAINT `donations_ibfk_1` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `donations_ibfk_2` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`),
  ADD CONSTRAINT `fk_donation_bank_transaction` FOREIGN KEY (`bank_transaction_id`) REFERENCES `bank_transactions` (`id`);

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`);

--
-- Constraints for table `financial_documents`
--
ALTER TABLE `financial_documents`
  ADD CONSTRAINT `fk_document_bank` FOREIGN KEY (`bank_transaction_id`) REFERENCES `bank_transactions` (`id`),
  ADD CONSTRAINT `fk_document_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `financial_ledger`
--
ALTER TABLE `financial_ledger`
  ADD CONSTRAINT `fk_ledger_bank` FOREIGN KEY (`bank_transaction_id`) REFERENCES `bank_transactions` (`id`),
  ADD CONSTRAINT `fk_ledger_donation` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`),
  ADD CONSTRAINT `fk_ledger_user` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `scholarships`
--
ALTER TABLE `scholarships`
  ADD CONSTRAINT `scholarships_ibfk_1` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`);

--
-- Constraints for table `scholarship_applications`
--
ALTER TABLE `scholarship_applications`
  ADD CONSTRAINT `scholarship_applications_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `scholarship_applications_ibfk_2` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
