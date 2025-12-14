-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 14, 2025 at 02:06 PM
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
-- Database: `salon_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `email`, `password`, `created_at`) VALUES
(1, 'admin@salonadmin.com', '$2y$10$I6S74OvN5v03Q.EfnHGKXOcSbZTxgFksJLwnLmr8LqfkVy1B3mw5m', '2025-10-26 22:07:19');

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `appointment_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `staff_id` int(10) UNSIGNED DEFAULT NULL,
  `service_id` int(10) UNSIGNED NOT NULL,
  `appointment_datetime` datetime NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled','cancellation_requested') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `cancel_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`appointment_id`, `user_id`, `staff_id`, `service_id`, `appointment_datetime`, `status`, `notes`, `created_at`, `updated_at`, `cancel_reason`) VALUES
(1, 3, 1, 1, '2025-10-29 06:00:00', '', NULL, '2025-10-27 19:03:33', '2025-10-27 23:14:42', NULL),
(2, 3, 1, 12, '2025-10-28 09:50:00', '', NULL, '2025-10-27 22:35:27', '2025-10-27 23:17:49', NULL),
(3, 3, 1, 1, '2025-10-28 10:00:00', 'completed', NULL, '2025-10-28 00:57:54', '2025-10-28 01:33:53', NULL),
(4, 3, NULL, 4, '2025-10-28 10:13:00', 'completed', NULL, '2025-10-28 02:13:30', '2025-10-28 02:34:56', NULL),
(5, 3, NULL, 4, '2025-10-29 10:42:00', '', NULL, '2025-10-28 02:41:18', '2025-10-28 03:32:33', NULL),
(6, 3, NULL, 4, '2025-10-30 00:58:00', 'completed', NULL, '2025-10-28 02:56:39', '2025-10-28 02:57:52', NULL),
(7, 3, NULL, 4, '2025-10-31 00:22:00', '', NULL, '2025-10-28 03:22:27', '2025-10-28 03:32:50', NULL),
(8, 3, NULL, 6, '2025-10-31 11:43:00', 'cancelled', NULL, '2025-10-28 03:43:46', '2025-10-28 05:16:57', NULL),
(9, 3, 1, 1, '2025-11-01 13:18:00', 'cancelled', NULL, '2025-10-28 05:17:57', '2025-10-28 05:22:15', NULL),
(10, 3, 1, 1, '2025-10-31 13:22:00', 'completed', NULL, '2025-10-28 05:22:27', '2025-10-28 05:26:18', NULL),
(13, 3, 1, 1, '2025-11-20 09:03:00', 'completed', NULL, '2025-11-04 05:03:45', '2025-11-04 05:04:16', NULL),
(14, 3, 1, 1, '2025-11-17 20:33:00', 'completed', NULL, '2025-11-08 12:33:17', '2025-11-08 12:33:55', NULL),
(15, 3, 1, 1, '2025-11-19 16:13:00', 'completed', NULL, '2025-11-09 08:13:19', '2025-11-09 08:13:39', NULL),
(16, 3, 1, 1, '2025-11-29 16:56:00', 'completed', NULL, '2025-11-29 06:56:17', '2025-11-29 06:59:28', NULL),
(17, 3, 1, 1, '2025-12-13 19:05:00', 'cancelled', NULL, '2025-12-13 10:05:32', '2025-12-13 10:50:25', 'I\'m bald'),
(18, 3, 1, 1, '2025-12-13 19:54:00', 'completed', NULL, '2025-12-13 10:54:35', '2025-12-13 11:53:19', NULL),
(19, 3, 1, 1, '2025-12-13 12:16:00', '', NULL, '2025-12-13 12:22:22', '2025-12-13 14:09:10', NULL),
(20, 3, 1, 1, '2025-12-13 23:09:00', '', NULL, '2025-12-13 14:09:34', '2025-12-13 14:21:08', NULL),
(21, 3, 1, 1, '2025-12-13 12:25:00', 'completed', NULL, '2025-12-13 14:25:17', '2025-12-13 14:25:33', NULL),
(22, 3, 1, 1, '2025-12-13 12:26:00', 'completed', NULL, '2025-12-13 14:26:18', '2025-12-13 14:26:41', NULL),
(23, 3, 1, 2, '2025-12-13 12:40:00', 'completed', NULL, '2025-12-13 15:40:34', '2025-12-13 15:40:57', NULL),
(24, 3, 1, 2, '2025-12-14 20:12:00', 'completed', NULL, '2025-12-14 10:13:01', '2025-12-14 10:13:18', NULL),
(25, 3, 1, 2, '2025-12-14 20:23:00', 'completed', NULL, '2025-12-14 10:23:39', '2025-12-14 10:23:59', NULL),
(26, 3, 1, 1, '2025-12-14 20:20:00', 'cancelled', NULL, '2025-12-14 11:17:58', '2025-12-14 11:22:09', 'I have to go somewhere else ;<'),
(27, 3, 1, 2, '2025-12-14 22:40:00', 'cancelled', NULL, '2025-12-14 11:18:52', '2025-12-14 11:32:01', 'I have a headache'),
(28, 3, 1, 1, '2025-12-14 23:59:00', 'cancelled', NULL, '2025-12-14 12:59:56', '2025-12-14 13:02:56', 'Im on my period');

-- --------------------------------------------------------

--
-- Table structure for table `contact_inquiries`
--

CREATE TABLE `contact_inquiries` (
  `inquiry_id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_inquiries`
--

INSERT INTO `contact_inquiries` (`inquiry_id`, `first_name`, `last_name`, `email`, `message`, `created_at`, `user_id`) VALUES
(1, 'Ralph', 'Casiraya', 'ralphkevin@gmail.com', 'hello <3', '2025-10-27 21:33:36', 3),
(2, 'Ralph', 'Casiraya', 'ralph123kevin@gmail.com', 'heloooooo', '2025-11-29 05:59:58', NULL),
(3, 'Ralph', 'Casiraya', 'ralphkevin@gmail.com', 'hiiii', '2025-11-29 06:03:12', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) UNSIGNED NOT NULL,
  `message` text NOT NULL,
  `type` enum('Appointment','Status','Promotion') NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 3, 'Your appointment for Asymmetrical Bob has been marked as Completed by staff.', 'Appointment', 1, '2025-10-28 01:33:53'),
(2, 3, 'Your appointment for Classic Manicure has been Confirmed by staff.', 'Appointment', 1, '2025-10-28 02:34:45'),
(3, 3, 'Your appointment for Classic Manicure has been marked as Completed by staff.', 'Appointment', 1, '2025-10-28 02:34:56'),
(4, 3, 'Your appointment for Classic Manicure has been Confirmed by staff.', 'Appointment', 1, '2025-10-28 02:42:15'),
(5, 3, 'Your appointment for Classic Manicure has been rescheduled to Oct 29, 2025 10:42 AM by staff.', 'Appointment', 1, '2025-10-28 02:42:26'),
(6, 3, 'Your appointment for Classic Manicure has been Confirmed by staff.', 'Appointment', 1, '2025-10-28 02:57:30'),
(7, 3, 'Your appointment for Classic Manicure has been marked as Completed by staff.', 'Appointment', 1, '2025-10-28 02:57:52'),
(8, 3, 'Your appointment has been canceled successfully.', 'Appointment', 1, '2025-10-28 03:32:33'),
(9, 3, 'Your appointment has been canceled successfully.', 'Appointment', 1, '2025-10-28 03:32:50'),
(10, 3, 'Your appointment for Asymmetrical Bob has been Confirmed by staff.', 'Appointment', 1, '2025-10-28 05:23:15'),
(11, 3, 'Your appointment for Asymmetrical Bob has been marked as Completed by staff.', 'Appointment', 1, '2025-10-28 05:26:18'),
(12, 3, 'Your appointment for white highlight has been Confirmed by staff.', 'Appointment', 1, '2025-10-28 06:25:36'),
(13, 3, 'Your appointment for white highlight has been marked as Completed by staff.', 'Appointment', 1, '2025-10-28 06:26:23'),
(14, 3, 'Your appointment for white highlight has been Confirmed by staff.', 'Appointment', 1, '2025-10-28 06:50:07'),
(15, 3, 'Your appointment for white highlight has been Canceled by staff.', 'Appointment', 1, '2025-11-04 05:03:03'),
(16, 3, 'Your appointment for Asymmetrical Bob has been Confirmed by staff.', 'Appointment', 1, '2025-11-04 05:04:06'),
(17, 3, 'Your appointment for Asymmetrical Bob has been marked as Completed by staff.', 'Appointment', 1, '2025-11-04 05:04:16'),
(18, 3, 'Your appointment for Asymmetrical Bob has been Confirmed by staff.', 'Appointment', 1, '2025-11-08 12:33:48'),
(19, 3, 'Your appointment for Asymmetrical Bob has been marked as Completed by staff.', 'Appointment', 1, '2025-11-08 12:33:55'),
(20, 3, 'Your appointment for Asymmetrical Bob has been Confirmed by staff.', 'Appointment', 1, '2025-11-09 08:13:33'),
(21, 3, 'Your appointment for Asymmetrical Bob has been marked as Completed by staff.', 'Appointment', 1, '2025-11-09 08:13:39'),
(22, 3, 'Your appointment for Asymmetrical Bob has been Confirmed by staff.', 'Appointment', 1, '2025-11-29 06:56:44'),
(23, 3, 'Your appointment for Asymmetrical Bob has been marked as Completed by staff.', 'Appointment', 1, '2025-11-29 06:59:28'),
(24, 3, 'Your appointment for Asymmetrical Bob has been Confirmed by staff.', 'Appointment', 1, '2025-12-13 10:23:16'),
(25, 3, 'Your cancellation request for Asymmetrical Bob was APPROVED.', 'Appointment', 1, '2025-12-13 10:50:25'),
(26, 3, 'Your appointment for Asymmetrical Bob has been Confirmed.', 'Appointment', 1, '2025-12-13 10:55:10'),
(27, 3, 'Your appointment for Asymmetrical Bob has been Confirmed.', 'Appointment', 1, '2025-12-13 11:04:20'),
(28, 3, 'Your appointment for Asymmetrical Bob has been Confirmed.', 'Appointment', 1, '2025-12-13 11:04:31'),
(29, 3, 'Your appointment for Asymmetrical Bob has been Confirmed.', 'Appointment', 1, '2025-12-13 11:04:46'),
(30, 3, 'Your appointment for Asymmetrical Bob has been marked as Completed.', 'Appointment', 1, '2025-12-13 11:53:19'),
(31, 3, 'Your appointment for Asymmetrical Bob has been Confirmed.', 'Appointment', 1, '2025-12-13 12:23:18'),
(32, 3, 'Your appointment for Asymmetrical Bob has been rescheduled to Dec 13, 12:16 PM', 'Appointment', 1, '2025-12-13 13:16:54'),
(33, 3, 'Staff has marked your appointment for Asymmetrical Bob as done. Please confirm to complete the transaction.', 'Appointment', 1, '2025-12-13 14:09:10'),
(34, 3, 'Your appointment for Asymmetrical Bob has been Confirmed.', 'Appointment', 1, '2025-12-13 14:20:45'),
(35, 3, 'Staff has marked your appointment for Asymmetrical Bob as done. Please confirm to complete the transaction.', 'Appointment', 1, '2025-12-13 14:21:08'),
(36, 3, 'Your appointment for Asymmetrical Bob has been Confirmed.', 'Appointment', 1, '2025-12-13 14:25:30'),
(37, 3, 'Your appointment for Asymmetrical Bob has been marked as Completed.', 'Appointment', 1, '2025-12-13 14:25:33'),
(38, 3, 'Your appointment for Asymmetrical Bob has been marked as Completed.', 'Appointment', 1, '2025-12-13 14:25:56'),
(39, 3, 'Your appointment for Asymmetrical Bob has been Confirmed.', 'Appointment', 1, '2025-12-13 14:26:33'),
(40, 3, 'Your appointment for Asymmetrical Bob has been marked as Completed.', 'Appointment', 1, '2025-12-13 14:26:41'),
(41, 3, 'Your appointment for Messy Bob has been Confirmed.', 'Appointment', 1, '2025-12-13 15:40:53'),
(42, 3, 'Your appointment for Messy Bob has been marked as Completed.', 'Appointment', 1, '2025-12-13 15:40:57'),
(43, 3, 'Your appointment for Messy Bob has been Confirmed.', 'Appointment', 1, '2025-12-14 10:13:15'),
(44, 3, 'Your appointment for Messy Bob has been marked as Completed.', 'Appointment', 1, '2025-12-14 10:13:18'),
(45, 3, 'Your appointment for Messy Bob has been Confirmed.', 'Appointment', 0, '2025-12-14 10:23:54'),
(46, 3, 'Your appointment for Messy Bob has been marked as Completed.', 'Appointment', 0, '2025-12-14 10:23:59'),
(47, 3, 'Your appointment for Asymmetrical Bob has been Confirmed.', 'Appointment', 0, '2025-12-14 11:19:10'),
(48, 3, 'Your appointment for Messy Bob has been Confirmed.', 'Appointment', 0, '2025-12-14 11:19:11'),
(49, 3, 'Your cancellation request for Asymmetrical Bob was APPROVED.', 'Appointment', 0, '2025-12-14 11:22:09'),
(50, 3, 'Your cancellation request for Messy Bob was APPROVED.', 'Appointment', 1, '2025-12-14 11:32:01'),
(51, 3, 'Your cancellation request for Asymmetrical Bob was APPROVED.', 'Appointment', 0, '2025-12-14 13:02:56');

-- --------------------------------------------------------

--
-- Table structure for table `revenue`
--

CREATE TABLE `revenue` (
  `revenue_id` int(10) UNSIGNED NOT NULL,
  `appointment_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `date_recorded` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `revenue`
--

INSERT INTO `revenue` (`revenue_id`, `appointment_id`, `amount`, `date_recorded`) VALUES
(1, 14, 650.00, '2025-11-08 20:33:48'),
(2, 14, 650.00, '2025-11-08 20:33:55'),
(3, 15, 650.00, '2025-11-09 16:13:33'),
(4, 15, 650.00, '2025-11-09 16:13:39'),
(5, 16, 650.00, '2025-11-29 14:56:44'),
(6, 16, 650.00, '2025-11-29 14:59:28'),
(7, 18, 650.00, '2025-12-13 19:53:19'),
(8, 21, 650.00, '2025-12-13 22:25:33'),
(9, 21, 650.00, '2025-12-13 22:25:56'),
(10, 22, 650.00, '2025-12-13 22:26:41'),
(11, 23, 550.00, '2025-12-13 23:40:57'),
(12, 24, 550.00, '2025-12-14 18:13:18'),
(13, 25, 550.00, '2025-12-14 18:23:59');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `service_id` int(10) UNSIGNED NOT NULL,
  `service_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_minutes` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `category` varchar(50) NOT NULL DEFAULT 'General',
  `image_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`service_id`, `service_name`, `description`, `price`, `duration_minutes`, `created_at`, `updated_at`, `category`, `image_path`) VALUES
(1, 'Asymmetrical Bob', NULL, 650.00, 65, '2025-10-27 09:51:33', '2025-12-14 10:17:58', 'Hair', '/salonsystem/assets/img/services/svc_6937eb6f560903.94280764.jpg'),
(2, 'Messy Bob', NULL, 550.00, 50, '2025-10-27 09:51:33', '2025-12-09 09:27:22', 'Hair', '/salonsystem/assets/img/services/svc_6937eb7a302eb9.58102635.jpg'),
(3, 'Slicked-Back', NULL, 500.00, 45, '2025-10-27 09:51:33', '2025-12-09 09:27:40', 'Hair', '/salonsystem/assets/img/services/svc_6937eb8c6a5e04.02363785.jpg'),
(4, 'Classic Manicure', NULL, 400.00, 30, '2025-10-27 09:51:33', '2025-12-09 09:27:54', 'Nails', '/salonsystem/assets/img/services/svc_6937eb9a9cb0d3.83949909.jpg'),
(5, 'Spa Pedicure', NULL, 600.00, 45, '2025-10-27 09:51:33', '2025-12-09 09:28:12', 'Nails', '/salonsystem/assets/img/services/svc_6937ebac643531.30719483.jpg'),
(6, 'Nail Art Design', NULL, 800.00, 60, '2025-10-27 09:51:33', '2025-12-09 09:28:03', 'Nails', '/salonsystem/assets/img/services/svc_6937eba3a8a099.55768666.jpg'),
(7, 'Facials', NULL, 400.00, 35, '2025-10-27 09:51:33', '2025-12-09 09:28:19', 'Skin', '/salonsystem/assets/img/services/svc_6937ebb3c78497.09403769.jpg'),
(8, 'Waxing', NULL, 600.00, 40, '2025-10-27 09:51:33', '2025-12-09 09:28:36', 'Skin', '/salonsystem/assets/img/services/svc_6937ebc4576948.12165562.jpg'),
(9, 'Make-up', NULL, 800.00, 50, '2025-10-27 09:51:33', '2025-12-09 09:28:25', 'Skin', '/salonsystem/assets/img/services/svc_6937ebb9b7f310.15873472.jpg'),
(12, 'wolfcut', NULL, 400.00, 60, '2025-10-27 21:34:40', '2025-12-09 09:27:47', 'Hair', '/salonsystem/assets/img/services/svc_6937eb934f9216.24560789.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `specializations`
--

CREATE TABLE `specializations` (
  `specialization_id` int(11) NOT NULL,
  `specialization_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `specializations`
--

INSERT INTO `specializations` (`specialization_id`, `specialization_name`) VALUES
(1, 'Nail Care'),
(2, 'Skin Care'),
(3, 'Hair Care');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staff_id` int(11) UNSIGNED NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `specialization_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`staff_id`, `first_name`, `last_name`, `email`, `password`, `phone`, `specialization_id`, `status`, `created_at`) VALUES
(1, 'Markplier', 'Fischbach', 'mark@salonstaff.com', '$2y$10$PHZfy.d.kKuUk1yRVi1fWuId3zRDUEyPZV0dd7SRMv9nZGBA0hQPS', '9459777079', 3, 'active', '2025-10-27 05:59:42'),
(3, 'jelly', 'ace', 'jelly@salonstaff.com', '$2y$10$D.PJCEpD/jhc3FSVgKGA9uxzETKIKJRWPVnd8nGTwk5WtSU/S4LcK', '9459777080', 3, 'active', '2025-10-28 06:23:35'),
(5, 'mila', 'Fischbach', 'mila@gmail.com', '$2y$10$Z56IqGRE9JxYiBvlrrnCf./Wj4VnEJ1XQPEDxpyLTAdaoUeUUcml2', '09459777071', 1, 'active', '2025-12-14 10:10:49');

-- --------------------------------------------------------

--
-- Table structure for table `staff_notifications`
--

CREATE TABLE `staff_notifications` (
  `notification_id` int(10) UNSIGNED NOT NULL,
  `staff_id` int(10) UNSIGNED NOT NULL,
  `message` varchar(255) NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_notifications`
--

INSERT INTO `staff_notifications` (`notification_id`, `staff_id`, `message`, `is_read`, `created_at`) VALUES
(1, 1, 'You have canceled the appointment for Ralph Casiraya (wolfcut).', 0, '2025-10-27 23:17:49'),
(2, 1, 'You have confirmed the appointment for Ralph Casiraya (Asymmetrical Bob).', 0, '2025-10-28 01:11:18'),
(3, 1, 'Your appointment for Asymmetrical Bob has been marked as Completed by staff.', 0, '2025-10-28 01:33:53'),
(10, 1, 'User rescheduled the appointment (Service ID: 1) to Nov 01, 2025 01:18 PM', 0, '2025-10-28 05:18:46'),
(11, 1, 'User rescheduled the appointment (Service ID: 1) to Nov 01, 2025 01:18 PM. Status: pending.', 0, '2025-10-28 05:22:07'),
(12, 1, 'User canceled the appointment (Service ID: 1).', 0, '2025-10-28 05:22:15'),
(13, 1, 'Your appointment for Asymmetrical Bob has been Confirmed by staff.', 0, '2025-10-28 05:23:15'),
(14, 1, 'Your appointment for Asymmetrical Bob has been marked as Completed by staff.', 0, '2025-10-28 05:26:18'),
(15, 3, 'Your appointment for white highlight has been Confirmed by staff.', 0, '2025-10-28 06:25:36'),
(16, 3, 'Your appointment for white highlight has been marked as Completed by staff.', 0, '2025-10-28 06:26:23'),
(17, 1, 'Your appointment for white highlight has been Confirmed by staff.', 0, '2025-10-28 06:50:07'),
(18, 1, 'Your appointment for white highlight has been Canceled by staff.', 0, '2025-11-04 05:03:03'),
(19, 1, 'Your appointment for Asymmetrical Bob has been Confirmed by staff.', 0, '2025-11-04 05:04:06'),
(20, 1, 'Your appointment for Asymmetrical Bob has been marked as Completed by staff.', 0, '2025-11-04 05:04:16'),
(21, 1, 'Your appointment for Asymmetrical Bob has been Confirmed by staff.', 0, '2025-11-08 12:33:48'),
(22, 1, 'Your appointment for Asymmetrical Bob has been marked as Completed by staff.', 0, '2025-11-08 12:33:55'),
(23, 1, 'Your appointment for Asymmetrical Bob has been Confirmed by staff.', 0, '2025-11-09 08:13:33'),
(24, 1, 'Your appointment for Asymmetrical Bob has been marked as Completed by staff.', 0, '2025-11-09 08:13:39'),
(25, 1, 'Your appointment for Asymmetrical Bob has been Confirmed by staff.', 0, '2025-11-29 06:56:44'),
(26, 1, 'Your appointment for Asymmetrical Bob has been marked as Completed by staff.', 0, '2025-11-29 06:59:28'),
(27, 1, 'Your appointment for Asymmetrical Bob has been Confirmed by staff.', 0, '2025-12-13 10:23:16'),
(28, 1, 'Cancellation Request (Appt #17). Reason: I\'m bald', 0, '2025-12-13 10:42:56'),
(29, 1, 'User rescheduled Appointment #19 to Dec 13, 2025 10:36 PM', 0, '2025-12-13 12:36:13'),
(30, 1, 'Cancellation Request (Appt #26). Reason: I have to go somewhere else ;<', 0, '2025-12-14 11:21:44'),
(31, 1, 'Cancellation Request (Appt #27). Reason: I have a headache', 0, '2025-12-14 11:23:28'),
(32, 1, 'Cancellation Request (Appt #28). Reason: Im on my period', 0, '2025-12-14 13:02:38');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) UNSIGNED NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `last_name`, `first_name`, `email`, `password`, `phone`, `created_at`) VALUES
(3, 'Casiraya', 'Ralph', 'ralphkevin@gmail.com', '$2y$10$1S3qABa405B7.oDjnGlSUutZihp/OqOQBmAOjMkXhR.D4x4z0JhJ6', '9459777074', '2025-10-26 03:42:31');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`appointment_id`),
  ADD KEY `fk_appointments_user` (`user_id`),
  ADD KEY `fk_appointments_staff` (`staff_id`),
  ADD KEY `fk_appointments_service` (`service_id`);

--
-- Indexes for table `contact_inquiries`
--
ALTER TABLE `contact_inquiries`
  ADD PRIMARY KEY (`inquiry_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `revenue`
--
ALTER TABLE `revenue`
  ADD PRIMARY KEY (`revenue_id`),
  ADD KEY `fk_revenue_appointment` (`appointment_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`service_id`);

--
-- Indexes for table `specializations`
--
ALTER TABLE `specializations`
  ADD PRIMARY KEY (`specialization_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staff_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_specialization` (`specialization_id`);

--
-- Indexes for table `staff_notifications`
--
ALTER TABLE `staff_notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `appointment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `contact_inquiries`
--
ALTER TABLE `contact_inquiries`
  MODIFY `inquiry_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `revenue`
--
ALTER TABLE `revenue`
  MODIFY `revenue_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `service_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `specializations`
--
ALTER TABLE `specializations`
  MODIFY `specialization_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `staff_id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `staff_notifications`
--
ALTER TABLE `staff_notifications`
  MODIFY `notification_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `fk_appointments_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_appointments_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_appointments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `revenue`
--
ALTER TABLE `revenue`
  ADD CONSTRAINT `fk_revenue_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `staff`
--
ALTER TABLE `staff`
  ADD CONSTRAINT `fk_specialization` FOREIGN KEY (`specialization_id`) REFERENCES `specializations` (`specialization_id`);

--
-- Constraints for table `staff_notifications`
--
ALTER TABLE `staff_notifications`
  ADD CONSTRAINT `staff_notifications_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
