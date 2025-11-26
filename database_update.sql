-- EurosBanks Database Schema Update Script
-- This script will create missing tables and add missing columns
-- Run this script to update your database to match the current system requirements

-- Create users table if not exists
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(20) NOT NULL UNIQUE,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `status` enum('active','inactive','suspended','pending') DEFAULT 'pending',
  `email_verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create user_profiles table if not exists
CREATE TABLE IF NOT EXISTS `user_profiles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(20) NOT NULL,
  `mobile_number` varchar(20),
  `date_of_birth` date,
  `address` text,
  `city` varchar(100),
  `country` varchar(100),
  `employment_status` enum('employed','self_employed','unemployed','retired','student') DEFAULT 'employed',
  `monthly_income` decimal(15,2) DEFAULT 0.00,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create user_kyc_profiles table if not exists
CREATE TABLE IF NOT EXISTS `user_kyc_profiles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(20) NOT NULL,
  `preferred_name` varchar(255),
  `risk_tolerance` enum('low','medium','high') DEFAULT 'medium',
  `net_worth` decimal(15,2) DEFAULT 0.00,
  `investment_experience` enum('beginner','intermediate','advanced') DEFAULT 'beginner',
  `sanctions_check` tinyint(1) DEFAULT 0,
  `source_of_wealth` tinyint(1) DEFAULT 0,
  `beneficial_ownership` tinyint(1) DEFAULT 0,
  `status` enum('incomplete','pending_review','approved','rejected') DEFAULT 'incomplete',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create accounts table if not exists
CREATE TABLE IF NOT EXISTS `accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(20) NOT NULL,
  `account_number` varchar(20) NOT NULL UNIQUE,
  `iban` varchar(34),
  `account_type` enum('standard','premium','business','savings') DEFAULT 'standard',
  `balance` decimal(15,2) DEFAULT 0.00,
  `currency` varchar(3) DEFAULT 'EUR',
  `status` enum('active','inactive','frozen','closed') DEFAULT 'active',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `account_number` (`account_number`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_iban` (`iban`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create user_documents table if not exists
CREATE TABLE IF NOT EXISTS `user_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(20) NOT NULL,
  `file_path_id_document` varchar(500),
  `file_path_joint_id_document` varchar(500),
  `file_path_guardian_id_document` varchar(500),
  `file_path_incorporation_cert` varchar(500),
  `document_type` enum('id_document','joint_id','guardian_id','incorporation_cert','other') DEFAULT 'other',
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `uploaded_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` timestamp NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create transactions table if not exists
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_id` varchar(50) NOT NULL UNIQUE,
  `from_account` varchar(20),
  `to_account` varchar(20) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `currency` varchar(3) DEFAULT 'EUR',
  `transaction_type` enum('transfer','deposit','withdrawal','fee','interest') DEFAULT 'transfer',
  `description` text,
  `status` enum('pending','completed','failed','cancelled') DEFAULT 'pending',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `processed_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaction_id` (`transaction_id`),
  KEY `idx_from_account` (`from_account`),
  KEY `idx_to_account` (`to_account`),
  KEY `idx_status` (`status`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create loans table if not exists
CREATE TABLE IF NOT EXISTS `loans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` varchar(50) NOT NULL UNIQUE,
  `user_id` varchar(20) NOT NULL,
  `account_number` varchar(20) NOT NULL,
  `loan_amount` decimal(15,2) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL,
  `loan_term` int(11) NOT NULL COMMENT 'Term in months',
  `monthly_payment` decimal(15,2) NOT NULL,
  `remaining_balance` decimal(15,2) NOT NULL,
  `loan_type` enum('personal','mortgage','business','auto') DEFAULT 'personal',
  `status` enum('pending','approved','active','completed','defaulted') DEFAULT 'pending',
  `disbursed_at` timestamp NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `loan_id` (`loan_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_account_number` (`account_number`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create loan_payments table if not exists
CREATE TABLE IF NOT EXISTS `loan_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` varchar(50) NOT NULL,
  `payment_number` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `amount_due` decimal(15,2) NOT NULL,
  `amount_paid` decimal(15,2) DEFAULT 0.00,
  `principal_amount` decimal(15,2) NOT NULL,
  `interest_amount` decimal(15,2) NOT NULL,
  `status` enum('pending','paid','overdue','partial') DEFAULT 'pending',
  `paid_at` timestamp NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_loan_id` (`loan_id`),
  KEY `idx_due_date` (`due_date`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create admin_users table if not exists
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `role` enum('admin','manager','operator') DEFAULT 'operator',
  `status` enum('active','inactive') DEFAULT 'active',
  `last_login` timestamp NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create system_activities table for live alerts
CREATE TABLE IF NOT EXISTS `system_activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `activity_type` enum('user_registration','account_creation','transaction','loan_application','kyc_update','login','other') DEFAULT 'other',
  `user_id` varchar(20),
  `description` text NOT NULL,
  `severity` enum('info','warning','critical') DEFAULT 'info',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_type` (`activity_type`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_severity` (`severity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add missing columns to existing tables (these will be ignored if columns already exist)

-- Add columns to users table
ALTER TABLE `users` 
ADD COLUMN IF NOT EXISTS `user_id` varchar(20) NOT NULL UNIQUE AFTER `id`,
ADD COLUMN IF NOT EXISTS `status` enum('active','inactive','suspended','pending') DEFAULT 'pending' AFTER `password`,
ADD COLUMN IF NOT EXISTS `email_verified` tinyint(1) DEFAULT 0 AFTER `status`,
ADD COLUMN IF NOT EXISTS `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Add indexes if they don't exist
ALTER TABLE `users` ADD INDEX IF NOT EXISTS `idx_user_id` (`user_id`);
ALTER TABLE `users` ADD INDEX IF NOT EXISTS `idx_email` (`email`);

-- Add columns to accounts table
ALTER TABLE `accounts` 
ADD COLUMN IF NOT EXISTS `iban` varchar(34) AFTER `account_number`,
ADD COLUMN IF NOT EXISTS `account_type` enum('standard','premium','business','savings') DEFAULT 'standard' AFTER `iban`,
ADD COLUMN IF NOT EXISTS `currency` varchar(3) DEFAULT 'EUR' AFTER `balance`,
ADD COLUMN IF NOT EXISTS `status` enum('active','inactive','frozen','closed') DEFAULT 'active' AFTER `currency`;

-- Add indexes to accounts table
ALTER TABLE `accounts` ADD INDEX IF NOT EXISTS `idx_user_id` (`user_id`);
ALTER TABLE `accounts` ADD INDEX IF NOT EXISTS `idx_iban` (`iban`);

-- Add columns to user_kyc_profiles table
ALTER TABLE `user_kyc_profiles` 
ADD COLUMN IF NOT EXISTS `sanctions_check` tinyint(1) DEFAULT 0 AFTER `investment_experience`,
ADD COLUMN IF NOT EXISTS `source_of_wealth` tinyint(1) DEFAULT 0 AFTER `sanctions_check`,
ADD COLUMN IF NOT EXISTS `beneficial_ownership` tinyint(1) DEFAULT 0 AFTER `source_of_wealth`,
ADD COLUMN IF NOT EXISTS `status` enum('incomplete','pending_review','approved','rejected') DEFAULT 'incomplete' AFTER `beneficial_ownership`;

-- Insert default admin user if not exists
INSERT IGNORE INTO `admin_users` (`username`, `password`, `full_name`, `email`, `role`) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@eurosbanks.com', 'admin');

-- Insert BANK_RESERVES account if not exists
INSERT IGNORE INTO `accounts` (`user_id`, `account_number`, `iban`, `account_type`, `balance`, `status`) 
VALUES ('SYSTEM', 'BANK_RESERVES', 'EU00EURO0000000000000000', 'business', 1000000.00, 'active');

-- Create sample system activities for testing
INSERT IGNORE INTO `system_activities` (`activity_type`, `description`, `severity`) VALUES
('user_registration', 'New user registration completed', 'info'),
('transaction', 'Large transaction detected (>€10,000)', 'warning'),
('kyc_update', 'KYC status updated to approved', 'info');

-- Update user_id format for existing users (convert USR_ to new format)
UPDATE `users` SET `user_id` = CONCAT('USR', 
    CHAR(65 + FLOOR(RAND() * 25)), -- Random letter A-Z (excluding O handled separately)
    UPPER(SUBSTRING(MD5(RAND()), 1, 7))
) WHERE `user_id` LIKE 'USR_%' AND LENGTH(`user_id`) > 12;

-- Ensure all accounts have IBANs (basic format)
UPDATE `accounts` SET `iban` = CONCAT('EU00EURO', LPAD(`id`, 16, '0')) 
WHERE `iban` IS NULL OR `iban` = '';

-- Add foreign key constraints if they don't exist
SET foreign_key_checks = 0;

ALTER TABLE `user_profiles` 
ADD CONSTRAINT IF NOT EXISTS `fk_user_profiles_user_id` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE;

ALTER TABLE `user_kyc_profiles` 
ADD CONSTRAINT IF NOT EXISTS `fk_user_kyc_profiles_user_id` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE;

ALTER TABLE `accounts` 
ADD CONSTRAINT IF NOT EXISTS `fk_accounts_user_id` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE;

ALTER TABLE `user_documents` 
ADD CONSTRAINT IF NOT EXISTS `fk_user_documents_user_id` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE;

ALTER TABLE `loans` 
ADD CONSTRAINT IF NOT EXISTS `fk_loans_user_id` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE;

SET foreign_key_checks = 1;

-- Optimize tables
OPTIMIZE TABLE `users`, `user_profiles`, `user_kyc_profiles`, `accounts`, `transactions`, `loans`, `user_documents`, `system_activities`;

-- Show completion message
SELECT 'Database schema update completed successfully!' as Status;