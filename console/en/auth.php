<?php
// Initialize session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Set session parameters before starting
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 1);
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', 1);
    ini_set('session.gc_maxlifetime', 1800);
    ini_set('session.cookie_lifetime', 0);
    session_start();
}

require_once '../../backend/db_connect.php';

// Create session_logs table
try {
    if (isset($conn) && $conn) {
        $result1 = $conn->query("CREATE TABLE IF NOT EXISTS session_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            username VARCHAR(100),
            event_type ENUM('login', 'logout', 'failed_login', 'session_expired', 'password_change', 'session_regenerated') NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            session_id VARCHAR(128),
            timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_timestamp (timestamp),
            INDEX idx_event_type (event_type)
        )");
        
        $result2 = $conn->query("CREATE TABLE IF NOT EXISTS active_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNIQUE,
            username VARCHAR(100),
            session_id VARCHAR(128),
            ip_address VARCHAR(45),
            last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_session_id (session_id)
        )");
        
        if (!$result1 || !$result2) {
            throw new Exception('Table creation failed: ' . $conn->error);
        }
    }
} catch (Exception $e) {
    error_log('Failed to create session tables: ' . $e->getMessage());
}

function logSessionEvent($event_type, $user_id = null, $username = null, $session_id = null) {
    global $conn;
    if (!isset($conn) || !$conn) return;
    
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        $session_id = $session_id ?? session_id();
        
        $stmt = $conn->prepare("INSERT INTO session_logs (user_id, username, event_type, ip_address, user_agent, session_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('isssss', $user_id, $username, $event_type, $ip, $user_agent, $session_id);
        $stmt->execute();
    } catch (Exception $e) {
        error_log('Session logging failed: ' . $e->getMessage());
    }
}

function checkConcurrentSession($user_id, $current_session_id) {
    global $conn;
    if (!isset($conn) || !$conn) return true;
    
    try {
        $stmt = $conn->prepare("SELECT session_id FROM active_sessions WHERE user_id = ? LIMIT 1");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['session_id'] !== $current_session_id) {
                return false; // Another session is active
            }
        }
        return true;
    } catch (Exception $e) {
        error_log('Concurrent session check failed: ' . $e->getMessage());
        return true; // Allow on error
    }
}

function checkAuth() {
    global $conn;
    
    if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in'] || !isset($_SESSION['admin_username'])) {
        if (isset($conn) && $conn) logSessionEvent('session_expired', $_SESSION['admin_id'] ?? null, $_SESSION['admin_username'] ?? null);
        destroySession();
        header('Location: login.php');
        exit;
    }
    
    if (!isset($conn) || !$conn) return; // Skip database operations if no connection
    
    // Check for concurrent sessions
    if (isset($_SESSION['admin_id']) && !checkConcurrentSession($_SESSION['admin_id'], session_id())) {
        logSessionEvent('session_expired', $_SESSION['admin_id'], $_SESSION['admin_username']);
        destroySession();
        header('Location: login.php?concurrent=1');
        exit;
    }
    
    // Session hijacking protection
    if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
        logSessionEvent('session_expired', $_SESSION['admin_id'], $_SESSION['admin_username']);
        destroySession();
        header('Location: login.php?hijack=1');
        exit;
    }
    
    // Define timeout constants (if not already defined)
    if (!defined('INACTIVITY_TIMEOUT')) {
        define('INACTIVITY_TIMEOUT', 1800); // 30 minutes
    }
    if (!defined('ABSOLUTE_TIMEOUT')) {
        define('ABSOLUTE_TIMEOUT', 28800);  // 8 hours
    }
    
    // Inactivity timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > INACTIVITY_TIMEOUT)) {
        logSessionEvent('session_expired', $_SESSION['admin_id'], $_SESSION['admin_username']);
        destroySession();
        header('Location: login.php?timeout=1');
        exit;
    }
    
    // Absolute timeout
    if (isset($_SESSION['created']) && (time() - $_SESSION['created'] > ABSOLUTE_TIMEOUT)) {
        logSessionEvent('session_expired', $_SESSION['admin_id'], $_SESSION['admin_username']);
        destroySession();
        header('Location: login.php?expired=1');
        exit;
    }
    
    $_SESSION['last_activity'] = time();
    
    // Update active session timestamp
    if (isset($_SESSION['admin_id'])) {
        try {
            $stmt = $conn->prepare("UPDATE active_sessions SET last_activity = NOW() WHERE user_id = ?");
            $stmt->bind_param('i', $_SESSION['admin_id']);
            $stmt->execute();
        } catch (Exception $e) {
            error_log('Failed to update session activity: ' . $e->getMessage());
        }
    }
    
    // Regenerate session ID periodically (every 30 minutes)
    if (!isset($_SESSION['last_regeneration']) || (time() - $_SESSION['last_regeneration'] > 1800)) {
        $old_session_id = session_id();
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
        
        // Update session ID in active sessions
        if (isset($_SESSION['admin_id'])) {
            try {
                $stmt = $conn->prepare("UPDATE active_sessions SET session_id = ? WHERE user_id = ?");
                $new_session_id = session_id(); // Store in variable for bind_param
                $stmt->bind_param('si', $new_session_id, $_SESSION['admin_id']);
                $stmt->execute();
            } catch (Exception $e) {
                error_log('Failed to update session ID: ' . $e->getMessage());
            }
        }
        
        logSessionEvent('session_regenerated', $_SESSION['admin_id'], $_SESSION['admin_username'], $old_session_id);
    }
}

function destroySession() {
    global $conn;
    
    // Remove from active sessions
    if (isset($_SESSION['admin_id']) && isset($conn) && $conn) {
        try {
            $stmt = $conn->prepare("DELETE FROM active_sessions WHERE user_id = ?");
            $stmt->bind_param('i', $_SESSION['admin_id']);
            $stmt->execute();
        } catch (Exception $e) {
            error_log('Failed to remove active session: ' . $e->getMessage());
        }
    }
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            $cookie_name = session_name();
            setcookie($cookie_name, '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
    }
}

function logout() {
    if (isset($_SESSION['admin_id'])) {
        logSessionEvent('logout', $_SESSION['admin_id'], $_SESSION['admin_username']);
    }
    destroySession();
    header('Location: login.php');
    exit;
}

function isSuperAdmin() {
    checkAuth();
    return $_SESSION['admin_role'] === 'super_admin';
}

function getAdminName() {
    checkAuth();
    return $_SESSION['admin_username'] ?? 'Admin';
}

function isAdmin() {
    checkAuth();
    return $_SESSION['admin_role'] === 'admin';
}

function getCurrentAdminRole() {
    checkAuth();
    if (!isset($_SESSION['admin_role'])) {
        throw new Exception('Admin role not set in session');
    }
    return $_SESSION['admin_role'];
}
?>