-- Migration: 003_setup_superadmin.sql
-- Description: Remove all existing admins and create a single superadmin account
-- Date: 2025-01-13

-- Delete all existing admins
DELETE FROM admins;

-- Reset auto-increment to 1
ALTER TABLE admins AUTO_INCREMENT = 1;

-- Insert superadmin account
-- Email: superadmin@example.com
-- Username: superadmin
-- Password: strong123 (bcrypt hashed)
-- Contact: 0000000000
INSERT INTO admins (admin_id, username, email, password, contact) 
VALUES (
    1, 
    'superadmin', 
    'superadmin@example.com', 
    '$2y$10$qF2i9uAKb9kPMt5abZBbDeQbp2Aq1NQBg0rQXZoB/9qNtIYoCnhgm', 
    0000000000
);
