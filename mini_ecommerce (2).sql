-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 26 نوفمبر 2026 الساعة 15:10
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mini_ecommerce`
--

-- --------------------------------------------------------

--
-- بنية الجدول `cart_items`
--

CREATE TABLE `cart_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL
) ;

-- --------------------------------------------------------

--
-- بنية الجدول `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `coupons`
--

CREATE TABLE `coupons` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `type` enum('fixed','percentage') NOT NULL,
  `value` decimal(10,2) NOT NULL,
  `min_order_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `coupons`
--

INSERT INTO `coupons` (`id`, `code`, `type`, `value`, `min_order_total`, `starts_at`, `ends_at`, `is_active`) VALUES
(1, 'WELCOME10', 'percentage', 15.00, 100.00, '2026-11-25 00:00:00', '2027-12-31 23:59:59', 1);

-- --------------------------------------------------------

--
-- بنية الجدول `idempotency_records`
--

CREATE TABLE `idempotency_records` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `key` varchar(255) NOT NULL,
  `request_hash` varchar(64) NOT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `status` varchar(30) NOT NULL,
  `response_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`response_json`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `idempotency_records`
--

INSERT INTO `idempotency_records` (`user_id`, `key`, `request_hash`, `order_id`, `status`, `response_json`, `created_at`) VALUES
(1, 'order-test1', 'd31df92a6cf1c4d4a6cf760178ae9906a69b4e8e345b25fbd7277cfcbf2bd8dc', 4, 'completed', '{\"message\":\"Order created successfully\",\"order_id\":4,\"subtotal\":30000,\"discount\":0,\"coupon_id\":null,\"total_price\":30000,\"status\":\"pending\",\"items\":[{\"product_id\":2,\"quantity\":10,\"price\":3000}]}', '2026-11-25 20:24:37'),
(1, 'order-test5', 'f2e4445ff5ea8929824aafc8f3636d3a32dc07f2bac0fa76acbc54510dcf2ecf', 6, 'completed', '{\"message\":\"Order created successfully\",\"order_id\":6,\"subtotal\":3000,\"discount\":0,\"coupon_id\":null,\"total_price\":3000,\"status\":\"pending\",\"items\":[{\"product_id\":2,\"quantity\":1,\"price\":3000}]}', '2026-11-25 22:45:37'),
(2, 'order-test2', '32e6da9f25692318df08345ed1ae037b83da2fe641675a25cdeb652350f53a95', 5, 'completed', '{\"message\":\"Order created successfully\",\"order_id\":5,\"subtotal\":3000,\"discount\":450,\"coupon_id\":1,\"total_price\":2550,\"status\":\"pending\",\"items\":[{\"product_id\":3,\"quantity\":1,\"price\":3000}]}', '2026-11-25 20:40:52');

-- --------------------------------------------------------

--
-- بنية الجدول `orders`
--

CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `total_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','confirmed','processing','shipped','delivered','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `coupon_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `total_price`, `status`, `created_at`, `subtotal`, `discount`, `coupon_id`) VALUES
(1, 1, 1000.00, 'delivered', '2026-10-20 16:26:51', 0.00, 0.00, NULL),
(2, 1, 2000.00, 'cancelled', '2026-10-21 16:41:19', 0.00, 0.00, NULL),
(3, 1, 2000.00, 'cancelled', '2026-10-21 18:10:04', 0.00, 0.00, NULL),
(4, 1, 30000.00, 'cancelled', '2026-11-25 20:24:37', 30000.00, 0.00, NULL),
(5, 2, 2550.00, 'delivered', '2026-11-25 20:40:52', 3000.00, 450.00, 1),
(6, 1, 3000.00, 'shipped', '2026-11-25 22:45:37', 3000.00, 0.00, NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `order_items`
--

CREATE TABLE `order_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `line_total` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `unit_price`, `line_total`) VALUES
(1, 1, 2, 1, 1000.00, 0.00),
(2, 2, 2, 2, 1000.00, 0.00),
(3, 3, 2, 2, 1000.00, 0.00),
(4, 4, 2, 10, 3000.00, 30000.00),
(5, 5, 3, 1, 3000.00, 3000.00),
(6, 6, 2, 1, 3000.00, 3000.00);

-- --------------------------------------------------------

--
-- بنية الجدول `order_status_history`
--

CREATE TABLE `order_status_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `actor_id` int(10) UNSIGNED NOT NULL,
  `from_status` varchar(50) DEFAULT NULL,
  `to_status` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `order_status_history`
--

INSERT INTO `order_status_history` (`id`, `order_id`, `actor_id`, `from_status`, `to_status`, `created_at`) VALUES
(1, 4, 1, NULL, 'pending', '2026-11-25 20:24:37'),
(2, 5, 2, NULL, 'pending', '2026-11-25 20:40:52'),
(3, 1, 1, 'pending', 'shipped', '2026-11-25 20:56:50'),
(4, 1, 1, '', 'shipped', '2026-11-25 21:10:59'),
(5, 1, 1, '', 'shipped', '2026-11-25 21:12:29'),
(6, 1, 1, '', 'shipped', '2026-11-25 21:12:46'),
(7, 1, 1, 'pending', 'shipped', '2026-11-25 21:51:01'),
(8, 1, 1, 'shipped', 'delivered', '2026-11-25 21:52:13'),
(9, 5, 1, 'pending', 'confirmed', '2026-11-25 22:09:12'),
(10, 5, 1, 'confirmed', 'shipped', '2026-11-25 22:09:48'),
(11, 5, 1, 'shipped', 'delivered', '2026-11-25 22:10:22'),
(12, 4, 1, 'pending', 'cancelled', '2026-11-25 22:13:28'),
(13, 3, 1, 'pending', 'cancelled', '2026-11-25 22:21:19'),
(14, 6, 1, NULL, 'pending', '2026-11-25 22:45:37'),
(15, 6, 1, 'pending', 'confirmed', '2026-11-25 22:47:06'),
(16, 6, 1, 'confirmed', 'shipped', '2026-11-25 22:47:43'),
(17, 2, 1, 'pending', 'cancelled', '2026-11-25 23:02:17');

-- --------------------------------------------------------

--
-- بنية الجدول `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `stock`, `category_id`, `is_active`) VALUES
(2, 'iphone 14', 'iphone', 3000.00, 13, NULL, 1),
(3, 'Wireless Mouse', 'Ergonomic wireless mouse with USB receiver.', 30.00, 19, NULL, 1);

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Ahmad Test', 'ahmad.test@example.com', '$2y$10$IV75HuzbuzTq.EUTPtR.hu3rCygtmE.tWvMHcS.fURVsSMADrCPku', 'admin', '2026-10-12 14:52:38'),
(2, 'Nour', 'Nour@gmail.com', '$2y$10$WXaitKg3NQBGSf/zaq7b8.2f5NcBUVKq5CIVSxupgrkqXGgVdiQra', 'customer', '2026-11-25 15:19:51');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cart_user_product` (`user_id`,`product_id`),
  ADD KEY `fk_cart_product` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `idempotency_records`
--
ALTER TABLE `idempotency_records`
  ADD PRIMARY KEY (`user_id`,`key`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_orders_coupon` (`coupon_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `order_status_history`
--
ALTER TABLE `order_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_products_category` (`category_id`);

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
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `order_status_history`
--
ALTER TABLE `order_status_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `idempotency_records`
--
ALTER TABLE `idempotency_records`
  ADD CONSTRAINT `idempotency_records_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `idempotency_records_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- قيود الجداول `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- قيود الجداول `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- قيود الجداول `order_status_history`
--
ALTER TABLE `order_status_history`
  ADD CONSTRAINT `order_status_history_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `order_status_history_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- قيود الجداول `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
