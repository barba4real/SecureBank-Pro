-- Replace 'your_database_name' with your actual database name
USE your_database_name;

-- Add missing columns (run each line separately, skip if error occurs)
ALTER TABLE `users` ADD COLUMN `user_id` varchar(20);
ALTER TABLE `users` ADD COLUMN `status` varchar(20) DEFAULT 'pending';
ALTER TABLE `users` ADD COLUMN `email_verified` tinyint(1) DEFAULT 0;
ALTER TABLE `users` ADD COLUMN `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE `accounts` ADD COLUMN `iban` varchar(34);
ALTER TABLE `accounts` ADD COLUMN `account_type` varchar(20) DEFAULT 'standard';
ALTER TABLE `accounts` ADD COLUMN `currency` varchar(3) DEFAULT 'EUR';
ALTER TABLE `accounts` ADD COLUMN `status` varchar(20) DEFAULT 'active';

ALTER TABLE `user_kyc_profiles` ADD COLUMN `sanctions_check` tinyint(1) DEFAULT 0;
ALTER TABLE `user_kyc_profiles` ADD COLUMN `source_of_wealth` tinyint(1) DEFAULT 0;
ALTER TABLE `user_kyc_profiles` ADD COLUMN `beneficial_ownership` tinyint(1) DEFAULT 0;
ALTER TABLE `user_kyc_profiles` ADD COLUMN `status` varchar(20) DEFAULT 'incomplete';

ALTER TABLE `loans` ADD COLUMN `monthly_payment` decimal(15,2) DEFAULT 0.00;
ALTER TABLE `loans` ADD COLUMN `remaining_balance` decimal(15,2) DEFAULT 0.00;
ALTER TABLE `loans` ADD COLUMN `disbursed_at` timestamp NULL;
ALTER TABLE `loans` ADD COLUMN `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Create missing tables
CREATE TABLE IF NOT EXISTS `system_activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `activity_type` varchar(50) DEFAULT 'other',
  `user_id` varchar(20),
  `description` text NOT NULL,
  `severity` varchar(20) DEFAULT 'info',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);

CREATE TABLE IF NOT EXISTS `loan_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `loan_id` varchar(50) NOT NULL,
  `payment_number` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `amount_due` decimal(15,2) NOT NULL,
  `amount_paid` decimal(15,2) DEFAULT 0.00,
  `principal_amount` decimal(15,2) NOT NULL,
  `interest_amount` decimal(15,2) NOT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `paid_at` timestamp NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);

-- Update data
UPDATE `users` SET `user_id` = CONCAT('USR', CHAR(65 + FLOOR(RAND() * 25)), UPPER(SUBSTRING(MD5(RAND()), 1, 7))) WHERE `user_id` IS NULL;
UPDATE `accounts` SET `iban` = CONCAT('EU00EURO', LPAD(FLOOR(RAND() * 1000000), 16, '0')) WHERE `iban` IS NULL;