-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Nov 24, 2026 at 07:26 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `resqlink`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `entity_type`, `entity_id`, `details`, `created_at`) VALUES
(1, 5, 'APPROVE_REQUEST', 'relief_request', 4, 'Admin approved relief request #4.', '2026-11-13 15:03:37'),
(2, 5, 'ADD_RESOURCE', 'resource', 3, 'Admin added resource: Test Rice, Category: Food, Quantity: 20 kg.', '2026-11-13 15:09:35'),
(3, 5, 'EDIT_RESOURCE', 'resource', 3, 'Admin updated resource: Test Rice, Category: Food, Quantity: 25 kg, Location: Sunamganj Relief Center.', '2026-11-13 15:13:29'),
(4, 5, 'DELETE_RESOURCE', 'resource', 3, 'Admin deleted resource: Test Rice, Category: Food, Quantity: 25 kg.', '2026-11-13 15:15:44'),
(5, 5, 'ASSIGN_RESOURCE', 'assignment', 3, 'Admin assigned 1 kg Rice Bag to Volunteer ID 4 for Relief Request #4.', '2026-11-13 15:19:27'),
(6, 4, 'COMPLETE_DELIVERY', 'assignment', 3, 'Volunteer Roni completed delivery for Assignment #3.', '2026-11-13 15:27:00'),
(7, 5, 'APPROVE_REQUEST', 'relief_request', 5, 'Admin approved relief request #5.', '2026-11-13 16:21:02'),
(8, 5, 'APPROVE_REQUEST', 'relief_request', 15, 'Admin approved relief request #15.', '2026-11-17 17:52:20'),
(9, 5, 'REJECT_REQUEST', 'relief_request', 12, 'Admin rejected relief request #12.', '2026-11-17 17:56:24'),
(10, 5, 'ADD_RESOURCE', 'resource', 4, 'Admin added resource: Test Water, Category: Water, Quantity: 50 Liter.', '2026-11-17 18:00:54'),
(11, 5, 'EDIT_RESOURCE', 'resource', 4, 'Admin updated resource: Test Water, Category: Water, Quantity: 75 Liter, Location: Sunamganj Relief Center.', '2026-11-17 18:02:10'),
(12, 5, 'DELETE_RESOURCE', 'resource', 4, 'Admin deleted resource: Test Water, Category: Water, Quantity: 75 Liter.', '2026-11-17 18:02:34'),
(13, 5, 'ASSIGN_RESOURCE', 'assignment', 4, 'Admin assigned 1 kg Rice Bag to Volunteer ID 4 for Relief Request #15.', '2026-11-17 18:03:51'),
(14, 4, 'COMPLETE_DELIVERY', 'assignment', 4, 'Volunteer Roni completed delivery for Assignment #4.', '2026-11-17 18:05:13'),
(15, 5, 'EDIT_RESOURCE', 'resource', 1, 'Admin updated resource: Rice Bag, Category: Food, Quantity: 98 kg, Location: Sunamganj Relief Center.', '2026-11-24 15:49:36'),
(16, 5, 'EDIT_RESOURCE', 'resource', 1, 'Admin updated resource: Rice Bag, Category: Food, Quantity: 97 kg, Location: Sunamganj Relief Center.', '2026-11-24 15:50:53'),
(17, 5, 'APPROVE_REQUEST', 'relief_request', 11, 'Admin approved relief request #11.', '2026-11-24 15:59:43'),
(18, 5, 'ASSIGN_RESOURCE', 'assignment', 5, 'Admin assigned 1 kg Rice Bag to Volunteer ID 4 for Relief Request #15.', '2026-11-24 17:39:49'),
(19, 4, 'COMPLETE_DELIVERY', 'assignment', 5, 'Volunteer Roni completed delivery for Assignment #5.', '2026-11-24 17:42:40');

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `id` int(11) NOT NULL,
  `relief_request_id` int(11) NOT NULL,
  `volunteer_id` int(11) NOT NULL,
  `resource_id` int(11) NOT NULL,
  `quantity_assigned` int(11) NOT NULL,
  `assigned_by` int(11) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'assigned',
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `delivered_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`id`, `relief_request_id`, `volunteer_id`, `resource_id`, `quantity_assigned`, `assigned_by`, `status`, `assigned_at`, `delivered_at`, `notes`) VALUES
(1, 1, 4, 1, 20, 5, 'delivered', '2026-11-13 13:55:28', '2026-11-13 14:02:00', 'Deliver 20 kg rice to flood affected families in Sunamganj.'),
(2, 1, 4, 1, 1, 5, 'delivered', '2026-11-13 14:15:46', '2026-11-13 14:23:17', 'Test notification'),
(3, 4, 4, 1, 1, 5, 'delivered', '2026-11-13 15:19:27', '2026-11-13 15:27:00', 'Activity log testing'),
(4, 15, 4, 1, 1, 5, 'delivered', '2026-11-17 18:03:51', '2026-11-17 18:05:13', 'Test assignment for ResQLink.'),
(5, 15, 4, 1, 1, 5, 'delivered', '2026-11-24 17:39:49', '2026-11-24 17:42:40', 'Testing assignment for ResQLink project.');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 5, 'Welcome to ResQLink', 'Your notification system is now working successfully.', 1, '2026-11-13 14:08:47'),
(2, 4, 'New Relief Assignment', 'You have been assigned 1 kg Rice Bag for Food/Relief Request #1.', 1, '2026-11-13 14:15:46'),
(3, 5, 'Relief Delivery Completed', 'Volunteer Roni has completed delivery for Assignment #2.', 0, '2026-11-13 14:23:17'),
(4, 3, 'Relief Request Approved', 'Your relief request #3 has been approved by the admin.', 1, '2026-11-13 14:34:22'),
(5, 3, 'Relief Request Approved', 'Your relief request #4 has been approved by the admin.', 0, '2026-11-13 15:03:37'),
(6, 4, 'New Relief Assignment', 'You have been assigned 1 kg Rice Bag for Food/Relief Request #4.', 0, '2026-11-13 15:19:27'),
(7, 5, 'Relief Delivery Completed', 'Volunteer Roni has completed delivery for Assignment #3.', 0, '2026-11-13 15:27:00'),
(8, 3, 'Relief Request Approved', 'Your relief request #5 has been approved by the admin.', 0, '2026-11-13 16:21:02'),
(9, 3, 'Relief Request Approved', 'Your relief request #15 has been approved by the admin.', 0, '2026-11-17 17:52:20'),
(10, 3, 'Relief Request Rejected', 'Your relief request #12 has been rejected by the admin.', 0, '2026-11-17 17:56:24'),
(11, 4, 'New Relief Assignment', 'You have been assigned 1 kg Rice Bag for Food/Relief Request #15.', 0, '2026-11-17 18:03:51'),
(12, 5, 'Relief Delivery Completed', 'Volunteer Roni has completed delivery for Assignment #4.', 1, '2026-11-17 18:05:13'),
(13, 3, 'Relief Request Approved', 'Your relief request #11 has been approved by the admin.', 0, '2026-11-24 15:59:43'),
(14, 4, 'New Relief Assignment', 'You have been assigned 1 kg Rice Bag for Food/Relief Request #15.', 0, '2026-11-24 17:39:49'),
(15, 5, 'Relief Delivery Completed', 'Volunteer Roni has completed delivery for Assignment #5.', 1, '2026-11-24 17:42:40');

-- --------------------------------------------------------

--
-- Table structure for table `relief_requests`
--

CREATE TABLE `relief_requests` (
  `id` int(11) NOT NULL,
  `requester_id` int(11) NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `people_affected` int(11) NOT NULL,
  `urgency_level` varchar(20) NOT NULL,
  `location` text NOT NULL,
  `priority_score` int(11) NOT NULL DEFAULT 0,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `relief_requests`
--

INSERT INTO `relief_requests` (`id`, `requester_id`, `category`, `description`, `people_affected`, `urgency_level`, `location`, `priority_score`, `status`, `verified_by`, `verified_at`, `created_at`, `updated_at`) VALUES
(1, 3, 'Food', 'Emergency food support is urgently needed for flood affected families. Please arrange food supplies as soon as possible.', 5, 'high', 'Sunamganj,Bangladesh', 15, 'approved', 5, '2026-11-13 13:06:14', '2026-11-13 08:16:11', '2026-11-13 13:06:14'),
(3, 3, 'Water', 'Emergency drinking water is needed for flood affected families.', 3, 'medium', 'Sunamganj,Bangladesh', 6, 'approved', 5, '2026-11-13 14:34:22', '2026-11-13 14:31:36', '2026-11-13 14:34:22'),
(4, 3, 'Food', 'Emergency food support is needed for flood affected families.', 10, 'high', 'Sunamganj, Bangladesh', 30, 'approved', 5, '2026-11-13 15:03:37', '2026-11-13 15:02:28', '2026-11-13 15:03:37'),
(5, 3, 'Food', 'Emergency food support is needed for flood affected families in the area.', 5, 'low', 'Sylhet, Bangladesh', 5, 'approved', 5, '2026-11-13 16:21:02', '2026-11-13 16:07:51', '2026-11-13 16:21:02'),
(6, 3, 'Water', 'Clean drinking water is urgently needed for flood affected families.', 8, 'medium', 'Sunamganj, Bangladesh', 16, 'pending', NULL, NULL, '2026-11-13 16:08:29', '2026-11-13 16:08:29'),
(7, 3, 'Medicine', 'Medical supplies are needed for affected families in the flood area.', 12, 'high', 'Sylhet, Bangladesh', 36, 'pending', NULL, NULL, '2026-11-13 16:09:04', '2026-11-13 16:09:04'),
(8, 3, 'Shelter', 'Temporary shelter is needed for families whose houses were damaged by flooding.', 15, 'critical', 'Sunamganj, Bangladesh', 60, 'pending', NULL, NULL, '2026-11-13 16:09:45', '2026-11-13 16:09:45'),
(9, 3, 'Food', 'Food packages are required for families affected by heavy rainfall and flooding', 20, 'medium', 'Habiganj, Bangladesh', 40, 'pending', NULL, NULL, '2026-11-13 16:10:25', '2026-11-13 16:10:25'),
(10, 3, 'Water', 'Safe drinking water is required for children and elderly people in the affected area.', 25, 'critical', 'Moulvibazar, Bangladesh', 100, 'pending', NULL, NULL, '2026-11-13 16:11:11', '2026-11-13 16:11:11'),
(11, 3, 'Medicine', 'Emergency medicines are needed for sick people in the flood affected community', 30, 'high', 'Sunamganj, Bangladesh', 90, 'approved', 5, '2026-11-24 15:59:43', '2026-11-13 16:11:45', '2026-11-24 15:59:43'),
(12, 3, 'Medicine', 'Emergency medicine support needed', 10, 'critical', 'Sunamganj', 40, 'rejected', 5, '2026-11-17 17:56:24', '2026-11-16 16:21:49', '2026-11-17 17:56:24'),
(15, 3, 'Food', 'Flood affected our area. We need emergency food support for our family.', 6, 'high', 'Badaghat Bazar, Sunamganj', 18, 'approved', 5, '2026-11-17 17:52:20', '2026-11-17 16:18:05', '2026-11-17 17:52:20');

-- --------------------------------------------------------

--
-- Table structure for table `resources`
--

CREATE TABLE `resources` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `quantity_available` int(11) NOT NULL DEFAULT 0,
  `unit` varchar(30) NOT NULL,
  `storage_location` text NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resources`
--

INSERT INTO `resources` (`id`, `name`, `category`, `quantity_available`, `unit`, `storage_location`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Rice Bag', 'Food', 96, 'kg', 'Sunamganj Relief Center', 5, '2026-11-13 13:11:25', '2026-11-24 17:39:49');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('requester','volunteer','admin') NOT NULL DEFAULT 'requester',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `address`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Test User', 'testuser@gmail.com', '$2y$12$Cmfq897IBdykmUW0y6KgEeiMb3Y/56x9ptGti4uIDK42kWxlh03nq', '01700000000', 'Sylhet, Bangladesh', 'requester', 'active', '2026-11-12 17:40:18', '2026-11-12 17:40:18'),
(2, 'New Test', 'newtest@gmail.com', '$2y$12$QqQ/yHFRk1fo6CVdY77MnurOeIK3pX6icpFM3/EfS2lQprHyezndi', '01700000000', 'Sylhet, Bangladesh', 'requester', 'active', '2026-11-12 17:49:11', '2026-11-12 17:49:11'),
(3, 'Khadu', 'khadu123@gmail.com', '$2y$12$3y4tJI8ZBzCwS77sVFQcP.TbFUN9yZXsKd1.4kOVmEN.g8PiFGcdm', '01500000000', 'Sylhet,Bangladesh', 'requester', 'active', '2026-11-13 07:59:36', '2026-11-13 07:59:36'),
(4, 'Roni', 'roni123@gmail.com', '$2y$12$RzV8r1HtKEOPD9jLm9W/bOvBAHDvFgEE9mPPZaqH7hROKvdhTO04K', '01900000000', 'Sylhet,Bangladesh', 'volunteer', 'active', '2026-11-13 09:07:02', '2026-11-13 09:07:02'),
(5, 'Sonia Begum', 'sonia123@gmai.com', '$2y$12$zk316/MKLRwqi3uITrAo2Oi/dIX36CZ/Ujc9qA7RRt0u/6tEUBUPq', '01604673238', 'Sylhet,Bangladesh', 'admin', 'active', '2026-11-13 09:13:54', '2026-11-19 15:10:53'),
(6, 'Test User', 'test@example.com', '$2y$12$Fcnp0OJTgrkmbR4s3.F/UuiOm6a0XtyCIMyWTjfxDzIbcjXxb9M/G', '01904673238', 'Sylhet,Bangladesh', 'requester', 'active', '2026-11-14 08:50:12', '2026-11-14 08:50:12');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_activity_user` (`user_id`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_assignment_request` (`relief_request_id`),
  ADD KEY `fk_assignment_volunteer` (`volunteer_id`),
  ADD KEY `fk_assignment_resource` (`resource_id`),
  ADD KEY `fk_assignment_admin` (`assigned_by`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_notification_user` (`user_id`);

--
-- Indexes for table `relief_requests`
--
ALTER TABLE `relief_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_relief_requester` (`requester_id`),
  ADD KEY `fk_relief_verified_by` (`verified_by`);

--
-- Indexes for table `resources`
--
ALTER TABLE `resources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_resource_creator` (`created_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `relief_requests`
--
ALTER TABLE `relief_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `resources`
--
ALTER TABLE `resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `fk_assignment_admin` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_assignment_request` FOREIGN KEY (`relief_request_id`) REFERENCES `relief_requests` (`id`),
  ADD CONSTRAINT `fk_assignment_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`),
  ADD CONSTRAINT `fk_assignment_volunteer` FOREIGN KEY (`volunteer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `relief_requests`
--
ALTER TABLE `relief_requests`
  ADD CONSTRAINT `fk_relief_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_relief_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `resources`
--
ALTER TABLE `resources`
  ADD CONSTRAINT `fk_resource_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
