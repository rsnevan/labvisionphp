<?php
// Database configuration
define('DB_PATH', __DIR__ . '/lab_management.db');

// Logging configuration
define('LOG_DIR', __DIR__ . '/logs');
define('LOG_FILE', LOG_DIR . '/lab_system.log');

// Google Sheets Configuration
define('GOOGLE_CREDENTIALS_PATH', __DIR__ . '/credentials/google-credentials.json');
define('GOOGLE_TOKEN_PATH', __DIR__ . '/credentials/token.json');

// Spreadsheet IDs for different forms
define('DAILY_FAULT_REPORTS_SHEET_ID', 'YOUR_FAULT_REPORTS_SHEET_ID');
define('HOURLY_LAB_CHECKS_SHEET_ID', 'YOUR_LAB_CHECKS_SHEET_ID');
define('TEST_STATISTICS_SHEET_ID', 'YOUR_TEST_STATS_SHEET_ID');

// Create necessary directories
$dirs = [LOG_DIR, __DIR__ . '/credentials'];
foreach ($dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Error logging function
function logError($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message\n";
    file_put_contents(LOG_FILE, $logMessage, FILE_APPEND);
}

// Initialize database with user management
function initDatabase() {
    try {
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Users table
        $db->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                full_name TEXT,
                email TEXT,
                role TEXT DEFAULT 'user',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                last_login DATETIME
            )
        ");
        
        // Create default admin if doesn't exist
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $stmt = $db->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
            $stmt->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'System Administrator', 'admin']);
            logError("Default admin user created");
        }
        
        // Lab status table
        $db->exec("
            CREATE TABLE IF NOT EXISTS lab_status (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                room TEXT,
                vacant INTEGER,
                occupied INTEGER,
                connected INTEGER,
                offline INTEGER,
                unavailable INTEGER,
                total INTEGER,
                timestamp DATETIME
            )
        ");
        
        // Open shifts table
        $db->exec("
            CREATE TABLE IF NOT EXISTS open_shifts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT,
                first_name TEXT,
                last_name TEXT,
                ip_address TEXT,
                shift_started TEXT,
                timestamp DATETIME
            )
        ");
        
        // Activity log
        $db->exec("
            CREATE TABLE IF NOT EXISTS activity_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                action TEXT,
                details TEXT,
                timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id)
            )
        ");
        
        logError("Database initialized successfully");
        return $db;
    } catch (PDOException $e) {
        logError("Database error: " . $e->getMessage());
        return null;
    }
}

// Initialize database on include
initDatabase();
?>