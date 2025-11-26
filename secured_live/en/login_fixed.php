<?php
ob_start();
session_start();
require_once '../../backend/db_connect.php';

// Check if already logged in
if (isset($_SESSION['customer_logged_in']) && $_SESSION['customer_logged_in']) {
    header('Location: dashboard.php');
    exit;
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$timeout_message = '';

if (isset($_GET['timeout'])) {
    $timeout_message = 'Session expired. Please login again.';
}

// Simple functions to replace missing dependencies
function logLoginAttempt($conn, $login, $ip, $success) {
    try {
        $stmt = $conn->prepare("INSERT IGNORE INTO login_attempts (ip_address, username, success, attempt_time) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param('ssi', $ip, $login, $success);
        $stmt->execute();
    } catch (Exception $e) {
        // Ignore errors
    }
}

function validateCaptcha($input, $timeout = 300) {
    return isset($_SESSION['captcha']) && strtoupper($input) === $_SESSION['captcha'];
}

if ($_POST) {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request';
    } else {
        $login_id = trim($_POST['login_id'] ?? '');
        $password = $_POST['password'] ?? '';
        $captcha = strtoupper($_POST['captcha'] ?? '');
        
        // CAPTCHA validation
        if (!isset($_SESSION['captcha']) || !hash_equals($_SESSION['captcha'], $captcha)) {
            $error = 'Invalid security code';
            unset($_SESSION['captcha']);
        } elseif (empty($login_id) || empty($password)) {
            $error = 'All fields are required';
        } else {
            try {
                $ip = $_SERVER['REMOTE_ADDR'];
                
                // Authenticate user (by user_id, email, or IBAN)
                $stmt = $conn->prepare("SELECT u.user_id, u.full_name, u.password_hash, u.status, a.account_number, COALESCE(a.balance, 0) as balance 
                                      FROM users u 
                                      JOIN accounts a ON u.user_id = a.user_id 
                                      WHERE (u.user_id = ? OR u.email = ? OR a.account_number = ?) 
                                      AND (u.status = 'active' OR u.status IS NULL) LIMIT 1");
                $stmt->bind_param('sss', $login_id, $login_id, $login_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($user = $result->fetch_assoc()) {
                    if (password_verify($password, $user['password_hash'])) {
                        // Login successful
                        session_regenerate_id(true);
                        $_SESSION['customer_logged_in'] = true;
                        $_SESSION['customer_id'] = $user['user_id'];
                        $_SESSION['customer_name'] = $user['full_name'];
                        $_SESSION['account_number'] = $user['account_number'];
                        $_SESSION['last_activity'] = time();
                        
                        // Log successful login
                        $stmt = $conn->prepare("INSERT INTO login_attempts (ip_address, username, success) VALUES (?, ?, TRUE)");
                        $stmt->bind_param('ss', $ip, $login_id);
                        $stmt->execute();
                        
                        // Log customer activity
                        $stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, ip_address, created_at) VALUES (?, 'login', ?, NOW())");
                        $stmt->bind_param('ss', $user['user_id'], $ip);
                        $stmt->execute();
                        
                        ob_end_clean();
                        header('Location: dashboard.php');
                        exit();
                    } else {
                        $error = 'Invalid login credentials';
                    }
                } else {
                    $error = 'Invalid login credentials';
                }
                
                // Log failed attempt
                if ($error) {
                    $stmt = $conn->prepare("INSERT INTO login_attempts (ip_address, username, success) VALUES (?, ?, FALSE)");
                    $stmt->bind_param('ss', $ip, $login_id);
                    $stmt->execute();
                }
            } catch (Exception $e) {
                $error = 'Login error. Please try again.';
                error_log('Customer login error: ' . $e->getMessage());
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
    <title>SecureBank Login</title>
    <link rel="apple-touch-icon" sizes="180x180" href="../../assets/favicon_io/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../../assets/favicon_io/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../../assets/favicon_io/favicon-16x16.png">
    <link rel="manifest" href="../../assets/favicon_io/site.webmanifest">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/login.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/mobile-responsive.css">
    <style>
    .captcha-container {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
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
    @media (max-width: 768px) {
        .login-form .input-group {
            display: flex !important;
            width: 100% !important;
        }
        .login-form .input-group-text {
            flex: 0 0 50px !important;
            width: 50px !important;
            min-width: 50px !important;
        }
        .login-form .form-control {
            flex: 1 !important;
            width: auto !important;
            min-width: 200px !important;
            font-size: 16px !important;
            padding: 15px !important;
        }
    }
    </style>
<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll("form").forEach(f=>{f.setAttribute("novalidate","novalidate");f.noValidate=true;});});</script>
</head>
<body>
    <header class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3 fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../../en/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/index.html">Home</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/index.html#accounts-personal">Personal</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/index.html#accounts-business">Business</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/about.html">About</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/about.html#faqs">Help</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Log In</a>
                    <a href="account_types.php" class="btn btn-primary">Apply now</a>
                </div>
            </div>
        </div>
    </header>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="bank-logo">
                    <i class="fas fa-university"></i>
                </div>
                <h2>SecureBank</h2>
                <p>Customer Login Portal</p>
            </div>
            <div class="login-form">
                <?php if ($timeout_message): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-clock me-2"></i><?= htmlspecialchars($timeout_message) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <a href="account_types.php" class="btn btn-outline-primary w-100 mb-3">
                    <i class="fas fa-user-plus me-2"></i>Open New Account
                </a>
                
                <div class="security-info">
                    <small><i class="fas fa-shield-alt me-2"></i>256-bit SSL Encryption</small>
                </div>
                
                <form method="POST" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Login ID</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" name="login_id" class="form-control" required 
                                   placeholder="User ID, Email or Account Number" autocomplete="username">
                        </div>
                        <small class="text-muted">Enter your User ID, Email or Account Number</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="password" class="form-control" required 
                                   placeholder="Enter your password" autocomplete="current-password">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Security Code</label>
                        <div class="captcha-container">
                            <div class="captcha-code" id="captcha-display">
                                <?php 
                                if (!isset($_SESSION['captcha'])) {
                                    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                                    $_SESSION['captcha'] = '';
                                    for ($i = 0; $i < 5; $i++) {
                                        $_SESSION['captcha'] .= $chars[random_int(0, strlen($chars) - 1)];
                                    }
                                }
                                echo $_SESSION['captcha'];
                                ?>
                            </div>
                            <button type="button" class="btn btn-outline-secondary" onclick="refreshCaptcha()">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                        <input type="text" name="captcha" class="form-control" required 
                               placeholder="Enter the code above" autocomplete="off">
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember_me" id="remember">
                            <label class="form-check-label" for="remember">
                                Remember Me
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-login">
                        <i class="fas fa-sign-in-alt me-2"></i>Secure Login
                    </button>
                </form>
                
                <div class="text-center mt-4">
                    <div class="mb-2">
                        <a href="forgot_password.php" class="text-decoration-none">
                            <i class="fas fa-key me-1"></i>Forgot Password?
                        </a>
                    </div>
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Need help? Call +33 1 42 77 11 90
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../en/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Terms & Conditions</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../en/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Privacy Policy</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../en/about.html#faqs" class="text-white-50 text-decoration-none">Help</a></li>
            </ul>
            <p class="small mb-0">&copy; 2024 SecureBank. All rights reserved.</p>
        </div>
    </footer>
    
    <script src="../js/login.js"></script>
    <script src="../js/floating-language-widget.js"></script>
    <script src="../js/secure-badge.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>
    function refreshCaptcha() {
        fetch('refresh_captcha.php', { method: 'POST' })
            .then(response => response.text())
            .then(data => {
                document.getElementById('captcha-display').textContent = data;
                document.querySelector('input[name="captcha"]').value = '';
            });
    }
    </script>
</body>
</html>