<?php
session_start();

// Check if already logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in']) {
    header('Location: dashboard.php');
    exit;
}

require_once '../includes/error_handler.php';
require_once '../includes/messages.php';
require_once '../includes/translation.php';

try {
    require_once '../../backend/db_connect.php';
} catch (Exception $e) {
    ErrorHandler::logError('Database connection failed: ' . $e->getMessage());
    $error = 'Database connection failed. Please contact administrator.';
    $conn = null;
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Initialize CAPTCHA session tracking
if (!isset($_SESSION['captcha_attempts'])) {
    $_SESSION['captcha_attempts'] = 0;
}

$ip = $_SERVER['REMOTE_ADDR'];

// Create necessary tables if database connection exists
if ($conn) {
    try {
        // Create admin_users table
        $conn->query("CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin', 'super_admin') DEFAULT 'admin',
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_login TIMESTAMP NULL
        )");
        
        // Create login_attempts table
        $conn->query("CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            username VARCHAR(100),
            attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            success BOOLEAN DEFAULT FALSE,
            INDEX idx_ip_time (ip_address, attempt_time)
        )");
        
        // Check if we have any admin users, if not create default
        $result = $conn->query("SELECT COUNT(*) as count FROM admin_users");
        if ($result && $result->fetch_assoc()['count'] == 0) {
            $default_password = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO admin_users (username, password_hash, role) VALUES (?, ?, 'super_admin')");
            $username = 'admin';
            $stmt->bind_param('ss', $username, $default_password);
            $stmt->execute();
        }
    } catch (Exception $e) {
        error_log('Failed to create tables: ' . $e->getMessage());
    }
}

$error = '';
if ($_POST) {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        ErrorHandler::setError('error_invalid_request');
        $error = __('error_invalid_request');
    }
    // CAPTCHA validation with attempt limiting
    elseif (!isset($_POST['captcha']) || !isset($_SESSION['captcha']) || 
           !hash_equals($_SESSION['captcha'], strtoupper($_POST['captcha']))) {
        $_SESSION['captcha_attempts'] = ($_SESSION['captcha_attempts'] ?? 0) + 1;
        if ($_SESSION['captcha_attempts'] >= 3) {
            $error = 'Too many CAPTCHA failures. Please wait 5 minutes.';
        } else {
            $error = __('error_invalid_credentials');
        }
        unset($_SESSION['captcha'], $_SESSION['captcha_time']); // Force regeneration
    } else {
        // Rate limiting check (only if database is connected)
        $attempts = 0;
        if (isset($conn) && $conn) {
            try {
                $stmt = $conn->prepare("SELECT COUNT(*) as attempts FROM login_attempts WHERE ip_address = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE) AND success = FALSE");
                $stmt->bind_param('s', $ip);
                $stmt->execute();
                $result = $stmt->get_result();
                $attempts = $result->fetch_assoc()['attempts'];
            } catch (Exception $e) {
                error_log('Rate limiting check failed: ' . $e->getMessage());
            }
        }
        
        if ($attempts >= 5) {
            $error = 'Too many failed attempts. Please try again in 15 minutes.';
        } elseif (!isset($conn) || !$conn) {
            $error = 'Database connection error. Please contact administrator.';
        } else {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
    
            if (empty($username) || empty($password)) {
                $error = 'Username and password are required';
            } else {
                try {
                    $stmt = $conn->prepare('SELECT id, username, password_hash, role, status FROM admin_users WHERE username = ? AND status = "active" LIMIT 1');
                    $stmt->bind_param('s', $username);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($row = $result->fetch_assoc()) {
                        // Check if account is active
                        if ($row['status'] !== 'active') {
                            $error = 'Account is disabled. Contact administrator.';
                            // Log failed attempt
                            $stmt = $conn->prepare("INSERT INTO login_attempts (ip_address, username, success) VALUES (?, ?, FALSE)");
                            $stmt->bind_param('ss', $ip, $username);
                            $stmt->execute();
                        }
                        // Verify password
                        elseif (!password_verify($password, $row['password_hash'])) {
                            $error = __('error_invalid_credentials');
                            // Log failed attempt
                            $stmt = $conn->prepare("INSERT INTO login_attempts (ip_address, username, success) VALUES (?, ?, FALSE)");
                            $stmt->bind_param('ss', $ip, $username);
                            $stmt->execute();
                        }
                        else {
                            // Clear any existing session data
                            session_destroy();
                            session_start();
                            
                            // Terminate any existing sessions for this user
                            $stmt = $conn->prepare("DELETE FROM active_sessions WHERE user_id = ?");
                            $stmt->bind_param('i', $row['id']);
                            $stmt->execute();
                            
                            // Log successful attempt
                            $stmt = $conn->prepare("INSERT INTO login_attempts (ip_address, username, success) VALUES (?, ?, TRUE)");
                            $stmt->bind_param('ss', $ip, $username);
                            $stmt->execute();
                            
                            // Regenerate session ID and clear CAPTCHA on login
                            session_regenerate_id(true);
                            unset($_SESSION['captcha'], $_SESSION['captcha_time'], $_SESSION['captcha_attempts']);
                            
                            // Login successful
                            $_SESSION['admin_logged_in'] = true;
                            $_SESSION['admin_id'] = $row['id'];
                            $_SESSION['admin_username'] = $row['username'];
                            $_SESSION['admin_role'] = $row['role'];
                            $_SESSION['last_activity'] = time();
                            $_SESSION['created'] = time();
                            $_SESSION['last_regeneration'] = time();
                            $_SESSION['ip_address'] = $ip;
                            
                            // Register new active session
                            $stmt = $conn->prepare("INSERT INTO active_sessions (user_id, username, session_id, ip_address) VALUES (?, ?, ?, ?)");
                            $session_id = session_id();
                            $stmt->bind_param('isss', $row['id'], $row['username'], $session_id, $ip);
                            $stmt->execute();
                            
                            // Update last login
                            $stmt = $conn->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
                            $stmt->bind_param("i", $row['id']);
                            $stmt->execute();
                            
                            header('Location: dashboard.php');
                            exit;
                        }
                    } else {
                        $error = __('error_invalid_credentials');
                        // Log failed attempt
                        $stmt = $conn->prepare("INSERT INTO login_attempts (ip_address, username, success) VALUES (?, ?, FALSE)");
                        $stmt->bind_param('ss', $ip, $username);
                        $stmt->execute();
                    }
                } catch (Exception $e) {
                    ErrorHandler::logError('Login error: ' . $e->getMessage());
                    $error = 'Login error. Please try again.';
                    // Log failed attempt
                    $stmt = $conn->prepare("INSERT INTO login_attempts (ip_address, username, success) VALUES (?, ?, FALSE)");
                    $stmt->bind_param('ss', $ip, $username);
                    $stmt->execute();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('admin_login') ?> - EurosBanks Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .login-body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-container { width: 100%; max-width: 400px; }
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        .bank-logo { font-size: 3rem; margin-bottom: 15px; }
        .login-header h2 { margin: 0; font-weight: 700; font-size: 1.8rem; }
        .login-header p { margin: 5px 0 0 0; opacity: 0.8; font-weight: 300; }
        .login-form { padding: 40px 30px; }
        .form-group { margin-bottom: 20px; }
        .input-group-text {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            color: #6c757d;
        }
        .form-control {
            border: 1px solid #e9ecef;
            padding: 12px 15px;
            font-size: 14px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px 20px;
            font-weight: 600;
            width: 100%;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        .login-footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #6c757d;
        }
        .alert {
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .captcha-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .captcha-code {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding: 15px 25px;
            font-family: 'Courier New', monospace;
            font-size: 28px;
            font-weight: 900;
            letter-spacing: 6px;
            border-radius: 8px;
            color: #000000;
            text-align: center;
            min-width: 180px;
            user-select: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
        }
        
        /* Mobile Responsive Enhancements */
        @media (max-width: 768px) {
            .login-body {
                padding: 10px;
            }
            
            .login-container {
                max-width: 100%;
                margin: 0 auto;
            }
            
            .login-card {
                margin: 20px 0;
            }
            
            .login-header {
                padding: 30px 20px;
            }
            
            .bank-logo {
                font-size: 2.5rem;
            }
            
            .login-header h2 {
                font-size: 1.5rem;
            }
            
            .login-form {
                padding: 30px 20px;
            }
            
            .form-control {
                padding: 15px;
                font-size: 16px; /* Prevents zoom on iOS */
            }
            
            .input-group-text {
                padding: 15px;
            }
            
            .captcha-container {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }
            
            .captcha-code {
                min-width: auto;
                width: 100%;
                font-size: 30px;
                padding: 20px 15px;
                letter-spacing: 5px;
            }
            
            .btn-login {
                padding: 15px 20px;
                font-size: 16px;
            }
            
            .login-footer {
                padding: 15px;
                font-size: 14px;
            }
        }
        
        @media (max-width: 480px) {
            .login-header {
                padding: 25px 15px;
            }
            
            .login-form {
                padding: 25px 15px;
            }
            
            .bank-logo {
                font-size: 2rem;
            }
            
            .login-header h2 {
                font-size: 1.3rem;
            }
            
            .captcha-code {
                font-size: 26px;
                letter-spacing: 4px;
                padding: 15px 10px;
            }
        }
        
        /* Screen Reader Accessibility */
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        
        /* Focus indicators for keyboard navigation */
        .form-control:focus,
        .btn:focus {
            outline: 2px solid #667eea;
            outline-offset: 2px;
        }
        
        /* High contrast mode support */
        @media (prefers-contrast: high) {
            .login-card {
                border: 2px solid #000;
            }
            
            .form-control {
                border: 2px solid #000;
            }
        }
    </style>
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="bank-logo">
                    <i class="fas fa-university"></i>
                </div>
                <h2>EurosBanks</h2>
                <p><?= __('administrative_console') ?></p>
            </div>
            <div class="login-form">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                    <div class="form-group">
                        <label for="username" class="sr-only"><?= __('username') ?></label>
                        <div class="input-group">
                            <span class="input-group-text" aria-hidden="true"><i class="fas fa-user"></i></span>
                            <input type="text" id="username" class="form-control" name="username" 
                                   placeholder="<?= __('username') ?>" 
                                   aria-label="<?= __('username') ?>" 
                                   autocomplete="username" 
                                   required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="password" class="sr-only"><?= __('password') ?></label>
                        <div class="input-group">
                            <span class="input-group-text" aria-hidden="true"><i class="fas fa-lock"></i></span>
                            <input type="password" id="password" class="form-control" name="password" 
                                   placeholder="<?= __('password') ?>" 
                                   aria-label="<?= __('password') ?>" 
                                   autocomplete="current-password" 
                                   required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= __('security_code') ?></label>
                        <div class="captcha-container mb-2">
                            <div class="captcha-code" role="img" aria-label="Security code: <?php 
                                if (!isset($_SESSION['captcha'])) {
                                    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                                    $_SESSION['captcha'] = '';
                                    $chars_length = strlen($chars) - 1;
                                    for ($i = 0; $i < 5; $i++) {
                                        $_SESSION['captcha'] .= $chars[random_int(0, $chars_length)];
                                    }
                                }
                                echo $_SESSION['captcha'];
                            ?>"><?php echo $_SESSION['captcha']; ?></div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" 
                                    onclick="refreshCaptcha()" 
                                    aria-label="Refresh security code">
                                <i class="fas fa-sync-alt" aria-hidden="true"></i>
                                <span class="sr-only">Refresh</span>
                            </button>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-key"></i></span>
                            <input type="text" id="captcha" class="form-control" name="captcha" 
                                   placeholder="<?= __('enter_code_above') ?>" 
                                   aria-label="Enter the security code shown above" 
                                   autocomplete="off" 
                                   required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-login">
                        <i class="fas fa-sign-in-alt"></i> <?= __('access_console') ?>
                    </button>
                </form>
            </div>
            <div class="login-footer">
                <small><?= __('secure_banking_admin') ?></small>
            </div>
        </div>
    </div>
    
    <script>
        function refreshCaptcha() {
            fetch('refresh_captcha.php', { method: 'POST' })
                .then(response => response.text())
                .then(data => {
                    document.querySelector('.captcha-code').textContent = data;
                    document.querySelector('input[name="captcha"]').value = '';
                });
        }
    </script>
    <script src="../../js/floating-language-widget.js"></script>
</body>
</html>