<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';

$message = '';
$error = '';

if ($_POST) {
    if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
    $email = trim($_POST['email']);
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } else {
        try {
            // Check if user exists
            $stmt = $conn->prepare("SELECT user_id, full_name FROM users WHERE email = ? AND status = 'active'");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($user = $result->fetch_assoc()) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store token
                $stmt = $conn->prepare("INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (?, ?, ?) 
                                       ON DUPLICATE KEY UPDATE token = ?, expires_at = ?");
                $stmt->bind_param('sssss', $user['user_id'], $token, $expires, $token, $expires);
                $stmt->execute();
                
                // Send email (simulate)
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/eurosbnks/secured/reset_password.php?token=" . $token;
                
                // Log activity
                $stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, ip_address, created_at) VALUES (?, 'password_reset_request', ?, NOW())");
                $stmt->bind_param('ss', $user['user_id'], $_SERVER['REMOTE_ADDR']);
                $stmt->execute();
                
                $message = 'Password reset link has been sent to your email address';
            } else {
                $message = 'If an account with that email exists, a reset link has been sent';
            }
        } catch (Exception $e) {
            $error = 'Unable to process request. Please try again later.';
            error_log('Password reset error: ' . $e->getMessage());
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
    <title>Forgot Password - SecureBank</title>
    <link rel="apple-touch-icon" sizes="180x180" href="../../assets/favicon_io/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../../assets/favicon_io/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../../assets/favicon_io/favicon-16x16.png">
    <link rel="manifest" href="../../assets/favicon_io/site.webmanifest">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/forgot-password.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/mobile-responsive.css">
<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll("form").forEach(f=>{f.setAttribute("novalidate","novalidate");f.noValidate=true;});});</script>
</head>
<body>
    <div class="reset-container">
        <div class="reset-card">
            <div class="reset-header">
                <i class="fas fa-key fa-3x mb-3"></i>
                <h3>Forgot Password</h3>
                <p>Enter your email to reset your password</p>
            </div>
            <div class="p-4">
                <?php if ($message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" required 
                               placeholder="Enter your registered email">
                    </div>
                    
                    <button type="submit" class="btn btn-reset">
                        <i class="fas fa-paper-plane me-2"></i>Send Reset Link
                    </button>
                </form>
                
                <div class="text-center mt-3">
                    <a href="login.php" class="text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i>Back to Login
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script src="../js/floating-language-widget.js"></script>
    <script src="../js/secure-badge.js"></script>
    <script src="../js/beautiful-validation.js"></script>
</body>
</html>
