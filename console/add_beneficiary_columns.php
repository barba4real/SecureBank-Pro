<?php
require_once '../backend/db_connect.php';

echo "Adding beneficiary columns to transfer_tokens table...\n\n";

try {
    // Add beneficiary_name column
    $sql = "ALTER TABLE transfer_tokens ADD COLUMN beneficiary_name VARCHAR(255) AFTER max_amount";
    if ($conn->query($sql)) {
        echo "✓ Added beneficiary_name column\n";
    } else {
        echo "Column may already exist: " . $conn->error . "\n";
    }
    
    // Add beneficiary_iban column
    $sql = "ALTER TABLE transfer_tokens ADD COLUMN beneficiary_iban VARCHAR(50) AFTER beneficiary_name";
    if ($conn->query($sql)) {
        echo "✓ Added beneficiary_iban column\n";
    } else {
        echo "Column may already exist: " . $conn->error . "\n";
    }
    
    // Add index for better performance
    $sql = "ALTER TABLE transfer_tokens ADD INDEX idx_user_beneficiary (user_id, beneficiary_iban)";
    if ($conn->query($sql)) {
        echo "✓ Added performance index\n";
    } else {
        echo "Index may already exist: " . $conn->error . "\n";
    }
    
    echo "\n✓ Beneficiary columns added successfully\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

$conn->close();
?>