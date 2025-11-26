<?php
require_once 'backend/db_connect.php';
require_once 'console/includes/transfer_integration.php';

$transferIntegration = new TransferIntegration($conn);

echo "Running token expiry check...\n";

try {
    $result = $transferIntegration->processExpiredTokens();
    echo "Processed expired tokens:\n";
    echo "- Tokens processed: " . $result['processed'] . "\n";
    echo "- Funds reversed: " . $result['funds_reversed'] . "\n";
    echo "- Total amount reversed: €" . number_format($result['total_amount'], 2) . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "Token expiry check completed.\n";
?>