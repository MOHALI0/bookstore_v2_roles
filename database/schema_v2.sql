-- ====================================================================
-- 315 COMP - Web Programming | Mini Project 2: Online Bookstore
-- College of Engineering & Computer Science - Jazan University
-- Academic Year: 2026-2027
-- UPDATED VERSION: Role-Based Access (Manager & User) + Orders
-- Database Schema: schema_v2.sql
-- ====================================================================

-- 1. Create and select the database
-- NOTE FOR INFINITYFREE:
-- On InfinityFree, create your database in vPanel (e.g. epiz_xxxx_bookstore2)
-- and skip or comment out the CREATE DATABASE line.
CREATE DATABASE IF NOT EXISTS `bookstore_roles_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bookstore_roles_db`;

-- Drop existing tables in reverse dependency order (safe for re-imports)
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `users`;

-- ====================================================================
-- 2. USERS TABLE (Authentication & Role Management)
-- Roles:
--   - 'manager' : full administrative privileges (books, users, orders)
--   - 'user'    : customer privileges (browse, select, purchase, view own orders)
-- ====================================================================
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('manager', 'user') NOT NULL DEFAULT 'user',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 3. BOOKS TABLE (Core Project 2 Inventory)
-- Columns: id, title, author, category, price, quantity, created_at
-- ====================================================================
CREATE TABLE `books` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `author` VARCHAR(255) NOT NULL,
    `category` VARCHAR(100) NOT NULL,
    `price` DECIMAL(10, 2) NOT NULL,
    `quantity` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 4. ORDERS TABLE (Customer Purchases)
-- ====================================================================
CREATE TABLE `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `total_amount` DECIMAL(10, 2) NOT NULL,
    `status` VARCHAR(50) NOT NULL DEFAULT 'Completed',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 5. ORDER_ITEMS TABLE (Detailed line items for each order)
-- ====================================================================
CREATE TABLE `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `book_id` INT NOT NULL,
    `book_title` VARCHAR(255) NOT NULL,
    `quantity` INT NOT NULL,
    `unit_price` DECIMAL(10, 2) NOT NULL,
    `subtotal` DECIMAL(10, 2) NOT NULL,
    CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_items_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 6. DEFAULT ACCOUNTS (For Manager and Customer roles)
-- Accounts:
--   - Manager: username/name 'manager', email 'manager@bookstore.com' (role: 'manager')
--   - First User: username/name 'user1', email 'user1@bookstore.com' (role: 'user')
--   - Second User: username/name 'user2', email 'user2@bookstore.com' (role: 'user')
-- All default accounts use the password: password123
-- Password hash generated using password_hash('password123', PASSWORD_BCRYPT) (Ch7 Slide 13)
-- ====================================================================
INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`) VALUES
(1, 'manager', 'manager@bookstore.com', '$2y$10$p3/tdRT5XFtzIVSeCpa2oOOfYHUi/0Pw4QJKzo4i6l2IbnipsA1K6', 'manager'),
(2, 'user1', 'user1@bookstore.com', '$2y$10$p3/tdRT5XFtzIVSeCpa2oOOfYHUi/0Pw4QJKzo4i6l2IbnipsA1K6', 'user'),
(3, 'user2', 'user2@bookstore.com', '$2y$10$p3/tdRT5XFtzIVSeCpa2oOOfYHUi/0Pw4QJKzo4i6l2IbnipsA1K6', 'user');

-- ====================================================================
-- 7. SAMPLE BOOKS (Academic titles across categories)
-- ====================================================================
INSERT INTO `books` (`id`, `title`, `author`, `category`, `price`, `quantity`) VALUES
(1, 'Web Programming with PHP and MySQL', 'Dr. Akram Alkadi', 'Computer Science', 85.00, 15),
(2, 'Clean Code: A Handbook of Agile Craftsmanship', 'Robert C. Martin', 'Computer Science', 120.50, 8),
(3, 'Introduction to Algorithms', 'Thomas H. Cormen', 'Computer Science', 195.00, 5),
(4, 'Software Engineering: A Practitioner Approach', 'Roger S. Pressman', 'Engineering', 145.00, 10),
(5, 'Digital Design and Computer Architecture', 'David Harris & Sarah Harris', 'Engineering', 130.00, 7),
(6, 'Calculus: Early Transcendentals', 'James Stewart', 'Mathematics', 110.00, 12),
(7, 'Discrete Mathematics and Its Applications', 'Kenneth H. Rosen', 'Mathematics', 125.00, 6),
(8, 'University Physics with Modern Physics', 'Hugh D. Young', 'Science', 160.00, 4),
(9, 'Principles of Artificial Intelligence', 'Stuart Russell & Peter Norvig', 'Computer Science', 175.50, 9),
(10, 'The Great Gatsby', 'F. Scott Fitzgerald', 'Literature', 45.00, 20);

-- ====================================================================
-- 8. SAMPLE HISTORICAL ORDERS (For testing order viewing by Manager & Customer)
-- Order 1 by user1 (id: 2) -> 1x Web Programming + 1x The Great Gatsby = $130.00
-- Order 2 by user2 (id: 3) -> 1x Calculus = $110.00
-- ====================================================================
INSERT INTO `orders` (`id`, `user_id`, `total_amount`, `status`) VALUES
(1, 2, 130.00, 'Completed'),
(2, 3, 110.00, 'Completed');

INSERT INTO `order_items` (`order_id`, `book_id`, `book_title`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 'Web Programming with PHP and MySQL', 1, 85.00, 85.00),
(1, 10, 'The Great Gatsby', 1, 45.00, 45.00),
(2, 6, 'Calculus: Early Transcendentals', 1, 110.00, 110.00);
