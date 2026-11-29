<?php
/**
 * API endpoint to complete a transfer from transfer logs
 */
session_start();
require_once 'auth.php';
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

try {
    // Get request data
    $input = json_decode(file_get_contents('php://input'), true);
    $log_id = $input['log_id'] ?? '';
    
    if (empty($log_id)) {
        throw new Exception("Transfer log ID is required");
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

    // Get IP address for logging
    $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 
                 $_SERVER['HTTP_X_REAL_IP'] ?? 
                 $_SERVER['REMOTE_ADDR'] ?? 
                 'Unknown';
    
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    // Get transfer log details first
    $stmt = $conn->prepare("SELECT tl.*, u.full_name, u.email 
                           FROM transfer_logs tl 
                           LEFT JOIN users u ON tl.user_id = u.user_id 
                           WHERE tl.id = ?");
    $stmt->bind_param("i", $log_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if (!$result || $result->num_rows === 0) {
        throw new Exception("Transfer log not found");
    }
    
    $log = $result->fetch_assoc();
    
    if ($log['status'] === 'completed') {
        throw new Exception("Transfer is already completed");
    }
    
    if (!in_array($log['status'], ['pending', 'failed'])) {
        throw new Exception("Only pending or failed transfers can be marked as completed");
    }
    
    // Add IP logging columns if they don't exist
    $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45)");
    $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS user_agent TEXT");
    $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS admin_notes TEXT");
    
    // Update transfer status to completed
    $admin_notes = "Manually completed by admin: " . ($_SESSION['admin_username'] ?? 'Unknown') . " | IP: " . $ip_address;
    
    $stmt = $conn->prepare("UPDATE transfer_logs SET 
                           status = 'completed',
                           completed_at = NOW(),
                           updated_at = NOW(),
                           ip_address = ?,
                           user_agent = ?,
                           admin_notes = CONCAT(COALESCE(admin_notes, ''), ?)
                           WHERE id = ?");
                           
    $note_addition = "\n[" . date('Y-m-d H:i:s') . "] " . $admin_notes;
    $stmt->bind_param("sssi", $ip_address, $user_agent, $note_addition, $log_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to complete transfer");
    }
    
    // Update related transaction status if exists
    if (!empty($log['transaction_id'])) {
        $stmt = $conn->prepare("UPDATE transactions SET 
                               status = 'completed',
                               updated_at = NOW()
                               WHERE transaction_id = ?");
        $stmt->bind_param("s", $log['transaction_id']);
        $stmt->execute(); // Don't fail if transaction doesn't exist
    }
    
    // Send completion notification email if customer email exists
    if (!empty($log['email'])) {
        $subject = "Transfer Completed Successfully";
        $message = "Dear " . ($log['full_name'] ?? 'Customer') . ",\n\n";
        $message .= "Your transfer has been completed successfully.\n\n";
        $message .= "Transfer Details:\n";
        $message .= "- Transaction ID: " . ($log['transaction_id'] ?? 'N/A') . "\n";
        $message .= "- Amount: €" . number_format($log['amount'], 2) . "\n";
        $message .= "- Beneficiary: " . ($log['beneficiary_name'] ?? 'N/A') . "\n";
        $message .= "- Reference: " . ($log['reference'] ?? 'N/A') . "\n";
        $message .= "- Completed: " . date('Y-m-d H:i:s') . "\n\n";
        $message .= "Thank you for using our services.\n\n";
        $message .= "Best regards,\nEurosBank Team";
        
        // Use simple mail for now - in production, use the professional email service
        @mail($log['email'], $subject, $message, "From: noreply@eurosbank.com");
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Transfer completed successfully',
        'log_id' => $log_id,
        'transaction_id' => $log['transaction_id'],
        'amount' => number_format($log['amount'], 2),
        'notification_sent' => !empty($log['email'])
    ]);

} catch (Exception $e) {
    error_log("Complete transfer error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>