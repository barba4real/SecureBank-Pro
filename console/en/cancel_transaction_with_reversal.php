<?php
/**
 * API endpoint to cancel transaction with immediate fund reversal
 */
session_start();
require_once 'auth.php';
header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Check if user is super admin for fund reversal operations
if (!isSuperAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Super admin privileges required for fund reversal']);
    exit;
}

try {
    // Get request data
    $input = json_decode(file_get_contents('php://input'), true);
    $transaction_id = $input['transaction_id'] ?? '';
    $reason = $input['reason'] ?? '';
    $action_type = $input['action_type'] ?? 'admin_cancellation';
    
    if (empty($transaction_id)) {
        throw new Exception("Transaction ID is required");
    }
    
    if (empty($reason)) {
        throw new Exception("Cancellation reason is required");
    }

    // Database connection
    $servername = "localhost";
    $username = "dave_eurosbnksuser"; 
    $password = "EurosBnksVPS2026";
    $dbname = "dave_eurosbnks";

    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }

    // Start database transaction for atomic operations
    $conn->autocommit(false);
    
    try {
        // Get client IP address for logging
        $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 
                     $_SERVER['HTTP_X_REAL_IP'] ?? 
                     $_SERVER['REMOTE_ADDR'] ?? 
                     'Unknown';
        
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        // Get transaction details first
        $stmt = $conn->prepare("SELECT t.*, u.full_name, u.email FROM transactions t 
                               LEFT JOIN users u ON t.user_id = u.user_id 
                               WHERE t.transaction_id = ?");
        $stmt->bind_param("s", $transaction_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if (!$result || $result->num_rows === 0) {
            throw new Exception("Transaction not found");
        }
        
        $transaction = $result->fetch_assoc();
        
        if (!in_array($transaction['status'], ['pending', 'failed'])) {
            throw new Exception("Only pending or failed transactions can be cancelled with reversal");
        }
        
        // Update transaction status to cancelled
        $stmt = $conn->prepare("UPDATE transactions SET 
                               status = 'cancelled', 
                               updated_at = NOW() 
                               WHERE transaction_id = ?");
        $stmt->bind_param("s", $transaction_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to cancel transaction");
        }
        
        // Add/Update IP logging columns in transfer_logs if needed
        $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45)");
        $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS user_agent TEXT");
        $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS admin_notes TEXT");
        
        // Log the cancellation in transfer_logs with IP
        $stmt = $conn->prepare("INSERT INTO transfer_logs (
                               transaction_id, user_id, transfer_type, amount, 
                               status, ip_address, user_agent, admin_notes,
                               from_account, beneficiary_name, reference,
                               created_at, updated_at
                               ) VALUES (?, ?, 'cancellation', ?, 'cancelled', ?, ?, ?, ?, ?, ?, NOW(), NOW())");
                               
        $admin_notes = "Admin cancellation with fund reversal. Reason: " . $reason . " | Admin: " . ($_SESSION['admin_username'] ?? 'Unknown');
        
        $stmt->bind_param("ssdsssssss", 
            $transaction_id,
            $transaction['user_id'],
            $transaction['amount'],
            $ip_address,
            $user_agent,
            $admin_notes,
            $transaction['from_account'],
            $transaction['full_name'],
            "CANCELLATION - " . $reason
        );
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to log cancellation");
        }
        
        // Enhanced fund reversal process - handles reserved funds and long-term holds
        $reversal_amount = floatval($transaction['amount']);
        $transaction_date = new DateTime($transaction['created_at']);
        $current_date = new DateTime();
        $days_held = $current_date->diff($transaction_date)->days;
        
        if ($reversal_amount > 0 && !empty($transaction['from_account'])) {
            
            // Step 1: Check for and release any reserved funds associated with this transaction
            $reserved_check = $conn->prepare("SELECT * FROM account_reserves WHERE transaction_id = ? OR reference LIKE ?");
            $reserve_ref_pattern = "%$transaction_id%";
            $reserved_check->bind_param("ss", $transaction_id, $reserve_ref_pattern);
            $reserved_check->execute();
            $reserved_result = $reserved_check->get_result();
            
            $total_released = 0;
            while ($reserve = $reserved_result->fetch_assoc()) {
                // Release reserved funds back to account
                $release_stmt = $conn->prepare("UPDATE user_accounts SET available_balance = available_balance + ? WHERE account_number = ?");
                $release_stmt->bind_param("ds", $reserve['reserved_amount'], $reserve['account_number']);
                
                if ($release_stmt->execute()) {
                    $total_released += floatval($reserve['reserved_amount']);
                    
                    // Remove the reservation record
                    $remove_reserve = $conn->prepare("DELETE FROM account_reserves WHERE id = ?");
                    $remove_reserve->bind_param("i", $reserve['id']);
                    $remove_reserve->execute();
                    
                    // Log the reserve release
                    $reserve_log = $conn->prepare("INSERT INTO transfer_logs (
                                                 transaction_id, user_id, transfer_type, amount,
                                                 status, ip_address, user_agent, admin_notes,
                                                 from_account, reference, created_at, updated_at
                                                 ) VALUES (?, ?, 'reserve_release', ?, 'completed', ?, ?, ?, ?, ?, NOW(), NOW())");
                    
                    $reserve_notes = "Reserved fund release for cancelled transaction. Reserved for $days_held days. Amount: €" . number_format($reserve['reserved_amount'], 2) . " | Admin: " . ($_SESSION['admin_username'] ?? 'Unknown');
                    $reserve_reference = "RESERVE_RELEASE-" . $transaction_id . "-" . $reserve['id'];
                    
                    $reserve_log->bind_param("ssdsssss",
                        $transaction_id,
                        $transaction['user_id'],
                        $reserve['reserved_amount'],
                        $ip_address,
                        $user_agent,
                        $reserve_notes,
                        $reserve['account_number'],
                        $reserve_reference
                    );
                    
                    $reserve_log->execute();
                }
            }
            
            // Step 2: Process standard fund reversal
            $reversal_notes = "Complete fund reversal for cancelled transaction. ";
            $reversal_notes .= "Standard Amount: €" . number_format($reversal_amount, 2) . " ";
            if ($total_released > 0) {
                $reversal_notes .= "| Reserved Funds Released: €" . number_format($total_released, 2) . " ";
            }
            $reversal_notes .= "| Held for $days_held days | Admin: " . ($_SESSION['admin_username'] ?? 'Unknown');
            
            // Check if this is a long-term hold (over 7 days)
            $is_long_term = $days_held > 7;
            if ($is_long_term) {
                $reversal_notes .= " | LONG-TERM HOLD RESOLVED";
            }
            
            // Log the primary fund reversal
            $stmt = $conn->prepare("INSERT INTO transfer_logs (
                                   transaction_id, user_id, transfer_type, amount,
                                   status, ip_address, user_agent, admin_notes,
                                   from_account, to_account, reference,
                                   created_at, updated_at
                                   ) VALUES (?, ?, 'reversal', ?, 'completed', ?, ?, ?, ?, ?, ?, NOW(), NOW())");
                                   
            $reversal_reference = "REVERSAL-" . $transaction_id . "-" . date('YmdHis');
            $total_reversal = $reversal_amount + $total_released;
            
            $stmt->bind_param("ssdsssssss",
                $transaction_id,
                $transaction['user_id'],
                $total_reversal,
                $ip_address,
                $user_agent,
                $reversal_notes,
                "SYSTEM_REVERSAL",
                $transaction['from_account'],
                $reversal_reference
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to log fund reversal");
            }
            
            // Step 3: Update customer account balance if account exists
            $account_update = $conn->prepare("UPDATE user_accounts SET available_balance = available_balance + ? WHERE account_number = ?");
            if ($account_update) {
                $account_update->bind_param("ds", $total_reversal, $transaction['from_account']);
                $account_update->execute();
            }
        }
        
        // Commit all changes
        $conn->commit();
        
        // Send enhanced notification email if customer email exists
        if (!empty($transaction['email'])) {
            $subject = "Transaction Cancelled - Complete Fund Reversal Processed";
            $message = "Dear " . ($transaction['full_name'] ?? 'Customer') . ",\n\n";
            $message .= "Your transaction " . $transaction_id . " has been cancelled and all associated funds have been fully reversed.\n\n";
            
            $message .= "REVERSAL DETAILS:\n";
            $message .= "• Transaction Amount: €" . number_format($reversal_amount, 2) . "\n";
            if (isset($total_released) && $total_released > 0) {
                $message .= "• Reserved Funds Released: €" . number_format($total_released, 2) . "\n";
                $message .= "• Total Amount Returned: €" . number_format($total_reversal, 2) . "\n";
            } else {
                $message .= "• Total Amount Returned: €" . number_format($reversal_amount, 2) . "\n";
            }
            $message .= "• Transaction was held for: $days_held days\n";
            if (isset($is_long_term) && $is_long_term) {
                $message .= "• Status: Long-term hold resolved\n";
            }
            $message .= "• Cancellation Reason: " . $reason . "\n\n";
            
            $message .= "WHAT HAPPENS NEXT:\n";
            $message .= "• All funds have been immediately returned to your account\n";
            $message .= "• Any reserved balances have been released\n";
            $message .= "• Your account balance has been updated\n";
            if (isset($is_long_term) && $is_long_term) {
                $message .= "• Long-term fund holds have been completely resolved\n";
            }
            $message .= "• You will receive a separate confirmation for fund availability\n\n";
            
            $message .= "If you have any questions about this reversal or need assistance with future transactions, please contact our support team.\n\n";
            $message .= "Best regards,\nEurosBank Customer Service Team\n";
            $message .= "Reference: " . $reversal_reference;
            
            // Use simple mail for now - in production, use the professional email service
            @mail($transaction['email'], $subject, $message, "From: noreply@eurosbank.com\r\nReply-To: support@eurosbank.com");
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Transaction cancelled and complete fund reversal processed successfully',
            'transaction_id' => $transaction_id,
            'reversal_details' => [
                'standard_amount' => $reversal_amount,
                'reserved_released' => $total_released ?? 0,
                'total_reversed' => isset($total_reversal) ? $total_reversal : $reversal_amount,
                'days_held' => $days_held,
                'long_term_hold' => isset($is_long_term) ? $is_long_term : false
            ],
            'notification_sent' => !empty($transaction['email']),
            'reference' => $reversal_reference ?? null
        ]);

    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        throw $e;
    }

} catch (Exception $e) {
    error_log("Cancel transaction with reversal error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->autocommit(true);
        $conn->close();
    }
}
?>