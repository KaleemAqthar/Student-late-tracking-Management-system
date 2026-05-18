-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 13, 2026 at 11:40 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `login`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance_issues`
--

CREATE TABLE `attendance_issues` (
  `id` int(11) NOT NULL,
  `roll_no` varchar(50) NOT NULL,
  `status` enum('late','skip') NOT NULL,
  `period_or_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notified_hod` tinyint(1) DEFAULT 0,
  `notified_faculty` tinyint(1) DEFAULT 0,
  `period` enum('morning','afternoon') NOT NULL DEFAULT 'morning'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_issues`
--

INSERT INTO `attendance_issues` (`id`, `roll_no`, `status`, `period_or_reason`, `created_at`, `notified_hod`, `notified_faculty`, `period`) VALUES
(129, '22G01A4346', 'late', 'Attended Ceremony', '2025-08-21 05:45:05', 1, 1, 'morning'),
(130, '22G01A4346', 'late', 'Medical Appointment', '2025-08-25 14:46:35', 1, 1, 'afternoon'),
(131, '22G01A4346', 'late', 'Rain Delay', '2025-08-26 07:13:30', 1, 0, 'afternoon'),
(132, '22G01A4346', 'late', 'Missed Transport', '2025-08-27 08:05:55', 1, 0, 'afternoon'),
(133, '22G01A4346', 'late', 'Rain Delay', '2025-08-29 17:11:35', 1, 0, 'afternoon'),
(134, '22G01A4346', 'late', 'Heavy Traffic', '2025-09-05 03:35:25', 0, 0, 'morning'),
(135, '22G01A4346', 'late', 'Bike Problem', '2025-10-10 06:39:30', 0, 0, 'afternoon'),
(136, '22G01A4346', 'late', 'Rain Delay', '2026-01-23 09:23:41', 0, 0, 'afternoon'),
(137, '22G01A4346', 'late', 'Went to Temple', '2026-04-01 11:52:31', 0, 0, 'afternoon');

-- --------------------------------------------------------

--
-- Table structure for table `fines_paid`
--

CREATE TABLE `fines_paid` (
  `id` int(11) NOT NULL,
  `roll_no` varchar(20) NOT NULL,
  `late_entry_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `paid_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fines_paid`
--

INSERT INTO `fines_paid` (`id`, `roll_no`, `late_entry_id`, `amount`, `paid_at`) VALUES
(34, '22G01A4346', 129, 0.00, '2026-01-23 15:06:24'),
(35, '22G01A4346', 130, 0.00, '2026-01-23 15:06:24'),
(36, '22G01A4346', 131, 0.00, '2026-01-23 15:06:24'),
(37, '22G01A4346', 132, 0.00, '2026-01-23 15:06:24'),
(38, '22G01A4346', 133, 0.00, '2026-01-23 15:06:24'),
(39, '22G01A4346', 134, 0.00, '2026-01-23 15:06:24'),
(40, '22G01A4346', 135, 0.00, '2026-01-23 15:06:24'),
(41, '22G01A4346', 136, 12.00, '2026-01-23 15:06:24');

-- --------------------------------------------------------

--
-- Table structure for table `signup`
--

CREATE TABLE `signup` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `roll_number` varchar(50) NOT NULL,
  `phone_number` varchar(15) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `mail_id` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','faculty','hod') NOT NULL DEFAULT 'student',
  `gender` enum('male','female','other') DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `signup`
--

INSERT INTO `signup` (`id`, `full_name`, `roll_number`, `phone_number`, `email`, `mail_id`, `password`, `role`, `gender`, `photo`) VALUES
(41, 'THARUN KUMAR k', '22G01A4358', '+91 8877859999', NULL, 'vip6585@gmail.com', '$2y$10$VJYtx4POKTtMhW7yvf9g9.qb2AD5Q3zzjGMJKpaAc2t0XtrLaOIdq', 'student', 'male', '');

-- --------------------------------------------------------

--
-- Table structure for table `student_assignment`
--

CREATE TABLE `student_assignment` (
  `id` int(11) NOT NULL,
  `signup_id` int(11) NOT NULL,
  `branch` varchar(50) NOT NULL,
  `semester` varchar(10) NOT NULL,
  `section` varchar(10) NOT NULL,
  `year` varchar(10) NOT NULL,
  `student_type` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance_issues`
--
ALTER TABLE `attendance_issues`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `fines_paid`
--
ALTER TABLE `fines_paid`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `signup`
--
ALTER TABLE `signup`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mail_id` (`mail_id`),
  ADD UNIQUE KEY `full_name` (`full_name`),
  ADD UNIQUE KEY `phone_number` (`phone_number`);

--
-- Indexes for table `student_assignment`
--
ALTER TABLE `student_assignment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_signup` (`signup_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance_issues`
--
ALTER TABLE `attendance_issues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=138;

--
-- AUTO_INCREMENT for table `fines_paid`
--
ALTER TABLE `fines_paid`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `signup`
--
ALTER TABLE `signup`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `student_assignment`
--
ALTER TABLE `student_assignment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `student_assignment`
--
ALTER TABLE `student_assignment`
  ADD CONSTRAINT `fk_signup` FOREIGN KEY (`signup_id`) REFERENCES `signup` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
