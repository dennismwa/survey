-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Sep 01, 2025 at 02:06 AM
-- Server version: 8.0.42
-- PHP Version: 8.4.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `vxjtgclw_nairobi_survey`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` enum('admin','viewer') DEFAULT 'viewer',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `password_hash`, `email`, `full_name`, `role`, `created_at`, `last_login`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@example.com', 'Administrator', 'admin', '2025-08-27 23:28:12', '2025-08-31 22:48:29');

-- --------------------------------------------------------

--
-- Table structure for table `survey_responses`
--

CREATE TABLE `survey_responses` (
  `id` int NOT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `age` varchar(20) DEFAULT NULL,
  `education` varchar(50) DEFAULT NULL,
  `occupation` varchar(50) DEFAULT NULL,
  `occupation_other` text,
  `income` varchar(30) DEFAULT NULL,
  `sub_county` varchar(100) DEFAULT NULL,
  `ward` varchar(100) DEFAULT NULL,
  `estate` varchar(100) DEFAULT NULL,
  `survey_location` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `location_accuracy` float DEFAULT NULL,
  `location_method` enum('gps','manual','ip') DEFAULT 'manual',
  `residence_privacy` tinyint(1) DEFAULT '0',
  `car_ownership` varchar(10) DEFAULT NULL,
  `bus_usage` varchar(20) DEFAULT NULL,
  `walking_usage` varchar(20) DEFAULT NULL,
  `trip_origin` text,
  `trip_destination` text,
  `transport_mode` varchar(30) DEFAULT NULL,
  `transport_mode_other` text,
  `transport_mode_first_mile` varchar(30) DEFAULT NULL,
  `transport_mode_main_mile` varchar(30) DEFAULT NULL,
  `transport_mode_last_mile` varchar(30) DEFAULT NULL,
  `general_safety` varchar(20) DEFAULT NULL,
  `accident_concern` varchar(30) DEFAULT NULL,
  `driver_yield` varchar(20) DEFAULT NULL,
  `night_safety` varchar(20) DEFAULT NULL,
  `walkway_importance` varchar(30) DEFAULT NULL,
  `obstacles_frequency` varchar(20) DEFAULT NULL,
  `path_connectivity` varchar(30) DEFAULT NULL,
  `comfort_satisfaction` varchar(30) DEFAULT NULL,
  `walkway_obstruction` varchar(20) DEFAULT NULL,
  `street_lighting` varchar(30) DEFAULT NULL,
  `road_surface_safety` varchar(20) DEFAULT NULL,
  `traffic_calming` varchar(30) DEFAULT NULL,
  `income_limitation` varchar(20) DEFAULT NULL,
  `affordability_influence` varchar(30) DEFAULT NULL,
  `cost_effect` varchar(20) DEFAULT NULL,
  `walk_frequency` varchar(20) DEFAULT NULL,
  `safety_route_choice` varchar(20) DEFAULT NULL,
  `leisure_walk` varchar(20) DEFAULT NULL,
  `vehicle_speed_risk` varchar(20) DEFAULT NULL,
  `witness_accidents` varchar(20) DEFAULT NULL,
  `crossing_danger` varchar(30) DEFAULT NULL,
  `bus_stop_convenience` varchar(30) DEFAULT NULL,
  `path_friendliness` varchar(30) DEFAULT NULL,
  `job_accessibility` varchar(30) DEFAULT NULL,
  `vulnerable_accommodation` varchar(20) DEFAULT NULL,
  `children_school_safety` varchar(30) DEFAULT NULL,
  `wheelchair_accessibility` varchar(30) DEFAULT NULL,
  `equal_access_effectiveness` varchar(30) DEFAULT NULL,
  `barriers` text,
  `barriers_other` text,
  `additional_comments` text,
  `submission_time` datetime DEFAULT CURRENT_TIMESTAMP,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `enumerator_name` varchar(100) DEFAULT NULL,
  `enumerator_location` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `survey_responses`
--

INSERT INTO `survey_responses` (`id`, `gender`, `age`, `education`, `occupation`, `occupation_other`, `income`, `sub_county`, `ward`, `estate`, `survey_location`, `latitude`, `longitude`, `location_accuracy`, `location_method`, `residence_privacy`, `car_ownership`, `bus_usage`, `walking_usage`, `trip_origin`, `trip_destination`, `transport_mode`, `transport_mode_other`, `transport_mode_first_mile`, `transport_mode_main_mile`, `transport_mode_last_mile`, `general_safety`, `accident_concern`, `driver_yield`, `night_safety`, `walkway_importance`, `obstacles_frequency`, `path_connectivity`, `comfort_satisfaction`, `walkway_obstruction`, `street_lighting`, `road_surface_safety`, `traffic_calming`, `income_limitation`, `affordability_influence`, `cost_effect`, `walk_frequency`, `safety_route_choice`, `leisure_walk`, `vehicle_speed_risk`, `witness_accidents`, `crossing_danger`, `bus_stop_convenience`, `path_friendliness`, `job_accessibility`, `vulnerable_accommodation`, `children_school_safety`, `wheelchair_accessibility`, `equal_access_effectiveness`, `barriers`, `barriers_other`, `additional_comments`, `submission_time`, `ip_address`, `user_agent`, `enumerator_name`, `enumerator_location`, `created_at`, `updated_at`) VALUES
(10, 'male', '18_25', 'university', 'self_employed', '', '10k_30k', 'Ruiru', 'Gwa Kairu', 'Thome', 'Ruiru', NULL, NULL, NULL, 'manual', 1, 'no', 'often', 'often', 'Ruiru', 'Nairobi', '', '', 'walking', 'matatu_bus', 'walking', 'unsafe', 'very_concerned', 'sometimes', 'very_unsafe', 'extremely_important', 'sometimes', 'neutral', 'dissatisfied', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'poor_sidewalk,unsafe_crossings,crime_concerns,poor_lighting,vehicle_speeds,lack_signals,narrow_sidewalks', '', 'No Comment 2', '2025-08-31 23:01:11', '102.0.24.227', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'Peter', 'Westland', '2025-08-31 23:01:11', '2025-08-31 23:01:11');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `survey_responses`
--
ALTER TABLE `survey_responses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_submission_time` (`submission_time`),
  ADD KEY `idx_gender` (`gender`),
  ADD KEY `idx_age` (`age`),
  ADD KEY `idx_education` (`education`),
  ADD KEY `idx_income` (`income`),
  ADD KEY `idx_latitude` (`latitude`),
  ADD KEY `idx_longitude` (`longitude`),
  ADD KEY `idx_survey_location` (`survey_location`),
  ADD KEY `idx_enumerator_name` (`enumerator_name`),
  ADD KEY `idx_enumerator_location` (`enumerator_location`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `survey_responses`
--
ALTER TABLE `survey_responses`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
