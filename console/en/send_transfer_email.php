<?php
/**
 * Enhanced Transfer Email API
 * Integrates with transfer_logs and professional email service
 */

// Check if admin is logged in
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

// Include required services
require_once 'professional_email_service.php';

// Database connection
$servername = "localhost";
$username = "dave_eurosbnksuser";
$password = "EurosBnksVPS2026";
$dbname = "dave_eurosbnks";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    $action = $input['action'] ?? '';
    $transfer_log_id = $input['transfer_log_id'] ?? '';
    $customer_id = $input['customer_id'] ?? '';
    $customer_email = $input['customer_email'] ?? '';
    $email_template = $input['email_template'] ?? 'default';
    $custom_message = $input['custom_message'] ?? '';
    $smtp_provider = $input['smtp_provider'] ?? 'gmail';
    
    if (empty($transfer_log_id)) {
        throw new Exception("Transfer log ID is required");
    }
    
    // Check if this is the new transfer token email action
    $is_token_email = ($action === 'send_transfer_token_email');
    
    // Get transfer log details with comprehensive customer information
    if ($is_token_email && !empty($customer_id)) {
        // Enhanced query using new token_generation_logs for comprehensive customer information
        $query = "SELECT 
                    tgl.*,
                    tl.status as transfer_status,
                    tl.created_at as transfer_created_at,
                    tl.updated_at as transfer_updated_at
                  FROM token_generation_logs tgl
                  LEFT JOIN transfer_logs tl ON tgl.transaction_id = tl.transaction_id
                  WHERE tgl.id = ? OR tgl.transaction_id = ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss", $transfer_log_id, $transfer_log_id);
    } else {
        // Original query for backwards compatibility
        $query = "SELECT 
                    tl.*,
                    u.full_name,
                    u.email as user_email,
                    COALESCE(u.mobile_number, u.phone) AS phone,
                    COALESCE(u.full_name, CONCAT('User #', tl.user_id)) as display_name
                  FROM transfer_logs tl
                  LEFT JOIN users u ON tl.user_id = u.user_id
                  WHERE tl.id = ? OR tl.transaction_id = ? 
                  LIMIT 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss", $transfer_log_id, $transfer_log_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Transfer log not found");
    }
    
    $transfer = $result->fetch_assoc();
    
    // Validate recipient email based on action type
    if ($is_token_email) {
        $recipient_email = $transfer['customer_email'] ?? $customer_email;
        $recipient_name = $transfer['customer_name'] ?? 'Valued Customer';
        
        if (empty($recipient_email) || !filter_var($recipient_email, FILTER_VALIDATE_EMAIL) || 
            $recipient_email === 'no-email@example.com') {
            throw new Exception("Valid customer email not found for token communication");
        }
    } else {
        // Fallback to old logic for backward compatibility
        $recipient_email = $transfer['customer_email'] ?? $transfer['user_email'] ?? '';
        $recipient_name = $transfer['customer_name'] ?? $transfer['display_name'] ?? 'Valued Customer';
        
        if (empty($recipient_email) || !filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Valid recipient email not found for this transfer");
        }
    }
    
    // Prepare transaction details for email using comprehensive token log data
    $transaction_details = [
        'transaction_id' => $transfer['transaction_id'],
        'amount' => number_format((float)$transfer['amount'], 2),
        'fee' => number_format((float)($transfer['fee'] ?? 0), 2),
        'total_amount' => number_format((float)$transfer['amount'] + (float)($transfer['fee'] ?? 0), 2),
        'beneficiary_name' => $transfer['beneficiary_name'],
        'beneficiary_iban' => $transfer['beneficiary_iban'],
        'bank_name' => $transfer['bank_name'] ?? '',
        'reference' => $transfer['reference'] ?? '',
        'execution_date' => $transfer['execution_date'],
        'transfer_token' => $transfer['token_id'] ?? $transfer['transfer_token'],
        'token_prefix' => $transfer['token_prefix'] ?? '',
        'verification_stage' => $transfer['verification_stage'] ?? 1,
        'status' => $transfer['token_status'] ?? $transfer['transfer_status'] ?? $transfer['status'],
        'priority' => $transfer['priority'] ?? 'standard',
        'generated_at' => $transfer['generated_at'] ?? '',
        'from_account' => $transfer['from_account'] ?? ''
    ];
    
    // Customize message based on template and action type
    if ($is_token_email) {
        // Token-specific templates
        switch ($email_template) {
            case 'urgent_token':
                $template_prefix = "🚨 URGENT TOKEN REQUIRED: This high-priority transfer requires immediate token authorization.";
                break;
            case 'high_value_token':
                $template_prefix = "💰 HIGH-VALUE TOKEN: This significant transaction requires additional token verification for security.";
                break;
            case 'token_reminder':
                $template_prefix = "⏰ TOKEN EXPIRY REMINDER: Your transfer token will expire soon. Please complete authorization promptly.";
                break;
            case 'token_approval':
                $template_prefix = "✅ TOKEN APPROVAL: Your transfer is ready for token authorization to proceed.";
                break;
            default: // token_authorization
                $template_prefix = "🔐 TOKEN AUTHORIZATION: Your secure transfer token is ready for transaction approval.";
                break;
        }
        
        $custom_message = $template_prefix . "\n\n" . $custom_message;
    } else {
        // Original templates for backwards compatibility
        switch ($email_template) {
            case 'urgent':
                $custom_message = "⚡ URGENT: This is a high-priority transfer that requires immediate attention. " . $custom_message;
                break;
            case 'high_value':
                $custom_message = "💰 HIGH-VALUE TRANSFER: This transaction involves a significant amount and requires additional verification. " . $custom_message;
                break;
            case 'reminder':
                $custom_message = "⏰ REMINDER: This authorization token will expire soon. Please authorize your transfer at your earliest convenience. " . $custom_message;
                break;
            default:
                break;
        }
    }
    
    // Initialize email service
    $emailService = new ProfessionalEmailService($smtp_provider);
    
    // Send email with appropriate recipient information
    $result = $emailService->sendTransferAuthorizationEmail(
        $recipient_email,
        $recipient_name,
        $transaction_details,
        $custom_message
    );
    
    if ($result['success']) {
        // 🚀 COMPREHENSIVE COMMUNICATION LOGGING
        $admin_username = $_SESSION['admin_username'] ?? 'system';
        
        // Update token_generation_logs with email sent status
        $token_update_stmt = $conn->prepare("
            UPDATE token_generation_logs 
            SET 
                email_sent_at = NOW(),
                email_delivery_status = 'sent',
                updated_at = NOW(),
                last_updated_by = ?
            WHERE transaction_id = ? OR id = ?
        ");
        $token_update_stmt->bind_param('sss', $admin_username, $transfer_log_id, $transfer_log_id);
        $token_update_stmt->execute();
        
        // Log in token_communication_history for complete audit trail
        $comm_history_stmt = $conn->prepare("
            INSERT INTO token_communication_history (
                token_log_id, communication_type, recipient_email, template_used, 
                subject_line, message_content, sent_by_admin, provider_name, 
                delivery_status, sent_at
            ) 
            SELECT 
                tgl.id, 'email', ?, ?, 
                CONCAT('Transfer Authorization Token - ', tgl.token_id), ?, ?, ?,
                'sent', NOW()
            FROM token_generation_logs tgl
            WHERE tgl.transaction_id = ? OR tgl.id = ?
            LIMIT 1
        ");
        $provider_name = $smtp_provider ?? 'default';
        $comm_history_stmt->bind_param('ssssssss', 
            $recipient_email, $email_template, $custom_message, 
            $admin_username, $provider_name, $transfer_log_id, $transfer_log_id
        );
        $comm_history_stmt->execute();
        
        // Update daily statistics
        $today = date('Y-m-d');
        $stats_update = $conn->prepare("
            INSERT INTO token_statistics_daily (stats_date, emails_sent) 
            VALUES (?, 1)
            ON DUPLICATE KEY UPDATE 
                emails_sent = emails_sent + 1,
                updated_at = NOW()
        ");
        $stats_update->bind_param('s', $today);
        $stats_update->execute();
        
        // Legacy email_logs for backward compatibility
        $log_query = "INSERT INTO email_logs (transfer_log_id, recipient_email, recipient_name, email_template, sent_at, sent_by, status) 
                      VALUES (?, ?, ?, ?, NOW(), ?, 'sent')";
        $log_stmt = $conn->prepare($log_query);
        $log_stmt->bind_param("sssss", 
            $transfer_log_id, 
            $recipient_email, 
            $recipient_name, 
            $email_template, 
            $admin_username
        );
        
        // Create email_logs table if it doesn't exist
        $conn->query("CREATE TABLE IF NOT EXISTS email_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            transfer_log_id VARCHAR(50),
            recipient_email VARCHAR(255),
            recipient_name VARCHAR(255),
            email_template VARCHAR(50),
            custom_message TEXT,
            sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            sent_by VARCHAR(100),
            status ENUM('sent', 'failed', 'bounced') DEFAULT 'sent',
            INDEX idx_transfer_log (transfer_log_id),
            INDEX idx_sent_at (sent_at)
        )");
        
        $log_stmt->execute();
        
        // Update transfer log with email sent status
        $update_query = "UPDATE transfer_logs SET 
                         updated_at = NOW(),
                         status = CASE WHEN status = 'initiated' THEN 'pending_approval' ELSE status END 
                         WHERE id = ? OR transaction_id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("ss", $transfer_log_id, $transfer_log_id);
        $update_stmt->execute();
        
        echo json_encode([
            'success' => true,
            'message' => $is_token_email ? 'Token authorization email sent successfully' : 'Transfer authorization email sent successfully',
            'customer_email' => $recipient_email,
            'customer_name' => $recipient_name,
            'transaction_id' => $transfer['transaction_id'],
            'transfer_log_id' => $transfer_log_id,
            'email_template' => $email_template,
            'action_type' => $is_token_email ? 'token_communication' : 'transfer_email'
        ]);
    } else {
        // Log the failed attempt
        $log_query = "INSERT INTO email_logs (transfer_log_id, recipient_email, recipient_name, email_template, sent_at, sent_by, status) 
                      VALUES (?, ?, ?, ?, NOW(), ?, 'failed')";
        $log_stmt = $conn->prepare($log_query);
        $admin_username = $_SESSION['admin_username'] ?? 'system';
        $log_stmt->bind_param("sssss", 
            $transfer_log_id, 
            $transfer['user_email'], 
            $transfer['display_name'], 
            $email_template, 
            $admin_username
        );
        $log_stmt->execute();
        
        echo json_encode($result);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to send transfer authorization email',
        'error' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>