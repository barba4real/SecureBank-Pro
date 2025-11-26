<?php
ob_start();
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security_manager.php';
require_once '../../backend/captcha_helper.php';
require_once 'translations.php';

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
    $timeout_message = t('session_timeout');
}

if ($_POST) {
    $login_id = trim($_POST['login_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $captchaInput = $_POST['captcha'] ?? '';
    
    // CAPTCHA validation
    if (!validateCaptcha($captchaInput, 300)) {
        $error = t('invalid_captcha');
    } elseif (empty($login_id) || empty($password)) {
        $error = t('all_fields_required');
    } else {
        try {
            $ip = $_SERVER['REMOTE_ADDR'];
            createSecurityTables($conn);
            
            if (isIPBlocked($conn, $ip)) {
                $error = 'Access temporarily blocked. Please try later.';
            } else {
                $recentAttempts = getFailedAttempts($conn, strtolower($login_id), $ip, 900);
                if ($recentAttempts >= 5) {
                    blockIP($conn, $ip, 1800, 'Too many failed attempts');
                    $error = 'Too many failed attempts. Try again later.';
                } else {
                    $stmt = $conn->prepare("SELECT user_id, full_name, password_hash, status, account_id 
                                          FROM users 
                                          WHERE (LOWER(user_id) = ? OR LOWER(email) = ? OR LOWER(account_id) = ?) 
                                          LIMIT 1");
                    $normalized_login = strtolower($login_id);
                    $stmt->bind_param('sss', $normalized_login, $normalized_login, $normalized_login);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($user = $result->fetch_assoc()) {
                        $status = strtolower($user['status'] ?? 'active');
                        if ($status !== 'active' && $status !== '') {
                            $error = 'Account inactive. Contact support.';
                        } elseif (password_verify($password, $user['password_hash'])) {
                            session_regenerate_id(true);
                            $_SESSION['customer_logged_in'] = true;
                            $_SESSION['customer_id'] = $user['user_id'];
                            $_SESSION['customer_name'] = $user['full_name'];
                            $_SESSION['account_number'] = $user['account_id'];
                            $_SESSION['last_activity'] = time();
                            
                            logLoginAttempt($conn, $normalized_login, $ip, true);
                            
                            // Clear any output and redirect
                            ob_clean();
                            header('Location: dashboard.php');
                            exit();
                        } else {
                            $error = t('login_failed');
                        }
                    } else {
                        $error = t('login_failed');
                    }
                    
                    if ($error) {
                        logLoginAttempt($conn, $normalized_login, $ip, false);
                    }
                }
            }
        } catch (Exception $e) {
            $error = 'Login error. Please try again.';
            error_log('Customer login error: ' . $e->getMessage());
        }
        usleep(random_int(100000, 250000));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('site_title') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/login.css" rel="stylesheet">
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
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="bank-logo">
                    <i class="fas fa-university"></i>
                </div>
                <h2>SecureBank</h2>
                <p><?= t('login_title') ?></p>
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
                
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    
                    <div class="mb-3">
                        <label class="form-label"><?= t('login_id') ?></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" name="login_id" class="form-control" required 
                                   placeholder="<?= t('login_id_placeholder') ?>" autocomplete="username">
                        </div>
                        <small class="text-muted"><?= t('login_id_help') ?></small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><?= t('password') ?></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="password" class="form-control" required 
                                   placeholder="Enter your password" autocomplete="current-password">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><?= t('security_code') ?></label>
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
                    
                    <button type="submit" class="btn btn-login">
                        <i class="fas fa-sign-in-alt me-2"></i><?= t('secure_login_btn') ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    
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