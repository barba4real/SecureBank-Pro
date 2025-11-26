<?php
// CAPTCHA helper functions
function generateCaptcha($length = 5) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $captcha = '';
    
    for ($i = 0; $i < $length; $i++) {
        $captcha .= $chars[random_int(0, strlen($chars) - 1)];
    }
    
    $_SESSION['captcha'] = $captcha;
    $_SESSION['captcha_time'] = time();
    
    return $captcha;
}

function validateCaptcha($input, $ttlSeconds = 300) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['captcha'])) {
        return false;
    }
    
    if (isset($_SESSION['captcha_time']) && (time() - $_SESSION['captcha_time']) > $ttlSeconds) {
        unset($_SESSION['captcha'], $_SESSION['captcha_time']);
        return false;
    }
    
    $valid = (strtoupper(trim($input)) === $_SESSION['captcha']);
    
    if ($valid) {
        unset($_SESSION['captcha'], $_SESSION['captcha_time']);
    }
    
    return $valid;
}
?>