-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 05, 2026 at 07:33 PM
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
-- Database: `maude_school`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_terms`
--

CREATE TABLE `academic_terms` (
  `id` int(10) UNSIGNED NOT NULL,
  `session_name` varchar(30) NOT NULL,
  `term_name` varchar(30) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `academic_terms`
--

INSERT INTO `academic_terms` (`id`, `session_name`, `term_name`, `is_active`) VALUES
(1, '2026/2027', 'First Term', 0),
(2, '2026/2027', 'Second Term', 1),
(3, '2026/2027', 'Third Term', 0);

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(180) NOT NULL,
  `body` text NOT NULL,
  `audience` enum('public','students','staff','all') NOT NULL DEFAULT 'public',
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `body`, `audience`, `published`, `created_by`, `created_at`, `image`) VALUES
(1, '2026/2027 Academic Session Resumption', 'Dear Parents and Students, we are pleased to announce that the 2026/2027 academic session will officially resume on Monday, September 14th, 2026. All students are expected to return to the boarding house by 4:00 PM on Sunday, September 13th. Please ensure that all outstanding school fees are fully paid before resumption to guarantee a smooth registration process. We look forward to welcoming you back!', 'all', 1, 1, '2026-11-22 22:48:43', NULL),
(2, 'Annual Inter-House Sports Competition', 'Get ready for the most exciting event of the year! The Maude International School Academy Annual Inter-House Sports Competition is scheduled to take place from October 20th to October 22nd, 2026. This year\'s theme is \"Strength in Unity.\" We invite all parents, guardians, and alumni to join us at the school stadium to cheer on our students as they compete for the coveted championship trophy. Let the games begin!', 'all', 1, 1, '2026-11-22 22:50:24', 'ann_1795388883.png'),
(3, 'Mandatory Staff Development Workshop', 'This is to inform all teaching and non-teaching staff that there will be a mandatory AI Integration and Teaching Methodologies workshop on Friday, August 28th, 2026, at the school auditorium. The session will begin promptly at 9:00 AM. Please come with your laptops, as we will be practicing using the new AI grading portal. Attendance is compulsory for all staff members.', 'staff', 1, 1, '2026-11-22 22:50:50', 'ann_1795388794.png'),
(4, '2026/2027 Academic Session Resumption', 'Dear Parents and Students, we are pleased to announce that the 2026/2027 academic session will officially resume on Monday, September 14th, 2026. All students are expected to return to the boarding house by 4:00 PM on Sunday, September 13th. Please ensure that all outstanding school fees are fully paid before resumption to guarantee a smooth registration process. We look forward to welcoming you back!', 'all', 1, 1, '2026-11-23 17:56:21', '');

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `name`) VALUES
(3, 'JSS 1'),
(4, 'JSS 2'),
(7, 'JSS 3'),
(5, 'SS 1'),
(6, 'SS 2'),
(8, 'SS 3');

-- --------------------------------------------------------

--
-- Table structure for table `fee_invoices`
--

CREATE TABLE `fee_invoices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `term_id` int(10) UNSIGNED NOT NULL,
  `description` varchar(180) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `due_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fee_invoices`
--

INSERT INTO `fee_invoices` (`id`, `student_id`, `term_id`, `description`, `amount`, `paid_amount`, `due_date`, `created_at`) VALUES
(6, 4, 1, 'School Fees', 20000.00, 20000.00, NULL, '2026-11-24 18:27:26'),
(7, 5, 1, 'School Fees', 30000.00, 30000.00, NULL, '2026-11-24 18:29:05'),
(8, 6, 1, 'School Fees', 40000.00, 40000.00, NULL, '2026-11-24 18:29:58'),
(9, 4, 2, 'School Fees', 20000.00, 20000.00, NULL, '2026-11-24 18:49:22'),
(10, 5, 2, 'School Fees', 45000.00, 45000.00, NULL, '2026-11-24 18:56:43'),
(11, 6, 3, 'School Fees', 20000.00, 20000.00, NULL, '2026-11-24 20:10:53');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `order_id` varchar(80) NOT NULL,
  `rrr` varchar(80) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `status` enum('pending','paid','failed') NOT NULL DEFAULT 'pending',
  `gateway_response` text DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `invoice_id`, `student_id`, `order_id`, `rrr`, `amount`, `status`, `gateway_response`, `verified_at`, `created_at`) VALUES
(5, 8, 6, 'DEMO-1795545416', '753517140894', 40000.00, 'paid', NULL, '2026-11-24 10:36:59', '2026-11-24 18:36:56'),
(6, 7, 5, 'DEMO-1795545808', '575817017633', 20000.00, 'paid', NULL, '2026-11-24 10:43:31', '2026-11-24 18:43:28'),
(7, 7, 5, 'DEMO-1795545836', '352873754037', 10000.00, 'paid', NULL, '2026-11-24 10:43:58', '2026-11-24 18:43:56'),
(8, 6, 4, 'DEMO-1795546265', '892236109369', 20000.00, 'paid', NULL, '2026-11-24 10:51:07', '2026-11-24 18:51:05'),
(9, 9, 4, 'DEMO-1795546319', '332476740337', 20000.00, 'paid', NULL, '2026-11-24 10:52:01', '2026-11-24 18:51:59'),
(10, 10, 5, 'DEMO-1795546689', '406557804649', 45000.00, 'paid', NULL, '2026-11-24 10:58:11', '2026-11-24 18:58:09'),
(11, 11, 6, 'DEMO-1795551124', '655714308810', 10000.00, 'paid', NULL, '2026-11-24 12:12:08', '2026-11-24 20:12:04'),
(12, 11, 6, 'DEMO-1795551144', '605296669865', 10000.00, 'paid', NULL, '2026-11-24 12:12:26', '2026-11-24 20:12:24');

-- --------------------------------------------------------

--
-- Table structure for table `principal_comments`
--

CREATE TABLE `principal_comments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `term_id` int(10) UNSIGNED NOT NULL,
  `comment` text NOT NULL,
  `status` enum('draft','approved') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `principal_comments`
--

INSERT INTO `principal_comments` (`id`, `student_id`, `term_id`, `comment`, `status`, `created_at`) VALUES
(5, 6, 1, 'Amina has recorded a very good performance this term with an overall average of 68%. The student demonstrates a strong grasp of the curriculum and a commendable level of dedication. With sustained focus and a bit more effort in critical areas, there is no doubt that greater academic heights can be reached. Keep it up.', 'approved', '2026-11-24 18:36:04'),
(6, 5, 1, 'Zayyanu has struggled to meet the required academic standards this term, with an overall average of 45%. This performance is below the school\'s expectations. It is highly recommended that Zayyanu receives additional support at home and takes studies more seriously. We believe that with structured guidance, the student can improve significantly.', 'approved', '2026-11-24 18:42:41'),
(7, 4, 1, 'Usama has shown a fair and steady understanding of the curriculum this term, achieving an average of 58%. While this is a good foundation, there is significant room for improvement. The student is advised to adopt a more rigorous approach to studies and seek assistance where needed to maximize potential.', 'approved', '2026-11-24 18:46:33'),
(8, 4, 2, 'Usama has shown a fair and steady understanding of the curriculum this term, achieving an average of 50%. While this is a good foundation, there is significant room for improvement. The student is advised to adopt a more rigorous approach to studies and seek assistance where needed to maximize potential.', 'approved', '2026-11-24 18:50:20');

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

CREATE TABLE `results` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `term_id` int(10) UNSIGNED NOT NULL,
  `test_score` decimal(5,2) NOT NULL DEFAULT 0.00,
  `exam_score` decimal(5,2) NOT NULL DEFAULT 0.00,
  `teacher_comment` text DEFAULT NULL,
  `principal_comment` text DEFAULT NULL,
  `status` enum('draft','submitted','published') NOT NULL DEFAULT 'draft',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `results`
--

INSERT INTO `results` (`id`, `student_id`, `subject_id`, `term_id`, `test_score`, `exam_score`, `teacher_comment`, `principal_comment`, `status`, `updated_at`) VALUES
(14, 6, 6, 1, 20.00, 60.00, 'Amina has demonstrated an excellent performance in Mathematics with a score of 80/100. The understanding of the subject is outstanding, and the results reflect exceptional hard work and dedication. Keep up the brilliant effort!', NULL, 'published', '2026-11-24 18:35:38'),
(15, 6, 7, 1, 15.00, 40.00, 'Amina achieved a good score of 55/100 in Englich Language. The student has a solid understanding of the topics and is progressing well, but should put in a little more effort to push the grade higher.', NULL, 'published', '2026-11-24 18:35:38'),
(16, 5, 4, 1, 20.00, 20.00, 'Zayyanu scored 40/100 in Englich Language. This is a fair performance. The student needs to pay closer attention in class, complete assignments regularly, and seek extra help to improve in this subject.', NULL, 'published', '2026-11-24 18:42:23'),
(17, 5, 5, 1, 25.00, 25.00, 'Zayyanu achieved a good score of 50/100 in Mathematics. The student has a solid understanding of the topics and is progressing well, but should put in a little more effort to push the grade higher.', NULL, 'published', '2026-11-24 18:42:23'),
(18, 4, 2, 1, 20.00, 30.00, 'Usama achieved a good score of 50/100 in Englich Language. The student has a solid understanding of the topics and is progressing well, but should put in a little more effort to push the grade higher.', NULL, 'published', '2026-11-24 18:46:12'),
(19, 4, 3, 1, 30.00, 35.00, 'Usama performed very well in Mathematics, scoring 65/100. The student has a strong grasp of the subject matter and should continue to maintain this high standard of performance.', NULL, 'published', '2026-11-24 18:46:12'),
(20, 4, 2, 2, 20.00, 30.00, 'Usama achieved a good score of 50/100 in Englich Language. The student has a solid understanding of the topics and is progressing well, but should put in a little more effort to push the grade higher.', NULL, 'published', '2026-11-24 18:50:07'),
(21, 4, 3, 2, 20.00, 30.00, NULL, NULL, 'published', '2026-11-24 18:50:07'),
(22, 5, 4, 2, 30.00, 20.00, NULL, NULL, 'submitted', '2026-11-24 18:57:22'),
(23, 5, 5, 2, 30.00, 20.00, NULL, NULL, 'submitted', '2026-11-24 18:57:46');

-- --------------------------------------------------------

--
-- Table structure for table `staff_profiles`
--

CREATE TABLE `staff_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `staff_no` varchar(60) NOT NULL,
  `state` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_pic` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_profiles`
--

INSERT INTO `staff_profiles` (`id`, `user_id`, `staff_no`, `state`, `address`, `phone`, `profile_pic`) VALUES
(3, 11, 'MIS/STAFF/1872', 'kaduna', 'No. 107 galadima road samaru Zaria', '+2348131081089', 'staff_1795544310.png'),
(4, 12, 'MIS/STAFF/7008', 'kaduna', 'No. 107 galadima road samaru Zaria', '+2348131081089', 'staff_1795544347.png'),
(5, 13, 'MIS/STAFF/6243', 'Kaduna', 'Galadima Rd', '+2348131081089', 'staff_1795544383.png');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `admission_no` varchar(60) NOT NULL,
  `state` varchar(50) DEFAULT NULL,
  `class_id` int(10) UNSIGNED DEFAULT NULL,
  `guardian_name` varchar(160) DEFAULT NULL,
  `guardian_phone` varchar(40) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `admission_year` varchar(4) DEFAULT NULL,
  `profile_pic` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `user_id`, `admission_no`, `state`, `class_id`, `guardian_name`, `guardian_phone`, `dob`, `admission_year`, `profile_pic`) VALUES
(4, 8, 'u23cs2037', 'kaduna', 3, 'Ibrahim Yunusa', '08131081089', '2001-02-19', '2020', 'student_1795543831.png'),
(5, 9, 'u23cs2066', 'kebbi', 4, 'Abdullahi Hali', '08149131605', '1997-02-19', '2020', 'student_1795543990.PNG'),
(6, 10, 'u23cs2039', 'kaduna', 7, 'Saratu Yusuf', '08149131605', '2003-02-19', '2020', 'student_1795544149.PNG');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(10) UNSIGNED NOT NULL,
  `class_id` int(10) UNSIGNED NOT NULL,
  `staff_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `class_id`, `staff_id`, `name`) VALUES
(2, 3, 3, 'Englich Language'),
(3, 3, 3, 'Mathematics'),
(4, 4, 4, 'Englich Language'),
(5, 4, 4, 'Mathematics'),
(6, 7, 5, 'Mathematics'),
(7, 7, 5, 'Englich Language');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role` enum('admin','staff','student') NOT NULL,
  `username` varchar(80) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(160) NOT NULL,
  `email` varchar(160) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_pic` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role`, `username`, `password_hash`, `full_name`, `email`, `phone`, `active`, `created_at`, `profile_pic`) VALUES
(1, 'admin', 'admin', '$2y$10$JF6PwtX72Bl67Z32onZp5eSKS9uNS5t7nxxpWMr8ch61AWJR09d2q', 'Admin', NULL, NULL, 1, '2026-11-21 03:04:11', 'admin_1_1795386525.PNG'),
(8, 'student', 'u23cs2037', '$2y$10$6.6pgMYdcuEy9t7Fj6c5GOzlTJqfdM0/TyJznNtCU34qmdTkd4z9S', 'Usama Ibrahim', 'usama@gmail.com', NULL, 1, '2026-11-24 18:10:31', 'student_1795543831.png'),
(9, 'student', 'u23cs2066', '$2y$10$9F7eLAEr4cXYJYI9RzpCQOWCP9kiOdNm1cxcL51WqKHu73.ELz7/S', 'Zayyanu Abdullahi', 'zayyan@gmail.com', NULL, 1, '2026-11-24 18:13:10', 'student_1795543990.PNG'),
(10, 'student', 'u23cs2039', '$2y$10$KqSSi5HfjTEn3P7R1hdeZOrX7CYwT6GA09AxETHzYW0VZ1Ch6Vt/y', 'Amina Yususf', 'amina@gmail.com', NULL, 1, '2026-11-24 18:15:50', 'student_1795544149.PNG'),
(11, 'staff', 'MIS/STAFF/1872', '$2y$10$l0wP1mPSiHnb1VrE5JRdn.0QY0UK/1JJ2/CwsWdwxi7fEBztKsYI2', 'Engr. Ismai\'l Idris', 'yamusa@gmail.com', '+2348131081089', 1, '2026-11-24 18:18:31', NULL),
(12, 'staff', 'MIS/STAFF/7008', '$2y$10$E.Yp/yFqWUk3M9sm0EVop.jwYTWUye0R.H960fQnIeIeswIbQAsiy', 'Mal Arma yunusa', 'arma@gmail.com', '+2348131081089', 1, '2026-11-24 18:19:07', NULL),
(13, 'staff', 'MIS/STAFF/6243', '$2y$10$iXa5WEak6zC9gRiOa69u0OcSJmjdKZMa3NaGskCH4TyHRV7FwvVMG', 'Dr. Shuaibu Umar', 'umar@gmail.com', '+2348131081089', 1, '2026-11-24 18:19:43', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_terms`
--
ALTER TABLE `academic_terms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_term` (`session_name`,`term_name`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `fee_invoices`
--
ALTER TABLE `fee_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_invoice` (`student_id`,`term_id`,`description`),
  ADD KEY `term_id` (`term_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `invoice_id` (`invoice_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `idx_payment_status` (`status`);

--
-- Indexes for table `principal_comments`
--
ALTER TABLE `principal_comments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_principal_comment` (`student_id`,`term_id`),
  ADD KEY `term_id` (`term_id`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_result` (`student_id`,`subject_id`,`term_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `term_id` (`term_id`);

--
-- Indexes for table `staff_profiles`
--
ALTER TABLE `staff_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `staff_no` (`staff_no`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `admission_no` (`admission_no`),
  ADD KEY `class_id` (`class_id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_terms`
--
ALTER TABLE `academic_terms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `fee_invoices`
--
ALTER TABLE `fee_invoices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `principal_comments`
--
ALTER TABLE `principal_comments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `results`
--
ALTER TABLE `results`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `staff_profiles`
--
ALTER TABLE `staff_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `fee_invoices`
--
ALTER TABLE `fee_invoices`
  ADD CONSTRAINT `fee_invoices_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fee_invoices_ibfk_2` FOREIGN KEY (`term_id`) REFERENCES `academic_terms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `fee_invoices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `principal_comments`
--
ALTER TABLE `principal_comments`
  ADD CONSTRAINT `principal_comments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `principal_comments_ibfk_2` FOREIGN KEY (`term_id`) REFERENCES `academic_terms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `results`
--
ALTER TABLE `results`
  ADD CONSTRAINT `results_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `results_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `results_ibfk_3` FOREIGN KEY (`term_id`) REFERENCES `academic_terms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_profiles`
--
ALTER TABLE `staff_profiles`
  ADD CONSTRAINT `staff_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `subjects`
--
ALTER TABLE `subjects`
  ADD CONSTRAINT `subjects_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `subjects_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `staff_profiles` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
