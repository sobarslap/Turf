<?php
/**
 * Database Connection
 * This file provides backward compatibility and loads the database configuration
 * 
 * For XAMPP MariaDB connection:
 * 1. Copy .env.example to .env
 * 2. Update DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS in .env
 * 3. Make sure XAMPP MySQL/MariaDB service is running
 * 4. Set AUTO_MIGRATE=true to automatically create tables
 */

require_once __DIR__ . '/config/database.php';

// $conn is now available from config/database.php
// You can use it like: $conn->query("SELECT * FROM users");
