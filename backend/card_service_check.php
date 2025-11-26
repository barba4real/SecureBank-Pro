<?php
// Card service status checker for customer areas
function isCardServiceEnabled($conn) {
    try {
        $stmt = $conn->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'card_service_status'");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            if ($result && $row = $result->fetch_assoc()) {
                return ($row['setting_value'] === 'enabled');
            }
        }
    } catch (Exception $e) {
        // Default to enabled if table doesn't exist or error occurs
    }
    return true; // Default enabled
}

// Create system_settings table if it doesn't exist
function ensureSystemSettingsTable($conn) {
    try {
        $conn->query("CREATE TABLE IF NOT EXISTS system_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT NOT NULL,
            updated_by VARCHAR(100),
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
    } catch (Exception $e) {
        // Continue if table creation fails
    }
}
?>