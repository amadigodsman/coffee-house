-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 03, 2026 at 02:10 PM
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
-- Database: `coffee`
--

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `username`, `ip_address`, `attempt_time`) VALUES
(10, '', '::1', '2026-07-26 19:30:50'),
(11, '', '::1', '2026-07-26 19:30:59'),
(12, '', '::1', '2026-07-26 19:31:08'),
(13, '', '::1', '2026-07-26 19:31:13'),
(14, '', '::1', '2026-07-26 19:31:23');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_number` varchar(255) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `customer_name` varchar(200) NOT NULL,
  `customer_email` varchar(255) NOT NULL,
  `customer_phone` varchar(25) NOT NULL,
  `customer_address` text NOT NULL,
  `payment_method` varchar(255) NOT NULL DEFAULT 'cash',
  `special_instructions` text NOT NULL,
  `status` enum('pending','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_number`, `total_amount`, `customer_name`, `customer_email`, `customer_phone`, `customer_address`, `payment_method`, `special_instructions`, `status`, `created_at`) VALUES
(1, 2, 'CH2026041010C560', 5000.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'amadigodsman49@gmail.com', 'cash', '', 'pending', '2026-04-10 11:12:33'),
(2, 2, 'CH20260410CC893C', 5000.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'amadigodsman49@gmail.com', 'cash', '', 'pending', '2026-04-10 11:12:44'),
(3, 2, 'CH20260410C2C8E2', 5000.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'amadigodsman49@gmail.com', 'card', '', 'pending', '2026-04-10 11:13:00'),
(4, 2, 'CH202604158BF8FA', 2300.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'card', '', 'pending', '2026-04-15 15:04:56'),
(5, 2, 'CH2026041590B0F1', 2300.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'cash', '', 'pending', '2026-04-15 15:05:13'),
(6, 2, 'CH202604154EC8F3', 2300.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'cash', '', 'pending', '2026-04-15 15:05:40'),
(7, 2, 'CH20260415DB1E52', 2300.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'cash', '', 'pending', '2026-04-15 15:06:21'),
(8, 2, 'CH2026052176648E', 5400.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'cash', '', 'pending', '2026-05-21 09:53:59'),
(9, 2, 'ORD-20260628-9156', 6800.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'bank_transfer', '', 'pending', '2026-06-28 13:20:21'),
(10, 2, 'ORD-20260628-2660', 6800.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'cash_on_delivery', '', 'pending', '2026-06-28 13:20:38'),
(11, 2, 'ORD-20260628-9055', 6800.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'cash_on_delivery', '', 'pending', '2026-06-28 13:20:56'),
(12, 2, 'ORD-20260628-3842', 6800.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'bank_transfer', '', 'pending', '2026-06-28 13:24:11'),
(13, 2, 'ORD-20260628-4680', 2000.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'cash_on_delivery', '', 'pending', '2026-06-28 13:26:12'),
(14, 2, 'ORD-20260628-2070', 2000.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'cash_on_delivery', '', 'pending', '2026-06-28 13:26:34'),
(15, 2, 'ORD-20260628-1525', 2000.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'card_payment', '', 'pending', '2026-06-28 13:28:51'),
(16, 2, 'ORD-20260628-1457', 2100.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'card_payment', '', 'processing', '2026-06-28 13:46:01'),
(17, 2, 'ORD-20260628-1454', 2500.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'bank_transfer', '', 'processing', '2026-06-28 13:59:23'),
(18, 2, 'ORD-20260628-1144', 2500.00, 'amadi Godsman', 'amadigodsman49@gmail.com', '09157029082', 'no 1 freezone umuelele', 'card_payment', '', 'processing', '2026-06-28 14:00:34'),
(19, 3, 'ORD-20260707-1611', 2500.00, 'amadi Godsman', '', '09057029082', 'no 1 freezone', 'cash_on_delivery', '', 'pending', '2026-07-07 12:52:55'),
(20, 3, 'ORD-20260707-4726', 4500.00, 'amadi Godsman', '', '09057029082', 'no 1 freezone', 'cash_on_delivery', '', 'pending', '2026-07-07 13:00:36'),
(21, 2, 'ORD-20260718-7709', 6500.00, 'amadi Godsman', '', '09157029082', 'no 1 freezone umuelele', 'cash_on_delivery', '', 'pending', '2026-07-18 16:59:24');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(200) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `quantity`, `price`) VALUES
(1, 1, 1, 'Espresso', 3, 1500.00),
(2, 2, 1, 'Espresso', 3, 1500.00),
(3, 3, 1, 'Espresso', 3, 1500.00),
(4, 4, 4, 'Cold Brew', 1, 1800.00),
(5, 5, 4, 'Cold Brew', 1, 1800.00),
(6, 6, 4, 'Cold Brew', 1, 1800.00),
(7, 7, 4, 'Cold Brew', 1, 1800.00),
(8, 8, 4, 'Cold Brew', 3, 1800.00),
(9, 9, 4, 'Cold Brew', 2, 1800.00),
(10, 9, 8, 'Americano', 2, 1600.00),
(11, 10, 4, 'Cold Brew', 2, 1800.00),
(12, 10, 8, 'Americano', 2, 1600.00),
(13, 11, 4, 'Cold Brew', 2, 1800.00),
(14, 11, 8, 'Americano', 2, 1600.00),
(15, 12, 4, 'Cold Brew', 2, 1800.00),
(16, 12, 8, 'Americano', 2, 1600.00),
(17, 13, 1, 'Espresso', 1, 1500.00),
(18, 14, 1, 'Espresso', 1, 1500.00),
(19, 15, 1, 'Espresso', 1, 1500.00),
(20, 16, 8, 'Americano', 1, 1600.00),
(21, 17, 7, 'Iced Latte', 1, 2000.00),
(22, 18, 7, 'Iced Latte', 1, 2000.00),
(23, 19, 2, 'Cappuccino', 1, 2000.00),
(24, 20, 2, 'Cappuccino', 2, 2000.00),
(25, 21, 7, 'Iced Latte', 1, 2000.00),
(26, 21, 16, 'cheese', 1, 4500.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(500) NOT NULL DEFAULT '''https://images.unsplash.com/photo-1509042239860-f550ce710b93''',
  `category` varchar(255) NOT NULL DEFAULT '''cofee''',
  `stock` int(255) NOT NULL DEFAULT 999,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `image`, `category`, `stock`, `is_available`, `created_at`, `updated_at`) VALUES
(1, 'Espresso', 'Rich and bold single shot of pure coffee perfection. Made with premium Arabica beans.', 1500.00, 'https://images.unsplash.com/photo-1510707577719-ae7c14805e3a', 'Hot Coffee', 987, 1, '2026-04-10 11:03:32', '2026-04-10 11:03:32'),
(2, 'Cappuccino', 'Espresso with steamed milk and a layer of velvety foam. A classic Italian favorite.', 2000.00, 'https://images.unsplash.com/photo-1534778101976-62847782c213', 'Hot Coffee', 996, 1, '2026-04-10 11:03:32', '2026-04-10 11:03:32'),
(3, 'Latte', 'Smooth espresso with steamed milk and light foam. Creamy and delicious.', 2200.00, 'https://images.unsplash.com/photo-1561882468-9110e03e0f78', 'Hot Coffee', 999, 1, '2026-04-10 11:03:32', '2026-04-10 11:03:32'),
(4, 'Cold Brew', 'Slow-steeped for 20 hours for a smooth, rich flavor. Served over ice.', 1800.00, 'https://images.unsplash.com/photo-1517959105821-eaf2591984ca', 'Cold Coffee', 984, 1, '2026-04-10 11:03:32', '2026-04-10 11:03:32'),
(5, 'Mocha', 'Espresso with chocolate, steamed milk, and whipped cream. A chocolate lover\'s dream.', 2500.00, 'https://images.unsplash.com/photo-1572442388796-11668a67e53d', 'Specialty', 999, 1, '2026-04-10 11:03:32', '2026-04-10 11:03:32'),
(6, 'Caramel Macchiato', 'Vanilla syrup, steamed milk, espresso, and caramel drizzle. Sweet and indulgent.', 2800.00, 'https://images.unsplash.com/photo-1485808191679-5f86510681a2', 'Specialty', 999, 1, '2026-04-10 11:03:32', '2026-04-10 11:03:32'),
(7, 'Iced Latte', 'Chilled espresso with cold milk over ice. Refreshing and energizing.', 2000.00, 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?q=80&w=869&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D', 'Cold Coffee', 996, 1, '2026-04-10 11:03:32', '2026-04-10 11:03:32'),
(8, 'Americano', 'Espresso shots topped with hot water. Simple and strong.', 1600.00, 'https://images.unsplash.com/photo-1551030173-122aabc4489c', 'Hot Coffee', 990, 1, '2026-04-10 11:03:32', '2026-04-10 11:03:32'),
(9, 'Chai Tea Latte', 'Spiced black tea blended with steamed milk. Comforting and aromatic.', 2300.00, 'https://images.unsplash.com/photo-1576092768241-dec231879fc3', 'Tea', 76, 1, '2026-04-10 11:03:32', '2026-04-10 11:03:32'),
(10, 'Croissant', 'Buttery, flaky French pastry. Perfect with your morning coffee.', 1200.00, 'https://images.unsplash.com/photo-1555507036-ab1f4038808a', 'Pastries', 999, 1, '2026-04-10 11:03:32', '2026-04-10 11:03:32'),
(11, 'Blueberry Muffin', 'Freshly baked muffin packed with blueberries. A delightful treat.', 1000.00, 'https://images.unsplash.com/photo-1557925923-33b27f891f88', 'Pastries', 999, 1, '2026-04-10 11:03:32', '2026-04-10 11:03:32'),
(12, 'Green Tea', 'Premium Japanese green tea. Light and refreshing.', 1000.00, 'https://images.unsplash.com/photo-1627435601361-ec25f5b1d0e5', 'Tea', 999, 1, '2026-04-10 11:03:32', '2026-04-10 11:03:32'),
(15, 'cheese', 'Freshly baked cheese. perfect with your cofee', 7500.00, 'uploads/products/1776773681_69e76a314a8d8.webp', 'Pastries', 8, 1, '2026-04-21 12:14:41', '2026-04-21 12:14:41'),
(16, 'cheese', '', 4500.00, 'uploads/products/1778237504_69fdc040f063c.webp', 'Hot Coffee', 9, 1, '2026-05-08 10:51:44', '2026-05-08 10:51:44');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(200) NOT NULL,
  `email` varchar(200) NOT NULL,
  `password` varchar(200) NOT NULL,
  `full_name` varchar(200) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` varchar(255) NOT NULL,
  `role` enum('user','admin','','') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  `remember_token` varchar(255) DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expires` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `phone`, `address`, `role`, `created_at`, `is_active`, `remember_token`, `last_login`, `reset_token`, `reset_token_expires`) VALUES
(1, 'admin', 'admin@coffeehouse.com', '$2y$10$5qgL6mRQdRNcO5T4SMT2l.c8MtewiGzA8fHTJ0739wAVQrrgC/SCG', 'Administrator', '', '', 'admin', '2026-04-10 11:03:32', 1, NULL, '2026-07-18 17:04:39', NULL, NULL),
(2, 'amadi', 'amadigodsman49@gmail.com', '$2y$10$1RVUOTP.OOIYopHIZJD8d.B6m16Vpr/mAFwNPiXnQdgXdZ9DsJ7ju', 'amadi Godsman', '09157029082', 'no 1 freezone umuelele', 'user', '2026-04-10 11:10:13', 1, NULL, '2026-07-18 16:56:46', '83a717b9f98cf9703b5e945949a0468dc627cfb5bedaf59ac3fa294131789aec', '2026-06-29 15:40:33'),
(3, 'big boy', 'amadigodsman@gmail.com', '$2y$10$cClQpb5Wmlco1R9Y3Kbxw.jS3HALsMuxjk7pXqA2d7IMTeHbfhT6i', 'amadi Godsman', '09057029082', '', 'user', '2026-06-28 14:02:41', 1, NULL, '2026-07-18 16:50:05', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_token` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_sessions`
--

INSERT INTO `user_sessions` (`id`, `user_id`, `session_token`, `ip_address`, `user_agent`, `created_at`, `expires_at`, `is_active`) VALUES
(1, 2, 'c00a0b1c06fdef113f2d6ad1621cb2b8787170902abcf277d8dab1ef27392fa3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 21:20:41', '2026-06-27 00:20:41', 1),
(2, 1, 'fd67d92401fcf579b65ef125dc75421f56dc08c07f47d238d897a672d71433eb', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 21:25:35', '2026-06-27 00:25:35', 1),
(3, 2, 'f772bc5f42fe32b4a7489a5a9f35a84abf2ac8d22e746c15216bf19f9a5993da', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 21:25:54', '2026-06-27 00:25:54', 1),
(4, 2, '579da9a5ac6b40fc5df14f27fc53042a0049820f8c1f72e5fc5c19bb7504e0b1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 21:32:47', '2026-06-27 00:32:47', 1),
(5, 1, '96b2f767a7d8d80b42a2c51625e7192b124a4892e7e3b80c5583947bc32af0e4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 21:33:31', '2026-06-27 00:33:31', 1),
(6, 2, '3ca4a95edd346ec94d650fbc391b1d1239e33beb72175bed3cd2ca70de91e094', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 21:41:26', '2026-06-27 00:41:26', 1),
(7, 2, '180a81680c6efd268e7187bbcfdaa5f4b4fa22679eab67a7a04b246e0cd02411', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 21:46:09', '2026-06-27 00:46:09', 1),
(8, 2, '641e13dc848abecb7e99d5a84fcba7f8622b4821d29473a5a30a1a5bedfd8c19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 21:46:32', '2026-06-27 00:46:32', 1),
(9, 2, '27dbe3eef92c9db0e89e034f342f6412182865ccb00f27b8005fabd5875810c8', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 21:46:44', '2026-06-27 00:46:44', 1),
(10, 2, 'ead75ce91c302521de090327c01815e113659079cd1de945665ebf59fc2247ac', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 21:47:32', '2026-06-27 00:47:32', 1),
(11, 2, '4a5308c315883d68ef4e77d41c3794327d883e1941680aa658eabe37b3ebcdc7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 21:47:59', '2026-06-27 00:47:59', 1),
(12, 2, '8e38ec98b7b51c21fe9973a3137e924bde2a2e9c743025f1b57dad2b27a9b6f3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 22:24:10', '2026-06-28 00:24:10', 1),
(13, 2, '5610d73eb86ba1524957cb07fbabb753b7a48764bc09176d51ce2660c5a68cdd', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 22:47:01', '2026-06-28 00:47:01', 1),
(14, 2, 'd56925d87eda975d43558aefa2ff2bca2f0c3782366b7b1ec9241405011f1e74', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 23:29:05', '2026-06-28 01:29:05', 1),
(15, 2, 'e37c0fe51051c4bb76b5616dc1ac528d63f1ce0e38aa3b0ee45ab2cf1d71c495', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-26 23:51:39', '2026-06-28 01:51:39', 1),
(16, 2, 'e6679f875d71db2f727cd2ca6c873adea743d2b43a1480940361e4abdbf3348c', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 12:22:56', '2026-06-29 14:22:56', 1),
(17, 2, 'd706ab9274cc2dac02fa07cef8d3be19e8cfd5bdaadacc1d810258104aaf64bc', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 12:47:47', '2026-06-29 14:47:47', 1),
(18, 2, '0cf33bc2cb0f77468c8f69bd9ff1173ae8dcd64ec797379dd5ba920022bdaba6', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 12:49:28', '2026-06-29 14:49:28', 1),
(19, 1, '4d3f4bb3fd5eba5ced6cbad0e9766dc8d9c8abb86724f60b85566eb4a3f4f761', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 12:50:30', '2026-06-29 14:50:30', 1),
(20, 2, 'b7a9b178871e1c429959b15dd4b6d38cc1820341414b54d4df571e97d1b6a9ff', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 13:03:29', '2026-06-29 15:03:29', 1),
(21, 2, 'db2a4de2b75013d47fd0ad1075867b587ece04cc657489391270d26b09ebfb06', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 13:08:14', '2026-06-29 15:08:14', 1),
(22, 2, '9860cfdb0f49ba1bcce5467baa667a45dbeaaa665c8d525b2d4cb99c68ad90d7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 13:12:34', '2026-06-29 15:12:34', 1),
(23, 3, '880602be2cbd955fa97159d364fff216bc1f5a5694e4b214e99689d1b22d25b0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 14:02:53', '2026-06-29 16:02:53', 1),
(24, 2, '72101a80fe3c8ee5208eb484dcb032f78fe1e5fbf7adf61acb3ca9fd31af37aa', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 14:04:47', '2026-06-29 16:04:47', 1),
(25, 1, 'bdcc24d3fbc900dff6f38fc0bfde34a68020fd6bfcef6b44efe35bfb3903d2fd', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 14:07:15', '2026-06-29 16:07:15', 1),
(26, 3, 'b029b66e66c9c42aa34f4f6cac21103760819d5c148e3acf4750d42a692dd51f', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 14:53:23', '2026-06-29 16:53:23', 1),
(27, 2, '445b0126ac436ae3d95ee43d99b67a66b8e013cc432e6ca2435afffffda87690', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 14:53:40', '2026-06-29 16:53:40', 1),
(28, 1, '4c4cba6aee70c8ff4e3d23c89b281eb3882c7954559d2b23d051bab373e0df80', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 14:55:55', '2026-06-29 16:55:55', 1),
(29, 1, 'a22dae9918fe5cd9e7cce0e7d6fb154fa010f0afd82f39035c807897f494e913', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 15:26:59', '2026-06-29 17:26:59', 1),
(30, 2, 'f3987117de7853fe119691f51db1f5248ac76dd5eeee8a6e478a3bae3d879ee0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 15:29:03', '2026-06-29 17:29:03', 1),
(31, 3, 'f47dd56d04bd9ee2190eef0b437be2f1548bc777d24f2160d0598810be0c0174', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 15:31:27', '2026-06-29 17:31:27', 1),
(32, 3, '07764d3e2b1a94c39d93bdf44119d916f46bd30a4dbc2d7956808ea362627422', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 15:41:29', '2026-06-29 17:41:29', 1),
(33, 2, '920044f3b82a807ba6517018bf7724edc20b5dcf7c09faf7a2804e1baccf71dd', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-28 15:41:56', '2026-06-29 17:41:56', 1),
(34, 3, 'a3efc95d9c940e655b39e35c0cf3d4695c4e39061b2fd58aa21d80f01a37cdd3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-29 10:59:59', '2026-06-30 12:59:59', 1),
(35, 3, 'a8ac2a0b693e2112f33341e40a881edf50fbff2608bd7f4f2d8281b3fa33d299', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-06-29 12:41:33', '2026-06-30 14:41:33', 1),
(36, 3, 'bf2503fbf453c331915e2b9245f64ab503798fd583968a820d1b48971595aee6', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-04 16:54:42', '2026-07-05 18:54:42', 1),
(37, 2, '45f1604f3c489fbe7fa3f5dc61978303418a4e9c0f52648ffb5f5a32653b7172', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-04 16:55:10', '2026-07-05 18:55:10', 1),
(38, 1, '8eb7f7668616cef29ff6893c2dc859c27fb6b10321f31505230ebbc9a08c6525', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-04 17:07:08', '2026-07-05 19:07:08', 1),
(39, 1, '0bc4727d79c67b12d06604da5963b1283f1305fa6368b6673b24c84bafe0e2ca', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-04 17:27:11', '2026-07-05 19:27:11', 1),
(40, 1, '64fe55faa32a6a29eef54d7cfca149aaf2f63ef46ccb45903f424818b8d77504', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-04 17:27:42', '2026-07-05 19:27:42', 1),
(41, 1, 'fbef8e95bda729520b6be9bbfb69f366051e0d1f89021323dbba3c487556cdaf', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 17:14:10', '2026-07-06 19:14:10', 1),
(42, 1, '31b21edd0d127e404eb1d9fd42af0c3b83fb777be04fb3dc6f9638ecbf5772cb', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 17:51:24', '2026-07-06 19:51:24', 1),
(43, 1, '5d9a3072a2b841291011d922aaafeb316a84d4daab26bb85e06240438d41b81c', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 17:52:08', '2026-07-06 19:52:08', 1),
(44, 2, '81f58391890e0ce2e6f3d1dc9ac514a03dd53fd2c8e68a0ab9875a91efd1cab3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 17:52:47', '2026-07-06 19:52:47', 1),
(45, 2, 'a3a3fe2b4f0ddae14a7b8ce4a1eebf064c0a3be0f9b0da69fcb566b0ac402306', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 17:53:01', '2026-07-06 19:53:01', 1),
(46, 2, '87a5da6971fc4dc0679574726d0d309fc677fbaccb8c6144cd862806626c3aa3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 17:55:29', '2026-07-06 19:55:29', 1),
(47, 1, '06279374662a6cc6cf0d28cd2ea015589d73c08c805aa979b36f7759c96c54af', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 17:56:09', '2026-07-06 19:56:09', 0),
(48, 1, '00f5530f32dd57fcaf2d846ade9dedfa3ad028bcc5949f6082fc5f2ff4c42773', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 18:01:14', '2026-07-06 20:01:14', 0),
(49, 1, '86957fcfa31e278ae8fa2ea32cd7ac23ad6bce0e5cef6e6825fe5016e46b9ebf', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 18:01:41', '2026-07-06 20:01:41', 0),
(50, 1, 'bddd0517695f3a508608c9977cbbd55dfc14db159833764dc10abacd5abdd9ef', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 18:11:21', '2026-07-06 20:11:21', 0),
(51, 2, '314b59dacd2f370d39f1c97dfa9cd27834e49453299f526e6ba3598667978c07', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 18:11:45', '2026-07-06 20:11:45', 1),
(52, 1, 'dc0d5297f7211edb084159ba58daba2b4722f148e303e742a858079c2ff05cb3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 21:52:38', '2026-07-06 23:52:38', 0),
(53, 2, '9469030f5a80f6fbde64c7707a245bb66cdae8cf45bd05ec88626d9f3ce16f4f', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0', '2026-07-05 21:56:22', '2026-07-06 23:56:22', 1),
(54, 3, 'd35cdab378418fce992e9cfe92721003bb02782e88ec8bf5eebff208f6c6f25b', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-07-07 12:42:35', '2026-07-08 14:42:35', 1),
(55, 3, '3221714e55edd4cd3b92e18cada97c4146108f6889623fee70fb68fbf26a15c4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-07-07 12:57:31', '2026-07-08 14:57:31', 1),
(56, 1, 'e701b2a7002f20c4ff7370d5980640fc95eea6e254f7539624f174f31962782c', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-07-07 13:06:25', '2026-07-08 15:06:25', 0),
(57, 1, '9375e29e6595b298b84551fed214872ad13fd51ceabcc7b4b03561bc007c0026', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-07-07 13:29:31', '2026-07-08 15:29:31', 1),
(58, 3, '5bc44252731bb5518a69807363a6539361872828cfce5d36ae3af1d906960e53', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:152.0) Gecko/20100101 Firefox/152.0', '2026-07-18 16:50:05', '2026-07-19 18:50:04', 1),
(59, 2, 'c122284837801ab20728200b86411606aeddd310d5fb1c843c98bec8716c4997', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:152.0) Gecko/20100101 Firefox/152.0', '2026-07-18 16:50:40', '2026-07-19 18:50:38', 1),
(60, 2, '5138ffc64293621d8e68997f1f24d2ec082c5334d7f19adf17e09920dfd25e8e', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:152.0) Gecko/20100101 Firefox/152.0', '2026-07-18 16:56:46', '2026-07-19 18:56:46', 1),
(61, 1, '97db1e2dc92e860b02a6e9c4daf6659aaaf4b389b63d5b383715df1e8be7dd5a', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-07-18 17:04:00', '2026-07-19 19:04:00', 1),
(62, 1, '939e8775216d043040b3147b9b70c259902cced09a1aaf0d8c288448853de615', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:152.0) Gecko/20100101 Firefox/152.0', '2026-07-18 17:04:39', '2026-07-19 19:04:38', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_ip` (`ip_address`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `session_token` (`session_token`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `user_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
