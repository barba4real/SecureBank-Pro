<?php
// Security utility functions for EurosBanks Console

class SecurityUtils {
    
    /**
     * Sanitize input data
     */
    public static function sanitizeInput($input, $type = 'string') {
        if (empty($input)) return '';
        
        switch ($type) {
            case 'int':
                return filter_var($input, FILTER_VALIDATE_INT);
            case 'float':
                return filter_var($input, FILTER_VALIDATE_FLOAT);
            case 'email':
                return filter_var($input, FILTER_VALIDATE_EMAIL);
            default:
                return filter_var($input, FILTER_SANITIZE_STRING);
        }
    }
    
    /**
     * Sanitize output for HTML display
     */
    public static function sanitizeOutput($output) {
        return htmlspecialchars($output ?? '', ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Generate cryptographically secure token
     */
    public static function generateSecureToken($prefix = 'TKN', $length = 4) {
        return $prefix . strtoupper(bin2hex(random_bytes($length)));
    }
    
    /**
     * Validate required POST parameters
     */
    public static function validateRequired($params, $data) {
        foreach ($params as $param) {
            if (empty($data[$param])) {
                throw new Exception("Missing required parameter: $param");
            }
        }
        return true;
    }
    
    /**
     * Log security events safely
     */
    public static function logSecurityEvent($message, $context = []) {
        $logMessage = date('Y-m-d H:i:s') . ' - ' . $message;
        if (!empty($context)) {
            $logMessage .= ' - Context: ' . json_encode($context);
        }
        error_log($logMessage);
    }
}
?>