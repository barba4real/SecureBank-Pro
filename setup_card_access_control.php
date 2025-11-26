<?php
// Setup script for card access control
require_once 'backend/db_connect.php';

try {
    // Create admin_card_controls table
    $sql = "CREATE TABLE IF NOT EXISTS admin_card_controls (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(50) NULL,
        card_management_visible TINYINT(1) DEFAULT 1,
        allow_user_blocking TINYINT(1) DEFAULT 1,
        allow_user_cancellation TINYINT(1) DEFAULT 0,
        allow_payment_controls TINYINT(1) DEFAULT 1,
        allow_limit_changes TINYINT(1) DEFAULT 1,
        setting_reason TEXT,
        created_by VARCHAR(100) DEFAULT 'admin',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_setting (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($sql) === TRUE) {
        echo "✓ admin_card_controls table created successfully<br>";
        
        // Insert default global settings
        $insert_sql = "INSERT IGNORE INTO admin_card_controls (user_id, card_management_visible, allow_user_blocking, allow_user_cancellation, setting_reason, created_by) 
                      VALUES (NULL, 1, 1, 0, 'Default global settings - card management enabled, blocking allowed, cancellation restricted', 'system')";
        
        if ($conn->query($insert_sql) === TRUE) {
            echo "✓ Default global settings added<br>";
        }
        
        echo "<br><strong>Setup Complete!</strong><br>";
        echo "Card access control system is now ready.<br><br>";
        echo "<strong>Admin Interface:</strong><br>";
        echo "• Individual customer control: <a href='secured/es/card_access_admin.php?admin=demo2024'>secured/es/card_access_admin.php?admin=demo2024</a><br>";
        echo "• Full admin interface: <a href='secured/es/admin_card_controls.php?admin_key=admin_demo_key_2024'>secured/es/admin_card_controls.php?admin_key=admin_demo_key_2024</a><br>";
        
    } else {
        throw new Exception("Error creating table: " . $conn->error);
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

$conn->close();
?>