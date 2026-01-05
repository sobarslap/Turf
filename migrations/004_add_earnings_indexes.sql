-- Migration: Add indexes for earnings analytics performance
-- This migration optimizes queries for owner earnings dashboard

-- Drop indexes if they exist (to allow re-running migration)
-- Then create them fresh

-- Add index for payments table to speed up booking-amount lookups
ALTER TABLE `payments` ADD INDEX `idx_payments_booking_amount` (`booking_id`, `amount`);

-- Add index for bookings table to optimize turf-based earnings queries  
ALTER TABLE `bookings` ADD INDEX `idx_bookings_turf_payment` (`turf_id`, `payment_status`, `booking_date`);

-- Add index for bookings date-based queries (monthly breakdown)
ALTER TABLE `bookings` ADD INDEX `idx_bookings_date` (`booking_date`);
