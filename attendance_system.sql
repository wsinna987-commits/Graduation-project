-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- 主机： 172.17.0.3
-- 生成日期： 2025-12-12 01:03:47
-- 服务器版本： 9.4.0
-- PHP 版本： 8.4.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 数据库： `attendance_system`
--

-- --------------------------------------------------------

--
-- 表的结构 `attendance_records`
--

CREATE TABLE `attendance_records` (
  `id` int NOT NULL,
  `session_id` int NOT NULL,
  `student_id` int NOT NULL,
  `check_in_time` datetime NOT NULL,
  `student_lat` decimal(10,8) NOT NULL,
  `student_lng` decimal(11,8) NOT NULL,
  `distance` decimal(8,2) NOT NULL COMMENT '与目标位置距离(米)',
  `status` enum('present','late','absent') NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `position_source` varchar(32) DEFAULT NULL,
  `beacon_id` varchar(128) DEFAULT NULL,
  `beacon_rssi` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- 转存表中的数据 `attendance_records`
--

INSERT INTO `attendance_records` (`id`, `session_id`, `student_id`, `check_in_time`, `student_lat`, `student_lng`, `distance`, `status`, `created_at`, `position_source`, `beacon_id`, `beacon_rssi`) VALUES
(1, 7, 2, '2025-11-27 08:45:35', 32.06070000, 118.76300000, 0.00, 'present', '2025-11-27 00:45:35', NULL, NULL, NULL),
(2, 12, 3, '2025-11-27 14:19:55', 32.06070000, 118.76300000, 0.00, 'present', '2025-11-27 06:19:55', NULL, NULL, NULL),
(3, 19, 2, '2025-11-27 20:00:54', 32.09921900, 121.06965100, 18.16, 'present', '2025-11-27 12:00:54', NULL, NULL, NULL),
(4, 28, 2, '2025-12-01 10:33:55', 32.09778700, 121.07031400, 9.32, 'present', '2025-12-01 02:33:55', NULL, NULL, NULL),
(5, 28, 12, '2025-12-01 10:37:15', 32.09782300, 121.07043300, 8.11, 'present', '2025-12-01 02:37:15', NULL, NULL, NULL),
(6, 28, 13, '2025-12-01 10:41:48', 32.09793200, 121.07043100, 19.94, 'present', '2025-12-01 02:41:48', NULL, NULL, NULL),
(7, 46, 14, '2025-12-02 15:05:25', 32.09792500, 121.07054400, 23.09, 'present', '2025-12-02 07:05:25', NULL, NULL, NULL),
(8, 46, 15, '2025-12-02 15:06:02', 32.09790400, 121.07053300, 20.58, 'present', '2025-12-02 07:06:02', NULL, NULL, NULL),
(9, 47, 14, '2025-12-02 15:07:59', 32.09789900, 121.07052600, 19.75, 'present', '2025-12-02 07:07:59', NULL, NULL, NULL),
(10, 62, 14, '2025-12-03 09:02:22', 32.09790000, 121.07051500, 16.58, 'present', '2025-12-03 01:02:22', NULL, NULL, NULL),
(11, 62, 2, '2025-12-03 09:02:46', 32.09784200, 121.07044500, 7.58, 'present', '2025-12-03 01:02:46', NULL, NULL, NULL),
(12, 62, 16, '2025-12-03 09:05:42', 32.09784200, 121.07044500, 7.58, 'present', '2025-12-03 01:05:42', NULL, NULL, NULL),
(13, 63, 17, '2025-12-03 09:54:51', 32.09806100, 121.07062700, 37.30, 'present', '2025-12-03 01:54:51', NULL, NULL, NULL),
(14, 65, 17, '2025-12-08 08:40:22', 32.09790400, 121.07052500, 17.51, 'present', '2025-12-08 00:40:22', NULL, NULL, NULL),
(15, 65, 24, '2025-12-08 08:40:31', 32.09785400, 121.07058000, 18.04, 'present', '2025-12-08 00:40:31', NULL, NULL, NULL),
(16, 65, 25, '2025-12-08 08:42:03', 32.09785400, 121.07058000, 18.04, 'present', '2025-12-08 00:42:03', NULL, NULL, NULL),
(17, 65, 26, '2025-12-08 08:42:55', 32.09778100, 121.07061700, 19.59, 'present', '2025-12-08 00:42:55', NULL, NULL, NULL),
(18, 65, 27, '2025-12-08 08:44:17', 32.09778100, 121.07061700, 19.59, 'present', '2025-12-08 00:44:17', NULL, NULL, NULL),
(19, 65, 28, '2025-12-08 08:48:54', 32.09785800, 121.07051400, 13.08, 'present', '2025-12-08 00:48:54', NULL, NULL, NULL),
(20, 65, 30, '2025-12-08 08:53:39', 32.09788100, 121.07054700, 17.11, 'present', '2025-12-08 00:53:39', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- 表的结构 `attendance_sessions`
--

CREATE TABLE `attendance_sessions` (
  `id` int NOT NULL,
  `class_id` int NOT NULL,
  `title` varchar(200) NOT NULL,
  `location_name` varchar(200) NOT NULL,
  `target_lat` decimal(10,8) NOT NULL,
  `target_lng` decimal(11,8) NOT NULL,
  `radius` int NOT NULL COMMENT '允许打卡半径(米)',
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `created_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- 表的结构 `classes`
--

CREATE TABLE `classes` (
  `id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `teacher_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- 转存表中的数据 `classes`
--

INSERT INTO `classes` (`id`, `name`, `teacher_id`, `created_at`) VALUES
(1, '21大专网络', 1, '2025-11-26 00:49:12');

-- --------------------------------------------------------

--
-- 表的结构 `teacher_locations`
--

CREATE TABLE `teacher_locations` (
  `id` int NOT NULL,
  `teacher_id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- 转存表中的数据 `teacher_locations`
--

INSERT INTO `teacher_locations` (`id`, `teacher_id`, `name`, `latitude`, `longitude`, `description`, `created_at`) VALUES
(2, 1, 'test', 32.09906200, 121.06959800, '', '2025-11-27 11:57:49'),
(4, 1, '511教室', 32.09778100, 121.07040900, '', '2025-12-03 01:01:52');

-- --------------------------------------------------------

--
-- 表的结构 `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `role` enum('student','teacher') NOT NULL,
  `class_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- 转存表中的数据 `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `name`, `role`, `class_id`, `created_at`) VALUES
(1, 'teacher', '$2y$12$sxAE6R06fT08qQ9m3gpCrOwm4qBZv4tUSeiTaoMdQmzuP3eGdUVhW', '张老师', 'teacher', 1, '2025-11-26 00:49:12');

--
-- 转储表的索引
--

--
-- 表的索引 `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `attendance_sessions`
--
ALTER TABLE `attendance_sessions`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `teacher_locations`
--
ALTER TABLE `teacher_locations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- 表的索引 `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- 在导出的表使用AUTO_INCREMENT
--

--
-- 使用表AUTO_INCREMENT `attendance_records`
--
ALTER TABLE `attendance_records`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- 使用表AUTO_INCREMENT `attendance_sessions`
--
ALTER TABLE `attendance_sessions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- 使用表AUTO_INCREMENT `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- 使用表AUTO_INCREMENT `teacher_locations`
--
ALTER TABLE `teacher_locations`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用表AUTO_INCREMENT `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- 限制导出的表
--

--
-- 限制表 `teacher_locations`
--
ALTER TABLE `teacher_locations`
  ADD CONSTRAINT `teacher_locations_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
