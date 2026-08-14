-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Aug 14, 2026 at 04:42 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `skillbridge`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `booking_time` time NOT NULL,
  `address` text DEFAULT NULL,
  `status` enum('pending','accepted','rejected','completed','disputed') DEFAULT 'pending',
  `total_amount` decimal(10,2) DEFAULT NULL,
  `payment_status` enum('unpaid','paid','refunded') DEFAULT 'unpaid',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `customer_id`, `provider_id`, `service_id`, `booking_date`, `booking_time`, `address`, `status`, `total_amount`, `payment_status`, `created_at`) VALUES
(1, 2, 9, 2, '2026-06-19', '19:11:00', NULL, 'completed', 2000.00, 'unpaid', '2026-06-19 15:10:18'),
(2, 2, 9, 1, '2026-06-20', '20:30:00', NULL, 'accepted', 1500.00, 'unpaid', '2026-06-19 15:22:17'),
(3, 2, 9, 2, '2026-06-22', '14:00:00', NULL, 'accepted', 2000.00, 'unpaid', '2026-06-22 09:33:53'),
(4, 2, 9, 1, '2026-07-14', '09:00:00', NULL, 'pending', 1500.00, 'unpaid', '2026-07-12 12:36:06'),
(5, 2, 9, 1, '2026-07-14', '09:00:00', NULL, 'pending', 1500.00, 'unpaid', '2026-07-12 12:48:21'),
(6, 2, 9, 1, '2026-08-18', '14:00:00', NULL, 'pending', 1500.00, 'paid', '2026-08-14 05:46:39'),
(7, 19, 15, 4, '2024-09-10', '10:00:00', NULL, 'completed', 120.00, 'paid', '2026-08-14 05:10:18'),
(8, 20, 16, 7, '2024-09-20', '14:00:00', NULL, 'pending', 180.00, 'unpaid', '2026-08-14 05:10:18'),
(9, 21, 17, 9, '2025-01-05', '09:00:00', NULL, 'completed', 320.00, 'paid', '2026-08-14 05:10:18');

-- --------------------------------------------------------

--
-- Table structure for table `disputes`
--

CREATE TABLE `disputes` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `raised_by` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `resolution` text DEFAULT NULL,
  `status` enum('open','resolved','closed') DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `from_user_id` int(11) NOT NULL,
  `to_user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `from_user_id`, `to_user_id`, `message`, `is_read`, `created_at`) VALUES
(1, 2, 9, 'No special Thanks', 0, '2026-06-22 09:33:53'),
(2, 2, 9, 'Hello Kangara?\r\ncan we reschedule the meeting for the work to 3:30PM', 0, '2026-06-22 09:34:42'),
(3, 9, 2, 'yes lets mak eit 4:00Pm actually on the same date please', 0, '2026-06-22 09:47:40'),
(4, 2, 9, 'Yeah sound good to me', 0, '2026-06-22 10:00:24'),
(5, 2, 9, 'Hi, I\'ve booked your service Plumbing and Masonary work', 0, '2026-07-12 12:36:06'),
(6, 2, 9, 'Hi, I\'ve booked your service Plumbing and Masonary work', 0, '2026-07-12 12:48:21'),
(7, 2, 9, 'Make it on time please', 0, '2026-08-14 05:46:39'),
(8, 19, 15, 'Hi Mike — can you fix a dripping kitchen faucet tomorrow?', 0, '2026-08-14 05:10:18'),
(9, 15, 19, 'Yes! I am free tomorrow morning around 10am.', 0, '2026-08-14 05:10:18'),
(10, 2, 15, 'HI Mitchell\r\nhope you are okay am looking forward to your services whihc day are you confortable with and time?', 0, '2026-08-14 14:03:00');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `status` enum('pending','success','failed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `provider_profiles`
--

CREATE TABLE `provider_profiles` (
  `user_id` int(11) NOT NULL,
  `bio` text DEFAULT NULL,
  `hourly_rate` decimal(10,2) DEFAULT NULL,
  `id_verified` tinyint(1) DEFAULT 0,
  `id_document_path` varchar(255) DEFAULT NULL,
  `certifications` text DEFAULT NULL,
  `average_rating` decimal(2,1) DEFAULT 0.0,
  `jobs_completed` int(11) DEFAULT 0,
  `member_since` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `reviewer_id` int(11) NOT NULL,
  `reviewee_id` int(11) NOT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `booking_id`, `reviewer_id`, `reviewee_id`, `rating`, `comment`, `created_at`) VALUES
(1, 1, 2, 9, 4, 'The experience was smooth and friendly , THank very much', '2026-06-19 15:17:11'),
(2, 7, 19, 15, 5, 'Mike fixed my kitchen leak in 30 min — true hero!', '2026-08-14 05:10:18'),
(3, 9, 21, 17, 4, 'Tom left my house sparkling, will book again.', '2026-08-14 05:10:18');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `title` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `duration_minutes` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `provider_id`, `title`, `description`, `price`, `duration_minutes`, `is_active`) VALUES
(1, 9, 'Plumbing and Masonary work', 'I do plumbing for commercial and domestic. at affordable prices', 1500.00, NULL, 1),
(2, 9, 'Professional Mason', 'I work with bricks to bring ideas to life man', 2000.00, NULL, 1),
(3, 13, 'Plumbing Services', 'For all your plumbving prolem', 3000.00, NULL, 0),
(4, 15, 'Leaky Faucet Repair', 'Fix dripping kitchen faucets quickly.', 120.00, NULL, 1),
(5, 15, 'Full Bathroom Plumbing', 'Complete bathroom install & repair.', 450.00, NULL, 1),
(6, 15, 'Drain Cleaning', 'Unclog sinks, tubs and toilets.', 200.00, NULL, 0),
(7, 16, 'Electrical Outlet Installation', 'Install or replace standard outlets.', 180.00, NULL, 1),
(8, 16, 'Ceiling Fan Wiring', 'Mount and wire ceiling fans safely.', 150.00, NULL, 1),
(9, 17, 'Deep House Cleaning', 'Full interior deep clean.', 320.00, NULL, 1),
(10, 17, 'Move-Out Cleaning', 'End-of-lease deep clean.', 400.00, NULL, 1),
(11, 18, 'Daily Dog Walk (30 min)', '30-minute walk for your dog(s).', 25.00, NULL, 1),
(12, 18, 'Overnight Pet Sitting', 'Stay-at-home pet care overnight.', 60.00, NULL, 0),
(13, 23, 'Software ENgineer', 'Work to be done', 200.00, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `site_settings`
--

INSERT INTO `site_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('allow_registration', '1', '2026-07-12 11:50:13'),
('booking_cancellation_hours', '24', '2026-07-12 11:50:13'),
('currency', 'KES', '2026-07-12 11:50:13'),
('maintenance_mode', '0', '2026-07-12 11:59:05'),
('platform_commission', '10', '2026-07-12 11:50:13'),
('require_email_verification', '0', '2026-07-12 11:50:13'),
('site_email', 'admin@konnectlocal.com', '2026-07-12 11:50:13'),
('site_name', 'KonnectLocal', '2026-07-12 11:50:13'),
('timezone', 'Africa/Nairobi', '2026-07-12 11:50:13');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `business_name` varchar(200) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('customer','provider','admin') DEFAULT 'customer',
  `is_suspended` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_picture` varchar(255) DEFAULT NULL,
  `id_number` varchar(200) DEFAULT NULL,
  `kra_pin` varchar(200) DEFAULT NULL,
  `physical_address` varchar(200) DEFAULT NULL,
  `county` varchar(200) DEFAULT NULL,
  `town` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `full_name`, `business_name`, `phone`, `role`, `is_suspended`, `created_at`, `profile_picture`, `id_number`, `kra_pin`, `physical_address`, `county`, `town`) VALUES
(1, 'admin@skillbridge.com', '$2y$12$fspgngNegJHPhjqpU.3UluKBKmyIWL/CgWXIcxyCdn5Sn8uM6wFBe', 'Admin User', NULL, NULL, 'admin', 0, '2026-06-10 04:27:25', NULL, NULL, NULL, NULL, NULL, NULL),
(2, 'karenjuduncan750@gmail.com', '$2y$10$kfTdEGk1OcUpJZ6ZPmJALuLZfixaRLfhPsbwsUJxhXz8VuT/Tx1Fu', 'duncan karenju', NULL, '0112554479', 'customer', 0, '2026-06-12 03:41:45', '/KonnectLocal/frontend/assets/uploads/avatars/usr_2_1782140674.jpg', NULL, NULL, NULL, NULL, NULL),
(4, 'dokeyo390@gmail.com', '$2y$10$sA4Ae3Dsnti5NojiIvhNY.kVL7UYn3dODaE3h.IbrFwTiRuEsx5Aq', 'duncan karenju', NULL, '0112554479', 'customer', 0, '2026-06-14 09:53:25', NULL, NULL, NULL, NULL, NULL, NULL),
(5, 'rhymesdavi@gmail.com', '$2y$10$fXWPG08RsGrGM/6g7WYFYeSkNw6c1nfEm.PIdcf.EMVtT21VZ5OvK', 'duncan karenju', NULL, '0112554479', 'customer', 0, '2026-06-16 03:11:28', NULL, NULL, NULL, NULL, NULL, NULL),
(6, 'mainapetermwangi2017@gmail.com', '$2y$10$LkFgDvCCfzeePH25fPm3teAwG6DRR11ZsjOktjecrCCozVFn4sOQG', 'Peter Maina', NULL, '0707454717', 'provider', 0, '2026-06-16 03:17:02', NULL, NULL, NULL, NULL, NULL, NULL),
(8, 'admin001@gmail.com', '$2y$10$ZvvS/7QApRynWXyjHrTYPOZ0RFt/omF53rDxLF9HopiC39CVlG4LO', 'Admin 001', NULL, '0707454717', 'provider', 0, '2026-06-16 13:32:31', NULL, NULL, NULL, NULL, NULL, NULL),
(9, 'kangarajosephine@gmail.com', '$2y$10$qk2J0u9w2y0zPsiSdQmfNO59u5De3dcZIqk0H1PVWkXu6Vg4Ce60i', 'Kangara Josephine', NULL, '0746439908', 'provider', 0, '2026-06-18 14:16:36', '/KonnectLocal/frontend/assets/uploads/avatars/usr_9_1782140327.jpg', NULL, NULL, NULL, NULL, NULL),
(10, 'admin@example.com', '$2y$12$gbzShXMf4XklOlUpS39x9uiwtKeQKGsJ9ndh3CGjZcwUwxvyZHwtq', 'Admin User', NULL, NULL, 'admin', 0, '2026-06-22 15:24:25', NULL, NULL, NULL, NULL, NULL, NULL),
(13, 'care@muwasco.com', '$2y$10$aDlP2xgBvLslVM/Pwb1couEmOp/nCEtETwiEiALYo9sa7.hidp86W', 'Hose Maina', NULL, '0798654231', 'provider', 0, '2026-07-12 11:00:45', NULL, NULL, NULL, NULL, NULL, NULL),
(14, 'admin@konnectlocal.test', '$2y$10$b60yG5irHgpRTdHtl/KuCuh7boebdh7Revpy5/Oa8CoN.RQ/ZmZR.', 'Alex Morgan', '', NULL, 'admin', 0, '2026-08-14 05:10:18', 'https://i.pravatar.cc/150?img=32', NULL, NULL, NULL, NULL, NULL),
(15, 'mike.rodriguez@provider.test', '$2y$10$QSBC3iMxWRJFoP6QEEYM3.zJM0MlJbtxGlMUK7gWh0piMglbbAqdO', 'Mike Rodriguez', 'Rodriguez Plumbing', NULL, 'provider', 0, '2026-08-14 05:10:18', 'https://i.pravatar.cc/150?img=39', NULL, NULL, NULL, NULL, NULL),
(16, 'lisa.wong@provider.test', '$2y$10$RPUZiqqoZ0AXjzJ6KCB6/Oy1wVy7XWBjeWVhzhNABlMgSx/0K4MqO', 'Lisa Wong', 'Wong Electrical', NULL, 'provider', 0, '2026-08-14 05:10:18', 'https://i.pravatar.cc/150?img=40', NULL, NULL, NULL, NULL, NULL),
(17, 'tom.oyama@provider.test', '$2y$10$nAc5sOiJMjtL/Tj.YVXxPeb5bbZ0rnHgOwxhQLKDBFaf7./Oi/DJG', 'Tom Oyama', 'Oya Cleaners', NULL, 'provider', 0, '2026-08-14 05:10:18', 'https://i.pravatar.cc/150?img=41', NULL, NULL, NULL, NULL, NULL),
(18, 'ana.silva@provider.test', '$2y$10$Uot0s0m21ikUcAQSYC5LWOhekugJF1ZiMTVDnH5.hym9Vl8GPtHsO', 'Ana Silva', 'Paws & Claws', NULL, 'provider', 0, '2026-08-14 05:10:18', 'https://i.pravatar.cc/150?img=42', NULL, NULL, NULL, NULL, NULL),
(19, 'sarah.miller@customer.test', '$2y$10$0izSQhNJDC.kkyyBEnaz/O0kl7Ox3xsIknYF4Jf7y.V4YBXrfwxdW', 'Sarah Miller', '', NULL, 'customer', 0, '2026-08-14 05:10:18', 'https://i.pravatar.cc/150?img=33', NULL, NULL, NULL, NULL, NULL),
(20, 'james.rod@customer.test', '$2y$10$NblkpAqdVX.8HHSwZGiLzeLSBRjAYPoPIn50e/NFYYdhjviJwGAXK', 'James Rodriguez', '', NULL, 'customer', 0, '2026-08-14 05:10:18', 'https://i.pravatar.cc/150?img=34', NULL, NULL, NULL, NULL, NULL),
(21, 'maya.patel@customer.test', '$2y$10$xJsbfCUgo4DPZp7Ghy6kYOkBkOxQADWD7U//r0T9WR6moKFtCVnAi', 'Maya Patel', '', NULL, 'customer', 0, '2026-08-14 05:10:18', 'https://i.pravatar.cc/150?img=35', NULL, NULL, NULL, NULL, NULL),
(22, 'derek.void@customer.test', '$2y$10$L5re67TGqudL7zBXj4neVeLfjiJ4jCZTiHC9HVNkhfOzL2RlZOOiG', 'Derek Void', '', NULL, 'customer', 1, '2026-08-14 05:10:18', 'https://i.pravatar.cc/150?img=36', NULL, NULL, NULL, NULL, NULL),
(23, 'rentalflow.realestate@gmail.com', '$2y$10$T59I//xriwhKkNQ3aakr5.IAxoR/5ejlguODEgSTfVHU6dnLUdBWi', 'James Makori', NULL, '0112554479', 'provider', 0, '2026-08-14 13:19:44', '/KonnectLocal/frontend/assets/uploads/avatars/usr_23_1786717236.jpg', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `verifications`
--

CREATE TABLE `verifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'profile',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `documents` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `verifications`
--

INSERT INTO `verifications` (`id`, `user_id`, `type`, `status`, `documents`, `notes`, `created_at`, `updated_at`) VALUES
(1, 18, 'provider', 'approved', '[\"Business registration.pdf\",\"ID card.jpg\"]', NULL, '2026-08-14 08:10:18', NULL),
(2, 17, 'profile', 'approved', '[]', NULL, '2026-08-14 17:17:03', NULL),
(3, 6, 'profile', 'approved', '[]', NULL, '2026-08-14 17:17:21', NULL),
(4, 23, 'profile', 'approved', '[]', NULL, '2026-08-14 17:20:05', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `verification_documents`
--

CREATE TABLE `verification_documents` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `doc_type` varchar(100) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(11) DEFAULT 0,
  `mime_type` varchar(100) DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `verified_at` timestamp NULL DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `verification_tracking`
--

CREATE TABLE `verification_tracking` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `status` enum('pending','approved','rejected','additional_docs_requested') DEFAULT 'pending',
  `checklist` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`checklist`)),
  `admin_notes` text DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `requested_docs` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `provider_id` (`provider_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `disputes`
--
ALTER TABLE `disputes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `from_user_id` (`from_user_id`),
  ADD KEY `to_user_id` (`to_user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `provider_profiles`
--
ALTER TABLE `provider_profiles`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `reviewer_id` (`reviewer_id`),
  ADD KEY `reviewee_id` (`reviewee_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `provider_id` (`provider_id`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `verifications`
--
ALTER TABLE `verifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `verification_documents`
--
ALTER TABLE `verification_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_docs` (`user_id`,`doc_type`);

--
-- Indexes for table `verification_tracking`
--
ALTER TABLE `verification_tracking`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_status` (`user_id`,`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `disputes`
--
ALTER TABLE `disputes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `verifications`
--
ALTER TABLE `verifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `verification_documents`
--
ALTER TABLE `verification_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `verification_tracking`
--
ALTER TABLE `verification_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`);

--
-- Constraints for table `disputes`
--
ALTER TABLE `disputes`
  ADD CONSTRAINT `disputes_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`);

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`from_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`to_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`);

--
-- Constraints for table `provider_profiles`
--
ALTER TABLE `provider_profiles`
  ADD CONSTRAINT `provider_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`reviewee_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `services_ibfk_1` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `verification_documents`
--
ALTER TABLE `verification_documents`
  ADD CONSTRAINT `verification_documents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `verification_tracking`
--
ALTER TABLE `verification_tracking`
  ADD CONSTRAINT `verification_tracking_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
