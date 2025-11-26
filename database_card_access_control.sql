-- Create admin_card_controls table for individual customer access control
CREATE TABLE IF NOT EXISTS admin_card_controls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) NULL,  -- NULL for global settings, specific user_id for individual controls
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default global settings
INSERT IGNORE INTO admin_card_controls (user_id, card_management_visible, allow_user_blocking, allow_user_cancellation, setting_reason, created_by) 
VALUES (NULL, 1, 1, 0, 'Default global settings - card management enabled, blocking allowed, cancellation restricted', 'system');