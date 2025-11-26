<?php
class Security {
    public static function sanitizeOutput($data) {
        return htmlentities($data, ENT_QUOTES, 'UTF-8');
    }
    
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true));
        }
        return $_SESSION['csrf_token'];
    }
    
    public static function validateCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    public static function verifyCSRFToken($token) {
        return self::validateCSRFToken($token);
    }
    
    public static function sanitizeInput($data) {
        return trim(htmlspecialchars($data, ENT_QUOTES, 'UTF-8'));
    }
    
    public static function validateFilePath($path) {
        $realPath = realpath($path);
        $basePath = realpath(__DIR__ . '/..');
        return $realPath && strpos($realPath, $basePath) === 0;
    }
    
    public static function secureInclude($file) {
        $fullPath = __DIR__ . '/../' . $file;
        if (self::validateFilePath($fullPath) && file_exists($fullPath)) {
            include $fullPath;
        } else {
            throw new Exception('Invalid file path');
        }
    }
}
?>