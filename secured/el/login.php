<?php
session_start();
require_once '../../backend/db_connect.php';
require_once 'translations.php';
require_once 'security_config.php'; // Include CSP configuration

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
    $timeout_message = 'Η συνεδρία σας έχει λήξει. Παρακαλώ συνδεθείτε ξανά.';
}

if ($_POST) {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Μη έγκυρο αίτημα';
    } else {
        $login_id = trim($_POST['login_id'] ?? '');
        $password = $_POST['password'] ?? '';
        $captcha = strtoupper($_POST['captcha'] ?? '');
        
        // CAPTCHA validation
        if (!isset($_SESSION['captcha']) || !hash_equals($_SESSION['captcha'], $captcha)) {
            $error = 'Μη έγκυρος κωδικός ασφαλείας';
            unset($_SESSION['captcha']);
        } elseif (empty($login_id) || empty($password)) {
            $error = 'Όλα τα πεδία είναι υποχρεωτικά';
        } else {
            try {
                // Check login attempts
                $ip = $_SERVER['REMOTE_ADDR'];
                $stmt = $conn->prepare("SELECT COUNT(*) as attempts FROM login_attempts WHERE ip_address = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 60 MINUTE) AND success = FALSE");
                $stmt->bind_param('s', $ip);
                $stmt->execute();
                $result = $stmt->get_result();
                $attempts = $result->fetch_assoc()['attempts'];
                
                if (false) {
                    $error = 'Πάρα πολλές αποτυχημένες προσπάθειες. Παρακαλώ δοκιμάστε ξανά σε 60 λεπτά.';
                } else {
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
                            
                            header('Location: dashboard.php');
                            exit;
                        } else {
                            $error = 'Λάθος στοιχεία σύνδεσης';
                        }
                    } else {
                        $error = 'Λάθος στοιχεία σύνδεσης';
                    }
                    
                    // Log failed attempt
                    if ($error) {
                        $stmt = $conn->prepare("INSERT INTO login_attempts (ip_address, username, success) VALUES (?, ?, FALSE)");
                        $stmt->bind_param('ss', $ip, $login_id);
                        $stmt->execute();
                    }
                }
            } catch (Exception $e) {
                $error = 'Σφάλμα σύνδεσης. Παρακαλώ δοκιμάστε ξανά.';
                error_log('Customer login error: ' . $e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Σύνδεση - SecureBank</title>
    <link rel="apple-touch-icon" sizes="180x180" href="../../assets/favicon_io/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../../assets/favicon_io/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../../assets/favicon_io/favicon-16x16.png">
    <link rel="manifest" href="../../assets/favicon_io/site.webmanifest">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/login.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/mobile-responsive.css">
    <style>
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
        .login-form input[name="login_id"],
        .login-form input[name="password"] {
            width: 100% !important;
            flex: 1 !important;
            min-width: 200px !important;
        }
    }
    </style>
<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll("form").forEach(f=>{f.setAttribute("novalidate","novalidate");f.noValidate=true;});});</script>
</head>
<body>
    <header class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3 fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../../el/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Εναλλαγή πλοήγησης">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../el/index.html">Αρχική</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../el/index.html#accounts-personal">Ιδιωτικά</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../el/index.html#accounts-business">Επιχειρήσεις</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../el/about.html">Σχετικά</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../el/about.html#faqs">Βοήθεια</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Σύνδεση</a>
                    <a href="account_types.php" class="btn btn-primary">Εγγραφή</a>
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
                <p>Ασφαλής Τραπεζική Σύνδεση</p>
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
                    <i class="fas fa-user-plus me-2"></i>Άνοιγμα Λογαριασμού
                </a>
                
                <div class="security-info">
                    <small><i class="fas fa-shield-alt me-2"></i>Προστατευμένη σύνδεση SSL</small>
                </div>
                
                <form method="POST" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Στοιχεία Σύνδεσης</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" name="login_id" class="form-control" required 
                                   placeholder="Email, Κωδικός Χρήστη ή IBAN" autocomplete="username">
                        </div>
                        <small class="text-muted">Χρησιμοποιήστε το email, τον κωδικό χρήστη ή τον IBAN σας</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Κωδικός Πρόσβασης</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="password" class="form-control" required 
                                   placeholder="Εισάγετε τον κωδικό σας" autocomplete="current-password">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Κωδικός Ασφαλείας</label>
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
                               placeholder="Εισάγετε τον κωδικό από πάνω" autocomplete="off">
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember_me" id="remember">
                            <label class="form-check-label" for="remember">
                                Να με θυμάσαι
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-login">
                        <i class="fas fa-sign-in-alt me-2"></i>Ασφαλής Σύνδεση
                    </button>
                </form>
                
                <div class="text-center mt-4">
                    <div class="mb-2">
                        <a href="forgot_password.php" class="text-decoration-none">
                            <i class="fas fa-key me-1"></i>Ξεχάσατε τον κωδικό σας;
                        </a>
                    </div>

                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Για βοήθεια καλέστε: +30 210 1234567
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../el/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Όροι & Προϋποθέσεις</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../el/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Πολιτική Απορρήτου</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../el/about.html#faqs" class="text-white-50 text-decoration-none">Βοήθεια</a></li>
            </ul>
            <p class="small mb-0">© 2024 SecureBank. Όλα τα δικαιώματα διατηρούνται.</p>
        </div>
    </footer>
    
    <script src="../js/login.js"></script>
    <script src="../js/floating-language-widget.js"></script>
    <script src="../js/secure-badge.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>
    function refreshCaptcha() {
        fetch('refresh_captcha.php')
            .then(response => response.text())
            .then(data => {
                document.getElementById('captcha-display').textContent = data;
                document.querySelector('input[name="captcha"]').value = '';
            });
    }
    </script>
</body>
</html>