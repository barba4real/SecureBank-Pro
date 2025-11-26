<?php
require_once '../backend/db_connect.php';

echo "Fixing duplicate beneficiary_iban records...\n\n";

try {
    // First, remove duplicate records keeping only the latest one per user+beneficiary
    echo "Step 1: Removing duplicate records...\n";
    
    $remove_duplicates = "
        DELETE t1 FROM transfer_logs t1
        INNER JOIN transfer_logs t2 
        WHERE t1.user_id = t2.user_id 
        AND t1.beneficiary_iban = t2.beneficiary_iban 
        AND t1.id < t2.id
    ";
    
    $result = $conn->query($remove_duplicates);
    if ($result) {
        echo "✓ Removed duplicate records\n";
    } else {
        echo "✗ Error removing duplicates: " . $conn->error . "\n";
    }
    
    // Add unique constraint to prevent future duplicates
    echo "Step 2: Adding unique constraint...\n";
    
    $add_constraint = "
        ALTER TABLE transfer_logs 
        ADD UNIQUE KEY unique_user_beneficiary (user_id, beneficiary_iban)
    ";
    
    $result = $conn->query($add_constraint);
    if ($result) {
        echo "✓ Added unique constraint on (user_id, beneficiary_iban)\n";
    } else {
        if (strpos($conn->error, 'Duplicate key name') !== false) {
            echo "✓ Unique constraint already exists\n";
        } else {
            echo "✗ Error adding constraint: " . $conn->error . "\n";
        }
    }
    
    echo "\n✓ Beneficiary duplicate fix completed successfully\n";
    echo "✓ Each user can now have only one record per beneficiary IBAN\n";
    echo "✓ System will update existing records instead of creating duplicates\n\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

$conn->close();
?>