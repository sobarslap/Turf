-- Migration: Add tournament bookings and reviews system
-- This migration adds tables for users to book tournament tickets and leave reviews

-- Tournament Bookings table (for ticket bookings)
CREATE TABLE IF NOT EXISTS `tournament_bookings` (
  `booking_id` INT(11) NOT NULL AUTO_INCREMENT,
  `tournament_id` INT(11) NOT NULL,
  `user_id` INT(11) NOT NULL,
  `ticket_count` INT(11) NOT NULL DEFAULT 1,
  `ticket_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `booking_status` ENUM('pending','confirmed','cancelled') DEFAULT 'confirmed',
  `payment_status` ENUM('pending','paid','refunded') DEFAULT 'paid',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_id`),
  KEY `tournament_id` (`tournament_id`),
  KEY `user_id` (`user_id`),
  UNIQUE KEY `unique_user_tournament` (`tournament_id`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tournament Reviews table
CREATE TABLE IF NOT EXISTS `tournament_reviews` (
  `review_id` INT(11) NOT NULL AUTO_INCREMENT,
  `tournament_id` INT(11) NOT NULL,
  `user_id` INT(11) NOT NULL,
  `booking_id` INT(11) NOT NULL,
  `rating` TINYINT(1) NOT NULL,
  `review_text` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`review_id`),
  KEY `tournament_id` (`tournament_id`),
  KEY `user_id` (`user_id`),
  KEY `booking_id` (`booking_id`),
  UNIQUE KEY `unique_user_review` (`tournament_id`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add ticket_price column to tournaments if not exists
-- Using a simple ALTER that won't fail if column exists (wrapped in a try block by the app)
ALTER TABLE `tournaments` ADD COLUMN IF NOT EXISTS `ticket_price` DECIMAL(10,2) NOT NULL DEFAULT 500.00;

-- Add max_participants column to tournaments if not exists
ALTER TABLE `tournaments` ADD COLUMN IF NOT EXISTS `max_participants` INT(11) NOT NULL DEFAULT 100;

-- Add created_at column to tournaments if not exists
ALTER TABLE `tournaments` ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- Add ticket_price column to tournament_requests if not exists
ALTER TABLE `tournament_requests` ADD COLUMN IF NOT EXISTS `ticket_price` DECIMAL(10,2) NOT NULL DEFAULT 500.00;

-- Add max_participants column to tournament_requests if not exists
ALTER TABLE `tournament_requests` ADD COLUMN IF NOT EXISTS `max_participants` INT(11) NOT NULL DEFAULT 100;
