<?php
// Create account permissions table for individual customer access control
require_once 'db_connect.php';

try {
    // Create account_permissions table
    $sql = "CREATE TABLE IF NOT EXISTS account_permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(50) NOT NULL,
        account_id VARCHAR(50),
        card_management_enabled TINYINT(1) DEFAULT 1,
        online_banking_enabled TINYINT(1) DEFAULT 1,
        mobile_banking_enabled TINYINT(1) DEFAULT 1,
        international_transfers_enabled TINYINT(1) DEFAULT 1,
        loan_applications_enabled TINYINT(1) DEFAULT 1,
        investment_services_enabled TINYINT(1) DEFAULT 1,
        updated_by VARCHAR(100),
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_account (user_id, account_id),
        INDEX idx_user_id (user_id),
        INDEX idx_card_management (card_management_enabled)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql) === TRUE) {
        echo "Account permissions table created successfully\n";
        
        // Insert default permissions for existing users
        $insert_sql = "INSERT IGNORE INTO account_permissions (user_id, card_management_enabled, updated_by) 
                      SELECT DISTINCT user_id, 1, 'system_migration' FROM users";
        
        if ($conn->query($insert_sql) === TRUE) {
            echo "Default permissions added for existing users\n";
        }
        
    } else {
        throw new Exception("Error creating table: " . $conn->error);
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

$conn->close();
?>