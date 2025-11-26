<?php
// Simple Error Handling System for EurosBanks Console

require_once 'translation.php';

class ErrorHandler {
    private static $logFile = __DIR__ . '/../logs/error.log';
    
    public static function init() {
        // Ensure log directory exists
        $logDir = dirname(self::$logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    public static function logError($message, $type = 'Error') {
        if (!LOG_ERRORS) return;
        
        $logEntry = date('Y-m-d H:i:s') . " [$type] $message\n";
        @file_put_contents(self::$logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    public static function setError($key) {
        $_SESSION['error_message'] = __($key);
    }
    
    public static function setSuccess($key) {
        $_SESSION['success_message'] = __($key);
    }
    
    public static function sanitize($input, $type = 'string') {
        switch ($type) {
            case 'email':
                return filter_var(trim($input), FILTER_VALIDATE_EMAIL);
            case 'int':
                return filter_var($input, FILTER_VALIDATE_INT);
            default:
                return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
        }
    }
}

// Initialize
ErrorHandler::init();
?>