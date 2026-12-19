-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 2025-11-24 18:00
-- Server version: 10.4.24-MariaDB
-- PHP Version: 8.1.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `cafemanagement`
--
CREATE DATABASE IF NOT EXISTS `cafemanagement` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `cafemanagement`;

-- --------------------------------------------------------
--
-- Table structure for table `settings`
--
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `site_name` VARCHAR(100) NOT NULL DEFAULT 'Cafe Management',
  `currency_symbol` VARCHAR(10) NOT NULL DEFAULT '₹',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `settings`
--
INSERT INTO `settings` (`id`, `site_name`, `currency_symbol`, `created_at`) VALUES
(1, 'Cafe Management', '₹', NOW());

-- --------------------------------------------------------
--
-- Table structure for table `categories`
--
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
   `photo` VARCHAR(255) DEFAULT NULL,
  `description` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `categories`
--
INSERT INTO `categories` (`category_id`, `name`, `slug`, `description`, `created_at`) VALUES
(1, 'Coffee', 'coffee', 'All coffee beverages: hot and cold.', NOW()),
(2, 'Tea', 'tea', 'Different varieties of tea.', NOW()),
(3, 'Dessert', 'dessert', 'Sweet treats and baked items.', NOW()),
(4, 'Special Combo', 'special-combo', 'Combo meals and party combos.', NOW());

-- --------------------------------------------------------
--
-- Table structure for table `products`
--
CREATE TABLE IF NOT EXISTS `products` (
  `product_id` INT NOT NULL AUTO_INCREMENT,
  `category_id` INT NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `photo` VARCHAR(255) DEFAULT NULL,
  `description` TEXT,
  `available` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `products`
--
-- Coffee subtypes
INSERT INTO `products` (`product_id`, `category_id`, `name`, `slug`, `price`, `photo`, `description`, `available`, `created_at`) VALUES
(1, 1, 'Latte', 'latte', 140.00, 'latte.jpg', 'Smooth espresso with steamed milk and light foam.', 1, NOW()),
(2, 1, 'Cappuccino', 'cappuccino', 150.00, 'cappuccino.jpg', 'Espresso with rich foam and cocoa dusting.', 1, NOW()),
(3, 1, 'Macchiato', 'macchiato', 130.00, 'macchiato.jpg', 'Espresso marked with a small amount of milk foam.', 1, NOW()),
(4, 1, 'Drip Coffee', 'drip-coffee', 100.00, 'drip_coffee.jpg', 'Freshly brewed drip coffee, medium roast.', 1, NOW()),
(5, 1, 'Americano', 'americano', 110.00, 'americano.jpg', 'Espresso diluted with hot water — classic Americano.', 1, NOW()),
(6, 1, 'Cold Coffee', 'cold-coffee', 160.00, 'cold_coffee.jpg', 'Iced blended coffee with milk and ice.', 1, NOW()),

-- Tea subtypes
(7, 2, 'Hot Tea', 'hot-tea', 50.00, 'hot_tea.jpg', 'Classic hot tea — choose sugar or no sugar.', 1, NOW()),
(8, 2, 'Iced Tea', 'iced-tea', 70.00, 'iced_tea.jpg', 'Chilled iced tea with lemon slice.', 1, NOW()),
(9, 2, 'Lemon Tea', 'lemon-tea', 60.00, 'lemon_tea.jpg', 'Hot tea flavoured with fresh lemon.', 1, NOW()),
(10, 2, 'Green Tea', 'green-tea', 80.00, 'green_tea.jpg', 'Light and healthy green tea.', 1, NOW()),
(11, 2, 'Jasmine Tea', 'jasmine-tea', 85.00, 'jasmine_tea.jpg', 'Aromatic jasmine-infused tea.', 1, NOW()),
(12, 2, 'Black Tea', 'black-tea', 55.00, 'black_tea.jpg', 'Strong black tea.', 1, NOW()),
(13, 2, 'Masala Tea', 'masala-tea', 65.00, 'masala_tea.jpg', 'Spiced Indian-style masala chai.', 1, NOW()),

-- Desserts
(14, 3, 'Choco Lava Cake', 'choco-lava-cake', 120.00, 'choco_lava_cake.jpg', 'Warm chocolate cake with gooey center.', 1, NOW()),
(15, 3, 'Cheesecake', 'cheesecake', 180.00, 'cheesecake.jpg', 'Creamy cheesecake with biscuit crust.', 1, NOW()),
(16, 3, 'Cup Cake', 'cup-cake', 60.00, 'cup_cake.jpg', 'Soft frosted cupcake.', 1, NOW()),
(17, 3, 'Muffin', 'muffin', 70.00, 'muffin.jpg', 'Fresh bakery muffin (choco/blueberry).', 1, NOW()),
(18, 3, 'Donut', 'donut', 40.00, 'donut.jpg', 'Classic glazed donut.', 1, NOW()),
(19, 3, 'Chocolate Pastry', 'chocolate-pastry', 100.00, 'chocolate_pastry.jpg', 'Flaky pastry with chocolate filling.', 1, NOW()),
(20, 3, 'Fruit Tart', 'fruit-tart', 150.00, 'fruit_tart.jpg', 'Seasonal fruit tart with custard.', 1, NOW()),
(21, 3, 'Pancake with Syrup', 'pancake-syrup', 130.00, 'pancake.jpg', 'Stack of pancakes served with maple syrup.', 1, NOW()),
(22, 3, 'Ice Cream Sundae', 'ice-cream-sundae', 110.00, 'ice_cream_sundae.jpg', 'Scoops of ice cream, sauce and toppings.', 1, NOW()),

-- Special combos
(23, 4, 'Breakfast Combo (Sandwich + Coffee)', 'breakfast-combo', 220.00, 'breakfast_combo.jpg', 'Toasted sandwich with choice of coffee.', 1, NOW()),
(24, 4, 'Evening Combo (Fries + Cold Coffee)', 'evening-combo', 200.00, 'evening_combo.jpg', 'Crispy fries served with chilled cold coffee.', 1, NOW()),
(25, 4, 'Dessert Combo (Cake + Shake)', 'dessert-combo', 260.00, 'dessert_combo.jpg', 'Slice of cake plus a milkshake of your choice.', 1, NOW()),
(26, 4, 'Couple Combo', 'couple-combo', 450.00, 'couple_combo.jpg', 'Two drinks + two snacks — perfect for two.', 1, NOW()),
(27, 4, 'Party Combo (4 drinks + 4 snacks + 2 desserts)', 'party-combo', 1200.00, 'party_combo.jpg', 'Big party platter: 4 drinks, 4 snacks, 2 desserts.', 1, NOW());

-- --------------------------------------------------------
--
-- Table structure for table `orders`
--
CREATE TABLE IF NOT EXISTS `orders` (
  `order_id` INT NOT NULL AUTO_INCREMENT,
  `customer_name` VARCHAR(150) DEFAULT 'Walk-in',
  `total_amount` DECIMAL(10,2) NOT NULL,
  `paid_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
--
-- Table structure for table `order_items`
--
CREATE TABLE IF NOT EXISTS `order_items` (
  `item_id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `line_total` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`item_id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
--
-- Sample order (optional) + order_items (optional)
--
INSERT INTO `orders` (`order_id`, `customer_name`, `total_amount`, `paid_amount`, `created_at`) VALUES
(1, 'Walk-in', 410.00, 410.00, NOW());

INSERT INTO `order_items` (`item_id`, `order_id`, `product_id`, `product_name`, `unit_price`, `quantity`, `line_total`) VALUES
(1, 1, 2, 'Cappuccino', 150.00, 2, 300.00),
(2, 1, 14, 'Choco Lava Cake', 120.00, 1, 120.00);

-- --------------------------------------------------------
-- Indexes and AUTO_INCREMENT adjustments
--
ALTER TABLE `categories` MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `products` MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `orders` MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `order_items` MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
