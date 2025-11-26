CREATE TABLE IF NOT EXISTS suspicious_activity (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) NOT NULL,
    activity_type VARCHAR(50) NOT NULL,
    details JSON,
    ip_address VARCHAR(45),
    flagged_for_review BOOLEAN DEFAULT TRUE,
    reviewed_by VARCHAR(50),
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_flagged (flagged_for_review)
);