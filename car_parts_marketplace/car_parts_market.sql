-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 20 أكتوبر 2025 الساعة 01:14
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `car_parts_market`
--

-- --------------------------------------------------------

--
-- بنية الجدول `conversations`
--

CREATE TABLE `conversations` (
  `conversation_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `messages`
--

CREATE TABLE `messages` (
  `message_id` int(11) NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `message_text` text NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `offers`
--

CREATE TABLE `offers` (
  `offer_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','accepted','rejected') DEFAULT 'pending',
  `offer_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `part_details`
--

CREATE TABLE `part_details` (
  `detail_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `part_type` varchar(100) NOT NULL,
  `part_condition` enum('جديدة','مستعملة بحالة جيدة','مستعملة بحالة متوسطة','تحتاج الصيانة') NOT NULL,
  `part_price` decimal(10,2) NOT NULL,
  `part_description` text DEFAULT NULL,
  `warranty_period` varchar(50) DEFAULT NULL,
  `delivery_time` int(11) DEFAULT NULL,
  `part_images` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`part_images`)),
  `status` enum('pending','accepted','rejected') DEFAULT 'pending',
  `rejection_reason` text DEFAULT NULL,
  `seller_accepted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `part_details`
--

INSERT INTO `part_details` (`detail_id`, `request_id`, `seller_id`, `buyer_id`, `part_type`, `part_condition`, `part_price`, `part_description`, `warranty_period`, `delivery_time`, `part_images`, `status`, `rejection_reason`, `seller_accepted_at`, `created_at`, `updated_at`) VALUES
(3, 26, 1, 18, 'tggt', 'جديدة', 77.00, '0', NULL, NULL, NULL, '', NULL, NULL, '2025-10-18 17:48:41', '2025-10-18 20:33:41'),
(4, 27, 1, 1, 'ىة', 'جديدة', 44.00, 'ىلاىلاى', '1', 1, NULL, '', NULL, '2025-10-19 19:58:09', '2025-10-18 23:33:13', '2025-10-19 19:58:09'),
(5, 28, 19, 18, 'bb', 'جديدة', 77.00, 'hchgchg', '1', 1, NULL, 'rejected', NULL, NULL, '2025-10-18 23:49:17', '2025-10-19 17:12:16'),
(6, 28, 1, 18, 'bb', 'جديدة', 88.00, 'ggggm', '3', 1, NULL, 'accepted', NULL, '2025-10-19 19:55:17', '2025-10-18 23:51:57', '2025-10-19 22:45:56'),
(7, 29, 1, 1, 'jbj', 'مستعملة بحالة جيدة', 86.00, 'bjjjjb', '1', 1, NULL, '', NULL, '2025-10-19 21:02:05', '2025-10-19 16:32:53', '2025-10-19 21:02:05'),
(8, 29, 19, 1, 'jbj', 'جديدة', 88.00, 'm m', '1', 1, NULL, 'rejected', NULL, '2025-10-19 18:09:33', '2025-10-19 16:34:21', '2025-10-19 19:17:55'),
(9, 32, 1, 20, 'mm', 'جديدة', 888.00, 'ghj', '0', 1, NULL, 'accepted', NULL, '2025-10-19 21:01:57', '2025-10-19 18:59:58', '2025-10-19 22:50:58'),
(10, 32, 4, 20, 'mm', 'مستعملة بحالة جيدة', 4444.00, 'jggjjgjjgjg', '1', 1, NULL, 'accepted', NULL, '2025-10-19 19:23:13', '2025-10-19 19:11:23', '2025-10-19 22:55:52'),
(11, 32, 19, 20, 'mm', 'جديدة', 88.00, 'knk', '0', 1, NULL, 'rejected', NULL, NULL, '2025-10-19 19:14:42', '2025-10-19 19:21:53'),
(12, 37, 19, 20, 'jbj', 'مستعملة بحالة جيدة', 99.00, 'bmm', '1', 1, NULL, 'accepted', NULL, NULL, '2025-10-19 21:40:33', '2025-10-19 21:43:05'),
(13, 37, 1, 20, 'jbj', 'مستعملة بحالة جيدة', 999.00, 'jnkkknkn', '0', 1, NULL, 'rejected', NULL, NULL, '2025-10-19 21:42:15', '2025-10-19 21:43:05');

-- --------------------------------------------------------

--
-- بنية الجدول `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `car_type` varchar(100) NOT NULL,
  `part_type` varchar(100) NOT NULL,
  `specifications` text NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `products`
--

INSERT INTO `products` (`product_id`, `seller_id`, `product_name`, `car_type`, `part_type`, `specifications`, `price`, `image`, `created_at`) VALUES
(1, 4, 'نن', 'ة', 'ةةة', 'jbjb', 33.00, 'OIP.webp', '2025-10-03 14:08:46'),
(2, 4, 'نن', 'ة', 'ةةة', 'jbjb', 33.00, 'OIP.webp', '2025-10-03 14:08:46');

-- --------------------------------------------------------

--
-- بنية الجدول `ratings`
--

CREATE TABLE `ratings` (
  `rating_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `ratings`
--

INSERT INTO `ratings` (`rating_id`, `request_id`, `buyer_id`, `seller_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES
(11, 18, 4, 4, 2, '', '2025-10-14 19:30:41', '2025-10-14 19:30:41'),
(12, 19, 4, 4, 3, '', '2025-10-14 19:31:23', '2025-10-14 19:31:23'),
(13, 20, 4, 4, 2, '', '2025-10-14 19:37:05', '2025-10-14 19:37:05'),
(14, 21, 4, 4, 2, '', '2025-10-14 19:49:58', '2025-10-14 19:49:58'),
(15, 23, 17, 1, 4, '', '2025-10-16 23:03:20', '2025-10-16 23:03:20'),
(16, 17, 1, 1, 4, '', '2025-10-16 20:41:31', '2025-10-16 20:41:31'),
(17, 16, 1, 1, 2, '', '2025-10-16 20:48:12', '2025-10-16 20:48:12'),
(18, 28, 18, 1, 4, '', '2025-10-19 17:25:22', '2025-10-19 17:25:22'),
(19, 32, 20, 1, 4, '', '2025-10-19 19:02:20', '2025-10-19 19:02:20');

-- --------------------------------------------------------

--
-- بنية الجدول `requests`
--

CREATE TABLE `requests` (
  `request_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `car_type` varchar(100) NOT NULL,
  `part_type` varchar(100) NOT NULL,
  `specifications` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `request_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `accepted_by` int(11) DEFAULT NULL,
  `urgency_level` enum('low','medium','high') DEFAULT 'medium',
  `user_request_number` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `requests`
--

INSERT INTO `requests` (`request_id`, `buyer_id`, `car_type`, `part_type`, `specifications`, `image_path`, `request_date`, `accepted_by`, `urgency_level`, `user_request_number`) VALUES
(1, 8, 'ة', 'ةةة', 'jbjb', NULL, '2025-10-03 14:28:33', 4, 'medium', 0),
(2, 12, 'كيزا', 'لوحة', 'للب', NULL, '2025-10-03 20:13:59', 4, 'medium', 0),
(3, 1, 'تويوتا كامري 2020', 'مكابح أمامية', 'مطلوب مكابح أمامية اصلية لتويوتا كامري 2020، مع الوسادات والاسطوانات', NULL, '2025-10-05 16:39:42', NULL, 'medium', 0),
(4, 1, 'هيونداي النترا 2019', 'فلتر هواء', 'فلتر هواء اصلي لهيونداي النترا 2019، يفضل من الوكالة', NULL, '2025-10-05 16:39:42', NULL, 'medium', 0),
(5, 3, 'نيسان باترول 2021', 'بطارية', 'بطارية قوية لسيارة نيسان باترول 2021، سعة لا تقل عن 100 أمبير', NULL, '2025-10-05 16:39:42', 4, 'medium', 0),
(6, 15, 'mnnmnm', 'mmmm', 'تتت', NULL, '2025-10-05 19:19:39', NULL, 'medium', 0),
(7, 15, 'كامري 2022', 'فرامل', 'bbbb', NULL, '2025-10-05 20:01:54', NULL, 'medium', 0),
(8, 15, 'تويتا', 'مكابح', 'jjjjjjjj', NULL, '2025-10-05 20:05:16', NULL, 'medium', 0),
(9, 15, 'تويتا', 'hl', 'nnnn', NULL, '2025-10-05 20:11:55', NULL, 'medium', 0),
(10, 15, 'تويتا', 'vb b', 'nnnnnnnvgvjhh', 'uploads/68e2d8617027d_1759696993.png', '2025-10-05 20:43:13', 4, 'medium', 0),
(11, 4, 'mnnmnm', 'ااااا', 'اااراا', NULL, '2025-10-05 22:08:05', NULL, 'medium', 0),
(12, 1, ',,,knjn', 'hhbjbj', 'jnjnj', NULL, '2025-10-14 17:51:22', NULL, 'medium', 0),
(13, 1, 'mllm', 'njbj', 'n jmnkk', NULL, '2025-10-14 17:52:03', NULL, 'medium', 0),
(14, 1, 'mj', 'm', 'm', NULL, '2025-10-14 17:52:46', NULL, 'medium', 0),
(15, 1, 'jjj', 'تت', 'ة', NULL, '2025-10-14 17:58:20', NULL, 'medium', 0),
(16, 1, 'تلالاتلا', 'تلات', 'نىن', NULL, '2025-10-14 18:00:44', NULL, 'medium', 0),
(17, 1, 'اا', 'ىةىى', 'ىلاى', NULL, '2025-10-14 18:05:23', NULL, 'medium', 0),
(18, 4, 'نىنس', 'تىست', 'ىستنى', NULL, '2025-10-14 18:43:54', NULL, 'medium', 0),
(19, 4, 'ة', 'ت', 'ت', NULL, '2025-10-14 19:24:16', NULL, 'medium', 0),
(20, 4, 'تارارا', 'تىتلا', 'االااتلا', NULL, '2025-10-14 19:36:47', NULL, 'medium', 0),
(21, 4, 'j', 'h', 'j', NULL, '2025-10-14 19:39:58', NULL, 'medium', 0),
(22, 17, 'mj', 'j', 'kj', NULL, '2025-10-16 20:14:33', NULL, 'medium', 0),
(23, 17, 'jjj', ',', 'm', NULL, '2025-10-16 20:18:48', NULL, 'medium', 0),
(24, 1, 'jjj', 'ل', 'رلر', NULL, '2025-10-16 23:42:07', NULL, 'medium', 0),
(25, 1, 'نتا', 'رلا', 'رلا', NULL, '2025-10-17 19:13:24', NULL, 'medium', 0),
(26, 18, 'ffff', 'tggt', 'ggrgrg', NULL, '2025-10-18 16:00:53', NULL, 'medium', 0),
(27, 1, 'ةىى', 'ىة', 'ةة ة', NULL, '2025-10-18 21:38:29', NULL, 'medium', 0),
(28, 18, 'b', 'bb', 'b  n', NULL, '2025-10-18 23:48:25', NULL, 'medium', 0),
(29, 1, 'bbjj', 'jbj', 'nbnbm', NULL, '2025-10-19 16:31:55', NULL, 'medium', 0),
(30, 1, 'اا', 'm', 'nn', NULL, '2025-10-19 18:01:39', NULL, 'low', 0),
(31, 18, 'ى', 'n', 'n', NULL, '2025-10-19 18:11:52', NULL, 'low', 0),
(32, 20, 'ii', 'mm', 'kn', NULL, '2025-10-19 18:59:00', NULL, 'medium', 0),
(33, 20, 'hhhhhh', 'hhhhhhhhhh', 'hhhhhhhhh', NULL, '2025-10-19 19:05:20', NULL, 'low', 0),
(34, 18, 'kknk', 'knknk', 'nkn', NULL, '2025-10-19 19:12:37', NULL, 'low', 0),
(35, 20, 'jjj', 'tggt', 'jjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjjj', NULL, '2025-10-19 20:21:19', NULL, 'low', 0),
(36, 1, 'ggggggggg', 'ggggggggg', 'vvvvvvvvvvvv', NULL, '2025-10-19 21:19:23', NULL, 'low', 0),
(37, 20, 'jjj', 'jbj', 'jbj', NULL, '2025-10-19 21:38:24', NULL, 'medium', 1),
(38, 20, 'ى', 'kkkkkkkkkkkkkkkkkkk', 'kkkkkkkkkkkkkkkkkkkk', NULL, '2025-10-19 21:38:51', NULL, 'low', 2),
(39, 1, 'jjjh', 'hhhhhhhhhh', 'vvvvvvvvv', NULL, '2025-10-19 22:22:17', NULL, 'low', 1),
(40, 18, 'jjj', 'jjj', 'jnnj', NULL, '2025-10-19 22:46:11', NULL, 'low', 1),
(41, 18, 'jjjjjjjjjjjjjjjjjjj', 'lllllllllllllllllll', 'kkkkkkkkkkkkkkkkkkkkkkkkkk', NULL, '2025-10-19 22:52:21', NULL, 'low', 2),
(42, 20, 'nnnnnnnnnnnnnnnnnnnnnnnnnnnnnnnnnnnnn', '33333333333333333', 'ddddddddddddd', NULL, '2025-10-19 22:56:33', NULL, 'low', 3),
(43, 1, 'nnnnnnnnnnnnnnnnnnnnnnnnnnnnnnnnnnnnn', '33333333333333333', 'ddddddddddddd', NULL, '2025-10-19 23:03:29', NULL, 'low', 2);

-- --------------------------------------------------------

--
-- بنية الجدول `request_approvals`
--

CREATE TABLE `request_approvals` (
  `approval_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `status` enum('pending','approved') DEFAULT 'approved',
  `approval_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `part_details_sent` tinyint(1) DEFAULT 0,
  `part_details_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `request_approvals`
--

INSERT INTO `request_approvals` (`approval_id`, `request_id`, `seller_id`, `status`, `approval_date`, `part_details_sent`, `part_details_id`) VALUES
(1, 11, 4, 'approved', '2025-10-05 22:11:42', 0, NULL),
(2, 11, 16, 'approved', '2025-10-05 22:13:15', 0, NULL),
(3, 9, 16, 'approved', '2025-10-06 17:27:53', 0, NULL),
(4, 10, 16, 'approved', '2025-10-06 17:40:10', 0, NULL),
(5, 8, 16, 'approved', '2025-10-06 17:47:17', 0, NULL),
(6, 7, 16, 'approved', '2025-10-06 18:02:25', 0, NULL),
(7, 6, 16, 'approved', '2025-10-06 18:04:39', 0, NULL),
(8, 3, 16, 'approved', '2025-10-06 18:05:00', 0, NULL),
(9, 4, 16, 'approved', '2025-10-06 18:05:39', 0, NULL),
(10, 17, 1, 'approved', '2025-10-14 18:30:13', 0, NULL),
(11, 18, 4, 'approved', '2025-10-14 18:44:58', 0, NULL),
(12, 1, 4, 'approved', '2025-10-14 19:05:19', 0, NULL),
(13, 19, 4, 'approved', '2025-10-14 19:31:13', 0, NULL),
(14, 20, 4, 'approved', '2025-10-14 19:36:57', 0, NULL),
(15, 21, 4, 'approved', '2025-10-14 19:49:41', 0, NULL),
(16, 23, 1, 'approved', '2025-10-16 20:40:03', 0, NULL),
(17, 16, 1, 'approved', '2025-10-16 20:41:38', 0, NULL),
(18, 15, 1, 'approved', '2025-10-16 20:41:47', 0, NULL),
(19, 22, 1, 'approved', '2025-10-16 21:45:39', 0, NULL),
(20, 24, 1, 'approved', '2025-10-17 15:36:05', 0, NULL),
(21, 20, 1, 'approved', '2025-10-17 17:15:10', 0, NULL),
(22, 25, 1, 'approved', '2025-10-17 19:13:43', 0, NULL),
(23, 26, 1, 'approved', '2025-10-18 17:44:47', 0, NULL),
(24, 21, 1, 'approved', '2025-10-18 20:38:54', 0, NULL),
(25, 19, 1, 'approved', '2025-10-18 20:39:40', 0, NULL),
(26, 27, 1, 'approved', '2025-10-18 22:25:18', 0, NULL),
(27, 28, 19, 'approved', '2025-10-18 23:48:59', 0, NULL),
(28, 28, 1, 'approved', '2025-10-18 23:51:44', 0, NULL),
(29, 29, 1, 'approved', '2025-10-19 16:32:32', 0, NULL),
(30, 29, 19, 'approved', '2025-10-19 16:33:53', 0, NULL),
(31, 32, 1, 'approved', '2025-10-19 18:59:43', 0, NULL),
(32, 32, 4, 'approved', '2025-10-19 19:11:07', 0, NULL),
(33, 32, 19, 'approved', '2025-10-19 19:14:30', 0, NULL),
(34, 37, 19, 'approved', '2025-10-19 21:40:15', 0, NULL),
(35, 37, 1, 'approved', '2025-10-19 21:41:55', 0, NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `responses`
--

CREATE TABLE `responses` (
  `response_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `response_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `account_type` enum('seller','buyer') NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `contact` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `city` varchar(100) DEFAULT 'غير محدد',
  `user_type` enum('buyer','seller') DEFAULT 'buyer',
  `is_online` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`user_id`, `account_type`, `username`, `email`, `fullname`, `contact`, `password`, `created_at`, `city`, `user_type`, `is_online`) VALUES
(1, 'seller', 'vi.ll03', 'alkmalymhmwd24@gmail.com', 'محمود ', 'مممم', '$2y$10$iXU7tCdllvDV3gQXj1yDj.rSgyfgcPrzPZO9JEs/zTssRzgW6nsBS', '2025-10-03 11:50:38', 'غير محدد', 'buyer', 0),
(3, '', 'vi.', 'alkmalymhmwd2@gmail.com', 'محمو', 'ممم', '$2y$10$kiH6kv8dJ7LhfoCKdwAbxuoyzDfsJTRmx9c6xLK0vGsrRMTXfbbcC', '2025-10-03 12:07:17', 'غير محدد', 'buyer', 0),
(4, 'seller', 'mm', 'alkmalymhmwd25@gmail.com', 'محمد', 'ممم', '$2y$10$qmRQCKxLWY9EMCTmMK6eieEvVyJIcySs3o52CnoNYGbrJAuCFj11q', '2025-10-03 12:22:37', 'غير محدد', 'buyer', 0),
(5, 'buyer', 'm', 'alkmalymhmwd5@gmail.com', 'محمد', 'ممم', '$2y$10$s.1awlTUgI2IahH.8DQIv.WbOF5ll3KyPxBPduOtUVXoq6JxgXh/C', '2025-10-03 12:31:34', 'غير محدد', 'buyer', 0),
(6, 'seller', 'mmmmm', 'alkmalymhmwd23@gmail.com', 'محمود سعيد', 'نننننننن', '$2y$10$Qzg.QrZMk1eErZSAhEzLdOv3XX8ptFmRNEyPI6dpJVSzhSFXSSmSO', '2025-10-03 13:01:10', 'غير محدد', 'buyer', 0),
(7, '', 'h', 'alkmalymhmwd55@gmail.com', 'محمد', 'ممم', '$2y$10$GaEuOOh06uL/3Pr7yXnKCeIvhKG0NVZFcSOoB2JgXzt.OL.2vG3Du', '2025-10-03 14:10:38', 'غير محدد', 'buyer', 0),
(8, 'buyer', 'jjjj', 'alkmalymhmwd555@gmail.com', 'محمد', 'ممم', '$2y$10$bU9tLVZGjSxAr6SNvCY.ketgqEESsOE7ClYrB9z5HctBOfM.HdWo2', '2025-10-03 14:12:26', 'غير محدد', 'buyer', 0),
(9, '', 'jbhvh', 'alkmalymhmwd557@gmail.com', 'محمد', 'ممم', '$2y$10$2RzsbHNG2dWDoZva5BiWsuCYL6ZTVU8h5ttRIiTzogfLkHnJqdMoO', '2025-10-03 14:35:28', 'غير محدد', 'buyer', 0),
(10, '', 'j', 'alkmalymhmwd558@gmail.com', 'محمد', 'ممم', '$2y$10$GRwhN716JJBkNe./NzxeluI5gS31YbemW8J7W9aZZrk9/CNTI3vIe', '2025-10-03 14:38:17', 'غير محدد', 'buyer', 0),
(11, 'seller', 'jj', 'alkmalymhmwd559@gmail.com', 'محمد', 'ممم', '$2y$10$p8MKNyJcUuCkcjZkL1bIvutEr7Q6nsfckcYGYgbb.nIRmdghzUyUq', '2025-10-03 14:40:20', 'غير محدد', 'buyer', 0),
(12, 'buyer', 'ةشاةخعي', 'alkmalymhmwd9@gmail.com', 'محمد', 'ممم', '$2y$10$yRJbYkgp1UMNy3fFd1dQgejlNXPoCOKeuxKp4tiGdausRQKyi1j7u', '2025-10-03 20:05:27', 'غير محدد', 'buyer', 0),
(13, 'seller', 'vi.ll0322', 'alkmalymhmwd10@gmail.com', 'محمد', 'ممم', '$2y$10$rJE6Sg6eOwa5l6kNVva69uHMSvhtoSp2L0vsc5mVU4fq6d5c31B3O', '2025-10-03 20:15:20', 'غير محدد', 'buyer', 0),
(14, 'buyer', 'alkmalymhmwd25@gmail.com', 'alkmalymhmwd4@gmail.com', 'محمد', '776585411', '$2y$10$Eqq4vXntl8dwNlBM3S8HQ.zo1TFzMi6tdljXfXMt6sGS6fUKhdiIa', '2025-10-04 19:50:08', 'غير محدد', 'buyer', 0),
(15, 'buyer', 'nbgjnk', 'alkmalymhmwd99@gmail.com', 'jhjh', '9999999999', '$2y$10$ziM2lGTRAiANooKp.0Iy7O59QQ43HJBSLrdpM0O.xUQ2bCMvSkvBO', '2025-10-05 15:18:03', 'غير محدد', 'buyer', 0),
(16, 'seller', 'mmmh', 'alkmalymhmwd57@gmail.com', 'محممممم', '0990989000', '$2y$10$3efY5OBTPA4lbrQaZ7TZiOYLlb5Vh/52xTdSNC3S58RMlrraH32xa', '2025-10-05 21:53:24', 'غير محدد', 'buyer', 0),
(17, 'buyer', 'nn', 'alkmalim1@gmail.com', 'مممم', '8899756789', '$2y$10$MLHEfQCdsRDZLvgKuDlB1eMV5HzgYKX2f905anYrVLr4PdYYWZwZe', '2025-10-14 17:25:40', 'غير محدد', 'buyer', 0),
(18, 'buyer', 'mkl', 'user1@gmail.com', 'ايمن', '09876543', '$2y$10$D/fU0uLzZWxODAe0YeHhSuczx7DYBsJ76s/XQ/7Vj2aJHOyJOw8MC', '2025-10-17 00:01:57', 'غير محدد', 'buyer', 0),
(19, 'seller', 'hkhk', 'user2@gmail.com', 'kklj', '098765', '$2y$10$fWggxf6FD91/affT9.dWtuaV2jI6N87WWSULNBeEZLgcw3TBIa2X2', '2025-10-17 00:03:31', 'غير محدد', 'buyer', 0),
(20, 'buyer', 'mmmmmm', 'user5@gmail.com', 'ه', '9876543', '$2y$10$YjNLl5JA26cJS.bz418/eeeovlNBWTUn6rcKEN6RUbxOq6dz09nOC', '2025-10-19 18:58:33', 'غير محدد', 'buyer', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`conversation_id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `buyer_id` (`buyer_id`),
  ADD KEY `seller_id` (`seller_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `conversation_id` (`conversation_id`),
  ADD KEY `sender_id` (`sender_id`);

--
-- Indexes for table `offers`
--
ALTER TABLE `offers`
  ADD PRIMARY KEY (`offer_id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `seller_id` (`seller_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `buyer_id` (`buyer_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `part_details`
--
ALTER TABLE `part_details`
  ADD PRIMARY KEY (`detail_id`),
  ADD KEY `buyer_id` (`buyer_id`),
  ADD KEY `idx_part_details_request` (`request_id`),
  ADD KEY `idx_part_details_seller` (`seller_id`),
  ADD KEY `idx_part_details_status` (`status`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `seller_id` (`seller_id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`rating_id`),
  ADD UNIQUE KEY `unique_rating_per_request` (`request_id`,`buyer_id`),
  ADD KEY `idx_seller_id` (`seller_id`),
  ADD KEY `idx_buyer_id` (`buyer_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_rating` (`rating`);

--
-- Indexes for table `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `buyer_id` (`buyer_id`);

--
-- Indexes for table `request_approvals`
--
ALTER TABLE `request_approvals`
  ADD PRIMARY KEY (`approval_id`),
  ADD UNIQUE KEY `unique_approval` (`request_id`,`seller_id`),
  ADD KEY `seller_id` (`seller_id`),
  ADD KEY `part_details_id` (`part_details_id`);

--
-- Indexes for table `responses`
--
ALTER TABLE `responses`
  ADD PRIMARY KEY (`response_id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `seller_id` (`seller_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `conversation_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `message_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `offers`
--
ALTER TABLE `offers`
  MODIFY `offer_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `part_details`
--
ALTER TABLE `part_details`
  MODIFY `detail_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `rating_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `requests`
--
ALTER TABLE `requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `request_approvals`
--
ALTER TABLE `request_approvals`
  MODIFY `approval_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `responses`
--
ALTER TABLE `responses`
  MODIFY `response_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `conversations_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`request_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversations_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversations_ibfk_3` FOREIGN KEY (`seller_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- قيود الجداول `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`conversation_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- قيود الجداول `offers`
--
ALTER TABLE `offers`
  ADD CONSTRAINT `offers_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`request_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `offers_ibfk_2` FOREIGN KEY (`seller_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- قيود الجداول `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- قيود الجداول `part_details`
--
ALTER TABLE `part_details`
  ADD CONSTRAINT `part_details_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`request_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `part_details_ibfk_2` FOREIGN KEY (`seller_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `part_details_ibfk_3` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- قيود الجداول `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- قيود الجداول `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`request_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ratings_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ratings_ibfk_3` FOREIGN KEY (`seller_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ratings_ibfk_4` FOREIGN KEY (`seller_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ratings_ibfk_5` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ratings_ibfk_6` FOREIGN KEY (`request_id`) REFERENCES `requests` (`request_id`) ON DELETE CASCADE;

--
-- قيود الجداول `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- قيود الجداول `request_approvals`
--
ALTER TABLE `request_approvals`
  ADD CONSTRAINT `request_approvals_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`request_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `request_approvals_ibfk_2` FOREIGN KEY (`seller_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `request_approvals_ibfk_3` FOREIGN KEY (`part_details_id`) REFERENCES `part_details` (`detail_id`);

--
-- قيود الجداول `responses`
--
ALTER TABLE `responses`
  ADD CONSTRAINT `responses_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`request_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `responses_ibfk_2` FOREIGN KEY (`seller_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
