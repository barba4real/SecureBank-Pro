CREATE TABLE IF NOT EXISTS beneficiary_verification (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) NOT NULL,
    beneficiary_iban VARCHAR(50) NOT NULL,
    verification_stage INT NOT NULL DEFAULT 0,
    verified_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_beneficiary (user_id, beneficiary_iban),
    INDEX idx_user_iban (user_id, beneficiary_iban)
);