<?php
session_start();
require_once '../../backend/db_connect.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';
$valid_token = false;

// Validate token
if ($token) {
    try {
        $stmt = $conn->prepare("SELECT prt.user_id, u.email FROM password_reset_tokens prt 
                               JOIN users u ON prt.user_id = u.user_id 
                               WHERE prt.token = ? AND prt.expires_at > NOW()");
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($token_data = $result->fetch_assoc()) {
            $valid_token = true;
            $user_id = $token_data['user_id'];
            $email = $token_data['email'];
        } else {
            $error = 'Invalid or expired reset token';
        }
    } catch (Exception $e) {
        $error = 'Unable to validate token';
        error_log('Token validation error: ' . $e->getMessage());
    }
}

// Handle password reset
if ($_POST && $valid_token) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (strlen($new_password) < 8) {
        $error = 'Password must be at least 8 characters';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        try {
            // Update password
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            $stmt->bind_param('ss', $password_hash, $user_id);
            $stmt->execute();
            
            // Debug: Check if update worked
            if ($stmt->affected_rows === 0) {
                throw new Exception("No user found with ID: " . $user_id);
            }
            
            // Delete used token
            $stmt = $conn->prepare("DELETE FROM password_reset_tokens WHERE token = ?");
            $stmt->bind_param('s', $token);
            $stmt->execute();
            
            // Log activity
            $stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, ip_address, created_at) VALUES (?, 'password_reset_completed', ?, NOW())");
            $stmt->bind_param('ss', $user_id, $_SERVER['REMOTE_ADDR']);
            $stmt->execute();
            
            $success = 'Password has been reset successfully. You can now log in with your new password.';
        } catch (Exception $e) {
            $error = 'Failed to reset password. Please try again.';
            error_log('Password reset completion error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - SecureBank</title>
    <link rel="apple-touch-icon" sizes="180x180" href="../../assets/favicon_io/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../../assets/favicon_io/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../../assets/favicon_io/favicon-16x16.png">
    <link rel="manifest" href="../../assets/favicon_io/site.webmanifest">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/reset-password.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/mobile-responsive.css">
<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll("form").forEach(f=>{f.setAttribute("novalidate","novalidate");f.noValidate=true;});});</script>
</head>
<body>
    <div class="reset-container">
        <div class="reset-card">
            <div class="reset-header">
                <i class="fas fa-shield-alt fa-3x mb-3"></i>
                <h3>Reset Password</h3>
                <p>Create your new secure password</p>
            </div>
            <div class="p-4">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                    </div>
                    <div class="text-center">
                        <a href="login.php" class="btn btn-reset">
                            <i class="fas fa-sign-in-alt me-2"></i>Go to Login
                        </a>
                    </div>
                <?php elseif ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                    </div>
                    <?php if (!$valid_token): ?>
                        <div class="text-center">
                            <a href="forgot_password.php" class="btn btn-reset">
                                <i class="fas fa-redo me-2"></i>Request New Reset Link
                            </a>
                        </div>
                    <?php endif; ?>
                <?php elseif ($valid_token): ?>
                    <form method="POST" novalidate>
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" required 
                                   placeholder="Enter new password" minlength="8">
                            <small class="text-muted">Minimum 8 characters</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" required 
                                   placeholder="Confirm new password">
                        </div>
                        
                        <button type="submit" class="btn btn-reset">
                            <i class="fas fa-key me-2"></i>Reset Password
                        </button>
                    </form>
                <?php endif; ?>
                
                <div class="text-center mt-3">
                    <a href="login.php" class="text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i>Back to Login
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script src="../js/floating-language-widget.js"></script>
    <script src="../js/beautiful-validation.js"></script>
</body>
</html>
