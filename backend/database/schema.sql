-- Ruu Arts Database Schema
-- Compatible with MySQL 5.7 / 8.0+ and MariaDB 10.4+ (Shared Hosting / phpMyAdmin Ready)
-- Instructions: Select your pre-created database in phpMyAdmin, then import this file.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- 1. Admin Users Table
CREATE TABLE IF NOT EXISTS `admin_users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(60) NOT NULL UNIQUE,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `role` VARCHAR(30) DEFAULT 'admin',
    `last_login` DATETIME NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Inquiries Table
CREATE TABLE IF NOT EXISTS `inquiries` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `phone` VARCHAR(60) NULL,
    `category` VARCHAR(80) NOT NULL DEFAULT 'General Inquiry',
    `message` TEXT NOT NULL,
    `status` ENUM('new', 'in_progress', 'replied', 'archived') NOT NULL DEFAULT 'new',
    `client_ip` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_status` (`status`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Newsletter Subscribers Table
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `status` ENUM('active', 'unsubscribed') NOT NULL DEFAULT 'active',
    `source_page` VARCHAR(100) DEFAULT 'Website Footer',
    `client_ip` VARCHAR(45) NULL,
    `subscribed_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Portfolio Items Table
CREATE TABLE IF NOT EXISTS `portfolio_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(180) NOT NULL,
    `category` VARCHAR(50) NOT NULL, -- 'fineart', 'arch', 'food', 'portrait', 'wedding', 'sport', 'stock', 'studio', 'product'
    `image_path` VARCHAR(255) NOT NULL,
    `thumbnail_path` VARCHAR(255) NULL,
    `description` TEXT NULL,
    `aspect_ratio` VARCHAR(20) DEFAULT 'landscape',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_category` (`category`),
    INDEX `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Store Products Table
CREATE TABLE IF NOT EXISTS `store_products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(220) NOT NULL UNIQUE,
    `category` VARCHAR(60) NOT NULL, -- 'wall-arts', 'apparel', 'drinkware', 'stationery', 'tech', 'bottles'
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(10) NOT NULL DEFAULT 'USD',
    `description` TEXT NULL,
    `primary_image` VARCHAR(255) NOT NULL,
    `gallery_images` JSON NULL,
    `available_sizes` JSON NULL,
    `in_stock` TINYINT(1) NOT NULL DEFAULT 1,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_category` (`category`),
    INDEX `idx_in_stock` (`in_stock`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Blog & Journal Articles Table
CREATE TABLE IF NOT EXISTS `blog_articles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `chapter` VARCHAR(50) NOT NULL DEFAULT 'CHAPTER 01',
    `category` VARCHAR(80) NOT NULL DEFAULT 'VISUAL ARTS',
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `excerpt` TEXT NOT NULL,
    `content` LONGTEXT NULL,
    `cover_image` VARCHAR(255) NOT NULL,
    `external_link` VARCHAR(255) NULL,
    `status` ENUM('published', 'draft') NOT NULL DEFAULT 'published',
    `published_date` DATE NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Studio Settings Table
CREATE TABLE IF NOT EXISTS `studio_settings` (
    `setting_key` VARCHAR(80) PRIMARY KEY,
    `setting_value` TEXT NULL,
    `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general',
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
