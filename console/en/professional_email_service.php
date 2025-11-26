<?php
/**
 * Professional SMTP Email Service
 * Supports Gmail, Yahoo, Outlook, and custom SMTP configurations
 */

class ProfessionalEmailService {
    private $smtp_host;
    private $smtp_port;
    private $smtp_username;
    private $smtp_password;
    private $smtp_secure;
    private $from_email;
    private $from_name;
    private $provider;
    
    // SMTP Configuration presets
    private $smtp_configs = [
        'gmail' => [
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'secure' => 'tls'
        ],
        'yahoo' => [
            'host' => 'smtp.mail.yahoo.com',
            'port' => 587,
            'secure' => 'tls'
        ],
        'outlook' => [
            'host' => 'smtp-mail.outlook.com',
            'port' => 587,
            'secure' => 'tls'
        ],
        'hotmail' => [
            'host' => 'smtp-mail.outlook.com',
            'port' => 587,
            'secure' => 'tls'
        ],
        'custom' => [
            'host' => '',
            'port' => 587,
            'secure' => 'tls'
        ]
    ];
    
    public function __construct($provider = 'gmail') {
        $this->provider = $provider;
        $this->loadConfiguration();
    }
    
    /**
     * Load SMTP configuration from database or config file
     */
    private function loadConfiguration() {
        // For now, using environment variables or hardcoded for demo
        // In production, this should come from encrypted database settings
        
        if (isset($this->smtp_configs[$this->provider])) {
            $config = $this->smtp_configs[$this->provider];
            $this->smtp_host = $config['host'];
            $this->smtp_port = $config['port'];
            $this->smtp_secure = $config['secure'];
        }
        
        // These should be loaded from secure configuration
        $this->smtp_username = $_ENV['SMTP_USERNAME'] ?? 'your-email@gmail.com';
        $this->smtp_password = $_ENV['SMTP_PASSWORD'] ?? 'your-app-password';
        $this->from_email = $_ENV['FROM_EMAIL'] ?? 'noreply@eurosbank.com';
        $this->from_name = $_ENV['FROM_NAME'] ?? 'EurosBank Customer Service';
    }
    
    /**
     * Send professional email using PHP's built-in mail function
     * In production, use PHPMailer or similar SMTP library
     */
    public function sendEmail($to_email, $to_name, $subject, $body, $is_html = true) {
        try {
            // Professional email headers
            $headers = [];
            $headers[] = 'MIME-Version: 1.0';
            $headers[] = $is_html ? 'Content-type: text/html; charset=UTF-8' : 'Content-type: text/plain; charset=UTF-8';
            $headers[] = "From: {$this->from_name} <{$this->from_email}>";
            $headers[] = "Reply-To: {$this->from_email}";
            $headers[] = "X-Mailer: EurosBank Email Service";
            $headers[] = "X-Priority: 3"; // Normal priority
            
            // Add security headers
            $headers[] = "X-Content-Type-Options: nosniff";
            $headers[] = "X-Frame-Options: DENY";
            
            // Format recipient
            $to = $to_name ? "{$to_name} <{$to_email}>" : $to_email;
            
            // Send email
            $success = mail($to, $subject, $body, implode("\r\n", $headers));
            
            if ($success) {
                return [
                    'success' => true,
                    'message' => 'Email sent successfully',
                    'recipient' => $to_email
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to send email',
                    'error' => 'Mail function returned false'
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Email sending failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Generate professional HTML email template
     */
    public function generateHtmlTemplate($customer_name, $transaction_details, $custom_message = '') {
        $html = '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Authorization Required</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            line-height: 1.6; 
            color: #333; 
            max-width: 600px; 
            margin: 0 auto; 
            padding: 20px; 
        }
        .header { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
            padding: 20px; 
            text-align: center; 
            border-radius: 8px 8px 0 0; 
        }
        .content { 
            background: #f8f9fa; 
            padding: 30px; 
            border-left: 1px solid #dee2e6; 
            border-right: 1px solid #dee2e6; 
        }
        .footer { 
            background: #343a40; 
            color: #adb5bd; 
            padding: 20px; 
            text-align: center; 
            font-size: 12px; 
            border-radius: 0 0 8px 8px; 
        }
        .transaction-box { 
            background: white; 
            border: 1px solid #dee2e6; 
            border-radius: 6px; 
            padding: 20px; 
            margin: 20px 0; 
        }
        .security-notice { 
            background: #fff3cd; 
            border: 1px solid #ffeaa7; 
            border-radius: 6px; 
            padding: 15px; 
            margin: 20px 0; 
        }
        .btn { 
            display: inline-block; 
            padding: 12px 24px; 
            background: #007bff; 
            color: white; 
            text-decoration: none; 
            border-radius: 6px; 
            font-weight: bold; 
        }
        .token { 
            background: #28a745; 
            color: white; 
            padding: 8px 16px; 
            border-radius: 4px; 
            font-family: monospace; 
            font-size: 18px; 
            font-weight: bold; 
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>🏦 EurosBank</h2>
        <p>Transfer Authorization Required</p>
    </div>
    
    <div class="content">
        <h3>Dear ' . htmlspecialchars($customer_name) . ',</h3>
        <p>We hope this message finds you well.</p>
        
        <h4>🔐 TRANSFER AUTHORIZATION REQUIRED</h4>
        <p>We are writing to inform you about a pending transfer from your account that requires your authorization:</p>
        
        <div class="transaction-box">
            <h5>📋 Transaction Details</h5>
            <table style="width: 100%; border-collapse: collapse;">
                <tr><td style="padding: 5px; font-weight: bold;">Transaction ID:</td><td style="padding: 5px;"><code>' . htmlspecialchars($transaction_details['transaction_id']) . '</code></td></tr>
                <tr><td style="padding: 5px; font-weight: bold;">Amount:</td><td style="padding: 5px; color: #28a745; font-weight: bold;">€' . htmlspecialchars($transaction_details['amount']) . '</td></tr>
                <tr><td style="padding: 5px; font-weight: bold;">Beneficiary:</td><td style="padding: 5px;">' . htmlspecialchars($transaction_details['beneficiary_name'] ?? 'External Account') . '</td></tr>
                <tr><td style="padding: 5px; font-weight: bold;">Reference:</td><td style="padding: 5px;">' . htmlspecialchars($transaction_details['reference'] ?? 'N/A') . '</td></tr>
                <tr><td style="padding: 5px; font-weight: bold;">Execution Date:</td><td style="padding: 5px;">' . htmlspecialchars($transaction_details['execution_date'] ?? 'As soon as authorized') . '</td></tr>
            </table>
        </div>';
        
        if (!empty($transaction_details['transfer_token'])) {
            $html .= '
        <div style="text-align: center; margin: 20px 0;">
            <p><strong>Your Authorization Token:</strong></p>
            <div class="token">' . htmlspecialchars($transaction_details['transfer_token']) . '</div>
            <p style="font-size: 12px; color: #666;">Please use this token in your secure banking portal</p>
        </div>';
        }
        
        if (!empty($custom_message)) {
            $html .= '<div style="background: #e9ecef; padding: 15px; border-radius: 6px; margin: 20px 0;">
                <h5>💬 Additional Message</h5>
                <p>' . nl2br(htmlspecialchars($custom_message)) . '</p>
            </div>';
        }
        
        $html .= '
        <div class="security-notice">
            <h5>⚠️ IMPORTANT SECURITY NOTICE</h5>
            <ul>
                <li>Never share your authorization codes with anyone</li>
                <li>Verify all transaction details before authorization</li>
                <li>Contact us immediately if you did not initiate this transfer</li>
            </ul>
            <p><strong>For your security, this authorization expires in 24 hours.</strong></p>
        </div>
        
        <p>If you have any questions or concerns, please don\'t hesitate to contact our customer service team.</p>
        <p>Best regards,<br><strong>EurosBank Customer Service Team</strong></p>
    </div>
    
    <div class="footer">
        <p>This is an automated message from EurosBank. Please do not reply to this email.</p>
        <p>For support, visit our website or call our customer service line.</p>
        <p>&copy; 2025 EurosBank. All rights reserved.</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Send transfer authorization email
     */
    public function sendTransferAuthorizationEmail($recipient_email, $recipient_name, $transaction_details, $custom_message = '') {
        $subject = "Transfer Authorization Required - Transaction #{$transaction_details['transaction_id']}";
        
        // Generate HTML email
        $html_body = $this->generateHtmlTemplate($recipient_name, $transaction_details, $custom_message);
        
        // Generate plain text version
        $text_body = $this->generateTextTemplate($recipient_name, $transaction_details, $custom_message);
        
        // Send HTML email
        return $this->sendEmail($recipient_email, $recipient_name, $subject, $html_body, true);
    }
    
    /**
     * Generate plain text email template
     */
    private function generateTextTemplate($customer_name, $transaction_details, $custom_message = '') {
        $text = "Dear {$customer_name},\n\n";
        $text .= "We hope this message finds you well.\n\n";
        $text .= "TRANSFER AUTHORIZATION REQUIRED\n\n";
        $text .= "We are writing to inform you about a pending transfer from your account that requires your authorization:\n\n";
        $text .= "Transaction Details:\n";
        $text .= "• Transaction ID: {$transaction_details['transaction_id']}\n";
        $text .= "• Amount: €{$transaction_details['amount']}\n";
        $text .= "• Beneficiary: " . ($transaction_details['beneficiary_name'] ?? 'External Account') . "\n";
        $text .= "• Reference: " . ($transaction_details['reference'] ?? 'N/A') . "\n";
        $text .= "• Execution Date: " . ($transaction_details['execution_date'] ?? 'As soon as authorized') . "\n\n";
        
        if (!empty($transaction_details['transfer_token'])) {
            $text .= "Your authorization token is: {$transaction_details['transfer_token']}\n\n";
        }
        
        if (!empty($custom_message)) {
            $text .= "Additional Message:\n{$custom_message}\n\n";
        }
        
        $text .= "IMPORTANT SECURITY NOTICE:\n";
        $text .= "• Never share your authorization codes with anyone\n";
        $text .= "• Verify all transaction details before authorization\n";
        $text .= "• Contact us immediately if you did not initiate this transfer\n\n";
        $text .= "For your security, this authorization expires in 24 hours.\n\n";
        $text .= "If you have any questions or concerns, please don't hesitate to contact our customer service team.\n\n";
        $text .= "Best regards,\nEurosBank Customer Service Team\n\n";
        $text .= "---\n";
        $text .= "This is an automated message from EurosBank. Please do not reply to this email.\n";
        $text .= "For support, visit our website or call our customer service line.";
        
        return $text;
    }
}
?>