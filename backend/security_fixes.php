<?php
// SECURITY FIXES REQUIRED

// 1. SQL INJECTION FIXES
// Replace all instances like:
// $conn->query("SELECT * FROM users WHERE user_id = '$user_id'");
// With prepared statements:
// $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
// $stmt->bind_param("s", $user_id);

// 2. XSS PROTECTION
function sanitizeOutput($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// 3. CSRF PROTECTION
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// 4. INPUT VALIDATION
function validateAmount($amount) {
    return is_numeric($amount) && $amount > 0 && $amount <= 999999.99;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// 5. RATE LIMITING
function checkRateLimit($action, $limit = 5, $window = 300) {
    $key = $action . '_' . $_SERVER['REMOTE_ADDR'];
    $attempts = $_SESSION[$key] ?? ['count' => 0, 'time' => time()];
    
    if (time() - $attempts['time'] > $window) {
        $attempts = ['count' => 1, 'time' => time()];
    } else {
        $attempts['count']++;
    }
    
    $_SESSION[$key] = $attempts;
    return $attempts['count'] <= $limit;
}

// 6. SECURE HEADERS
function setSecurityHeaders() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    // header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' cdn.jsdelivr.net cdnjs.cloudflare.com; style-src \'self\' \'unsafe-inline\' cdn.jsdelivr.net cdnjs.cloudflare.com fonts.googleapis.com; font-src fonts.gstatic.com');
}
?>