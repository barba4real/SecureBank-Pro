-- Database Structure Update Migration
-- Only modifies table structure, preserves all existing data

-- Add new columns
ALTER TABLE users ADD COLUMN IF NOT EXISTS two_factor_enabled BOOLEAN DEFAULT FALSE;
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login_ip VARCHAR(45);

-- Modify existing columns
ALTER TABLE users MODIFY COLUMN phone VARCHAR(20);
ALTER TABLE transactions MODIFY COLUMN amount DECIMAL(15,4);

-- Add indexes for performance
CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);
CREATE INDEX IF NOT EXISTS idx_transactions_date ON transactions(created_at);

-- Create new tables if needed
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Add constraints
ALTER TABLE transfer_logs ADD CONSTRAINT chk_amount_positive CHECK (amount > 0);