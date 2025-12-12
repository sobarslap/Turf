-- Migration: Fix contact columns to BIGINT
-- Phone numbers like 01915485110 are too large for INT type

ALTER TABLE `users` MODIFY COLUMN `contact` BIGINT NOT NULL;
ALTER TABLE `admins` MODIFY COLUMN `contact` BIGINT NOT NULL;
ALTER TABLE `owners` MODIFY COLUMN `contact` BIGINT NOT NULL;
