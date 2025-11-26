<?php
require_once '../backend/db_connect.php';

echo "Updating schema for beneficiary-based token system...\n\n";

try {
    // Add beneficiary_verified column
    $sql = "ALTER TABLE transfer_tokens ADD COLUMN IF NOT EXISTS beneficiary_verified BOOLEAN DEFAULT FALSE AFTER verification_stage";
    if ($conn->query($sql)) {
        echo "✓ Added beneficiary_verified column\n";
    }
    
    // Add index for beneficiary lookups
    $sql = "ALTER TABLE transfer_tokens ADD INDEX IF NOT EXISTS idx_user_beneficiary (user_id, beneficiary_iban)";
    $conn->query($sql);
    echo "✓ Added beneficiary lookup index\n";
    
    echo "\nBeneficiary-Based Token System:\n";
    echo "==============================\n";
    echo "• Same token works for same beneficiary account\n";
    echo "• Verification stages tracked per beneficiary\n";
    echo "• Multiple transfers to same beneficiary use same token\n";
    echo "• Stage 3 completion verifies beneficiary for all future transfers\n\n";
    
    echo "✓ Schema updated successfully\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

$conn->close();
?>