<?php
require_once 'backend/db_connect.php';

echo "=== FIXING TOKEN SYSTEM DATABASE CONFLICT ===\n\n";

try {
    // Check if transfer_log_id column exists in token_communication_history
    $result = $conn->query("SHOW COLUMNS FROM token_communication_history LIKE 'transfer_log_id'");
    
    if ($result->num_rows == 0) {
        echo "Adding transfer_log_id column to token_communication_history...\n";
        $conn->query("ALTER TABLE token_communication_history ADD COLUMN transfer_log_id INT(11) AFTER token_log_id");
        echo "✅ transfer_log_id column added\n";
        
        // Add index for performance
        $conn->query("ALTER TABLE token_communication_history ADD INDEX idx_transfer_log_id (transfer_log_id)");
        echo "✅ Index added for transfer_log_id\n";
        
    } else {
        echo "✅ transfer_log_id column already exists\n";
    }
    
    // Create a view to unify both approaches (for backward compatibility)
    echo "\nCreating unified token view for backward compatibility...\n";
    
    $viewSQL = "
    CREATE OR REPLACE VIEW unified_token_logs AS
    SELECT 
        tl.id as transfer_id,
        tl.transfer_token as token_code,
        tl.transaction_id,
        tl.user_id,
        tl.amount,
        tl.fee,
        tl.beneficiary_name,
        tl.beneficiary_iban,
        tl.bank_name,
        tl.status as transfer_status,
        tl.created_at as generated_at,
        tl.updated_at,
        u.full_name as customer_name,
        u.email as customer_email,
        COALESCE(u.mobile_number, u.phone) as customer_mobile,
        COUNT(tch.id) as communication_count,
        MAX(tch.sent_at) as last_communication_at
    FROM transfer_logs tl
    LEFT JOIN users u ON tl.user_id = u.user_id
    LEFT JOIN token_communication_history tch ON tl.id = tch.transfer_log_id
    WHERE tl.transfer_token IS NOT NULL
    GROUP BY tl.id
    ORDER BY tl.created_at DESC
    ";
    
    $conn->query($viewSQL);
    echo "✅ Unified token view created\n";
    
    // Show statistics
    echo "\n=== TOKEN SYSTEM STATISTICS ===\n";
    
    $result = $conn->query("SELECT COUNT(*) as total_transfers FROM transfer_logs WHERE transfer_token IS NOT NULL");
    $total_tokens = $result ? $result->fetch_assoc()['total_transfers'] : 0;
    echo "Total transfer tokens: $total_tokens\n";
    
    $result = $conn->query("SELECT COUNT(*) as completed FROM transfer_logs WHERE status IN ('completed', 'used') AND transfer_token IS NOT NULL");
    $completed_tokens = $result ? $result->fetch_assoc()['completed'] : 0;
    echo "Completed/Used tokens: $completed_tokens\n";
    
    $result = $conn->query("SELECT COUNT(*) as communications FROM token_communication_history WHERE transfer_log_id IS NOT NULL");
    $communications = $result ? $result->fetch_assoc()['communications'] : 0;
    echo "Communications sent: $communications\n";
    
    echo "\n✅ TOKEN SYSTEM SUCCESSFULLY UNIFIED!\n";
    echo "\nRecommendations:\n";
    echo "1. ✅ Use transfer_logs as main token table (DONE)\n";
    echo "2. ✅ Link token_communication_history to transfer_logs (DONE)\n";
    echo "3. 🔄 Consider dropping redundant tables:\n";
    echo "   - token_generation_logs (redundant with transfer_logs)\n";
    echo "   - token_email_delivery_log (redundant with token_communication_history)\n";
    echo "   - token_usage_log (redundant with transfer_logs status)\n";
    echo "4. ✅ Keep token_statistics_daily for analytics (KEEP)\n";
    echo "5. ✅ Keep token_communication_history for audit trail (KEEP)\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>