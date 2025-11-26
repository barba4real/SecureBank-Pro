<?php
/**
 * Professional Bulk SMS Service
 * Supports multiple SMS providers: Twilio, MessageBird, Nexmo, AWS SNS
 */

class ProfessionalSMSService {
    private $provider;
    private $api_key;
    private $api_secret;
    private $sender_id;
    private $base_url;
    
    // SMS Provider configurations
    private $sms_providers = [
        'twilio' => [
            'base_url' => 'https://api.twilio.com/2010-04-01',
            'auth_type' => 'basic'
        ],
        'messagebird' => [
            'base_url' => 'https://rest.messagebird.com',
            'auth_type' => 'bearer'
        ],
        'nexmo' => [
            'base_url' => 'https://rest.nexmo.com/sms/json',
            'auth_type' => 'key_secret'
        ],
        'aws_sns' => [
            'base_url' => 'https://sns.amazonaws.com',
            'auth_type' => 'aws_signature'
        ],
        'demo' => [
            'base_url' => 'demo',
            'auth_type' => 'none'
        ]
    ];
    
    public function __construct($provider = 'demo') {
        $this->provider = $provider;
        $this->loadConfiguration();
    }
    
    /**
     * Load SMS provider configuration
     */
    private function loadConfiguration() {
        // In production, these should come from encrypted database or environment variables
        switch ($this->provider) {
            case 'twilio':
                $this->api_key = $_ENV['TWILIO_ACCOUNT_SID'] ?? 'demo_account_sid';
                $this->api_secret = $_ENV['TWILIO_AUTH_TOKEN'] ?? 'demo_auth_token';
                $this->sender_id = $_ENV['TWILIO_PHONE_NUMBER'] ?? '+1234567890';
                break;
                
            case 'messagebird':
                $this->api_key = $_ENV['MESSAGEBIRD_API_KEY'] ?? 'demo_api_key';
                $this->sender_id = $_ENV['MESSAGEBIRD_SENDER'] ?? 'EurosBank';
                break;
                
            case 'nexmo':
                $this->api_key = $_ENV['NEXMO_API_KEY'] ?? 'demo_key';
                $this->api_secret = $_ENV['NEXMO_API_SECRET'] ?? 'demo_secret';
                $this->sender_id = $_ENV['NEXMO_SENDER'] ?? 'EurosBank';
                break;
                
            case 'aws_sns':
                $this->api_key = $_ENV['AWS_ACCESS_KEY_ID'] ?? 'demo_access_key';
                $this->api_secret = $_ENV['AWS_SECRET_ACCESS_KEY'] ?? 'demo_secret_key';
                $this->sender_id = $_ENV['AWS_SNS_SENDER'] ?? 'EurosBank';
                break;
                
            default: // demo
                $this->api_key = 'demo_key';
                $this->api_secret = 'demo_secret';
                $this->sender_id = 'EurosBank';
                break;
        }
        
        if (isset($this->sms_providers[$this->provider])) {
            $this->base_url = $this->sms_providers[$this->provider]['base_url'];
        }
    }
    
    /**
     * Send single SMS
     */
    public function sendSMS($phone, $message, $message_type = 'transactional') {
        try {
            // Validate phone number
            $phone = $this->formatPhoneNumber($phone);
            if (!$phone) {
                throw new Exception('Invalid phone number format');
            }
            
            // Validate message
            if (empty($message)) {
                throw new Exception('Message cannot be empty');
            }
            
            if (strlen($message) > 1600) {
                throw new Exception('Message too long. Maximum 1600 characters allowed.');
            }
            
            switch ($this->provider) {
                case 'twilio':
                    return $this->sendViaTwilio($phone, $message);
                    
                case 'messagebird':
                    return $this->sendViaMessageBird($phone, $message);
                    
                case 'nexmo':
                    return $this->sendViaNexmo($phone, $message);
                    
                case 'aws_sns':
                    return $this->sendViaAWSSNS($phone, $message);
                    
                default: // demo
                    return $this->sendViaDemo($phone, $message);
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'provider' => $this->provider
            ];
        }
    }
    
    /**
     * Send bulk SMS to multiple recipients
     */
    public function sendBulkSMS($recipients, $message, $message_type = 'transactional') {
        $results = [];
        $successful = 0;
        $failed = 0;
        
        foreach ($recipients as $recipient) {
            $phone = $recipient['phone'] ?? $recipient;
            $name = $recipient['name'] ?? 'Customer';
            
            // Personalize message if name is provided
            $personalized_message = str_replace('{name}', $name, $message);
            
            $result = $this->sendSMS($phone, $personalized_message, $message_type);
            
            $results[] = [
                'phone' => $phone,
                'name' => $name,
                'success' => $result['success'],
                'message_id' => $result['message_id'] ?? null,
                'error' => $result['error'] ?? null
            ];
            
            if ($result['success']) {
                $successful++;
            } else {
                $failed++;
            }
            
            // Add small delay to prevent rate limiting
            usleep(100000); // 0.1 second delay
        }
        
        return [
            'success' => $successful > 0,
            'total_sent' => count($recipients),
            'successful' => $successful,
            'failed' => $failed,
            'results' => $results,
            'provider' => $this->provider
        ];
    }
    
    /**
     * Format and validate phone number
     */
    private function formatPhoneNumber($phone) {
        // Remove all non-numeric characters except +
        $phone = preg_replace('/[^+\d]/', '', $phone);
        
        // Add + if missing and number starts with country code
        if (!str_starts_with($phone, '+')) {
            $phone = '+' . $phone;
        }
        
        // Basic validation - should be between 10 and 15 digits
        if (strlen(preg_replace('/[^\d]/', '', $phone)) >= 10 && strlen(preg_replace('/[^\d]/', '', $phone)) <= 15) {
            return $phone;
        }
        
        return false;
    }
    
    /**
     * Send via Twilio (demo implementation)
     */
    private function sendViaTwilio($phone, $message) {
        // Demo implementation - in production use Twilio SDK
        return [
            'success' => true,
            'message_id' => 'tw_' . uniqid(),
            'provider' => 'twilio',
            'cost' => '$0.0075',
            'segments' => ceil(strlen($message) / 160)
        ];
    }
    
    /**
     * Send via MessageBird (demo implementation)
     */
    private function sendViaMessageBird($phone, $message) {
        // Demo implementation - in production use MessageBird SDK
        return [
            'success' => true,
            'message_id' => 'mb_' . uniqid(),
            'provider' => 'messagebird',
            'cost' => '€0.065',
            'segments' => ceil(strlen($message) / 160)
        ];
    }
    
    /**
     * Send via Nexmo/Vonage (demo implementation)
     */
    private function sendViaNexmo($phone, $message) {
        // Demo implementation - in production use Nexmo SDK
        return [
            'success' => true,
            'message_id' => 'nx_' . uniqid(),
            'provider' => 'nexmo',
            'cost' => '$0.0072',
            'segments' => ceil(strlen($message) / 160)
        ];
    }
    
    /**
     * Send via AWS SNS (demo implementation)
     */
    private function sendViaAWSSNS($phone, $message) {
        // Demo implementation - in production use AWS SDK
        return [
            'success' => true,
            'message_id' => 'aws_' . uniqid(),
            'provider' => 'aws_sns',
            'cost' => '$0.0065',
            'segments' => ceil(strlen($message) / 160)
        ];
    }
    
    /**
     * Demo SMS sending (for testing without actual SMS provider)
     */
    private function sendViaDemo($phone, $message) {
        return [
            'success' => true,
            'message_id' => 'demo_' . uniqid(),
            'provider' => 'demo',
            'cost' => '$0.00',
            'segments' => ceil(strlen($message) / 160),
            'demo_note' => 'This is a demo message - no actual SMS was sent'
        ];
    }
    
    /**
     * Generate professional SMS template for transfer authorization
     */
    public function generateTransferAuthSMSTemplate($customer_name, $transaction_details) {
        $template = "🏦 EurosBank Alert\n\n";
        $template .= "Dear {$customer_name},\n\n";
        $template .= "Transfer authorization required:\n";
        $template .= "💰 Amount: €{$transaction_details['amount']}\n";
        $template .= "🆔 ID: {$transaction_details['transaction_id']}\n";
        
        if (!empty($transaction_details['transfer_token'])) {
            $template .= "🔐 Token: {$transaction_details['transfer_token']}\n";
        }
        
        $template .= "\nAuthorize in your banking app or call us.\n";
        $template .= "⏰ Expires in 24h\n\n";
        $template .= "Questions? Contact customer service.\n";
        $template .= "- EurosBank Team";
        
        return $template;
    }
    
    /**
     * Generate SMS for different message types
     */
    public function generateSMSByType($type, $customer_name, $transaction_details) {
        switch ($type) {
            case 'urgent':
                return "🚨 URGENT - EurosBank\n\nDear {$customer_name},\n\nIMMEDIATE ACTION REQUIRED for transfer €{$transaction_details['amount']}.\nID: {$transaction_details['transaction_id']}\n" . 
                       (!empty($transaction_details['transfer_token']) ? "Token: {$transaction_details['transfer_token']}\n" : "") .
                       "\nAuthorize NOW in your app. Expires soon!\nCall us if you didn't initiate this.";
                       
            case 'high_value':
                return "🏦 EurosBank Security Alert\n\nDear {$customer_name},\n\nHigh-value transfer authorization needed:\n💰 €{$transaction_details['amount']}\n🆔 {$transaction_details['transaction_id']}\n" .
                       (!empty($transaction_details['transfer_token']) ? "🔐 {$transaction_details['transfer_token']}\n" : "") .
                       "\nAdditional verification may be required.\nSecure banking app or call customer service.";
                       
            case 'reminder':
                return "⏰ EurosBank Reminder\n\nDear {$customer_name},\n\nYour transfer authorization expires soon:\n€{$transaction_details['amount']} | {$transaction_details['transaction_id']}\n" .
                       (!empty($transaction_details['transfer_token']) ? "Token: {$transaction_details['transfer_token']}\n" : "") .
                       "\nPlease authorize in your banking app to avoid cancellation.";
                       
            default:
                return $this->generateTransferAuthSMSTemplate($customer_name, $transaction_details);
        }
    }
}
?>