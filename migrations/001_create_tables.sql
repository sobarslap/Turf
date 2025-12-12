-- Migration: Create all tables for Turf Booking System
-- This migration will automatically run when AUTO_MIGRATE=true in .env

-- Admins table
CREATE TABLE IF NOT EXISTS `admins` (
  `admin_id` INT(100) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(100) NOT NULL,
  `contact` BIGINT NOT NULL,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Users table
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT(80) NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `username` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(100) NOT NULL,
  `contact` BIGINT NOT NULL,
  `gender` VARCHAR(10) NOT NULL,
  `age` INT(3) NOT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Owners table
CREATE TABLE IF NOT EXISTS `owners` (
  `owner_id` INT(100) NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `contact` BIGINT NOT NULL,
  `turf_name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Turfs table
CREATE TABLE IF NOT EXISTS `turfs` (
  `turf_id` INT(11) NOT NULL AUTO_INCREMENT,
  `turf_name` VARCHAR(255) NOT NULL,
  `location` VARCHAR(255) NOT NULL,
  `contact` VARCHAR(100) NOT NULL,
  `facilities` TEXT DEFAULT NULL,
  `operating_hours` VARCHAR(100) DEFAULT NULL,
  `special_notes` TEXT DEFAULT NULL,
  `owner_id` INT(11) DEFAULT NULL,
  `status` ENUM('pending','accepted','declined') DEFAULT 'pending',
  `opening_time` TIME NOT NULL,
  `closing_time` TIME NOT NULL,
  PRIMARY KEY (`turf_id`),
  KEY `owner_id` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Turf Types table
CREATE TABLE IF NOT EXISTS `turf_types` (
  `type_id` INT(11) NOT NULL AUTO_INCREMENT,
  `turf_id` INT(11) DEFAULT NULL,
  `type_name` VARCHAR(100) DEFAULT NULL,
  `capacity` INT(11) DEFAULT NULL,
  `price_per_slot` DECIMAL(10,2) DEFAULT NULL,
  `slot_duration` DECIMAL(3,1) DEFAULT NULL,
  PRIMARY KEY (`type_id`),
  KEY `turf_id` (`turf_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Bookings table
CREATE TABLE IF NOT EXISTS `bookings` (
  `booking_id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `turf_id` INT(11) NOT NULL,
  `booking_date` DATETIME NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `payment_status` VARCHAR(20) NOT NULL DEFAULT 'paid',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `time_slot` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `unique_booking_slot` (`turf_id`,`booking_date`,`time_slot`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Payments table
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `payment_method` VARCHAR(50) NOT NULL,
  `phone_number` VARCHAR(20) DEFAULT NULL,
  `transaction_id` VARCHAR(50) DEFAULT NULL,
  `amount` DECIMAL(10,2) DEFAULT NULL,
  `card_number` VARCHAR(20) DEFAULT NULL,
  `card_holder_name` VARCHAR(100) DEFAULT NULL,
  `expiry_date` VARCHAR(5) DEFAULT NULL,
  `cvc` VARCHAR(4) DEFAULT NULL,
  `booking_id` INT(11) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `booking_id` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tournaments table
CREATE TABLE IF NOT EXISTS `tournaments` (
  `tournament_id` INT(11) NOT NULL AUTO_INCREMENT,
  `turf_id` INT(11) NOT NULL,
  `tournament_name` VARCHAR(255) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `description` TEXT DEFAULT NULL,
  PRIMARY KEY (`tournament_id`),
  KEY `turf_id` (`turf_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tournament Requests table
CREATE TABLE IF NOT EXISTS `tournament_requests` (
  `request_id` INT(11) NOT NULL AUTO_INCREMENT,
  `turf_id` INT(11) NOT NULL,
  `owner_id` INT(11) NOT NULL,
  `tournament_name` VARCHAR(255) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('pending','accepted','declined') DEFAULT 'pending',
  PRIMARY KEY (`request_id`),
  KEY `turf_id` (`turf_id`),
  KEY `owner_id` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Sign up table (legacy - keeping for compatibility)
CREATE TABLE IF NOT EXISTS `sign up` (
  `id` INT(100) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
