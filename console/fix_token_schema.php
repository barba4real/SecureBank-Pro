<?php
require_once '../backend/db_connect.php';

echo "Adding missing columns to transfer_tokens...\n\n";

try {
    // Add verification_stage column
    $sql = "ALTER TABLE transfer_tokens ADD COLUMN verification_stage INT DEFAULT 0";
    if ($conn->query($sql)) {
        echo "✓ Added verification_stage column\n";
    } else {
        echo "Column may already exist: " . $conn->error . "\n";
    }
    
    // Add target_stage column
    $sql = "ALTER TABLE transfer_tokens ADD COLUMN target_stage INT DEFAULT 1";
    if ($conn->query($sql)) {
        echo "✓ Added target_stage column\n";
    } else {
        echo "Column may already exist: " . $conn->error . "\n";
    }
    
    echo "\n✓ Schema fixed - ready for testing\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

$conn->close();
?>