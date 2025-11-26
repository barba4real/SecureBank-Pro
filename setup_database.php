<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>EurosBanks Database Setup</h1>";

// Database configuration
$servername = 'localhost';
$username = 'root';
$password = '';
$dbname = 'u835987194_db';

try {
    // First connect to MySQL server
    $conn = new mysqli($servername, $username, $password);
    
    if ($conn->connect_error) {
        throw new Exception("MySQL connection failed: " . $conn->connect_error);
    }
    
    echo "<p style='color: green;'>✓ Connected to MySQL server</p>";
    
    // Create database if it doesn't exist
    $sql = "CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✓ Database '$dbname' created or already exists</p>";
    } else {
        throw new Exception("Error creating database: " . $conn->error);
    }
    
    // Select the database
    $conn->select_db($dbname);
    
    // Create admin_users table
    $sql = "CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('admin', 'super_admin') DEFAULT 'admin',
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_login TIMESTAMP NULL,
        INDEX idx_username (username),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✓ admin_users table created</p>";
    } else {
        throw new Exception("Error creating admin_users table: " . $conn->error);
    }
    
    // Create login_attempts table
    $sql = "CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        username VARCHAR(100),
        attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        success BOOLEAN DEFAULT FALSE,
        INDEX idx_ip_time (ip_address, attempt_time),
        INDEX idx_username (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✓ login_attempts table created</p>";
    } else {
        throw new Exception("Error creating login_attempts table: " . $conn->error);
    }
    
    // Create active_sessions table
    $sql = "CREATE TABLE IF NOT EXISTS active_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNIQUE,
        username VARCHAR(100),
        session_id VARCHAR(128),
        ip_address VARCHAR(45),
        last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_session_id (session_id),
        FOREIGN KEY (user_id) REFERENCES admin_users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✓ active_sessions table created</p>";
    } else {
        throw new Exception("Error creating active_sessions table: " . $conn->error);
    }
    
    // Create session_logs table
    $sql = "CREATE TABLE IF NOT EXISTS session_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        username VARCHAR(100),
        event_type ENUM('login', 'logout', 'failed_login', 'session_expired', 'password_change', 'session_regenerated') NOT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        session_id VARCHAR(128),
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_timestamp (timestamp),
        INDEX idx_event_type (event_type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✓ session_logs table created</p>";
    } else {
        throw new Exception("Error creating session_logs table: " . $conn->error);
    }
    
    // Check if we have any admin users
    $result = $conn->query("SELECT COUNT(*) as count FROM admin_users");
    $count = $result->fetch_assoc()['count'];
    
    if ($count == 0) {
        // Create default admin user
        $default_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO admin_users (username, password_hash, role, status) VALUES (?, ?, 'super_admin', 'active')");
        $admin_username = 'admin';
        $stmt->bind_param('ss', $admin_username, $default_password);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'>✓ Default admin user created</p>";
            echo "<div style='background: #f0f8ff; padding: 15px; border: 1px solid #0066cc; border-radius: 5px; margin: 10px 0;'>";
            echo "<h3>Default Login Credentials:</h3>";
            echo "<p><strong>Username:</strong> admin</p>";
            echo "<p><strong>Password:</strong> admin123</p>";
            echo "<p style='color: red;'><strong>Important:</strong> Please change this password after first login!</p>";
            echo "</div>";
        } else {
            throw new Exception("Error creating default admin user: " . $conn->error);
        }
    } else {
        echo "<p style='color: blue;'>ℹ Found $count existing admin user(s)</p>";
    }
    
    echo "<hr>";
    echo "<h2 style='color: green;'>✅ Database setup completed successfully!</h2>";
    echo "<p><a href='console/en/login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
    echo "<p><a href='console/en/debug_login.php'>Debug Login Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red; background: #ffe6e6; padding: 10px; border: 1px solid #ff0000; border-radius: 5px;'>";
    echo "<strong>Error:</strong> " . $e->getMessage();
    echo "</p>";
    echo "<h3>Troubleshooting Steps:</h3>";
    echo "<ol>";
    echo "<li>Make sure XAMPP is running</li>";
    echo "<li>Start Apache and MySQL services in XAMPP Control Panel</li>";
    echo "<li>Check if MySQL is accessible on localhost:3306</li>";
    echo "<li>Verify database credentials in backend/db_connect.php</li>";
    echo "</ol>";
}
?>