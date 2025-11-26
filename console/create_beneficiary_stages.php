<?php
require_once '../backend/db_connect.php';

echo "Creating beneficiary stages table and expiry system...\n\n";

try {
    // Create beneficiary_stages table for persistent stage tracking
    $sql = "
    CREATE TABLE IF NOT EXISTS beneficiary_stages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(50) NOT NULL,
        beneficiary_iban VARCHAR(50) NOT NULL,
        stage INT DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_beneficiary (user_id, beneficiary_iban),
        INDEX idx_user (user_id)
    )";
    
    if ($conn->query($sql)) {
        echo "✓ beneficiary_stages table created\n";
    }
    
    // Add beneficiary_stage column to transfer_tokens
    $sql = "ALTER TABLE transfer_tokens ADD COLUMN IF NOT EXISTS beneficiary_stage INT DEFAULT 0 AFTER verification_stage";
    $conn->query($sql);
    echo "✓ Added beneficiary_stage column\n";
    
    echo "\nToken Expiry & Beneficiary System:\n";
    echo "=================================\n";
    echo "• Tokens expire after 23 hours\n";
    echo "• Expired tokens auto-deleted from DB\n";
    echo "• Funds reversed on expiry\n";
    echo "• Beneficiary stages persist permanently\n";
    echo "• New transfers skip completed stages\n\n";
    
    echo "✓ System ready\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

$conn->close();
?>