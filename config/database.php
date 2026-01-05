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
    private $connection = null;
    private $connectionError = null;

    private function __construct() {
        $host = Env::get('DB_HOST', 'localhost');
        $port = Env::get('DB_PORT', '3306');
        $database = Env::get('DB_NAME', 'turf');
        $username = Env::get('DB_USER', 'root');
        $password = Env::get('DB_PASS', '');

        // Suppress mysqli errors and handle connection failure gracefully
        mysqli_report(MYSQLI_REPORT_OFF);
        
        try {
            // First, try to connect without database to check if it exists
            $this->connection = @new mysqli($host, $username, $password, '', (int)$port);

            if ($this->connection->connect_error) {
                $this->connectionError = $this->connection->connect_error;
                $this->connection = null;
                return;
            }
        } catch (Exception $e) {
            $this->connectionError = $e->getMessage();
            $this->connection = null;
            return;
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
        if ($this->connection === null) {
            $this->showConnectionError();
        }
        return $this->connection;
    }

    /**
     * Check if database is connected
     */
    public function isConnected() {
        return $this->connection !== null;
    }

    /**
     * Get connection error message
     */
    public function getConnectionError() {
        return $this->connectionError;
    }

    /**
     * Show connection error page and exit
     */
    private function showConnectionError() {
        $errorMessage = htmlspecialchars($this->connectionError ?? 'Unknown error');
        
        // Output a user-friendly error page
        http_response_code(503);
        echo '<!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Database Connection Error - Instant Turf</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                    background: linear-gradient(135deg, #1a1a2e 0%, #0a0a14 100%);
                    min-height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 20px;
                }
                .error-container {
                    background: white;
                    border-radius: 16px;
                    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
                    max-width: 500px;
                    width: 100%;
                    padding: 40px;
                    text-align: center;
                }
                .error-icon {
                    width: 80px;
                    height: 80px;
                    background: #fee2e2;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin: 0 auto 24px;
                }
                .error-icon svg {
                    width: 40px;
                    height: 40px;
                    color: #dc2626;
                }
                h1 {
                    color: #1f2937;
                    font-size: 24px;
                    margin-bottom: 12px;
                }
                .error-message {
                    color: #6b7280;
                    margin-bottom: 24px;
                    line-height: 1.6;
                }
                .error-details {
                    background: #f3f4f6;
                    border-radius: 8px;
                    padding: 16px;
                    margin-bottom: 24px;
                    text-align: left;
                }
                .error-details code {
                    color: #dc2626;
                    font-size: 13px;
                    word-break: break-all;
                }
                .steps {
                    text-align: left;
                    background: #fffbeb;
                    border: 1px solid #fbbf24;
                    border-radius: 8px;
                    padding: 16px;
                    margin-bottom: 24px;
                }
                .steps h3 {
                    color: #92400e;
                    font-size: 14px;
                    margin-bottom: 12px;
                }
                .steps ol {
                    color: #78350f;
                    font-size: 14px;
                    padding-left: 20px;
                }
                .steps li {
                    margin-bottom: 8px;
                }
                .btn {
                    display: inline-block;
                    background: linear-gradient(135deg, #d4af37 0%, #b8960c 100%);
                    color: #1a1a2e;
                    padding: 12px 24px;
                    border-radius: 8px;
                    text-decoration: none;
                    font-weight: 600;
                    transition: transform 0.2s, box-shadow 0.2s;
                }
                .btn:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 4px 12px rgba(212, 175, 55, 0.4);
                }
            </style>
        </head>
        <body>
            <div class="error-container">
                <div class="error-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
                <h1>Database Connection Failed</h1>
                <p class="error-message">Unable to connect to the database server. Please make sure your database service is running.</p>
                
                <div class="error-details">
                    <code>' . $errorMessage . '</code>
                </div>
                
                <div class="steps">
                    <h3>How to fix this:</h3>
                    <ol>
                        <li>Start <strong>XAMPP</strong> and ensure MySQL/MariaDB is running</li>
                        <li>Or start MySQL manually: <code>mysql.server start</code></li>
                        <li>Check your <code>.env</code> file has correct database credentials</li>
                        <li>Refresh this page once the database is running</li>
                    </ol>
                </div>
                
                <a href="javascript:location.reload()" class="btn">Try Again</a>
            </div>
        </body>
        </html>';
        exit;
    }

    /**
     * Run database migrations
     */
    private function runMigrations() {
        if ($this->connection === null) {
            return;
        }
        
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
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $executed[] = $row['migration'];
            }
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
                    if ($stmt) {
                        $stmt->bind_param("s", $migrationName);
                        $stmt->execute();
                    }
                    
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
