<?php
/**
 * Centralized Error Handler and Logging System for SecureBank
 * Provides secure error handling, logging, and monitoring capabilities
 */

class SecureBankErrorHandler {
    
    private static $log_file = '../../logs/securebank_errors.log';
    private static $activity_log_file = '../../logs/securebank_activity.log';
    private static $security_log_file = '../../logs/securebank_security.log';
    
    /**
     * Initialize error handling system
     */
    public static function initialize() {
        // Set custom error handlers
        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleFatalError']);
        
        // Ensure log directories exist
        self::ensureLogDirectories();
    }
    
    /**
     * Handle PHP errors
     */
    public static function handleError($severity, $message, $file, $line) {
        // Don't log suppressed errors (@)
        if (!(error_reporting() & $severity)) {
            return false;
        }
        
        $error_data = [
            'type' => 'PHP_ERROR',
            'severity' => self::getSeverityName($severity),
            'message' => $message,
            'file' => $file,
            'line' => $line,
            'timestamp' => date('Y-m-d H:i:s'),
            'user_id' => $_SESSION['customer_id'] ?? 'anonymous',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown'
        ];
        
        self::logError($error_data);
        
        // For critical errors, also log to security log
        if ($severity === E_ERROR || $severity === E_PARSE || $severity === E_CORE_ERROR) {
            self::logSecurity('CRITICAL_ERROR', "Critical PHP error: $message", $error_data);
        }
        
        return true;
    }
    
    /**
     * Handle uncaught exceptions
     */
    public static function handleException($exception) {
        $error_data = [
            'type' => 'EXCEPTION',
            'class' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'timestamp' => date('Y-m-d H:i:s'),
            'user_id' => $_SESSION['customer_id'] ?? 'anonymous',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown'
        ];
        
        self::logError($error_data);
        self::logSecurity('EXCEPTION', "Uncaught exception: " . $exception->getMessage(), $error_data);
        
        // Show user-friendly error message
        if (!headers_sent()) {
            header('Content-Type: application/json', true, 500);
            echo json_encode([
                'success' => false,
                'error' => 'An unexpected error occurred. Please try again or contact support.',
                'error_code' => 'SYS_' . substr(md5($exception->getMessage()), 0, 8)
            ]);
        }
    }
    
    /**
     * Handle fatal errors
     */
    public static function handleFatalError() {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            $error_data = [
                'type' => 'FATAL_ERROR',
                'message' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line'],
                'timestamp' => date('Y-m-d H:i:s'),
                'user_id' => $_SESSION['customer_id'] ?? 'anonymous',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ];
            
            self::logError($error_data);
            self::logSecurity('FATAL_ERROR', "Fatal error occurred: " . $error['message'], $error_data);
        }
    }
    
    /**
     * Log application activities
     */
    public static function logActivity($action, $description, $additional_data = []) {
        $activity_data = [
            'timestamp' => date('Y-m-d H:i:s'),
            'level' => 'INFO',
            'user_id' => $_SESSION['customer_id'] ?? 'anonymous',
            'action' => $action,
            'description' => $description,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'session_id' => session_id(),
            'additional_data' => $additional_data
        ];
        
        $log_entry = json_encode($activity_data) . "\n";
        file_put_contents(self::$activity_log_file, $log_entry, FILE_APPEND | LOCK_EX);
        
        // Also log to database if connection is available
        self::logToDatabase('activity', $activity_data);
    }
    
    /**
     * Log security events
     */
    public static function logSecurity($event_type, $description, $additional_data = []) {
        $security_data = [
            'timestamp' => date('Y-m-d H:i:s'),
            'level' => 'SECURITY',
            'user_id' => $_SESSION['customer_id'] ?? 'anonymous',
            'event_type' => $event_type,
            'description' => $description,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'session_id' => session_id(),
            'additional_data' => $additional_data
        ];
        
        $log_entry = json_encode($security_data) . "\n";
        file_put_contents(self::$security_log_file, $log_entry, FILE_APPEND | LOCK_EX);
        
        // Also log to database
        self::logToDatabase('security', $security_data);
        
        // For critical security events, send alerts
        if (in_array($event_type, ['LOGIN_BRUTEFORCE', 'TOKEN_ABUSE', 'SQL_INJECTION', 'XSS_ATTEMPT'])) {
            self::sendSecurityAlert($security_data);
        }
    }
    
    /**
     * Log authentication events
     */
    public static function logAuth($event, $user_id = null, $success = true, $details = []) {
        $auth_data = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event,
            'user_id' => $user_id ?? $_SESSION['customer_id'] ?? 'anonymous',
            'success' => $success,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'details' => $details
        ];
        
        self::logSecurity('AUTH_' . strtoupper($event), 
            ($success ? 'Successful' : 'Failed') . " $event for user " . $auth_data['user_id'], 
            $auth_data);
    }
    
    /**
     * Log database operations for audit trail
     */
    public static function logDatabaseOperation($operation, $table, $user_id = null, $details = []) {
        $db_data = [
            'timestamp' => date('Y-m-d H:i:s'),
            'operation' => $operation,
            'table' => $table,
            'user_id' => $user_id ?? $_SESSION['customer_id'] ?? 'system',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'details' => $details
        ];
        
        self::logActivity('DB_' . strtoupper($operation), 
            "$operation operation on $table", 
            $db_data);
    }
    
    /**
     * Log to database if possible
     */
    private static function logToDatabase($type, $data) {
        try {
            require_once '../../backend/db_connect.php';
            global $conn;
            
            if ($conn && !$conn->connect_error) {
                $stmt = $conn->prepare("INSERT INTO system_logs (log_type, user_id, action, description, ip_address, user_agent, log_data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                
                if ($stmt) {
                    $user_id = $data['user_id'] ?? 'system';
                    $action = $data['action'] ?? $data['event_type'] ?? $data['type'] ?? 'unknown';
                    $description = $data['description'] ?? $data['message'] ?? 'No description';
                    $ip = $data['ip'] ?? 'unknown';
                    $user_agent = $data['user_agent'] ?? 'unknown';
                    $log_data = json_encode($data);
                    
                    $stmt->bind_param('sssssss', $type, $user_id, $action, $description, $ip, $user_agent, $log_data);
                    $stmt->execute();
                }
            }
        } catch (Exception $e) {
            // Fail silently for logging to avoid infinite loops
            error_log("Failed to log to database: " . $e->getMessage());
        }
    }
    
    /**
     * Send security alerts for critical events
     */
    private static function sendSecurityAlert($security_data) {
        // In production, this would send emails/SMS/Slack notifications
        // For now, log to a special alert file
        $alert_file = '../../logs/security_alerts.log';
        $alert_entry = "[ALERT] " . json_encode($security_data) . "\n";
        file_put_contents($alert_file, $alert_entry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Log errors to file
     */
    private static function logError($error_data) {
        $log_entry = json_encode($error_data) . "\n";
        file_put_contents(self::$log_file, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Get severity name from PHP error constant
     */
    private static function getSeverityName($severity) {
        $severities = [
            E_ERROR => 'ERROR',
            E_WARNING => 'WARNING', 
            E_PARSE => 'PARSE',
            E_NOTICE => 'NOTICE',
            E_CORE_ERROR => 'CORE_ERROR',
            E_CORE_WARNING => 'CORE_WARNING',
            E_COMPILE_ERROR => 'COMPILE_ERROR',
            E_COMPILE_WARNING => 'COMPILE_WARNING',
            E_USER_ERROR => 'USER_ERROR',
            E_USER_WARNING => 'USER_WARNING',
            E_USER_NOTICE => 'USER_NOTICE',
            E_STRICT => 'STRICT',
            E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR',
            E_DEPRECATED => 'DEPRECATED',
            E_USER_DEPRECATED => 'USER_DEPRECATED'
        ];
        
        return $severities[$severity] ?? 'UNKNOWN';
    }
    
    /**
     * Ensure log directories exist
     */
    private static function ensureLogDirectories() {
        $log_dir = dirname(self::$log_file);
        if (!is_dir($log_dir)) {
            mkdir($log_dir, 0755, true);
        }
        
        // Create .htaccess to protect log files
        $htaccess_file = $log_dir . '/.htaccess';
        if (!file_exists($htaccess_file)) {
            file_put_contents($htaccess_file, "Deny from all\n");
        }
    }
    
    /**
     * Get recent error summary
     */
    public static function getErrorSummary($hours = 24) {
        $summary = [
            'total_errors' => 0,
            'critical_errors' => 0,
            'security_events' => 0,
            'recent_errors' => []
        ];
        
        try {
            if (file_exists(self::$log_file)) {
                $lines = file(self::$log_file, FILE_IGNORE_NEW_LINES);
                $cutoff_time = time() - ($hours * 3600);
                
                foreach (array_reverse($lines) as $line) {
                    $data = json_decode($line, true);
                    if ($data && strtotime($data['timestamp']) > $cutoff_time) {
                        $summary['total_errors']++;
                        if (in_array($data['severity'] ?? $data['type'], ['ERROR', 'FATAL_ERROR', 'EXCEPTION'])) {
                            $summary['critical_errors']++;
                        }
                        if (count($summary['recent_errors']) < 10) {
                            $summary['recent_errors'][] = $data;
                        }
                    }
                }
            }
            
            if (file_exists(self::$security_log_file)) {
                $lines = file(self::$security_log_file, FILE_IGNORE_NEW_LINES);
                $cutoff_time = time() - ($hours * 3600);
                
                foreach ($lines as $line) {
                    $data = json_decode($line, true);
                    if ($data && strtotime($data['timestamp']) > $cutoff_time) {
                        $summary['security_events']++;
                    }
                }
            }
        } catch (Exception $e) {
            // Fail silently
        }
        
        return $summary;
    }
}

// Auto-initialize if this file is included
if (!defined('SECUREBANK_ERROR_HANDLER_INITIALIZED')) {
    SecureBankErrorHandler::initialize();
    define('SECUREBANK_ERROR_HANDLER_INITIALIZED', true);
}

/**
 * Convenience functions for common logging operations
 */

function logActivity($action, $description, $additional_data = []) {
    SecureBankErrorHandler::logActivity($action, $description, $additional_data);
}

function logSecurity($event_type, $description, $additional_data = []) {
    SecureBankErrorHandler::logSecurity($event_type, $description, $additional_data);
}

function logAuth($event, $user_id = null, $success = true, $details = []) {
    SecureBankErrorHandler::logAuth($event, $user_id, $success, $details);
}

function logDatabaseOperation($operation, $table, $user_id = null, $details = []) {
    SecureBankErrorHandler::logDatabaseOperation($operation, $table, $user_id, $details);
}

?>