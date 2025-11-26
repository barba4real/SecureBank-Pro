CREATE TABLE IF NOT EXISTS account_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account_id VARCHAR(50),
    user_id VARCHAR(50),
    nickname VARCHAR(100),
    email_notifications TINYINT DEFAULT 1,
    sms_notifications TINYINT DEFAULT 1,
    daily_limit DECIMAL(10,2) DEFAULT 1000,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_account_user (account_id, user_id)
);