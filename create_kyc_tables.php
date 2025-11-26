<?php
// Create missing KYC tables for the EurosBnks system
$conn = new mysqli('localhost', 'root', '', 'eurosbnks');
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

echo "Creating missing KYC tables...\n";

// Create user_profiles table
$sql_profiles = "CREATE TABLE IF NOT EXISTS user_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) COLLATE utf8mb4_general_ci NOT NULL,
    date_of_birth DATE NULL,
    mobile_number VARCHAR(20) NULL,
    address TEXT NULL,
    city VARCHAR(100) NULL,
    country VARCHAR(100) NULL,
    employment_status VARCHAR(100) NULL,
    monthly_income DECIMAL(15,2) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_profile (user_id),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB COLLATE=utf8mb4_general_ci";

if ($conn->query($sql_profiles)) {
    echo "✅ user_profiles table created successfully\n";
} else {
    echo "❌ Error creating user_profiles: " . $conn->error . "\n";
}

// Create user_kyc_profiles table
$sql_kyc = "CREATE TABLE IF NOT EXISTS user_kyc_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) COLLATE utf8mb4_general_ci NOT NULL,
    status ENUM('incomplete', 'pending_review', 'approved', 'rejected') DEFAULT 'incomplete',
    tier_level INT DEFAULT 1,
    loan_access BOOLEAN DEFAULT FALSE,
    sanctions_check BOOLEAN DEFAULT FALSE,
    source_of_wealth TEXT NULL,
    beneficial_ownership TEXT NULL,
    identity_verified BOOLEAN DEFAULT FALSE,
    address_verified BOOLEAN DEFAULT FALSE,
    income_verified BOOLEAN DEFAULT FALSE,
    reviewed_by VARCHAR(100) NULL,
    reviewed_at TIMESTAMP NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_kyc (user_id),
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_tier_level (tier_level)
) ENGINE=InnoDB COLLATE=utf8mb4_general_ci";

if ($conn->query($sql_kyc)) {
    echo "✅ user_kyc_profiles table created successfully\n";
} else {
    echo "❌ Error creating user_kyc_profiles: " . $conn->error . "\n";
}

// Create user_documents table if it doesn't exist
$sql_docs = "CREATE TABLE IF NOT EXISTS user_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) COLLATE utf8mb4_general_ci NOT NULL,
    document_type VARCHAR(100) NOT NULL,
    document_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    reviewed_by VARCHAR(100) NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB COLLATE=utf8mb4_general_ci";

if ($conn->query($sql_docs)) {
    echo "✅ user_documents table created successfully\n";
} else {
    echo "❌ Error creating user_documents: " . $conn->error . "\n";
}

// Create loan_applications table if it doesn't exist
$sql_loans = "CREATE TABLE IF NOT EXISTS loan_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) COLLATE utf8mb4_general_ci NOT NULL,
    loan_amount DECIMAL(15,2) NOT NULL,
    loan_purpose VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'active', 'completed', 'disbursed') DEFAULT 'pending',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    approved_at TIMESTAMP NULL,
    disbursed_at TIMESTAMP NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB COLLATE=utf8mb4_general_ci";

if ($conn->query($sql_loans)) {
    echo "✅ loan_applications table created successfully\n";
} else {
    echo "❌ Error creating loan_applications: " . $conn->error . "\n";
}

// Initialize some sample KYC profiles for existing users
echo "\nInitializing KYC profiles for existing users...\n";
$users_result = $conn->query("SELECT user_id FROM users");
$count = 0;
while ($user = $users_result->fetch_assoc()) {
    $user_id = $user['user_id'];
    
    // Insert default KYC profile if not exists
    $stmt = $conn->prepare("INSERT IGNORE INTO user_kyc_profiles (user_id, status, tier_level) VALUES (?, 'incomplete', 1)");
    $stmt->bind_param('s', $user_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $count++;
    }
    
    // Insert default user profile if not exists
    $stmt2 = $conn->prepare("INSERT IGNORE INTO user_profiles (user_id) VALUES (?)");
    $stmt2->bind_param('s', $user_id);
    $stmt2->execute();
}

echo "✅ Initialized KYC profiles for $count existing users\n";

$conn->close();
echo "\n🎉 KYC tables setup completed successfully!\n";
?>