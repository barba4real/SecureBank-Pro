<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

$user_id = $_GET['user_id'] ?? '';

if (empty($user_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit;
}

try {
    $user_id = $conn->real_escape_string($user_id);
    
    // Get user email
    $result = $conn->query("SELECT email, full_name FROM users WHERE user_id = '$user_id'");
    $user = $result->fetch_assoc();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    // Generate verification token
    $token = bin2hex(random_bytes(32));
    $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    // Store token in database with expiration
    $conn->query("UPDATE users SET email_verification_token = '$token', token_expires_at = '$expires_at' WHERE user_id = '$user_id'");
    
    // Send email verification
    $to = $user['email'];
    $subject = 'EurosBanks - Email Verification Required';
    $message = "<!DOCTYPE html><html><body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>";
    $message .= "<div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;'>";
    $message .= "<h2 style='color: #667eea; text-align: center;'>Email Verification Required</h2>";
    $message .= "<p>Dear " . htmlspecialchars($user['full_name']) . ",</p>";
    $message .= "<p>Thank you for registering with EurosBanks. To complete your account setup and ensure the security of your account, please verify your email address.</p>";
    $message .= "<div style='text-align: center; margin: 30px 0;'>";
    $message .= "<a href='https://eurosbanks.com/verify-email.php?token=" . $token . "' style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; display: inline-block; font-weight: bold;'>Verify Email Address</a>";
    $message .= "</div>";
    $message .= "<p><strong>Important:</strong> This verification link will expire in 24 hours for security reasons.</p>";
    $message .= "<p>If you did not create this account, please ignore this email.</p>";
    $message .= "<hr style='margin: 30px 0; border: none; border-top: 1px solid #eee;'>";
    $message .= "<p style='font-size: 12px; color: #666; text-align: center;'>EurosBanks - Secure Banking Solutions<br>This is an automated message, please do not reply.</p>";
    $message .= "</div></body></html>";
    
    $headers = 'MIME-Version: 1.0' . "\r\n";
    $headers .= 'Content-type: text/html; charset=UTF-8' . "\r\n";
    $headers .= 'From: EurosBanks <noreply@eurosbanks.com>' . "\r\n";
    $headers .= 'Reply-To: support@eurosbanks.com' . "\r\n";
    
    // Send email
    $email_sent = mail($to, $subject, $message, $headers);
    
    if (!$email_sent) {
        throw new Exception('Failed to send verification email');
    }
    
    // Create email_logs table if not exists and log the email
    $conn->query("CREATE TABLE IF NOT EXISTS email_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(50),
        email_type VARCHAR(50),
        recipient VARCHAR(255),
        subject VARCHAR(255),
        sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $conn->query("INSERT INTO email_logs (user_id, email_type, recipient, subject, sent_at) VALUES ('$user_id', 'verification', '" . $conn->real_escape_string($to) . "', '" . $conn->real_escape_string($subject) . "', NOW())");
    
    echo json_encode(['success' => true, 'message' => 'Verification email sent successfully to ' . $user['email']]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
