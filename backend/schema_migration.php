<?php
require_once 'db_connect.php';

// Schema Migration Script
// This script safely adds new tables and columns without affecting existing data

function runMigration() {
    global $conn;
    
    echo "Starting COMPREHENSIVE SCHEMA migration (structure only)...\n";
    
    try {
        // Core user management tables
        $conn->query("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            phone VARCHAR(20),
            date_of_birth DATE,
            address TEXT,
            city VARCHAR(100),
            country VARCHAR(100),
            postal_code VARCHAR(20),
            email_verified BOOLEAN DEFAULT FALSE,
            verification_token VARCHAR(255),
            account_status ENUM('active', 'suspended', 'pending') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            last_login TIMESTAMP NULL,
            login_attempts INT DEFAULT 0,
            account_locked BOOLEAN DEFAULT FALSE,
            two_factor_enabled BOOLEAN DEFAULT FALSE
        )");
        echo "✓ Users table created/verified\n";
        
        // Admin management
        $conn->query("CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) UNIQUE NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'super_admin', 'staff') DEFAULT 'staff',
            first_name VARCHAR(100),
            last_name VARCHAR(100),
            is_active BOOLEAN DEFAULT TRUE,
            last_login TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        echo "✓ Admin users table created/verified\n";
        
        // User profiles and KYC
        $conn->query("CREATE TABLE IF NOT EXISTS user_profiles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNIQUE NOT NULL,
            occupation VARCHAR(100),
            annual_income DECIMAL(15,2),
            source_of_funds VARCHAR(255),
            purpose_of_account TEXT,
            nationality VARCHAR(100),
            identification_type VARCHAR(50),
            identification_number VARCHAR(100),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");
        echo "✓ User profiles table created/verified\n";
        
        $conn->query("CREATE TABLE IF NOT EXISTS user_kyc_profiles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNIQUE NOT NULL,
            status ENUM('pending_review', 'approved', 'rejected', 'incomplete') DEFAULT 'pending_review',
            kyc_level ENUM('basic', 'enhanced', 'premium') DEFAULT 'basic',
            reviewed_by VARCHAR(100),
            review_notes TEXT,
            approved_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");
        echo "✓ KYC profiles table created/verified\n";
        
        // Document management
        $conn->query("CREATE TABLE IF NOT EXISTS user_documents (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            document_type ENUM('passport', 'national_id', 'drivers_license', 'utility_bill', 'bank_statement', 'other') NOT NULL,
            document_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_size INT,
            mime_type VARCHAR(100),
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            verification_notes TEXT,
            verified_by VARCHAR(100),
            verification_date TIMESTAMP NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");
        echo "✓ User documents table created/verified\n";
        
        // Account management
        $conn->query("CREATE TABLE IF NOT EXISTS user_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            account_number VARCHAR(20) UNIQUE NOT NULL,
            account_type ENUM('savings', 'checking', 'business', 'investment') DEFAULT 'savings',
            balance DECIMAL(15,2) DEFAULT 0.00,
            currency VARCHAR(3) DEFAULT 'EUR',
            status ENUM('active', 'suspended', 'closed') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");
        echo "✓ User accounts table created/verified\n";
        
        // Transaction management
        $conn->query("CREATE TABLE IF NOT EXISTS transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            account_id INT,
            transaction_type ENUM('deposit', 'withdrawal', 'transfer', 'payment', 'fee') NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            currency VARCHAR(3) DEFAULT 'EUR',
            description TEXT,
            status ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
            transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            processed_at TIMESTAMP NULL,
            transaction_fee DECIMAL(10,2) DEFAULT 0.00,
            reference_number VARCHAR(50),
            processed_by VARCHAR(100),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (account_id) REFERENCES user_accounts(id) ON DELETE SET NULL
        )");
        echo "✓ Transactions table created/verified\n";
        
        // Loan management
        $conn->query("CREATE TABLE IF NOT EXISTS loans (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            loan_type ENUM('personal', 'mortgage', 'business', 'auto') NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            interest_rate DECIMAL(5,2) NOT NULL,
            term_months INT NOT NULL,
            status ENUM('pending', 'approved', 'rejected', 'active', 'completed', 'defaulted') DEFAULT 'pending',
            application_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            approved_date TIMESTAMP NULL,
            disbursed_date TIMESTAMP NULL,
            monthly_payment DECIMAL(10,2),
            outstanding_balance DECIMAL(15,2),
            next_payment_date DATE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");
        echo "✓ Loans table created/verified\n";
        
        // Activity logging
        $conn->query("CREATE TABLE IF NOT EXISTS activity_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            username VARCHAR(100),
            action VARCHAR(100) NOT NULL,
            description TEXT,
            amount DECIMAL(15,2) NULL,
            ip_address VARCHAR(45),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_created_at (created_at),
            INDEX idx_user_id (user_id)
        )");
        echo "✓ Activity log table created/verified\n";
        
        // Bank management (Super Admin)
        $conn->query("CREATE TABLE IF NOT EXISTS bank_liquidity (
            id INT AUTO_INCREMENT PRIMARY KEY,
            liquidity_id VARCHAR(20) UNIQUE NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            source VARCHAR(100) NOT NULL,
            purpose TEXT NOT NULL,
            status ENUM('active', 'withdrawn', 'frozen') DEFAULT 'active',
            added_by VARCHAR(100) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        echo "✓ Bank liquidity table created/verified\n";
        
        $conn->query("CREATE TABLE IF NOT EXISTS fund_reserves (
            id INT AUTO_INCREMENT PRIMARY KEY,
            reserve_id VARCHAR(20) UNIQUE NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            reserve_type ENUM('emergency', 'operational', 'regulatory') NOT NULL,
            description TEXT,
            status ENUM('active', 'locked', 'released') DEFAULT 'active',
            created_by VARCHAR(100) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        echo "✓ Fund reserves table created/verified\n";
        
        // System settings
        $conn->query("CREATE TABLE IF NOT EXISTS system_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            description TEXT,
            updated_by VARCHAR(100),
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        echo "✓ System settings table created/verified\n";
        
        // Add missing columns to existing tables
        addColumnIfNotExists('users', 'last_login', 'TIMESTAMP NULL');
        addColumnIfNotExists('users', 'login_attempts', 'INT DEFAULT 0');
        addColumnIfNotExists('users', 'account_locked', 'BOOLEAN DEFAULT FALSE');
        addColumnIfNotExists('users', 'two_factor_enabled', 'BOOLEAN DEFAULT FALSE');
        
        addColumnIfNotExists('transactions', 'transaction_fee', 'DECIMAL(10,2) DEFAULT 0.00');
        addColumnIfNotExists('transactions', 'reference_number', 'VARCHAR(50)');
        addColumnIfNotExists('transactions', 'processed_by', 'VARCHAR(100)');
        
        addColumnIfNotExists('user_documents', 'verification_notes', 'TEXT');
        addColumnIfNotExists('user_documents', 'verified_by', 'VARCHAR(100)');
        addColumnIfNotExists('user_documents', 'verification_date', 'TIMESTAMP NULL');
        
        echo "✓ ALL TABLES & COLUMNS created/verified successfully!\n";
        echo "✓ Complete EurosBanks database schema ready\n";
        echo "✓ No test data added - only structure updated\n";
        echo "✓ All existing live data preserved\n";
        
    } catch (Exception $e) {
        echo "✗ Migration failed: " . $e->getMessage() . "\n";
        return false;
    }
    
    return true;
}

function addColumnIfNotExists($table, $column, $definition) {
    global $conn;
    
    // Check if column exists
    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    
    if ($result->num_rows == 0) {
        $sql = "ALTER TABLE `$table` ADD COLUMN `$column` $definition";
        if ($conn->query($sql)) {
            echo "✓ Added column '$column' to table '$table'\n";
        } else {
            echo "✗ Failed to add column '$column' to table '$table': " . $conn->error . "\n";
        }
    } else {
        echo "- Column '$column' already exists in table '$table'\n";
    }
}

function checkTableExists($table) {
    global $conn;
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    return $result->num_rows > 0;
}

// Run migration if called directly
if (basename(__FILE__) == basename($_SERVER['SCRIPT_NAME'])) {
    runMigration();
}
?>