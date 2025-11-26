<?php
// Simple server-compatible CAPTCHA helper
function generateCaptcha($length = 5) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[rand(0, strlen($chars) - 1)];
    }
    
    $_SESSION['captcha'] = $code;
    $_SESSION['captcha_generated_at'] = time();
    
    return $code;
}

function validateCaptcha($input, $ttlSeconds = 300) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['captcha'])) {
        return false;
    }
    
    if (isset($_SESSION['captcha_generated_at']) && (time() - $_SESSION['captcha_generated_at']) > $ttlSeconds) {
        unset($_SESSION['captcha'], $_SESSION['captcha_generated_at']);
        return false;
    }
    
    $valid = (strtoupper(trim($input)) === $_SESSION['captcha']);
    
    if ($valid) {
        unset($_SESSION['captcha'], $_SESSION['captcha_generated_at']);
    }
    
    return $valid;
}
?>