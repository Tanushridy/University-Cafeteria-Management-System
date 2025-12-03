-- phpMyAdmin SQL Dump
-- version 5.2.1
-- Host: 127.0.0.1
-- Generation Time: Nov 23, 2025 at 12:00 PM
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
-- Database: `mylittlecafe`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `slug` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`) VALUES
(1, 'Mains', 'mains'),
(2, 'Salads', 'salads'),
(3, 'Sandwiches', 'sandwiches'),
(4, 'Beverages', 'beverages'),
(5, 'Desserts', 'desserts');

-- --------------------------------------------------------

--
-- Table structure for table `discounts`
--

CREATE TABLE `discounts` (
  `id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `description` text DEFAULT NULL,
  `discount_type` enum('percentage','fixed') NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `min_order_value` decimal(10,2) DEFAULT 0.00,
  `applies_to` enum('all','specific') NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `usage_limit` int(11) DEFAULT NULL,
  `current_usage` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `eligible_roles` varchar(100) DEFAULT NULL COMMENT 'Comma-separated list of eligible roles (admin,student,normal,guest) or NULL for all roles',
  `first_order_only` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `discounts`
--

INSERT INTO `discounts` (`id`, `code`, `description`, `discount_type`, `discount_value`, `min_order_value`, `applies_to`, `is_active`, `start_date`, `end_date`, `usage_limit`, `current_usage`, `created_at`, `eligible_roles`, `first_order_only`) VALUES
(5, 'FIRSTORDER15', 'Welcome discount for your first order', 'percentage', 15.00, 0.00, 'all', 1, '2025-03-23 19:53:00', '2025-05-22 19:53:00', 200, 3, '2025-03-23 13:53:57', 'student,normal', 1),
(6, 'SAVE10', 'Save 10% on your order', 'percentage', 10.00, 15.00, 'all', 1, '2025-03-23 19:53:57', '2025-04-06 19:53:57', NULL, 0, '2025-03-23 13:53:57', NULL, 0),
(8, 'DEMO', 'Student Special Discount', 'fixed', 10.00, 0.00, 'specific', 1, '2025-03-26 20:52:00', '2025-03-27 20:53:00', NULL, 0, '2025-03-26 14:53:11', 'student', 0);

-- --------------------------------------------------------

--
-- Table structure for table `discount_foods`
--

CREATE TABLE `discount_foods` (
  `id` int(11) NOT NULL,
  `discount_id` int(11) NOT NULL,
  `food_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `discount_foods`
--

INSERT INTO `discount_foods` (`id`, `discount_id`, `food_id`) VALUES
(9, 8, 8),
(10, 8, 15),
(6, 8, 16),
(8, 8, 18),
(7, 8, 24);

-- --------------------------------------------------------

--
-- Table structure for table `discount_usage`
--

CREATE TABLE `discount_usage` (
  `id` int(11) NOT NULL,
  `discount_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `used_on` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `foods`
--

CREATE TABLE `foods` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `foods`
--

INSERT INTO `foods` (`id`, `name`, `category_id`, `price`, `description`, `image_path`, `is_featured`) VALUES
(1, 'Grilled Chicken Breast', 1, 12.99, 'Herb-marinated chicken breast with roasted vegetables and quinoa', 'uploads/foods/grilled-chicken.jpg', 1),
(2, 'Garden Salad', 2, 8.99, 'Mixed greens, cherry tomatoes, cucumber, carrots with balsamic vinaigrette', 'images/garden-salad.jpg', 0),
(3, 'Special Khichuri', 1, 30.00, 'Traditional khichuri served with egg and pickle', 'uploads/foods/khichuri.jpg', 1),
(4, 'Vegetable Pasta', 1, 11.99, 'Whole wheat pasta with seasonal vegetables and pesto sauce', 'uploads/foods/pasta.jpg', 0),
(6, 'Turkey Club', 3, 10.99, 'Roasted turkey, bacon, lettuce, tomato and mayo on whole grain bread', 'images/turkey-club.jpg', 0),
(7, 'Veggie Wrap', 3, 9.99, 'Hummus, roasted vegetables, mixed greens and feta in a whole wheat wrap', 'images/veggie-wrap.jpg', 0),
(8, 'Chicken Pesto Panini', 3, 11.99, 'Grilled chicken, mozzarella, tomato and pesto sauce on ciabatta bread', 'images/chicken-panini.jpg', 0),
(9, 'Tuna Melt', 3, 10.99, 'Tuna salad with melted cheddar cheese on toasted sourdough bread', 'images/tuna-melt.jpg', 0),
(10, 'Fresh Fruit Smoothies', 4, 5.99, 'Blended fresh fruits with yogurt or almond milk', 'images/smoothie.jpg', 0),
(11, 'Freshly Brewed Coffee', 4, 2.99, 'Locally roasted, organic coffee (regular or decaf)', 'images/coffee.jpg', 0),
(12, 'Herbal Tea Selection', 4, 2.49, 'Various herbal and green tea options available', 'images/tea.jpg', 0),
(13, 'Fresh Squeezed Juice', 4, 4.99, 'Orange, carrot, green, or create your own blend', 'images/juice.jpg', 0),
(14, 'Fresh Fruit Parfait', 5, 4.99, 'Layers of fresh seasonal fruit, Greek yogurt, and granola', 'images/parfait.jpg', 0),
(15, 'Chocolate Brownie', 5, 3.99, 'Rich chocolate brownie made with fair-trade chocolate', 'images/brownie.jpg', 0),
(16, 'Apple Crisp', 5, 4.99, 'Baked local apples with oat crumble topping and cinnamon', 'images/apple-crisp.jpg', 0),
(17, 'Oatmeal Raisin Cookie', 5, 2.99, 'Freshly baked soft oatmeal cookie with raisins and a hint of cinnamon', 'images/cookie.jpg', 0),
(18, 'Caesar Salad', 2, 9.99, 'Romaine lettuce, croutons, parmesan cheese with classic Caesar dressing', 'images/caesar-salad.jpg', 0),
(19, 'Greek Salad', 2, 10.99, 'Cucumber, tomato, red onion, olives, and feta cheese with olive oil dressing', 'images/greek-salad.jpg', 0),
(20, 'Quinoa Power Bowl', 2, 12.99, 'Quinoa, avocado, chickpeas, roasted sweet potatoes and tahini dressing', 'images/quinoa-bowl.jpg', 0),
(23, 'Sada Bhat Platter', 1, 11.00, 'Steamed rice with assorted vegetable mash (bhorta) and lentils', 'uploads/foods/daal_bhat.jpg', 0),
(24, 'Chicken Biriyani', 1, 60.00, 'Aromatic rice dish cooked with tender chicken and spices', 'uploads/foods/biriyani.jpg', 1);

-- --------------------------------------------------------

--
-- Table structure for table `food_reviews`
--

CREATE TABLE `food_reviews` (
  `id` int(11) NOT NULL,
  `food_id` int(11) NOT NULL,
  `reviewer_name` varchar(100) DEFAULT NULL,
  `rating` int(11) NOT NULL,
  `comment` text DEFAULT NULL,
  `date_posted` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `food_reviews` (ANONYMIZED)
--

INSERT INTO `food_reviews` (`id`, `food_id`, `reviewer_name`, `rating`, `comment`, `date_posted`) VALUES
(15, 1, 'Student User', 4, 'Good taste but slightly cold.', '2025-05-12 11:33:44');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','processing','completed','cancelled') DEFAULT 'pending',
  `total_amount` decimal(10,2) NOT NULL,
  `discount_amount` decimal(10,2) DEFAULT 0.00,
  `discount_code` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
-- All Orders are now linked to Anonymized Users
--

INSERT INTO `orders` (`id`, `user_id`, `order_date`, `status`, `total_amount`, `discount_amount`, `discount_code`) VALUES
(1, 1, '2025-03-15 08:30:33', 'completed', 92.94, 0.00, NULL),
(3, 8, '2025-03-17 12:07:06', 'completed', 19.99, 0.00, NULL),
(4, 9, '2025-03-18 18:43:33', 'completed', 32.98, 0.00, NULL),
(5, 3, '2025-03-20 15:26:32', 'pending', 91.93, 0.00, NULL),
(6, 11, '2025-03-21 18:16:55', 'pending', 27.00, 0.00, NULL),
(7, 11, '2025-03-22 19:46:32', 'completed', 28.98, 0.00, NULL),
(24, 13, '2025-03-24 15:32:08', 'pending', 37.37, 6.59, 'FIRSTORDER15'),
(25, 15, '2025-03-26 17:16:15', 'pending', 30.00, 0.00, NULL),
(26, 15, '2025-03-26 17:19:44', 'cancelled', 24.00, 6.00, 'STUDENT20'),
(27, 16, '2025-03-26 17:30:22', 'processing', 20.00, 0.00, NULL),
(28, 17, '2025-03-26 17:46:50', 'pending', 11.99, 0.00, NULL),
(29, 18, '2025-05-12 05:39:43', 'completed', 20.39, 3.60, 'FIRSTORDER15'),
(30, 19, '2025-05-12 15:27:18', 'pending', 9.35, 1.65, 'FIRSTORDER15'),
(31, 19, '2025-05-12 16:14:44', 'pending', 20.00, 0.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `food_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `food_id`, `quantity`, `price`) VALUES
(1, 1, 1, 1, 12.99),
(2, 1, 3, 5, 14.99),
(6, 3, 3, 1, 14.99),
(7, 4, 1, 1, 12.99),
(8, 4, 3, 1, 14.99),
(9, 5, 1, 3, 12.99),
(10, 5, 4, 4, 11.99),
(11, 6, 23, 1, 11.00),
(12, 7, 4, 1, 11.99),
(61, 24, 6, 2, 10.99),
(62, 24, 7, 1, 9.99),
(63, 24, 8, 1, 11.99),
(64, 25, 3, 1, 30.00),
(65, 26, 3, 1, 30.00),
(66, 27, 24, 1, 20.00),
(67, 28, 4, 1, 11.99),
(68, 29, 1, 1, 12.99),
(69, 29, 23, 1, 11.00),
(70, 30, 23, 1, 11.00),
(71, 31, 25, 1, 20.00);

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
-- (Cleared for security)
--

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `rating` int(11) NOT NULL,
  `comment` text DEFAULT NULL,
  `date_posted` date DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews` (ANONYMIZED)
--

INSERT INTO `reviews` (`id`, `name`, `rating`, `comment`, `date_posted`, `email`, `category`, `is_public`) VALUES
(1, 'Michael S.', 5, 'Perfect protein option! The herbs really make this dish stand out.', '2025-02-15', 'mike@example.com', 'Food Quality', 1),
(2, 'Emma J.', 4, 'Fresh ingredients and great dressing. Light but satisfying.', '2025-03-01', 'emma@example.com', 'Food Quality', 1),
(3, 'Alex Thompson', 5, 'The new quinoa bowls are amazing! So glad to see more plant-based options.', '2025-02-28', 'alex@example.com', 'Food Quality', 1),
(4, 'Jamie Rodriguez', 4, 'Service was quick and the staff was very friendly. Food was hot and fresh.', '2025-02-25', 'jamie@example.com', 'Service', 1),
(5, 'Taylor Wilson', 3, 'Good food, but I wish there were more gluten-free dessert options available.', '2025-02-20', 'taylor@example.com', 'Menu Options', 1),
(6, 'Jordan Smith', 5, 'The mobile ordering system is so convenient! No more waiting in long lines.', '2025-02-15', 'jordan@example.com', 'Website/App', 1),
(14, 'Student User 1', 4, 'Delivery was slightly delayed but food was tasty.', '2025-03-15', 'student1@example.com', 'Food Quality', 1),
(22, 'Dessert Lover', 5, 'The brownie is excellent!', '2025-05-12', 'dessert@example.com', 'Cleanliness', 1),
(28, 'Campus Guest', 4, 'Really tasty food at affordable prices.', '2025-05-12', 'guest@example.com', 'Menu Options', 1),
(31, 'Regular Customer', 5, 'My favorite place on campus for lunch.', '2025-09-08', 'regular@example.com', 'Food Quality', 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('admin','student','normal','guest') NOT NULL DEFAULT 'normal'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users` (ANONYMIZED)
-- IDs preserved to maintain Order History integrity
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `phone`, `created_at`, `role`) VALUES
(1, 'user01', 'user01@example.com', '$2y$10$o8PVXIal.rvjepLQA6gXZ./7qyTsX54VFEJpI9Q8ikLF/8caLbXR.', 'System User 1', '0100000001', '2025-03-15 08:21:05', 'normal'),
(3, 'admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', NULL, '2025-03-15 17:41:45', 'admin'),
(8, 'user02', 'user02@example.com', '$2y$10$QMgpfr7VurtCAjnQ6erkCuNcuuZtBRBpM3PNOGbHp7vyLKZcdvxP2', 'System User 2', '0100000002', '2025-03-17 12:07:06', 'normal'),
(9, 'user03', 'user03@example.com', '$2y$10$pEKZewdYG93hrFJ9qSQlc.0wFTrw/pLpfVoylxnpcj7xTKNqN48iS', 'System User 3', '0100000003', '2025-03-18 18:43:33', 'normal'),
(10, 'user04', 'user04@example.com', '$2y$10$RQMlcL27OQ7S4WQ2DJbjgOgobUrlrhfz9E6KKXsbTQaNLvIkEpVPa', 'System User 4', '0100000004', '2025-03-21 15:17:19', 'normal'),
(11, 'user05', 'user05@example.com', '$2y$10$zDQEKh5fV4dcNJzv27T1HeOFOtb.yxbALQ1LKPAbfcGE7e/c0r.wu', 'System User 5', '01111111111', '2025-03-21 18:16:55', 'normal'),
(12, 'student_id_1', 'student1@example.com', '$2y$10$o55kKRSzuEpC5/sbBXke5u/rlM/fSC4Fok0m1ZMBBE/Y1jPwjBt2e', 'Student Name 1', '0000000000', '2025-03-23 10:51:24', 'student'),
(13, 'student_id_2', 'student2@example.com', '$2y$10$VCgo0hOViJWHYBRJQrALAeMPN.ncMyeN.ftBaoVJNu76u7x74GsDe', 'Student Name 2', '00800000001', '2025-03-23 15:09:08', 'student'),
(14, 'student_id_3', 'student3@example.com', '$2y$10$ma5GN6VhjxjZvpfXQv6YG.rfevpNhd3wuzFz0M6iOLVxhnUFHk30y', 'Student Name 3', '0000000002', '2025-03-23 17:12:28', 'student'),
(15, 'guest_01', 'guest1@example.com', '$2y$10$QMbcwEa23lpw7laSWEonaOxL7pDSsVzCMx8XlUBFSb1E3ag3embFC', 'Guest User 1', '00000000000', '2025-03-26 17:16:15', 'guest'),
(16, 'guest_02', 'guest2@example.com', '', 'Guest User 2', '01797167398', '2025-03-26 17:30:22', 'guest'),
(17, 'guest_03', 'guest3@example.com', '', 'Guest User 3', '01797167398', '2025-03-26 17:46:50', 'guest'),
(18, 'student_id_4', 'student4@example.com', '$2y$10$tryCc6l3.3JOmS8dGXutWehtx3ZYdk/wnNocxd5E4DLhnEIVyvzsK', 'Student Name 4', '09283', '2025-05-12 05:37:43', 'student'),
(19, 'student_id_5', 'student5@example.com', '$2y$10$Fh88rSuZOaaM3j0o81f8M.wj.Y4fChTix/ERx5QrQ9e1q8xg37z2a', 'Student Name 5', '00000000000', '2025-05-12 14:50:15', 'student');

-- --------------------------------------------------------

--
-- Table structure for table `user_discounts`
--

CREATE TABLE `user_discounts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `discount_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `used_on` timestamp NOT NULL DEFAULT current_timestamp(),
  `amount_saved` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_discounts`
--

INSERT INTO `user_discounts` (`id`, `user_id`, `discount_id`, `order_id`, `used_on`, `amount_saved`) VALUES
(1, 13, 5, 24, '2025-03-24 15:32:08', 6.59),
(3, 18, 5, 29, '2025-05-12 05:39:43', 3.60),
(4, 19, 5, 30, '2025-05-12 15:27:18', 1.65);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `discounts`
--
ALTER TABLE `discounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_discount_eligibility` (`eligible_roles`);

--
-- Indexes for table `discount_foods`
--
ALTER TABLE `discount_foods`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `discount_id` (`discount_id`,`food_id`),
  ADD KEY `food_id` (`food_id`);

--
-- Indexes for table `discount_usage`
--
ALTER TABLE `discount_usage`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_discount` (`user_id`,`discount_id`),
  ADD KEY `discount_id` (`discount_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `foods`
--
ALTER TABLE `foods`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `food_reviews`
--
ALTER TABLE `food_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `food_id` (`food_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `food_id` (`food_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_discounts`
--
ALTER TABLE `user_discounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `discount_id` (`discount_id`),
  ADD KEY `order_id` (`order_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `discounts`
--
ALTER TABLE `discounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `discount_foods`
--
ALTER TABLE `discount_foods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `discount_usage`
--
ALTER TABLE `discount_usage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `foods`
--
ALTER TABLE `foods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `food_reviews`
--
ALTER TABLE `food_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `user_discounts`
--
ALTER TABLE `user_discounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `discount_foods`
--
ALTER TABLE `discount_foods`
  ADD CONSTRAINT `discount_foods_ibfk_1` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `discount_foods_ibfk_2` FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `discount_usage`
--
ALTER TABLE `discount_usage`
  ADD CONSTRAINT `discount_usage_ibfk_1` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `discount_usage_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `discount_usage_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `foods`
--
ALTER TABLE `foods`
  ADD CONSTRAINT `foods_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `food_reviews`
--
ALTER TABLE `food_reviews`
  ADD CONSTRAINT `food_reviews_ibfk_1` FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`);

--
-- Constraints for table `user_discounts`
--
ALTER TABLE `user_discounts`
  ADD CONSTRAINT `user_discounts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_discounts_ibfk_2` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_discounts_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;