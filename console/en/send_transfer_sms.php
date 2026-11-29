<?php
/**
 * Enhanced Transfer SMS API
 * Integrates with transfer_logs and professional SMS service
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
require_once 'professional_sms_service.php';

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
    
    $transfer_log_id = $input['transfer_log_id'] ?? '';
    $sms_template = $input['sms_template'] ?? 'default';
    $sms_provider = $input['sms_provider'] ?? 'demo';
    $custom_message = $input['custom_message'] ?? '';
    $send_type = $input['send_type'] ?? 'single'; // single or bulk
    
    if (empty($transfer_log_id) && $send_type === 'single') {
        throw new Exception("Transfer log ID is required for single SMS");
    }
    
    // Initialize SMS service
    $smsService = new ProfessionalSMSService($sms_provider);
    
    if ($send_type === 'bulk') {
        // Handle bulk SMS sending
        $recipients = [];
        
        // Get all recent transfers that need SMS notification
        $bulk_query = "SELECT 
                        tl.*,
                        u.full_name,
                        u.phone,
                        COALESCE(u.full_name, CONCAT('User #', tl.user_id)) as display_name
                      FROM transfer_logs tl
                      LEFT JOIN users u ON tl.user_id = u.id
                      WHERE tl.status IN ('pending_approval', 'initiated') 
                      AND u.phone IS NOT NULL 
                      AND u.phone != ''
                      AND tl.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                      ORDER BY tl.created_at DESC
                      LIMIT 100";
        
        $result = $conn->query($bulk_query);
        
        if ($result && $result->num_rows > 0) {
            while ($transfer = $result->fetch_assoc()) {
                $transaction_details = [
                    'transaction_id' => $transfer['transaction_id'],
                    'amount' => number_format((float)$transfer['amount'], 2),
                    'transfer_token' => $transfer['transfer_token']
                ];
                
                $message = !empty($custom_message) 
                    ? str_replace('{name}', $transfer['display_name'], $custom_message)
                    : $smsService->generateSMSByType($sms_template, $transfer['display_name'], $transaction_details);
                
                $recipients[] = [
                    'phone' => $transfer['phone'],
                    'name' => $transfer['display_name'],
                    'transfer_id' => $transfer['id'],
                    'message' => $message
                ];
            }
        }
        
        if (empty($recipients)) {
            throw new Exception("No eligible recipients found for bulk SMS");
        }
        
        // Send bulk SMS
        $bulk_result = $smsService->sendBulkSMS($recipients, $custom_message ?: 'Default bulk message', 'transactional');
        
        // Log bulk SMS results
        foreach ($bulk_result['results'] as $index => $result) {
            $recipient = $recipients[$index];
            $log_query = "INSERT INTO sms_logs (transfer_log_id, recipient_phone, recipient_name, sms_template, message_content, sent_at, sent_by, status, message_id, provider) 
                          VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?)";
            $log_stmt = $conn->prepare($log_query);
            $admin_username = $_SESSION['admin_username'] ?? 'system';
            $status = $result['success'] ? 'sent' : 'failed';
            $log_stmt->bind_param("sssssssss", 
                $recipient['transfer_id'],
                $result['phone'],
                $result['name'],
                $sms_template,
                $recipient['message'],
                $admin_username,
                $status,
                $result['message_id'],
                $sms_provider
            );
            
            // Create sms_logs table if it doesn't exist
            $conn->query("CREATE TABLE IF NOT EXISTS sms_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                transfer_log_id VARCHAR(50),
                recipient_phone VARCHAR(20),
                recipient_name VARCHAR(255),
                sms_template VARCHAR(50),
                message_content TEXT,
                sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                sent_by VARCHAR(100),
                status ENUM('sent', 'failed', 'delivered', 'bounced') DEFAULT 'sent',
                message_id VARCHAR(100),
                provider VARCHAR(50),
                cost DECIMAL(10,4) DEFAULT 0,
                INDEX idx_transfer_log (transfer_log_id),
                INDEX idx_sent_at (sent_at)
            )");
            
            $log_stmt->execute();
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Bulk SMS campaign completed successfully',
            'total_sent' => $bulk_result['total_sent'],
            'successful' => $bulk_result['successful'],
            'failed' => $bulk_result['failed'],
            'provider' => $sms_provider,
            'details' => $bulk_result['results']
        ]);
        
    } else {
        // Handle single SMS sending
        
        // Get transfer log details with user information
        $query = "SELECT 
                    tl.*,
                    u.full_name,
                    u.phone,
                    COALESCE(u.full_name, CONCAT('User #', tl.user_id)) as display_name
                  FROM transfer_logs tl
                  LEFT JOIN users u ON tl.user_id = u.id
                  WHERE tl.id = ? OR tl.transaction_id = ? 
                  LIMIT 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss", $transfer_log_id, $transfer_log_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Transfer log not found");
        }
        
        $transfer = $result->fetch_assoc();
        
        // Validate recipient phone
        if (empty($transfer['phone'])) {
            throw new Exception("Phone number not found for this transfer");
        }
        
        // Prepare transaction details for SMS
        $transaction_details = [
            'transaction_id' => $transfer['transaction_id'],
            'amount' => number_format((float)$transfer['amount'], 2),
            'transfer_token' => $transfer['transfer_token']
        ];
        
        // Generate SMS message
        $message = !empty($custom_message) 
            ? str_replace('{name}', $transfer['display_name'], $custom_message)
            : $smsService->generateSMSByType($sms_template, $transfer['display_name'], $transaction_details);
        
        // Send SMS
        $sms_result = $smsService->sendSMS($transfer['phone'], $message, 'transactional');
        
        if ($sms_result['success']) {
            // Log the SMS send activity
            $log_query = "INSERT INTO sms_logs (transfer_log_id, recipient_phone, recipient_name, sms_template, message_content, sent_at, sent_by, status, message_id, provider) 
                          VALUES (?, ?, ?, ?, ?, NOW(), ?, 'sent', ?, ?)";
            $log_stmt = $conn->prepare($log_query);
            $admin_username = $_SESSION['admin_username'] ?? 'system';
            $log_stmt->bind_param("ssssssss", 
                $transfer_log_id, 
                $transfer['phone'], 
                $transfer['display_name'], 
                $sms_template, 
                $message,
                $admin_username,
                $sms_result['message_id'],
                $sms_provider
            );
            
            // Create sms_logs table if it doesn't exist
            $conn->query("CREATE TABLE IF NOT EXISTS sms_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                transfer_log_id VARCHAR(50),
                recipient_phone VARCHAR(20),
                recipient_name VARCHAR(255),
                sms_template VARCHAR(50),
                message_content TEXT,
                sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                sent_by VARCHAR(100),
                status ENUM('sent', 'failed', 'delivered', 'bounced') DEFAULT 'sent',
                message_id VARCHAR(100),
                provider VARCHAR(50),
                cost DECIMAL(10,4) DEFAULT 0,
                INDEX idx_transfer_log (transfer_log_id),
                INDEX idx_sent_at (sent_at)
            )");
            
            $log_stmt->execute();
            
            // Update transfer log with SMS sent status
            $update_query = "UPDATE transfer_logs SET 
                             updated_at = NOW(),
                             status = CASE WHEN status = 'initiated' THEN 'pending_approval' ELSE status END 
                             WHERE id = ? OR transaction_id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("ss", $transfer_log_id, $transfer_log_id);
            $update_stmt->execute();
            
            echo json_encode([
                'success' => true,
                'message' => 'Transfer authorization SMS sent successfully',
                'recipient_phone' => $transfer['phone'],
                'recipient_name' => $transfer['display_name'],
                'transaction_id' => $transfer['transaction_id'],
                'sms_template' => $sms_template,
                'message_id' => $sms_result['message_id'],
                'provider' => $sms_provider,
                'cost' => $sms_result['cost'] ?? 'N/A',
                'segments' => $sms_result['segments'] ?? 1
            ]);
        } else {
            // Log the failed attempt
            $log_query = "INSERT INTO sms_logs (transfer_log_id, recipient_phone, recipient_name, sms_template, message_content, sent_at, sent_by, status, provider) 
                          VALUES (?, ?, ?, ?, ?, NOW(), ?, 'failed', ?)";
            $log_stmt = $conn->prepare($log_query);
            $admin_username = $_SESSION['admin_username'] ?? 'system';
            $log_stmt->bind_param("sssssss", 
                $transfer_log_id, 
                $transfer['phone'], 
                $transfer['display_name'], 
                $sms_template, 
                $message,
                $admin_username,
                $sms_provider
            );
            $log_stmt->execute();
            
            echo json_encode([
                'success' => false,
                'message' => 'Failed to send transfer authorization SMS',
                'error' => $sms_result['error'],
                'provider' => $sms_provider
            ]);
        }
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to send SMS',
        'error' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>