<?php
// Token Expiry Cron Job - Run every hour
require_once '../backend/db_connect.php';
require_once 'includes/transfer_integration.php';

$transferIntegration = new TransferIntegration($conn);

try {
    echo "[" . date('Y-m-d H:i:s') . "] Processing expired tokens...\n";
    
    $result = $transferIntegration->processExpiredTokens();
    
    echo "✓ Processed {$result['processed']} expired tokens\n";
    echo "✓ Deleted {$result['deleted']} tokens from database\n";
    echo "✓ Funds reversed to customer accounts\n\n";
    
    // Log the cleanup
    if ($result['processed'] > 0) {
        error_log("Token cleanup: {$result['processed']} expired tokens processed, {$result['deleted']} deleted");
    }
    
} catch (Exception $e) {
    echo "✗ Error processing expired tokens: " . $e->getMessage() . "\n";
    error_log("Token expiry error: " . $e->getMessage());
}

$conn->close();
?>