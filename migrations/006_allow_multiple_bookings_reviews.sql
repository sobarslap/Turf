-- Migration: Allow multiple bookings and reviews per user per tournament
-- Drop unique constraints to allow users to book multiple times and submit multiple reviews

-- Remove unique constraint on tournament_bookings
ALTER TABLE `tournament_bookings` DROP INDEX IF EXISTS `unique_user_tournament`;

-- Remove unique constraint on tournament_reviews  
ALTER TABLE `tournament_reviews` DROP INDEX IF EXISTS `unique_user_review`;
