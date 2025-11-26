<?php
/**
 * Database Connection Configuration - Sample File
 * 
 * Copy this file to db_connect.php and update with your database credentials
 * This file is excluded from version control for security
 */

class DatabaseConnection {
    private $host = 'localhost';
    private $dbname = 'eurosbnks_db';
    private $username = 'your_username';
    private $password = 'your_password';
    private $charset = 'utf8mb4';
    private $pdo;
    
    public function connect() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];
            
            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
            return $this->pdo;
            
        } catch(PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed. Please check your configuration.");
        }
    }
    
    public function getConnection() {
        if (!$this->pdo) {
            return $this->connect();
        }
        return $this->pdo;
    }
}

// Global database connection function
function getDBConnection() {
    static $db = null;
    if ($db === null) {
        $db = new DatabaseConnection();
    }
    return $db->getConnection();
}
?>