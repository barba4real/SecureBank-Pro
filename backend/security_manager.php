<?php
// Security Manager - Login Restrictions & Session Management

// Create security tables
function createSecurityTables($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        success BOOLEAN DEFAULT FALSE,
        INDEX idx_username_ip (username, ip_address),
        INDEX idx_attempt_time (attempt_time)
    )");
    
    // Add user_agent column if it doesn't exist
    $conn->query("ALTER TABLE login_attempts ADD COLUMN IF NOT EXISTS user_agent TEXT");
    
    $conn->query("CREATE TABLE IF NOT EXISTS blocked_ips (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) UNIQUE NOT NULL,
        blocked_until TIMESTAMP NOT NULL,
        reason VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $conn->query("CREATE TABLE IF NOT EXISTS admin_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        session_id VARCHAR(128) UNIQUE NOT NULL,
        admin_id INT NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        is_active BOOLEAN DEFAULT TRUE
    )");
}

// Force HTTPS
function forceHTTPS() {
    if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
        $redirectURL = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        header("Location: $redirectURL", true, 301);
        exit();
    }
}

// Check if IP is blocked
function isIPBlocked($conn, $ip) {
    $stmt = $conn->prepare("SELECT blocked_until FROM blocked_ips WHERE ip_address = ? AND blocked_until > NOW()");
    $stmt->bind_param("s", $ip);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

// Get failed login attempts count
function getFailedAttempts($conn, $username, $ip, $timeWindow = 900) { // 15 minutes
    $stmt = $conn->prepare("SELECT COUNT(*) as attempts FROM login_attempts 
                           WHERE (username = ? OR ip_address = ?) 
                           AND success = FALSE 
                           AND attempt_time > DATE_SUB(NOW(), INTERVAL ? SECOND)");
    $stmt->bind_param("ssi", $username, $ip, $timeWindow);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['attempts'];
}

// Log login attempt
function logLoginAttempt($conn, $username, $ip, $success = false) {
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $stmt = $conn->prepare("INSERT INTO login_attempts (username, ip_address, user_agent, success) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssi", $username, $ip, $userAgent, $success);
    $stmt->execute();
}

// Block IP address
function blockIP($conn, $ip, $duration = 3600, $reason = 'Too many failed login attempts') {
    $stmt = $conn->prepare("INSERT INTO blocked_ips (ip_address, blocked_until, reason) 
                           VALUES (?, DATE_ADD(NOW(), INTERVAL ? SECOND), ?) 
                           ON DUPLICATE KEY UPDATE blocked_until = DATE_ADD(NOW(), INTERVAL ? SECOND), reason = ?");
    $stmt->bind_param("sisss", $ip, $duration, $reason, $duration, $reason);
    $stmt->execute();
}

// Check session timeout (30 minutes)
function checkSessionTimeout() {
    $timeout = 1800; // 30 minutes
    if (isset($_SESSION['last_activity'])) {
        if (time() - $_SESSION['last_activity'] > $timeout) {
            session_destroy();
            header('Location: login.php?timeout=1');
            exit();
        }
    }
    $_SESSION['last_activity'] = time();
}

// Validate session security
function validateSession($conn) {
    if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
        return false;
    }
    
    $sessionId = session_id();
    $currentIP = $_SERVER['REMOTE_ADDR'];
    
    // Check if session exists and IP matches
    $stmt = $conn->prepare("SELECT ip_address, last_activity FROM admin_sessions 
                           WHERE session_id = ? AND is_active = TRUE");
    $stmt->bind_param("s", $sessionId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        session_destroy();
        return false;
    }
    
    $session = $result->fetch_assoc();
    
    // Check IP consistency (basic session hijacking protection)
    if ($session['ip_address'] !== $currentIP) {
        session_destroy();
        return false;
    }
    
    return true;
}

// Create secure session
function createSecureSession($conn, $adminId) {
    $sessionId = session_id();
    $ip = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Deactivate old sessions for this admin
    $stmt = $conn->prepare("UPDATE admin_sessions SET is_active = FALSE WHERE admin_id = ?");
    $stmt->bind_param("i", $adminId);
    $stmt->execute();
    
    // Create new session record
    $stmt = $conn->prepare("INSERT INTO admin_sessions (session_id, admin_id, ip_address, user_agent) 
                           VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siss", $sessionId, $adminId, $ip, $userAgent);
    $stmt->execute();
}

// Security headers
function setSecurityHeaders() {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' cdn.jsdelivr.net cdnjs.cloudflare.com; style-src \'self\' \'unsafe-inline\' cdn.jsdelivr.net cdnjs.cloudflare.com fonts.googleapis.com; font-src fonts.gstatic.com');
}

// Clean old records
function cleanupSecurityTables($conn) {
    // Clean login attempts older than 24 hours
    $conn->query("DELETE FROM login_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    
    // Clean expired IP blocks
    $conn->query("DELETE FROM blocked_ips WHERE blocked_until < NOW()");
    
    // Clean inactive sessions older than 24 hours
    $conn->query("DELETE FROM admin_sessions WHERE last_activity < DATE_SUB(NOW(), INTERVAL 24 HOUR)");
}
?>