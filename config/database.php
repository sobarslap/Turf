<?php
/**
 * Database Configuration
 * Connects to MariaDB/MySQL using environment variables
 */

require_once __DIR__ . '/env.php';

// Load environment variables
Env::load();

class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        $host = Env::get('DB_HOST', 'localhost');
        $port = Env::get('DB_PORT', '3306');
        $database = Env::get('DB_NAME', 'turf');
        $username = Env::get('DB_USER', 'root');
        $password = Env::get('DB_PASS', '');

        // First, try to connect without database to check if it exists
        $this->connection = new mysqli($host, $username, $password, '', (int)$port);

        if ($this->connection->connect_error) {
            die("Connection failed: " . $this->connection->connect_error . 
                "<br><br><strong>Make sure XAMPP MySQL/MariaDB is running!</strong>");
        }

        // Check if database exists, create if not
        $result = $this->connection->query("SHOW DATABASES LIKE '$database'");
        if ($result->num_rows == 0) {
            $this->connection->query("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
            echo "<div style='background:#d4edda;border:1px solid #28a745;padding:15px;margin:10px;border-radius:5px;'>";
            echo "<strong>Success:</strong> Database '$database' created successfully!";
            echo "</div>";
        }

        // Select the database
        $this->connection->select_db($database);

        // Set charset
        $this->connection->set_charset("utf8mb4");

        // Run migrations if AUTO_MIGRATE is enabled
        if (Env::get('AUTO_MIGRATE', 'false') === 'true') {
            $this->runMigrations();
        }
    }

    /**
     * Get database connection instance (Singleton)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get the mysqli connection
     */
    public function getConnection() {
        return $this->connection;
    }

    /**
     * Run database migrations
     */
    private function runMigrations() {
        $migrationsPath = dirname(__DIR__) . '/migrations';
        
        if (!is_dir($migrationsPath)) {
            return;
        }

        // Create migrations tracking table if not exists
        $this->connection->query("
            CREATE TABLE IF NOT EXISTS `_migrations` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `migration` VARCHAR(255) NOT NULL,
                `executed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `migration_unique` (`migration`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        // Get already executed migrations
        $executed = [];
        $result = $this->connection->query("SELECT migration FROM `_migrations`");
        while ($row = $result->fetch_assoc()) {
            $executed[] = $row['migration'];
        }

        // Get migration files
        $files = glob($migrationsPath . '/*.sql');
        sort($files);

        foreach ($files as $file) {
            $migrationName = basename($file);
            
            if (!in_array($migrationName, $executed)) {
                $sql = file_get_contents($file);
                
                // Execute multiple statements
                if ($this->connection->multi_query($sql)) {
                    // Clear results
                    do {
                        if ($result = $this->connection->store_result()) {
                            $result->free();
                        }
                    } while ($this->connection->more_results() && $this->connection->next_result());
                    
                    // Record migration
                    $stmt = $this->connection->prepare("INSERT INTO `_migrations` (migration) VALUES (?)");
                    $stmt->bind_param("s", $migrationName);
                    $stmt->execute();
                    
                    echo "<div style='background:#d4edda;border:1px solid #28a745;padding:10px;margin:5px 10px;border-radius:5px;'>";
                    echo "Migration executed: $migrationName";
                    echo "</div>";
                } else {
                    echo "<div style='background:#f8d7da;border:1px solid #dc3545;padding:10px;margin:5px 10px;border-radius:5px;'>";
                    echo "Migration failed: $migrationName - " . $this->connection->error;
                    echo "</div>";
                }
            }
        }
    }

    /**
     * Close connection
     */
    public function close() {
        if ($this->connection) {
            $this->connection->close();
        }
    }
}

// Create connection variable for backward compatibility
$conn = Database::getInstance()->getConnection();
