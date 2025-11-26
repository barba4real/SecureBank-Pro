-- EurosBanks Database Schema Update Script (Safe Version)
-- This script safely adds missing columns to existing tables

-- Add missing columns to users table
ALTER TABLE `users` 
ADD COLUMN `user_id` varchar(20) AFTER `id`,
ADD COLUMN `status` enum('active','inactive','suspended','pending') DEFAULT 'pending' AFTER `password`,
ADD COLUMN `email_verified` tinyint(1) DEFAULT 0 AFTER `status`,
ADD COLUMN `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Add missing columns to accounts table  
ALTER TABLE `accounts`
ADD COLUMN `iban` varchar(34) AFTER `account_number`,
ADD COLUMN `account_type` enum('standard','premium','business','savings') DEFAULT 'standard' AFTER `iban`,
ADD COLUMN `currency` varchar(3) DEFAULT 'EUR' AFTER `balance`,
ADD COLUMN `status` enum('active','inactive','frozen','closed') DEFAULT 'active' AFTER `currency`;

-- Add missing columns to user_kyc_profiles table
ALTER TABLE `user_kyc_profiles`
ADD COLUMN `sanctions_check` tinyint(1) DEFAULT 0,
ADD COLUMN `source_of_wealth` tinyint(1) DEFAULT 0,
ADD COLUMN `beneficial_ownership` tinyint(1) DEFAULT 0,
ADD COLUMN `status` enum('incomplete','pending_review','approved','rejected') DEFAULT 'incomplete';

-- Add missing columns to loans table
ALTER TABLE `loans`
ADD COLUMN `monthly_payment` decimal(15,2) NOT NULL DEFAULT 0.00,
ADD COLUMN `remaining_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
ADD COLUMN `disbursed_at` timestamp NULL,
ADD COLUMN `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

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
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create system_activities table if not exists
CREATE TABLE IF NOT EXISTS `system_activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `activity_type` enum('user_registration','account_creation','transaction','loan_application','kyc_update','login','other') DEFAULT 'other',
  `user_id` varchar(20),
  `description` text NOT NULL,
  `severity` enum('info','warning','critical') DEFAULT 'info',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Update existing data
UPDATE `accounts` SET `iban` = CONCAT('EU00EURO', LPAD(`id`, 16, '0')) WHERE `iban` IS NULL;
UPDATE `users` SET `user_id` = CONCAT('USR', CHAR(65 + FLOOR(RAND() * 25)), UPPER(SUBSTRING(MD5(RAND()), 1, 7))) WHERE `user_id` IS NULL;

-- Insert sample activities
INSERT IGNORE INTO `system_activities` (`activity_type`, `description`, `severity`) VALUES
('user_registration', 'New user registration completed', 'info'),
('transaction', 'Large transaction detected', 'warning');