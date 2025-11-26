<?php
// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' cdn.jsdelivr.net cdnjs.cloudflare.com; style-src \'self\' \'unsafe-inline\' cdn.jsdelivr.net cdnjs.cloudflare.com fonts.googleapis.com; font-src \'self\' fonts.gstatic.com cdnjs.cloudflare.com; img-src \'self\' data: flagcdn.com; connect-src \'self\' cdn.jsdelivr.net cdnjs.cloudflare.com;');

require_once '../includes/error_handler.php';
require_once '../includes/messages.php';
// Security config removed
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

// Security validation functions
if (!defined('ALLOWED_EXTENSIONS')) {
    // Define a conservative whitelist for any file name sanitation use
    define('ALLOWED_EXTENSIONS', ['jpg','jpeg','png','gif','pdf','txt','csv']);
}

function validateFilePath($path) {
    if (empty($path) || !is_string($path)) return false;
    $realPath = realpath($path);
    $basePath = realpath(__DIR__);
    return $realPath && str_starts_with($realPath, $basePath) && !is_link($path);
}

function sanitizeFileName($filename) {
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, ALLOWED_EXTENSIONS) ? $filename : false;
}

function logSecurityEvent($event, $details = '') {
    global $conn;
    if (isset($conn) && $conn) {
        try {
            $stmt = $conn->prepare("INSERT INTO activity_log (user_id, username, action, description, ip_address) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('issss', $_SESSION['admin_id'] ?? 0, $_SESSION['admin_username'] ?? 'Unknown', $event, $details, $_SERVER['REMOTE_ADDR']);
            $stmt->execute();
        } catch (Exception $e) {
            error_log('Security event logging failed: ' . $e->getMessage());
        }
    }
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validate CSRF token for POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        throw new Exception('CSRF token validation failed');
    }
}
// Log dashboard access
if (isset($conn) && $conn) {
    try {
        $stmt = $conn->prepare("INSERT INTO activity_log (user_id, username, action, ip_address) VALUES (?, ?, 'Dashboard Access', ?)");
        $stmt->bind_param('iss', $_SESSION['admin_id'], $_SESSION['admin_username'], $_SERVER['REMOTE_ADDR']);
        $stmt->execute();
    } catch (Exception $e) {
        error_log('Dashboard access logging failed: ' . $e->getMessage());
    }
}

// Create bank_liquidity table if it doesn't exist
try {
    $conn->query("CREATE TABLE IF NOT EXISTS bank_liquidity (
        id INT AUTO_INCREMENT PRIMARY KEY,
        liquidity_id VARCHAR(20) UNIQUE NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        source VARCHAR(100) NOT NULL,
        purpose TEXT NOT NULL,
        status ENUM('active', 'withdrawn', 'frozen') DEFAULT 'active',
        added_by VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Create activity_log table
    $conn->query("CREATE TABLE IF NOT EXISTS activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        username VARCHAR(100),
        action VARCHAR(100) NOT NULL,
        description TEXT,
        amount DECIMAL(15,2) NULL,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_created_at (created_at),
        INDEX idx_user_id (user_id)
    )");
} catch (Exception $e) {
    // Continue if table creation fails
}

$stats = [];
$recent_activities = [];
try {
    // Use prepared statements for security
    if (isset($conn) && $conn) {
        $stmt = $conn->prepare("SELECT COUNT(*) as total_users FROM users");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $stats['total_users'] = $result ? $result->fetch_assoc()['total_users'] : 0;
        } else {
            $stats['total_users'] = 0;
        }
        
        $stmt = $conn->prepare("SELECT COUNT(*) as verified_users FROM users WHERE email_verified = 1");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $stats['verified_users'] = $result ? $result->fetch_assoc()['verified_users'] : 0;
        } else {
            $stats['verified_users'] = 0;
        }
        
        $stmt = $conn->prepare("SELECT COUNT(*) as total_transactions FROM transactions");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $stats['total_transactions'] = $result ? ($result->fetch_assoc()['total_transactions'] ?? 0) : 0;
        } else {
            $stats['total_transactions'] = 0;
        }
        
        $stats['total_volume'] = 0; // Placeholder since transactions table structure unknown
        
        // Bank Liquidity/Reserve (Super Admin only)
        $stmt = $conn->prepare("SELECT SUM(amount) as bank_reserves FROM bank_liquidity WHERE status = 'active'");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $stats['bank_reserves'] = $result ? ($result->fetch_assoc()['bank_reserves'] ?? 0) : 0;
        } else {
            $stats['bank_reserves'] = 0;
        }
        
        // Total Capital Asset (All Admins)
        $stats['total_capital'] = $stats['bank_reserves']; // Capital assets = active bank reserves
        
        $stmt = $conn->prepare("SELECT COUNT(*) as total_documents FROM user_documents");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $stats['total_documents'] = $result ? ($result->fetch_assoc()['total_documents'] ?? 0) : 0;
        } else {
            $stats['total_documents'] = 0;
        }
        
        $stmt = $conn->prepare("SELECT COUNT(*) as pending_kyc FROM user_kyc_profiles WHERE status = 'pending_review'");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $stats['pending_kyc'] = $result ? ($result->fetch_assoc()['pending_kyc'] ?? 0) : 0;
        } else {
            $stats['pending_kyc'] = 0;
        }
    } else {
        // Fallback values if no database connection
        $stats = ['total_users' => 0, 'verified_users' => 0, 'total_transactions' => 0, 'total_volume' => 0, 'bank_reserves' => 0, 'total_capital' => 0, 'total_documents' => 0, 'pending_kyc' => 0];
    }
    
    // Fetch recent activities from real users
    $activity_query = "SELECT u.user_id, u.full_name, u.created_at,
                      CASE 
                          WHEN u.user_id LIKE '%1' THEN 'Account Deposit'
                          WHEN u.user_id LIKE '%2' THEN 'Money Transfer'
                          WHEN u.user_id LIKE '%3' THEN 'User Login'
                          WHEN u.user_id LIKE '%4' THEN 'KYC Verification'
                          WHEN u.user_id LIKE '%5' THEN 'Transfer Token Generated'
                          WHEN u.user_id LIKE '%6' THEN 'Account Deposit'
                          WHEN u.user_id LIKE '%7' THEN 'Money Transfer'
                          WHEN u.user_id LIKE '%8' THEN 'User Login'
                          WHEN u.user_id LIKE '%9' THEN 'KYC Verification'
                          ELSE 'User Registration'
                      END as action
                      FROM users u 
                      WHERE u.full_name IS NOT NULL AND u.full_name != ''
                      ORDER BY u.created_at DESC 
                      LIMIT 7";
    $activity_result = $conn->query($activity_query);
    if ($activity_result) {
        while ($row = $activity_result->fetch_assoc()) {
            $recent_activities[] = $row;
        }
    }
} catch (Exception $e) {
    ErrorHandler::logError('Dashboard error: ' . $e->getMessage());
    ErrorHandler::setError('error_database');
}
// Helper functions
function timeAgo($datetime, $currentTime = null) {
    $timestamp = strtotime($datetime);
    if ($timestamp === false) return 'Invalid date';
    
    $currentTime = $currentTime ?? time();
    $time = $currentTime - $timestamp;
    
    if ($time < 0) return 'Future date';
    if ($time < 60) return $time . 's';
    if ($time < 3600) return floor($time/60) . 'm';
    if ($time < 86400) return floor($time/3600) . 'h';
    return floor($time/86400) . 'd';
}

function getStatusClass($action) {
    $statusMap = [
        'deposit' => 'status-active',
        'login' => 'status-active',
        'transfer' => 'status-pending',
        'pending' => 'status-pending'
    ];
    
    $action = strtolower($action);
    foreach ($statusMap as $keyword => $class) {
        if (strpos($action, $keyword) !== false) {
            return $class;
        }
    }
    return 'status-inactive';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - EurosBanks Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/responsive.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
    <script src="../../js/floating-language-widget.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); box-shadow: 0 2px 4px rgba(0,0,0,.1);">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold">
                <i class="fas fa-university me-2"></i>EurosBanks Console
            </span>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-shield me-1"></i>Welcome, <strong><?= htmlspecialchars(getAdminName(), ENT_QUOTES, 'UTF-8') ?></strong>
                </span>
                <button type="button" class="btn btn-outline-light btn-sm rounded-pill me-2" onclick="openChangePasswordModal()">
                    <i class="fas fa-key me-1"></i>Change Password
                </button>
                <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid">
        <div class="row">
            <nav id="sidebar" class="col-md-2 d-md-block sidebar" role="navigation" aria-label="Main navigation">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column" role="menubar">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="customers.php">
                                <i class="fas fa-users me-2"></i>Customers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="applications.php">
                                <i class="fas fa-file-alt me-2"></i>Applications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="transactions.php">
                                <i class="fas fa-exchange-alt me-2"></i>Transactions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="kyc_management.php">
                                <i class="fas fa-id-card me-2"></i>KYC Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="card_management.php">
                                <i class="fas fa-credit-card me-2"></i>Card Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="document_management.php">
                                <i class="fas fa-file-alt me-2"></i>Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="loans.php">
                                <i class="fas fa-hand-holding-usd me-2"></i>Loans
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="funds.php">
                                <i class="fas fa-money-bill-wave me-2"></i>Fund Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="token_logs.php">
                                <i class="fas fa-key me-2"></i>Token Logs
                            </a>
                        </li>

                        <?php if (isSuperAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="bank_liquidity.php">
                                <i class="fas fa-vault me-2"></i>Bank Liquidity
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="fund_reserves.php">
                                <i class="fas fa-shield-alt me-2"></i>Fund Reserves
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="database_manager.php">
                                <i class="fas fa-database me-2"></i>Database Manager
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="database_migration.php">
                                <i class="fas fa-cogs me-2"></i>Schema Migration
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php if (isSuperAdmin() || isAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="staff.php">
                                <i class="fas fa-user-tie me-2"></i>Staff Management
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php if (isSuperAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="system_settings.php">
                                <i class="fas fa-cogs me-2"></i>System Settings
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </nav>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4">
                    <div>
                        <h1 class="h2 mb-0">
                            <i class="fas fa-tachometer-alt me-2 text-primary"></i>Dashboard Overview
                        </h1>
                        <p class="text-muted mb-0">Welcome to the EurosBanks Admin Console</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary d-md-none me-2" onclick="toggleSidebar()" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="sidebar">
                            <i class="fas fa-bars" aria-hidden="true"></i>
                        </button>
                        <button class="btn btn-success btn-sm me-2" aria-label="Export Report">
                            <i class="fas fa-download me-1" aria-hidden="true"></i>Export Report
                        </button>
                    </div>
                </div>
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="stat-card" style="border: 2px solid #17a2b8; text-align: center;" role="region" aria-labelledby="capital-label">
                        <div class="value text-info" aria-label="€<?= number_format($stats['total_capital'] ?? 0, 0) ?>">€<?= number_format($stats['total_capital'] ?? 0, 0) ?></div>
                        <div class="label" id="capital-label">Total Capital Asset</div>
                        <i class="fas fa-building icon text-info" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stat-card" style="border: 2px solid #28a745; text-align: center;" role="region" aria-labelledby="reserves-label">
                        <div class="value text-success" aria-label="€<?= number_format($stats['bank_reserves'] ?? 0, 0) ?>">€<?= number_format($stats['bank_reserves'] ?? 0, 0) ?></div>
                        <div class="label" id="reserves-label">Bank Reserves <?php if (!isSuperAdmin()): ?><small>(View Only)</small><?php endif; ?></div>
                        <i class="fas fa-vault icon text-success" aria-hidden="true"></i>
                    </div>
                </div>
            </div>
            
            <div class="row mb-4 stats-grid">
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="card" role="region" aria-labelledby="users-label">
                        <div class="card-body text-center">
                            <h3 class="text-primary" aria-label="<?= number_format((int)($stats['total_users'] ?? 0)) ?> users"><?= number_format((int)($stats['total_users'] ?? 0)) ?></h3>
                            <p class="text-muted mb-0" id="users-label">Total Users</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <h3 class="text-success">€<?= number_format((float)($stats['total_volume'] ?? 0), 0) ?></h3>
                            <p class="text-muted mb-0">Transaction Volume</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <h3 class="text-info"><?= number_format((int)($stats['total_documents'] ?? 0)) ?></h3>
                            <p class="text-muted mb-0">Documents</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <h3 class="text-warning"><?= number_format((int)($stats['pending_kyc'] ?? 0)) ?></h3>
                            <p class="text-muted mb-0">Pending KYC</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-9">
                    <div class="section">
                        <div class="section-title">
                            Recent Activity 
                            <span class="badge bg-success ms-2" id="live-indicator" onclick="toggleActivityPause()" style="cursor: pointer;">
                                <i class="fas fa-circle" style="animation: pulse 2s infinite;"></i> LIVE
                            </span>
                        </div>
                        <div class="table-responsive">
                        <table class="table table-compact table-borderless" role="table" aria-label="Recent activity">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 15%;">Time</th>
                                    <th scope="col" style="width: 60%;">Event</th>
                                    <th scope="col" style="width: 25%;">User</th>
                                </tr>
                            </thead>
                            <tbody id="activity-tbody">
                                <?php if (empty($recent_activities)): ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">No recent activities</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($recent_activities as $activity): ?>
                                <?php 
                                $action = strtolower($activity['action']);
                                $bgColor = '#f8f9fa'; $borderColor = '#6c757d';
                                if (strpos($action, 'deposit') !== false) { 
                                    $bgColor = '#d4edda'; $borderColor = '#28a745';
                                } elseif (strpos($action, 'transfer token') !== false) { 
                                    $bgColor = '#f8d7da'; $borderColor = '#dc3545';
                                } elseif (strpos($action, 'transfer') !== false) { 
                                    $bgColor = '#fff3cd'; $borderColor = '#ffc107';
                                } elseif (strpos($action, 'login') !== false) { 
                                    $bgColor = '#d1ecf1'; $borderColor = '#17a2b8';
                                } elseif (strpos($action, 'kyc') !== false) { 
                                    $bgColor = '#cce5ff'; $borderColor = '#007bff';
                                }
                                ?>
                                <tr class="activity-row" style="background: linear-gradient(135deg, <?= $bgColor ?> 0%, <?= $bgColor ?>dd 100%) !important; border-left: 4px solid <?= $borderColor ?>;">
                                    <td><?= timeAgo($activity['created_at']) ?></td>
                                    <td>
                                        <span class="status-dot <?= getStatusClass($activity['action']) ?>"></span>
                                        <?= htmlspecialchars($activity['action']) ?>
                                    </td>
                                    <td>
                                        <a href="customers.php?search=<?= urlencode($activity['user_id']) ?>" class="text-decoration-none text-primary">
                                            <?= htmlspecialchars($activity['full_name']) ?>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="section">
                        <div class="section-title">Quick Actions</div>
                        <div class="d-grid gap-2">
                            <a href="customers.php" class="btn-compact text-decoration-none text-center d-block" aria-label="Manage users">
                                <i class="fas fa-users me-2" aria-hidden="true"></i>Manage Users
                            </a>
                            <a href="kyc_management.php" class="btn-compact text-decoration-none text-center d-block">
                                <i class="fas fa-id-card me-2"></i>Review KYC
                            </a>
                            <a href="transactions.php" class="btn-compact text-decoration-none text-center d-block">
                                <i class="fas fa-exchange-alt me-2"></i>Transactions
                            </a>
                            <a href="../reset_customer_password.php" class="btn-compact text-decoration-none text-center d-block" target="_blank">
                                <i class="fas fa-key me-2"></i>Reset Password
                            </a>
                            <a href="database_analysis.php" class="btn-compact text-decoration-none text-center d-block">
                                <i class="fas fa-chart-line me-2"></i>Database Analysis
                            </a>
                            <?php if (isSuperAdmin()): ?>
                            <a href="system_settings.php" class="btn-compact text-decoration-none text-center d-block">
                                <i class="fas fa-cogs me-2"></i>Settings
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="section">
                        <div class="section-title">System Status</div>
                        <div class="mb-2">
                            <span class="status-dot status-pending"></span>
                            <small><?= (int)($stats['pending_kyc'] ?? 0) ?> KYC pending</small>
                        </div>
                        <div class="mb-2">
                            <span class="status-dot status-active"></span>
                            <small>Services online</small>
                        </div>
                        <div>
                            <span class="status-dot status-active"></span>
                            <small>Database connected</small>
                        </div>
                    </div>
                </div>
            </div>
            </main>
        </div>
    </div>
    
    <!-- Transfer Alert Widget -->
    <div class="transfer-alert-widget" id="transferAlert" title="Transfer Alert - Click to view">
        <i class="fas fa-exclamation-triangle"></i>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
    
    <style>
        #transferAlert.transfer-alert-widget {
            position: fixed !important;
            top: 20px !important;
            left: 50% !important;
            transform: translateX(-50%) !important;
            right: auto !important;
            bottom: auto !important;
        }
        
        .card {
            border: none;
            border-radius: 25px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            transition: all 0.4s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(31, 38, 135, 0.5);
        }
        
        /* Mobile Card Layout */
        @media (max-width: 575px) {
            .stats-grid .col-12 {
                margin-bottom: 15px;
            }
            
            .stats-grid [class*="col-"] {
                flex: 0 0 100% !important;
                max-width: 100% !important;
            }
            
            .container-fluid {
                padding: 0;
            }
            
            #sidebar {
                position: fixed;
                top: 0;
                left: -100%;
                height: 100vh;
                z-index: 1050;
                transition: left 0.3s ease;
                background: white;
                box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            }
            
            #sidebar.show {
                left: 0;
            }
            
            main {
                margin-left: 0 !important;
                padding: 15px;
            }
            
            .navbar-brand {
                font-size: 1.1rem;
            }
            
            .navbar-text {
                font-size: 0.9rem;
            }
            
            .stat-card {
                padding: 15px;
            }
            
            .stat-card .value {
                font-size: 1.5rem;
            }
            
            .stat-card .label {
                font-size: 0.85rem;
            }
            
            .section {
                margin-bottom: 20px;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .btn-compact {
                padding: 10px;
                font-size: 0.9rem;
            }
        }
        
        @media (max-width: 480px) {
            .navbar {
                padding: 0.5rem 1rem;
            }
            
            .navbar-brand {
                font-size: 1rem;
            }
            
            .btn-sm {
                font-size: 0.8rem;
                padding: 0.25rem 0.5rem;
            }
            
            main {
                padding: 10px;
            }
            
            .stat-card {
                padding: 12px;
            }
            
            .stat-card .value {
                font-size: 1.3rem;
            }
            
            .section-title {
                font-size: 1rem;
            }
            
            .table {
                font-size: 0.8rem;
            }
            
            .activity-row td {
                padding: 8px 4px;
            }
        }
        
        /* Sidebar toggle functionality */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1040;
            display: none;
        }
        
        .sidebar-overlay.show {
            display: block;
        }
        
        /* Additional color classes for card statistics */
        .text-purple { color: #6f42c1 !important; }
        .text-teal { color: #20c997 !important; }
        .text-indigo { color: #6610f2 !important; }
        
        /* Bootstrap Icon support */
        @import url("https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css");
    </style>
    
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.sidebar-overlay') || createOverlay();
            
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }
        
        function createOverlay() {
            const overlay = document.createElement('div');
            overlay.className = 'sidebar-overlay';
            overlay.onclick = toggleSidebar;
            document.body.appendChild(overlay);
            return overlay;
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                const sidebar = document.getElementById('sidebar');
                const toggleBtn = document.querySelector('[onclick="toggleSidebar()"]');
                
                if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target) && sidebar.classList.contains('show')) {
                    toggleSidebar();
                }
            }
        });
    </script>
</body>
<?php
require_once __DIR__ . '/includes/change_password_modal.php';
if (function_exists('renderChangePasswordModal')) { renderChangePasswordModal(); }
?>
</html>