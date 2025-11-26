<?php
session_start();

// Set Content Security Policy to allow Bootstrap CDN and source maps
header("Content-Security-Policy: " .
    "default-src 'self'; " .
    "script-src 'self' 'unsafe-inline' cdn.jsdelivr.net cdnjs.cloudflare.com; " .
    "style-src 'self' 'unsafe-inline' cdn.jsdelivr.net cdnjs.cloudflare.com fonts.googleapis.com; " .
    "font-src 'self' fonts.gstatic.com cdnjs.cloudflare.com; " .
    "img-src 'self' data: flagcdn.com; " .
    "connect-src 'self' cdn.jsdelivr.net cdnjs.cloudflare.com; " .
    "object-src 'none'; " .
    "base-uri 'self';"
);

require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';
// require_once '../../backend/admin_customer_integration.php'; // File may not exist on live server

// Ensure transactions table has required columns and fix collations
try {
    $conn->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS status ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'pending'");
    $conn->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS amount DECIMAL(15,2) DEFAULT 0");
    $conn->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS transaction_type VARCHAR(50) DEFAULT 'transfer'");
    $conn->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS transaction_id VARCHAR(50)");
    
    // Fix collation issues - ensure consistent UTF8MB4 Unicode collation
    $conn->query("ALTER TABLE transactions CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->query("ALTER TABLE transfer_logs CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->query("ALTER TABLE users CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // Specifically fix transaction_id columns to have same collation
    $conn->query("ALTER TABLE transactions MODIFY transaction_id VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->query("ALTER TABLE transfer_logs MODIFY transaction_id VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
} catch (Exception $e) {
    // Columns may already exist or collation fixes may not be needed
    error_log("Database setup warning: " . $e->getMessage());
}

// Get transaction statistics
$stats = ['total_transactions' => 0, 'pending_transactions' => 0, 'completed_transactions' => 0, 'total_volume' => 0];
try {
    // Total Transactions: All transfer attempts in database
    $result = $conn->query("SELECT COUNT(*) as total FROM transactions");
    $stats['total_transactions'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    // Pending: All transfers that haven't inputted token to access next page (status = 'pending')
    $result = $conn->query("SELECT COUNT(*) as pending FROM transactions WHERE status = 'pending'");
    $stats['pending_transactions'] = $result ? $result->fetch_assoc()['pending'] : 0;
    
    // Completed: Only completed transactions (status = 'completed')
    $result = $conn->query("SELECT COUNT(*) as completed FROM transactions WHERE status = 'completed'");
    $stats['completed_transactions'] = $result ? $result->fetch_assoc()['completed'] : 0;
    
    // Total Volume: Sum of all completed transfer amounts only
    $result = $conn->query("SELECT SUM(amount) as volume FROM transactions WHERE status = 'completed'");
    $stats['total_volume'] = $result ? ($result->fetch_assoc()['volume'] ?? 0) : 0;
    
    // Get completed today for monitoring
    $result = $conn->query("SELECT COUNT(*) as completed_today FROM transactions WHERE status = 'completed' AND DATE(created_at) = CURDATE()");
    $stats['completed_today'] = $result ? $result->fetch_assoc()['completed_today'] : 0;
} catch (Exception $e) {
    $db_error = $e->getMessage();
}

// Pagination setup
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 25;
$offset = ($page - 1) * $per_page;

// Status filter
$status_filter = $_GET['status'] ?? '';
$valid_statuses = ['pending', 'completed', 'failed', 'cancelled'];
$status_condition = '';
$params = [];
$param_types = '';

if ($status_filter && in_array($status_filter, $valid_statuses)) {
    $status_condition = "WHERE t.status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

// Get total count for pagination
$total_transactions = 0;
try {
    $count_query = "SELECT COUNT(*) as total FROM transactions t " . $status_condition;
    if ($params) {
        $stmt = $conn->prepare($count_query);
        $stmt->bind_param($param_types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($count_query);
    }
    $total_transactions = $result ? $result->fetch_assoc()['total'] : 0;
} catch (Exception $e) {
    error_log("Transaction count query error: " . $e->getMessage());
    $total_transactions = 0;
}

$total_pages = ceil($total_transactions / $per_page);

// Get recent transactions with optimized query and proper error handling
$transactions = [];
try {
    // Enhanced query with transfer_logs transaction_id and user information
    $query = "SELECT 
                t.id,
                COALESCE(tl.transaction_id, CONCAT('TXN-', t.id)) as transaction_id, 
                COALESCE(t.amount, 0) as amount, 
                COALESCE(t.status, 'pending') as status, 
                t.created_at, 
                COALESCE(t.transaction_type, 'transfer') as transaction_type,
                COALESCE(u.email, 'N/A') as email,
                CASE 
                    WHEN u.full_name IS NOT NULL AND u.full_name != '' THEN u.full_name
                    ELSE CONCAT('User #', COALESCE(t.user_id, 'Unknown'))
                END as full_name,
                COALESCE(t.user_id, 'Unknown') as user_id_display,
                COALESCE(t.from_account, 'N/A') as from_account_number,
                COALESCE(t.to_account, 'N/A') as to_account_number
              FROM transactions t
              LEFT JOIN users u ON t.user_id = u.user_id
              LEFT JOIN transfer_logs tl ON (
                  CAST(t.id AS CHAR) COLLATE utf8mb4_unicode_ci = CAST(tl.transaction_id AS CHAR) COLLATE utf8mb4_unicode_ci 
                  OR CAST(t.transaction_id AS CHAR) COLLATE utf8mb4_unicode_ci = CAST(tl.transaction_id AS CHAR) COLLATE utf8mb4_unicode_ci
              )
              " . $status_condition . "
              ORDER BY t.created_at DESC 
              LIMIT ? OFFSET ?";
    
    // Add pagination parameters
    $params[] = $per_page;
    $params[] = $offset;
    $param_types .= 'ii';
    
    $stmt = $conn->prepare($query);
    if ($params) {
        $stmt->bind_param($param_types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $transactions = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    
} catch (PDOException $e) {
    error_log("Transaction query PDO error: " . $e->getMessage());
    $trans_error = "Database connection error. Please try again.";
} catch (Exception $e) {
    error_log("Transaction query general error: " . $e->getMessage());
    $trans_error = "Error loading transactions. Please refresh the page.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transaction Management - EurosBanks Console</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
                <button type="button" class="btn btn-outline-light btn-sm rounded-pill me-2" data-action="open-change-password">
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
                            <a class="nav-link" href="dashboard.php">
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
                                <i class="fas fa-file-contract me-2"></i>Applications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="transactions.php">
                                <i class="fas fa-exchange-alt me-2"></i>Transactions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="kyc_management.php">
                                <i class="fas fa-id-card me-2"></i>KYC Management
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
                            <a class="nav-link" href="database_manager.php">
                                <i class="fas fa-database me-2"></i>Database Manager
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="staff.php">
                                <i class="fas fa-user-tie me-2"></i>Staff Management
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
                            <i class="fas fa-exchange-alt me-2 text-primary"></i>Transaction Management
                        </h1>
                        <p class="text-muted mb-0">Monitor and manage all transactions</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary d-md-none me-2" data-action="toggle-sidebar" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="sidebar">
                            <i class="fas fa-bars" aria-hidden="true"></i>
                        </button>


                        <?php if (isSuperAdmin()): ?>
                        <button class="btn btn-success btn-sm me-2" aria-label="Export transactions">
                            <i class="fas fa-download me-1" aria-hidden="true"></i>Export Transactions
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Navigation Tabs -->
                <ul class="nav nav-tabs mb-4" id="transactionTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="transactions-tab" data-bs-toggle="tab" data-bs-target="#transactions-pane" type="button" role="tab" aria-controls="transactions-pane" aria-selected="true">
                            <i class="fas fa-exchange-alt me-2"></i>Transactions
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="token-communication-tab" data-bs-toggle="tab" data-bs-target="#token-communication-pane" type="button" role="tab" aria-controls="token-communication-pane" aria-selected="false">
                            <i class="fas fa-coins me-2"></i>Token Communication
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="transactionTabContent">
                    
                    <!-- Transactions Tab Pane -->
                    <div class="tab-pane fade show active" id="transactions-pane" role="tabpanel" aria-labelledby="transactions-tab">
                        
                        <?php if (isset($db_error)): ?>
                            <div class="alert alert-danger">Database Error: <?= htmlspecialchars($db_error) ?></div>
                        <?php endif; ?>
                        
                        <?php if (isset($trans_error)): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($trans_error) ?>
                            </div>
                        <?php endif; ?>
                
                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Status Filter</label>
                                <select name="status" class="form-select">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                                    <option value="failed" <?= $status_filter === 'failed' ? 'selected' : '' ?>>Failed</option>
                                    <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-filter me-1"></i>Filter
                                    </button>
                                    <a href="transactions.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i>Clear
                                    </a>
                                </div>
                            </div>
                            <div class="col-md-7 text-end">
                                <small class="text-muted">
                                    Showing <?= number_format(count($transactions)) ?> of <?= number_format($total_transactions) ?> transactions
                                    <?= $status_filter ? '(filtered by: ' . ucfirst($status_filter) . ')' : '' ?>
                                </small>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-primary"><?= number_format($stats['total_transactions']) ?></h3>
                                <p class="text-muted mb-0">Total Transactions</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-2">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-warning"><?= number_format($stats['pending_transactions']) ?></h3>
                                <p class="text-muted mb-0">Pending</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-2">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?= number_format($stats['completed_transactions']) ?></h3>
                                <p class="text-muted mb-0">Completed</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-5">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-info">€<?= number_format($stats['total_volume'], 2) ?></h3>
                                <p class="text-muted mb-0">Total Volume</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Transfer Monitoring Portal -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-info">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-satellite-dish me-2"></i>Live Transfer Monitor</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <div class="spinner-border text-success" role="status" id="liveIndicator">
                                                <span class="visually-hidden">Monitoring...</span>
                                            </div>
                                            <p class="mt-2 mb-0"><strong>Live Monitoring</strong></p>
                                            <small class="text-muted">Real-time updates</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h4 class="text-warning mb-1" id="pendingCount"><?= $stats['pending_transactions'] ?></h4>
                                            <p class="mb-0">Pending Transfers</p>
                                            <small class="text-muted">Awaiting approval</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h4 class="text-success mb-1" id="completedToday"><?= $stats['completed_today'] ?></h4>
                                            <p class="mb-0">Completed Today</p>
                                            <small class="text-muted">Last 24 hours</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h4 class="text-info mb-1" id="avgProcessTime">2.3m</h4>
                                            <p class="mb-0">Avg Process Time</p>
                                            <small class="text-muted">Current session</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-12">
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-success" role="progressbar" style="width: 65%" id="systemHealth"></div>
                                        </div>
                                        <div class="d-flex justify-content-between mt-1">
                                            <small class="text-muted">System Health: <span id="healthStatus">Excellent</span></small>
                                            <small class="text-muted">Last Update: <span id="lastUpdate"><?= date('H:i:s') ?></span></small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Live Transfer Flagging Panel -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-warning">
                            <div class="card-header bg-warning text-dark">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="fas fa-flag me-2"></i>System Alerts</h5>
                                    <div>
                                        <span class="badge bg-info me-1" id="alertBadge" style="display: none;">0 Alerts</span>
                                        <small class="text-muted">Live Status</small>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-3" style="max-height: 300px; overflow-y: auto;">
                                <div id="alertsList">
                                    <div class="text-center p-2">
                                        <div class="spinner-border spinner-border-sm text-warning" role="status">
                                            <span class="visually-hidden">Loading alerts...</span>
                                        </div>
                                        <span class="ms-2 text-muted">Checking system status...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Live Transfers Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-info">
                            <div class="card-header bg-info text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="fas fa-exchange-alt me-2"></i>Live Transfers</h5>
                                    <div>
                                        <span class="badge bg-danger me-1" id="highPriorityCount">0</span>
                                        <span class="badge bg-warning me-1" id="mediumPriorityCount">0</span>
                                        <small class="text-light">Last 30 minutes</small>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-0" style="max-height: 300px; overflow-y: auto;">
                                <div id="liveTransfersList">
                                    <div class="text-center p-4">
                                        <div class="spinner-border text-warning" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <p class="mt-2 mb-0">Loading live transfers...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                

                
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" role="table" aria-label="Transactions list">
                                <thead>
                                    <tr>
                                        <th scope="col">Transaction ID</th>
                                        <th scope="col">Customer</th>
                                        <th scope="col">Type</th>
                                        <th scope="col">Amount</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Date</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($transactions)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            <i class="fas fa-exchange-alt fa-2x mb-2"></i><br>
                                            No transactions found
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($transactions as $transaction): ?>
                                    <?php
                                    // Sanitize and validate transaction data
                                    $transaction_id = htmlspecialchars($transaction['transaction_id'] ?? 'N/A', ENT_QUOTES, 'UTF-8');
                                    $full_name = htmlspecialchars($transaction['full_name'] ?? 'Unknown User', ENT_QUOTES, 'UTF-8');
                                    $email = htmlspecialchars($transaction['email'] ?? 'N/A', ENT_QUOTES, 'UTF-8');
                                    $user_id_display = htmlspecialchars($transaction['user_id_display'] ?? 'Unknown', ENT_QUOTES, 'UTF-8');
                                    $transaction_type = htmlspecialchars(ucfirst($transaction['transaction_type'] ?? 'Transfer'), ENT_QUOTES, 'UTF-8');
                                    $amount = is_numeric($transaction['amount']) ? floatval($transaction['amount']) : 0;
                                    $status = in_array($transaction['status'] ?? '', ['pending', 'completed', 'failed', 'cancelled']) ? $transaction['status'] : 'pending';
                                    $created_at = $transaction['created_at'] ?? date('Y-m-d H:i:s');
                                    
                                    // Status styling
                                    $status_classes = [
                                        'completed' => 'bg-success',
                                        'pending' => 'bg-warning text-dark',
                                        'failed' => 'bg-danger',
                                        'cancelled' => 'bg-secondary'
                                    ];
                                    $status_class = $status_classes[$status] ?? 'bg-secondary';
                                    ?>
                                    <tr>
                                        <td><code><?= $transaction_id ?></code></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="me-2">
                                                    <i class="fas fa-user-circle text-muted"></i>
                                                </div>
                                                <div>
                                                    <strong><?= $full_name ?></strong><br>
                                                    <small class="text-muted">
                                                        <?php if ($email !== 'N/A'): ?>
                                                            <?= $email ?> • 
                                                        <?php endif; ?>
                                                        User #<?= $user_id_display ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <i class="fas fa-exchange-alt me-1"></i><?= $transaction_type ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong class="<?= $amount >= 10000 ? 'text-warning' : 'text-success' ?>">
                                                €<?= number_format($amount, 2) ?>
                                            </strong>
                                            <?php if ($amount >= 10000): ?>
                                                <br><small class="text-warning"><i class="fas fa-flag"></i> High Value</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge <?= $status_class ?>">
                                                <?php
                                                $status_icons = [
                                                    'completed' => 'fa-check-circle',
                                                    'pending' => 'fa-clock',
                                                    'failed' => 'fa-times-circle',
                                                    'cancelled' => 'fa-ban'
                                                ];
                                                $status_icon = $status_icons[$status] ?? 'fa-question-circle';
                                                ?>
                                                <i class="fas <?= $status_icon ?> me-1"></i><?= ucfirst($status) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="text-nowrap">
                                                <?= date('M j, Y', strtotime($created_at)) ?><br>
                                                <small class="text-muted"><?= date('H:i', strtotime($created_at)) ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="btn-group-vertical btn-group-sm">
                                                <button class="btn btn-outline-info btn-sm" 
                                                        data-action="view-transaction" data-transaction-id="<?= $transaction_id ?>"
                                                        aria-label="View transfer logs for <?= $transaction_id ?>">
                                                    <i class="fas fa-list-alt me-1"></i>View Logs
                                                </button>
                                                

                                                
                                                <?php if (in_array($status, ['used', 'completed'])): ?>
                                                    <small class="text-muted px-2 py-1">
                                                        <i class="fas fa-check-circle text-success me-1"></i>
                                                        <?= ucfirst($status) ?>
                                                    </small>
                                                <?php endif; ?>
                                                
                                                <?php if (isSuperAdmin() && in_array($status, ['pending', 'failed'])): ?>
                                                <button class="btn btn-outline-danger btn-sm" 
                                                        data-action="cancel-transaction-reversal" data-transaction-id="<?= $transaction_id ?>"
                                                        aria-label="Cancel and reverse transaction <?= $transaction_id ?>">
                                                    <i class="fas fa-undo me-1"></i>Cancel & Reverse
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                        <div class="card-footer bg-light">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted">
                                        Page <?= $page ?> of <?= $total_pages ?> 
                                        (<?= number_format($total_transactions) ?> total transactions)
                                    </small>
                                </div>
                                <nav aria-label="Transaction pagination">
                                    <ul class="pagination pagination-sm mb-0">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?= $page - 1 ?><?= $status_filter ? '&status=' . $status_filter : '' ?>">
                                                    <i class="fas fa-chevron-left"></i> Previous
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php
                                        // Show page numbers with smart truncation
                                        $start_page = max(1, $page - 2);
                                        $end_page = min($total_pages, $page + 2);
                                        
                                        if ($start_page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=1<?= $status_filter ? '&status=' . $status_filter : '' ?>">1</a>
                                            </li>
                                            <?php if ($start_page > 2): ?>
                                                <li class="page-item disabled"><span class="page-link">...</span></li>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        
                                        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                                <a class="page-link" href="?page=<?= $i ?><?= $status_filter ? '&status=' . $status_filter : '' ?>">
                                                    <?= $i ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <?php if ($end_page < $total_pages): ?>
                                            <?php if ($end_page < $total_pages - 1): ?>
                                                <li class="page-item disabled"><span class="page-link">...</span></li>
                                            <?php endif; ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?= $total_pages ?><?= $status_filter ? '&status=' . $status_filter : '' ?>"><?= $total_pages ?></a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php if ($page < $total_pages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?= $page + 1 ?><?= $status_filter ? '&status=' . $status_filter : '' ?>">
                                                    Next <i class="fas fa-chevron-right"></i>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                    </div> <!-- End Transactions Tab Pane -->
                    
                    <!-- Token Communication Tab Pane -->
                    <div class="tab-pane fade" id="token-communication-pane" role="tabpanel" aria-labelledby="token-communication-tab">
                        <div id="token-communication-content">
                            <div class="d-flex justify-content-center align-items-center py-5">
                                <div class="text-center">
                                    <div class="spinner-border text-primary mb-3" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <p class="text-muted">Loading Token Communication Service...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                </div> <!-- End Tab Content -->
            </main>
        </div>
    </div>
    
    <!-- Generate Transfer Token Modal -->
    <div class="modal fade" id="generateTokenModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-key me-2"></i>Generate Transfer Token</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="generateTokenForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="generate_token">
                        
                        <div class="mb-3">
                            <label class="form-label">Select Transfer Request</label>
                            <select name="request_id" class="form-select" required id="transferSelect">
                                <option value="">Loading pending transfers...</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Halt Stages Pattern</label>
                            <select name="halt_stages" class="form-select" required>
                                <option value="">Select halt pattern</option>
                                <option value="25,50,75,95">Standard (25%, 50%, 75%, 95%)</option>
                                <option value="20,45,70,90">Quick (20%, 45%, 70%, 90%)</option>
                                <option value="30,55,80,98">Secure (30%, 55%, 80%, 98%)</option>
                                <option value="15,40,65,85">Fast (15%, 40%, 65%, 85%)</option>
                                <option value="35,60,85,99">Ultra Secure (35%, 60%, 85%, 99%)</option>
                            </select>
                            <div class="form-text">Different halt patterns provide varying security levels</div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Token will be generated for the selected transfer with custom halt stages.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="generateBtn">Generate Token</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    

    <!-- Transaction Details Modal -->
    <div class="modal fade" id="transactionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-info-circle me-2"></i>Transaction Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="transactionDetails">
                    <!-- Transaction details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    

            </div>
        </div>
    </div>

    
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        
        .sidebar {
            position: fixed;
            top: 56px;
            bottom: 0;
            left: 0;
            z-index: 100;
            padding: 0;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            border-right: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 0 25px 25px 0;
            transform: translateX(-100%);
            transition: transform 0.3s ease;
        }
        
        .sidebar.show {
            transform: translateX(0);
        }
        
        @media (min-width: 768px) {
            .sidebar {
                transform: translateX(0);
            }
        }
        
        @media (max-width: 767px) {
            .table-responsive {
                font-size: 0.875rem;
            }
            
            .btn-sm {
                font-size: 0.75rem;
                padding: 0.25rem 0.5rem;
            }
            
            .card-body {
                padding: 1rem;
            }
        }
        
        .sidebar .nav-link {
            color: #5a5c69;
            padding: 1rem 1.5rem;
            border-radius: 20px;
            margin: 0.5rem 1rem;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-weight: 500;
        }
        
        .sidebar .nav-link:hover {
            color: white;
            transform: translateX(8px) scale(1.02);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .sidebar .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
            transform: translateX(5px);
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
        
        .table {
            border-radius: 20px;
            overflow: hidden;
        }
        
        .table th {
            font-weight: 600;
            color: #2d3748;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: none;
            padding: 1rem;
        }
        
        .table td {
            border: none;
            padding: 1rem;
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
        }
        
        .btn {
            border-radius: 15px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        
        .badge {
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 25px;
        }
        
        .transfer-item {
            transition: all 0.3s ease;
        }
        
        .transfer-item:hover {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
        }
        
        .transfer-item[data-priority="high"] {
            border-left: 4px solid #dc3545;
        }
        
        .transfer-item[data-priority="medium"] {
            border-left: 4px solid #ffc107;
        }
    </style>
    
    <script>
        // Transfer Monitoring Portal Functions
        function updateMonitoringData() {
            fetch('get_monitor_data.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Update all monitoring elements with real database data
                        document.getElementById('pendingCount').textContent = data.pending_count;
                        document.getElementById('completedToday').textContent = data.completed_today;
                        document.getElementById('avgProcessTime').textContent = data.avg_process_time;
                        document.getElementById('lastUpdate').textContent = data.last_update;
                        
                        // Update additional metrics if elements exist
                        if (document.getElementById('failedToday')) {
                            document.getElementById('failedToday').textContent = data.failed_today || 0;
                        }
                        if (document.getElementById('volumeToday')) {
                            document.getElementById('volumeToday').textContent = '€' + (data.volume_today ? parseFloat(data.volume_today).toLocaleString() : '0');
                        }
                        if (document.getElementById('activeTokens')) {
                            document.getElementById('activeTokens').textContent = data.active_tokens || 0;
                        }
                        if (document.getElementById('dbResponseTime')) {
                            document.getElementById('dbResponseTime').textContent = data.db_response_time + 'ms';
                        }
                        
                        // Update system health
                        const healthBar = document.getElementById('systemHealth');
                        healthBar.style.width = data.system_health + '%';
                        healthBar.className = 'progress-bar ' + data.health_class;
                        
                        document.getElementById('healthStatus').textContent = data.health_status;
                        
                        // Show health issues if any
                        if (document.getElementById('healthIssues') && data.health_issues && data.health_issues.length > 0) {
                            document.getElementById('healthIssues').innerHTML = '<br><small class="text-warning">Issues: ' + data.health_issues.join(', ') + '</small>';
                        }
                        
                        // Update live indicator color based on system health
                        const indicator = document.getElementById('liveIndicator');
                        if (data.system_health >= 90) {
                            indicator.className = 'spinner-border text-success';
                        } else if (data.system_health >= 75) {
                            indicator.className = 'spinner-border text-info';
                        } else if (data.system_health >= 50) {
                            indicator.className = 'spinner-border text-warning';
                        } else {
                            indicator.className = 'spinner-border text-danger';
                        }
                        
                        // Update connection status
                        if (document.getElementById('connectionStatus')) {
                            document.getElementById('connectionStatus').textContent = 'Connected';
                        }
                    } else {
                        console.error('Failed to fetch monitoring data:', data.error);
                        // Fallback to offline indicator
                        document.getElementById('liveIndicator').className = 'spinner-border text-danger';
                        document.getElementById('healthStatus').textContent = 'Offline';
                        if (document.getElementById('connectionStatus')) {
                            document.getElementById('connectionStatus').textContent = 'Disconnected';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error fetching monitoring data:', error);
                    
                    // Set error state for all monitoring elements
                    document.getElementById('pendingCount').textContent = '-';
                    document.getElementById('completedToday').textContent = '-';
                    document.getElementById('avgProcessTime').textContent = 'N/A';
                    document.getElementById('lastUpdate').textContent = 'Connection Error';
                    
                    // Show offline status
                    document.getElementById('liveIndicator').className = 'spinner-border text-danger';
                    document.getElementById('healthStatus').textContent = 'Connection Error';
                    if (document.getElementById('connectionStatus')) {
                        document.getElementById('connectionStatus').textContent = 'Error';
                        document.getElementById('connectionStatus').className = 'text-danger';
                    }
                });
        }
        
        // Live Transfer Flagging Functions
        function updateLiveTransfers() {
            fetch('get_live_transfers_simple.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Update flag counters
                        document.getElementById('highPriorityCount').textContent = data.summary.high_priority;
                        document.getElementById('mediumPriorityCount').textContent = data.summary.medium_priority;
                        
                        // Update transfers list
                        const transfersList = document.getElementById('liveTransfersList');
                        if (data.transfers.length === 0) {
                            transfersList.innerHTML = '<div class="text-center p-4 text-muted"><i class="fas fa-check-circle fa-2x mb-2"></i><br>No flagged transfers in the last 30 minutes</div>';
                        } else {
                            let html = '';
                            data.transfers.forEach(transfer => {
                                const flagIcon = transfer.flag_priority === 'high' ? 'fa-exclamation-triangle' : 
                                               (transfer.flag_priority === 'medium' ? 'fa-exclamation-circle' : 'fa-check-circle');
                                
                                html += `
                                    <div class="border-bottom p-3 transfer-item" data-priority="${transfer.flag_priority}">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="flex-grow-1">
                                                <div class="d-flex align-items-center mb-1">
                                                    <i class="fas ${flagIcon} text-${transfer.flag_color} me-2"></i>
                                                    <strong>€${parseFloat(transfer.amount).toLocaleString('en-US', {minimumFractionDigits: 2})}</strong>
                                                    <span class="badge bg-${transfer.flag_color} ms-2">${transfer.flag_message}</span>
                                                </div>
                                                <div class="text-muted small">
                                                    <strong>${transfer.full_name || 'Unknown User'}</strong> • 
                                                    ${transfer.transfer_type.replace('_', ' ').toUpperCase()} • 
                                                    ${transfer.from_account || 'N/A'} → ${transfer.to_account}
                                                </div>
                                                <div class="text-muted small mt-1">
                                                    <i class="fas fa-university me-1"></i>ID: ${transfer.transaction_id || transfer.id} • 
                                                    <i class="fas fa-clock me-1"></i>${transfer.time_ago}
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-${transfer.status === 'completed' ? 'success' : (transfer.status === 'pending' ? 'warning' : 'danger')}">
                                                    ${transfer.status.toUpperCase()}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                            transfersList.innerHTML = html;
                        }
                    } else {
                        document.getElementById('liveTransfersList').innerHTML = '<div class="text-center p-4 text-danger"><i class="fas fa-exclamation-triangle fa-2x mb-2"></i><br>Error loading transfer data</div>';
                    }
                })
                .catch(error => {
                    console.error('Error fetching live transfers:', error);
                    document.getElementById('liveTransfersList').innerHTML = '<div class="text-center p-4 text-danger"><i class="fas fa-wifi fa-2x mb-2"></i><br>Connection error</div>';
                    
                    // Reset counters to show error state
                    document.getElementById('highPriorityCount').textContent = '-';
                    document.getElementById('mediumPriorityCount').textContent = '-';
                });
        }
        
        // System alerts functionality
        function toggleSystemAlerts() {
            const panel = document.getElementById('systemAlertsPanel');
            if (panel && panel.style.display === 'none') {
                panel.style.display = 'block';
                loadSystemAlerts();
            } else if (panel) {
                panel.style.display = 'none';
            }
        }
        
        function loadSystemAlerts() {
            fetch('system_alerts.php')
                .then(response => {
                    if (response.status === 401) {
                        throw new Error('Authentication required');
                    }
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                    }
                    return response.json();
                })
                .then(data => {
                    const alertsList = document.getElementById('alertsList');
                    const alertBadge = document.getElementById('alertBadge');
                    
                    // Check if elements exist before manipulating
                    if (!alertsList) {
                        console.warn('alertsList element not found');
                        return;
                    }
                    
                    if (data.success) {
                        if (data.alerts.length === 0) {
                            alertsList.innerHTML = '<div class="text-success"><i class="fas fa-check-circle me-2"></i>No active alerts - All systems normal</div>';
                            if (alertBadge) alertBadge.style.display = 'none';
                        } else {
                            let html = '';
                            data.alerts.forEach(alert => {
                                const iconClass = alert.type === 'critical' ? 'fa-exclamation-triangle text-danger' : 
                                                 (alert.type === 'warning' ? 'fa-exclamation-circle text-warning' : 'fa-info-circle text-info');
                                html += `
                                    <div class="border-bottom pb-2 mb-2">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <i class="fas ${iconClass} me-2"></i>
                                                <strong>${alert.title}</strong>
                                                <p class="mb-1 small">${alert.message}</p>
                                                <small class="text-muted">Source: ${alert.source} • Action: ${alert.action}</small>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                            alertsList.innerHTML = html;
                            
                            if (alertBadge) {
                                alertBadge.textContent = data.total_count + ' Alert' + (data.total_count > 1 ? 's' : '');
                                alertBadge.style.display = 'inline-block';
                                if (data.critical_count > 0) {
                                    alertBadge.className = 'badge bg-danger text-white me-2';
                                } else if (data.warning_count > 0) {
                                    alertBadge.className = 'badge bg-warning text-dark me-2';
                                } else {
                                    alertBadge.className = 'badge bg-info text-white me-2';
                                }
                            }
                        }
                    } else {
                        const alertsList = document.getElementById('alertsList');
                        if (alertsList) {
                            alertsList.innerHTML = '<div class="text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Error loading alerts</div>';
                        }
                    }
                })
                .catch(error => {
                    console.warn('System alerts error:', error.message);
                    const alertsList = document.getElementById('alertsList');
                    if (alertsList) {
                        if (error.message.includes('Authentication')) {
                            alertsList.innerHTML = '<div class="text-warning"><i class="fas fa-lock me-2"></i>Authentication required - Please login</div>';
                        } else {
                            alertsList.innerHTML = '<div class="text-danger"><i class="fas fa-wifi me-2"></i>Connection error - Will retry automatically</div>';
                        }
                    }
                });
        }
        
        // Update monitoring data every 10 seconds
        setInterval(updateMonitoringData, 10000);
        
        // Check for alerts every 30 seconds
        setInterval(loadSystemAlerts, 30000);
        
        // Update live transfers every 15 seconds
        setInterval(updateLiveTransfers, 15000);
        
        // Initial updates
        updateMonitoringData();
        updateLiveTransfers();
        
        // Load system alerts with delay to ensure DOM is ready
        setTimeout(() => {
            if (document.getElementById('alertsList')) {
                loadSystemAlerts();
            }
        }, 1000);
        

        
        // Load pending transfers when modal opens
        document.getElementById('generateTokenModal').addEventListener('show.bs.modal', function() {
            fetch('../transfer_tokens.php')
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const options = doc.querySelectorAll('select[name="request_id"] option');
                    const select = document.getElementById('transferSelect');
                    select.innerHTML = '';
                    options.forEach(option => select.appendChild(option.cloneNode(true)));
                })
                .catch(() => {
                    document.getElementById('transferSelect').innerHTML = '<option value="">Error loading transfers</option>';
                });
        });
        
        // Handle token generation form
        document.getElementById('generateTokenForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const requestId = document.querySelector('select[name="request_id"]').value;
            const haltStages = document.querySelector('select[name="halt_stages"]').value;
            
            if (!requestId) {
                alert('Please select a transfer request');
                return;
            }
            
            if (!haltStages) {
                alert('Please select halt stages pattern');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'generate_token');
            formData.append('request_id', requestId);
            formData.append('halt_stages', haltStages);
            
            const generateBtn = document.getElementById('generateBtn');
            generateBtn.disabled = true;
            generateBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Generating...';
            
            fetch('../transfer_tokens.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const successAlert = doc.querySelector('.alert-success');
                
                if (successAlert) {
                    const tokenText = successAlert.textContent.match(/Token generated: ([A-F0-9]+)/)[1];
                    document.querySelector('.modal-body').innerHTML = `
                        <div class="text-center">
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle fa-2x mb-3"></i>
                                <h5>Token Generated Successfully!</h5>
                            </div>
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6>Transfer Token:</h6>
                                    <div class="input-group mb-3">
                                        <input type="text" class="form-control text-center fw-bold" value="${tokenText}" readonly id="generatedToken">
                                        <button class="btn btn-outline-secondary" onclick="copyToken()" type="button">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                    <small class="text-muted">
                                        Token expires in 24 hours • Custom halt stages applied
                                    </small>
                                </div>
                            </div>
                        </div>
                    `;
                    document.querySelector('.modal-footer').innerHTML = `
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                    `;
                } else {
                    alert('Error generating token');
                    generateBtn.disabled = false;
                    generateBtn.innerHTML = 'Generate Token';
                }
            })
            .catch(error => {
                alert('Error generating token');
                generateBtn.disabled = false;
                generateBtn.innerHTML = 'Generate Token';
            });
        });
        
        // Copy token function
        function copyToken() {
            const tokenInput = document.getElementById('generatedToken');
            tokenInput.select();
            document.execCommand('copy');
            alert('Token copied to clipboard!');
        }
        

        

        
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const isExpanded = sidebar.classList.contains('show');
            sidebar.classList.toggle('show');
            
            const toggleBtn = document.querySelector('[aria-controls="sidebar"]');
            if (toggleBtn) {
                toggleBtn.setAttribute('aria-expanded', !isExpanded);
            }
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth < 768 && !e.target.closest('.sidebar') && !e.target.closest('[onclick="toggleSidebar()"]')) {
                const sidebar = document.querySelector('.sidebar');
                sidebar.classList.remove('show');
                const toggleBtn = document.querySelector('[aria-controls="sidebar"]');
                if (toggleBtn) {
                    toggleBtn.setAttribute('aria-expanded', 'false');
                }
            }
        });
        // Transaction management functions
        function viewTransaction(id) {
            if (!id) {
                showAlert('Invalid transaction ID', 'error');
                return;
            }
            
            // Show loading spinner
            const loadingHtml = `
                <div class="text-center p-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading transfer logs...</p>
                </div>
            `;
            
            const modal = new bootstrap.Modal(document.getElementById('transferLogsModal'));
            document.getElementById('transferLogsContent').innerHTML = loadingHtml;
            document.getElementById('transferLogsModalLabel').textContent = `Transfer Logs - ${id}`;
            modal.show();
            
            // Fetch transfer logs for this transaction
            fetch(`get_transfer_logs.php?transaction_id=${encodeURIComponent(id)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('transferLogsContent').innerHTML = formatTransferLogs(data.logs, data.transaction_id);
                    } else {
                        document.getElementById('transferLogsContent').innerHTML = 
                            `<div class="alert alert-warning">No transfer logs found for transaction ${id}</div>`;
                    }
                })
                .catch(error => {
                    console.error('Error fetching transfer logs:', error);
                    document.getElementById('transferLogsContent').innerHTML = 
                        '<div class="alert alert-danger">Error loading transfer logs. Please try again.</div>';
                });
        }

        // New function to view ALL transfer logs for email/text conversion
        function viewAllTransferLogs() {
            // Show loading spinner
            const loadingHtml = `
                <div class="text-center p-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading all transfer logs...</p>
                </div>
            `;
            
            const modal = new bootstrap.Modal(document.getElementById('transferLogsModal'));
            document.getElementById('transferLogsContent').innerHTML = loadingHtml;
            document.getElementById('transferLogsModalLabel').innerHTML = '<i class="fas fa-list-alt me-2"></i>All Transfer Logs - Email/Text Conversion';
            modal.show();
            
            // Fetch ALL transfer logs for email/text conversion
            fetch(`get_transfer_logs.php?search_type=all_logs&limit=50`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.logs && data.logs.length > 0) {
                        document.getElementById('transferLogsContent').innerHTML = formatTransferLogs(data.logs, 'ALL');
                    } else {
                        document.getElementById('transferLogsContent').innerHTML = 
                            `<div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                No transfer logs available for email/text conversion.
                                <br><small class="text-muted">Transfer logs with tokens will appear here for communication services.</small>
                            </div>`;
                    }
                })
                .catch(error => {
                    console.error('Error fetching all transfer logs:', error);
                    document.getElementById('transferLogsContent').innerHTML = 
                        '<div class="alert alert-danger">Error loading transfer logs. Please try again.</div>';
                });
        }

        function approveTransaction(id) {
            if (!id || isNaN(id)) {
                showAlert('Invalid transaction ID', 'error');
                return;
            }
            
            if (!confirm('Are you sure you want to approve this transaction? This action cannot be undone.')) {
                return;
            }
            
            const button = document.querySelector(`button[onclick="approveTransaction(${id})"]`);
            const originalText = button?.innerHTML;
            
            if (button) {
                button.disabled = true;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Approving...';
            }
            
            fetch('approve_transaction.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ transaction_id: id })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Transaction approved successfully', 'success');
                    // Refresh the page to show updated status
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert(data.message || 'Failed to approve transaction', 'error');
                }
            })
            .catch(error => {
                console.error('Error approving transaction:', error);
                showAlert('Error approving transaction. Please try again.', 'error');
            })
            .finally(() => {
                if (button) {
                    button.disabled = false;
                    button.innerHTML = originalText;
                }
            });
        }

        function cancelTransaction(id) {
            if (!id || isNaN(id)) {
                showAlert('Invalid transaction ID', 'error');
                return;
            }
            
            const reason = prompt('Please provide a reason for canceling this transaction:');
            if (!reason || reason.trim() === '') {
                return;
            }
            
            if (!confirm('Are you sure you want to cancel this transaction? This action cannot be undone.')) {
                return;
            }
            
            const button = document.querySelector(`button[onclick="cancelTransaction(${id})"]`);
            const originalText = button?.innerHTML;
            
            if (button) {
                button.disabled = true;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Canceling...';
            }
            
            fetch('cancel_transaction.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ 
                    transaction_id: id,
                    reason: reason.trim()
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Transaction canceled successfully', 'success');
                    // Refresh the page to show updated status
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert(data.message || 'Failed to cancel transaction', 'error');
                }
            })
            .catch(error => {
                console.error('Error canceling transaction:', error);
                showAlert('Error canceling transaction. Please try again.', 'error');
            })
            .finally(() => {
                if (button) {
                    button.disabled = false;
                    button.innerHTML = originalText;
                }
            });
        }
        
        function formatTransactionDetails(transaction) {
            return `
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-primary mb-3">Transaction Information</h6>
                        <table class="table table-sm">
                            <tr><td><strong>ID:</strong></td><td>${transaction.id || 'N/A'}</td></tr>
                            <tr><td><strong>Amount:</strong></td><td>€${parseFloat(transaction.amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</td></tr>
                            <tr><td><strong>Status:</strong></td><td><span class="badge bg-${getStatusColor(transaction.status)}">${transaction.status || 'Unknown'}</span></td></tr>
                            <tr><td><strong>Type:</strong></td><td>${transaction.type || 'N/A'}</td></tr>
                            <tr><td><strong>Date:</strong></td><td>${transaction.created_at || 'N/A'}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-primary mb-3">Account Details</h6>
                        <table class="table table-sm">
                            <tr><td><strong>From Account:</strong></td><td>${transaction.from_account || 'N/A'}</td></tr>
                            <tr><td><strong>To Account:</strong></td><td>${transaction.to_account || 'N/A'}</td></tr>
                            <tr><td><strong>Reference:</strong></td><td>${transaction.reference || 'N/A'}</td></tr>
                            <tr><td><strong>Description:</strong></td><td>${transaction.description || 'N/A'}</td></tr>
                        </table>
                    </div>
                </div>
                ${transaction.notes ? `<div class="mt-3"><h6 class="text-primary">Notes</h6><p class="text-muted">${transaction.notes}</p></div>` : ''}
            `;
        }
        
        function getStatusColor(status) {
            const statusColors = {
                'completed': 'success',
                'pending': 'warning',
                'failed': 'danger',
                'canceled': 'secondary',
                'processing': 'info'
            };
            return statusColors[status?.toLowerCase()] || 'secondary';
        }
        
        function formatTransferLogs(logs, transactionId) {
            if (!logs || logs.length === 0) {
                const isAllLogs = transactionId === 'ALL';
                return `
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        ${isAllLogs ? 'No transfer logs available for email/text conversion' : `No transfer logs found for transaction <code>${transactionId}</code>`}
                        ${isAllLogs ? '<br><small class="text-muted">Transfer logs with tokens will appear here for communication services.</small>' : ''}
                    </div>
                `;
            }
            
            const isAllLogs = transactionId === 'ALL';
            let html = `
                <div class="mb-3">
                    <h6 class="text-primary">
                        ${isAllLogs ? 'All Transfer Logs - Available for Email/Text Conversion' : `Transfer Logs for Transaction: <code>${transactionId}</code>`}
                    </h6>
                    <small class="text-muted">${logs.length} log entries found</small>
                    ${isAllLogs ? '<br><small class="text-success"><i class="fas fa-check-circle me-1"></i>Showing logs with tokens available for customer communication</small>' : ''}
                </div>
            `;
            
            logs.forEach((log, index) => {
                html += `
                    <div class="card mb-3 border-start border-4 ${getBorderColor(log.status)}">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="card-title d-flex align-items-center">
                                        <i class="fas fa-exchange-alt text-primary me-2"></i>
                                        Transfer #${log.id}
                                        <span class="badge ${log.status_class} ms-2">${log.status?.toUpperCase() || 'N/A'}</span>
                                    </h6>
                                    <table class="table table-sm table-borderless">
                                        <tr><td><strong>Token:</strong></td><td><code>${log.transfer_token || 'N/A'}</code></td></tr>
                                        <tr><td><strong>Amount:</strong></td><td>€${log.amount_formatted || '0.00'}</td></tr>
                                        <tr><td><strong>Fee:</strong></td><td>€${log.fee_formatted || '0.00'}</td></tr>
                                        <tr><td><strong>Type:</strong></td><td>${log.transfer_type || 'N/A'}</td></tr>
                                        <tr><td><strong>Priority:</strong></td><td>${log.priority || 'Standard'}</td></tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-2">Beneficiary Details</h6>
                                    <table class="table table-sm table-borderless">
                                        <tr><td><strong>Name:</strong></td><td>${log.beneficiary_name || 'N/A'}</td></tr>
                                        <tr><td><strong>IBAN:</strong></td><td><code>${log.beneficiary_iban || 'N/A'}</code></td></tr>
                                        <tr><td><strong>Bank:</strong></td><td>${log.bank_name || 'N/A'}</td></tr>
                                        <tr><td><strong>BIC:</strong></td><td>${log.bic_code || 'N/A'}</td></tr>
                                        <tr><td><strong>Reference:</strong></td><td>${log.reference || 'N/A'}</td></tr>
                                    </table>
                                </div>
                            </div>
                            
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-2">Timeline</h6>
                                    <small class="text-muted d-block">Created: ${log.created_at_formatted}</small>
                                    <small class="text-muted d-block">Execution Date: ${log.execution_date_formatted}</small>
                                    ${log.completed_at ? '<small class="text-success d-block">Completed: ' + new Date(log.completed_at).toLocaleString() + '</small>' : ''}
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-2">Customer Info</h6>
                                    <small class="text-muted d-block">Name: ${log.full_name || 'N/A'}</small>
                                    <small class="text-muted d-block">Email: ${log.email || 'N/A'}</small>
                                    ${log.ip_address ? '<small class="text-muted d-block">IP: ' + log.ip_address + '</small>' : ''}
                                </div>
                            </div>
                            
                            ${log.status === 'pending' ? `
                                <div class="mt-3 pt-3 border-top">

                                    <button class="btn btn-success btn-sm me-2" onclick="completeTransfer('${log.id}')">
                                        <i class="fas fa-check me-1"></i>Mark Complete
                                    </button>
                                </div>
                            ` : ''}
                        </div>
                    </div>
                `;
            });
            
            return html;
        }
        
        function getBorderColor(status) {
            const borderColors = {
                'completed': 'border-success',
                'pending': 'border-warning',
                'failed': 'border-danger',
                'used': 'border-info',
                'expired': 'border-secondary'
            };
            return borderColors[status?.toLowerCase()] || 'border-secondary';
        }
        
        function showAlert(message, type = 'info') {
            const alertClass = type === 'error' ? 'danger' : type;
            const alertHtml = `
                <div class="alert alert-${alertClass} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            // Insert alert at the top of the main content
            const mainContent = document.querySelector('main .container-fluid');
            if (mainContent) {
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = alertHtml;
                mainContent.insertBefore(tempDiv.firstElementChild, mainContent.firstChild);
                
                // Auto-dismiss success alerts after 5 seconds
                if (type === 'success') {
                    setTimeout(() => {
                        const alert = document.querySelector('.alert-success');
                        if (alert) {
                            new bootstrap.Alert(alert).close();
                        }
                    }, 5000);
                }
            }
        }
        




        
        // ==================== MODAL TRANSFER LOGS FUNCTIONS (from token_logs.php) ====================
        let modalTransferCurrentPage = 1;
        const modalTransferLogsPerPage = 25;
        
        // Load transfer logs from transfer_logs table for modal
        function loadModalTransferLogs() {
            const transferSearch = document.getElementById('modal-transfer-search')?.value || '';
            const transferStatus = document.getElementById('modal-transfer-status')?.value || '';
            const amountRange = document.getElementById('modal-amount-range')?.value || '';
            const transferDateRange = document.getElementById('modal-transfer-date-range')?.value || 'all';
            
            const params = new URLSearchParams({
                action: 'get_transfer_logs',
                page: modalTransferCurrentPage,
                limit: modalTransferLogsPerPage
            });
            
            if (transferSearch) params.append('search', transferSearch);
            if (transferStatus) params.append('status', transferStatus);
            if (amountRange) params.append('amount_range', amountRange);
            if (transferDateRange) params.append('date_range', transferDateRange);
            
            const tbody = document.getElementById('modal-transfer-logs-tbody');
            if (!tbody) return; // Element might not exist yet
            
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4"><i class="fas fa-spinner fa-spin me-2"></i>Loading transfer logs records...</td></tr>';
            
            fetch(`token_logs_api_simple.php?${params}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderModalTransferLogs(data.transfer_logs || data.logs);
                        updateModalTransferPagination(data.pagination);
                        updateModalTransferLogsCount(data.pagination);
                    } else {
                        tbody.innerHTML = `<tr><td colspan="9" class="text-center py-4 text-danger">Error: ${data.message}</td></tr>`;
                    }
                })
                .catch(error => {
                    console.error('Error loading modal transfer logs:', error);
                    tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-danger">Failed to load transfer logs records</td></tr>';
                });
        }
        
        // Render modal transfer logs table
        function renderModalTransferLogs(logs) {
            const tbody = document.getElementById('modal-transfer-logs-tbody');
            if (!tbody) return;
            
            if (!logs || logs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No transfer records found</td></tr>';
                return;
            }
            
            tbody.innerHTML = logs.map(log => {
                const statusBadge = getModalTransferStatusBadge(log.status);
                const tokenBadge = log.transfer_token ? 
                    `<code class="text-primary">${log.transfer_token}</code>` : 
                    '<span class="text-muted">No Token</span>';
                
                const isPending = log.status === 'pending';
                const hasEmail = log.customer_email && log.customer_email !== 'N/A';
                const hasMobile = log.customer_mobile && log.customer_mobile !== 'N/A';
                
                return `
                    <tr class="transfer-row" data-transfer-id="${log.id}">
                        <td>
                            <div class="small">${formatDateTime(log.created_at)}</div>
                            ${log.updated_at && log.updated_at !== log.created_at ? 
                                `<small class="text-muted">Updated: ${formatDateTime(log.updated_at)}</small>` : ''}
                        </td>
                        <td>
                            <div><strong>${escapeHtml(log.customer_name || 'Unknown Customer')}</strong></div>
                            <small class="text-muted"><i class="fas fa-envelope me-1"></i>${escapeHtml(log.customer_email || 'No email')}</small>
                            <br><small class="text-info"><i class="fas fa-id-card me-1"></i>ID: ${log.user_id || 'N/A'}</small>
                            ${log.customer_mobile && log.customer_mobile !== '' ? 
                                `<br><small class="text-success"><i class="fas fa-mobile-alt me-1"></i>${log.customer_mobile}</small>` : 
                                '<br><small class="text-muted"><i class="fas fa-mobile-alt me-1"></i>No phone</small>'
                            }
                        </td>
                        <td>
                            <div class="small"><strong>Ref:</strong> ${log.transaction_id || 'N/A'}</div>
                            <div class="small"><strong>Type:</strong> ${log.transaction_type || 'Transfer'}</div>
                            ${log.description ? `<div class="small text-muted">${escapeHtml(log.description)}</div>` : ''}
                        </td>
                        <td>
                            <div class="fw-bold text-success">€${parseFloat(log.amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</div>
                            <small class="text-muted">${log.currency || 'EUR'}</small>
                        </td>
                        <td>
                            <div><strong>${escapeHtml(log.beneficiary_name || 'N/A')}</strong></div>
                            ${log.beneficiary_email ? `<small class="text-muted">${escapeHtml(log.beneficiary_email)}</small><br>` : ''}
                            ${log.beneficiary_bank ? `<small class="text-info">${escapeHtml(log.beneficiary_bank)}</small>` : ''}
                        </td>
                        <td>
                            <code class="small">${log.beneficiary_iban || log.account_number || 'N/A'}</code>
                            ${log.beneficiary_swift ? `<br><small class="text-muted">SWIFT: ${log.beneficiary_swift}</small>` : ''}
                        </td>
                        <td>${statusBadge}</td>
                        <td>${tokenBadge}</td>
                        <td>
                            <div class="btn-group-vertical btn-group-sm" role="group">
                                ${isPending && hasEmail ? 
                                    `<button class="btn btn-primary btn-sm mb-1" onclick="sendModalTransferEmail('${log.id}', '${log.customer_email}', '${log.transfer_token || 'N/A'}', '${log.customer_name || 'Customer'}')" title="Send Email with Token">
                                        <i class="fas fa-envelope me-1"></i>Email
                                    </button>` : 
                                    `<button class="btn btn-outline-secondary btn-sm mb-1" disabled title="${!hasEmail ? 'No email available' : 'Only pending transfers'}">
                                        <i class="fas fa-envelope me-1"></i>Email
                                    </button>`
                                }
                                ${isPending && hasMobile ? 
                                    `<button class="btn btn-info btn-sm" onclick="sendModalTransferSMS('${log.id}', '${log.customer_mobile}', '${log.transfer_token || 'N/A'}', '${log.customer_name || 'Customer'}')" title="Send SMS with Token">
                                        <i class="fas fa-sms me-1"></i>SMS
                                    </button>` : 
                                    `<button class="btn btn-outline-secondary btn-sm" disabled title="${!hasMobile ? 'No mobile available' : 'Only pending transfers'}">
                                        <i class="fas fa-sms me-1"></i>SMS
                                    </button>`
                                }
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }
        
        // Get modal transfer status badge
        function getModalTransferStatusBadge(status) {
            const badges = {
                'pending': '<span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>Pending</span>',
                'completed': '<span class="badge bg-success"><i class="fas fa-check me-1"></i>Completed</span>',
                'failed': '<span class="badge bg-danger"><i class="fas fa-times me-1"></i>Failed</span>',
                'used': '<span class="badge bg-secondary"><i class="fas fa-check-double me-1"></i>Used</span>',
                'expired': '<span class="badge bg-dark"><i class="fas fa-clock me-1"></i>Expired</span>',
                'cancelled': '<span class="badge bg-secondary"><i class="fas fa-ban me-1"></i>Cancelled</span>'
            };
            return badges[status] || `<span class="badge bg-secondary">${status || 'Unknown'}</span>`;
        }
        
        // Send modal transfer email
        function sendModalTransferEmail(transferId, email, token, customerName) {
            if (!email || email === 'N/A') {
                alert('No email address available for this customer');
                return;
            }
            
            if (confirm(`Send token email to ${customerName} (${email})?`)) {
                const btn = event.target.closest('button');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                btn.disabled = true;
                
                const formData = new FormData();
                formData.append('action', 'send_transfer_email');
                formData.append('transfer_log_id', transferId);
                formData.append('email', email);
                formData.append('token', token);
                formData.append('customer_name', customerName);
                
                fetch('token_communication_backend.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`✅ Email sent successfully to ${email}!\n\nToken: ${token}\nRecipient: ${customerName}`);
                        loadModalTransferLogs(); // Refresh to show updated communication status
                    } else {
                        alert('❌ Email sending failed: ' + (data.error || data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error sending modal transfer email:', error);
                    alert('❌ Failed to send email. Please try again.');
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
            }
        }
        
        // Send modal transfer SMS
        function sendModalTransferSMS(transferId, mobile, token, customerName) {
            if (!mobile || mobile === 'N/A') {
                alert('No mobile number available for this customer');
                return;
            }
            
            if (confirm(`Send token SMS to ${customerName} (${mobile})?`)) {
                const btn = event.target.closest('button');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                btn.disabled = true;
                
                const formData = new FormData();
                formData.append('action', 'send_transfer_sms');
                formData.append('transfer_log_id', transferId);
                formData.append('mobile', mobile);
                formData.append('token', token);
                formData.append('customer_name', customerName);
                
                fetch('token_communication_backend.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`📱 SMS sent successfully to ${mobile}!\n\nToken: ${token}\nRecipient: ${customerName}`);
                        loadModalTransferLogs(); // Refresh to show updated communication status
                    } else {
                        alert('❌ SMS sending failed: ' + (data.error || data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error sending modal transfer SMS:', error);
                    alert('❌ Failed to send SMS. Please try again.');
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
            }
        }
        
        // Refresh modal transfer logs
        function refreshModalTransferLogs() {
            modalTransferCurrentPage = 1;
            loadModalTransferLogs();
        }
        
        // Export modal transfer logs
        function exportModalTransferLogs() {
            const params = new URLSearchParams({
                action: 'export_transfer_logs',
                format: 'csv'
            });
            
            // Add current filters to export
            const transferSearch = document.getElementById('modal-transfer-search')?.value || '';
            const transferStatus = document.getElementById('modal-transfer-status')?.value || '';
            const amountRange = document.getElementById('modal-amount-range')?.value || '';
            const transferDateRange = document.getElementById('modal-transfer-date-range')?.value || 'all';
            
            if (transferSearch) params.append('search', transferSearch);
            if (transferStatus) params.append('status', transferStatus);
            if (amountRange) params.append('amount_range', amountRange);
            if (transferDateRange) params.append('date_range', transferDateRange);
            
            window.open(`token_logs_api_simple.php?${params}`, '_blank');
        }
        
        // Update modal transfer pagination
        function updateModalTransferPagination(pagination) {
            const paginationElement = document.getElementById('modal-transfer-logs-pagination');
            if (!paginationElement || !pagination) return;
            
            const { current_page, total_pages, total_records } = pagination;
            
            if (total_pages <= 1) {
                paginationElement.innerHTML = '';
                return;
            }
            
            let paginationHTML = '';
            
            // Previous button
            if (current_page > 1) {
                paginationHTML += `<li class="page-item"><a class="page-link" href="#" onclick="goToModalTransferPage(${current_page - 1}); return false;">Previous</a></li>`;
            }
            
            // Page numbers
            for (let i = Math.max(1, current_page - 2); i <= Math.min(total_pages, current_page + 2); i++) {
                paginationHTML += `<li class="page-item ${i === current_page ? 'active' : ''}">
                    <a class="page-link" href="#" onclick="goToModalTransferPage(${i}); return false;">${i}</a>
                </li>`;
            }
            
            // Next button
            if (current_page < total_pages) {
                paginationHTML += `<li class="page-item"><a class="page-link" href="#" onclick="goToModalTransferPage(${current_page + 1}); return false;">Next</a></li>`;
            }
            
            paginationElement.innerHTML = paginationHTML;
        }
        
        // Go to modal transfer page
        function goToModalTransferPage(page) {
            modalTransferCurrentPage = page;
            loadModalTransferLogs();
        }
        
        // Update modal transfer logs count
        function updateModalTransferLogsCount(pagination) {
            const countElement = document.getElementById('modal-transfer-logs-count-info');
            if (!countElement || !pagination) return;
            
            const { current_page, per_page, total_records } = pagination;
            const start = ((current_page - 1) * per_page) + 1;
            const end = Math.min(current_page * per_page, total_records);
            
            countElement.textContent = `Showing ${start} - ${end} of ${total_records} transfer records`;
        }
        
        // Utility functions for modal (from token_logs.php)
        function formatDateTime(dateString) {
            if (!dateString) return 'N/A';
            const date = new Date(dateString);
            return date.toLocaleDateString() + '<br>' + date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        }
        
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function loadTransferLogsForTokenService() {
            loadModalTransferLogs();
        }
        
        // Handle date range filter change
        document.getElementById('dateRangeFilter').addEventListener('change', toggleCustomDateRange);
        
        // Handle send token email form submission with transfer_logs integration - Enhanced Status Control
        document.getElementById('sendTokenEmailForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const selectedLogId = formData.get('selected_transfer_log_id');
            const customerId = formData.get('customer_id');
            const customerEmail = formData.get('customer_email');
            
            if (!selectedLogId) {
                showAlert('Please select a transfer log record first', 'error');
                return;
            }
            
            // Enhanced Status Validation - Only pending status can send emails
            const selectedRow = document.querySelector(`tr[data-log-id="${selectedLogId}"]`);
            const transferStatus = selectedRow ? selectedRow.getAttribute('data-status') : '';
            
            if (transferStatus && transferStatus.toLowerCase() !== 'pending') {
                showAlert(`❌ Email sending blocked: Only pending transfers can initiate token communication. Current status: ${transferStatus.toUpperCase()}`, 'error');
                return;
            }
            
            if (!customerEmail || customerEmail === 'no-email@example.com') {
                showAlert('Selected customer does not have a valid email address', 'error');
                return;
            }
            
            // Additional validation - check if newest unused token exists
            if (customerId) {
                fetchNewestUnusedToken(customerId).then(token => {
                    if (!token) {
                        showAlert('⚠️ No unused tokens available for this customer. Email cannot be sent.', 'warning');
                        return;
                    }
                    // Proceed with email sending if token is available
                    proceedWithEmailSending(formData, this);
                });
            } else {
                proceedWithEmailSending(formData, this);
            }
        });

        // Proceed with email sending after validation
        function proceedWithEmailSending(formData, formElement) {
            // Prepare data for our new backend
            formData.append('action', 'send_token_email');
            
            const submitBtn = formElement.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Sending Email...';
            
            // Use our new token communication backend
            fetch('token_communication_backend.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    showAlert(`✅ Token email sent successfully! Token: ${result.details.token} to ${result.details.recipient}`, 'success');
                    
                    // Reset the form and hide selected transfer log
                    formElement.reset();
                    document.getElementById('selectedTransferLog').style.display = 'none';
                    document.getElementById('transferLogResults').style.display = 'none';
                    document.getElementById('sendEmailBtn').disabled = true;
                    document.getElementById('sendEmailBtn').innerHTML = '<i class="fas fa-paper-plane me-1"></i>Send Token Email';
                    
                    // Reload statistics and transfer logs
                    loadCommunicationStats();
                    loadTransferLogs(); // Refresh to show updated status
                } else {
                    showAlert(result.message || 'Failed to send token email', 'error');
                }
            })
            .catch(error => {
                console.error('Error sending email:', error);
                showAlert('Error sending email. Please try again.', 'error');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        });
        
        // Handle send token SMS form submission - Enhanced Status Control
        document.getElementById('sendTokenSMSForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const transferLogId = formData.get('transfer_log_id');
            
            if (!transferLogId) {
                showAlert('Please enter a transfer log ID', 'error');
                return;
            }
            
            // Enhanced Status Validation - Only pending status can send SMS
            const selectedRow = document.querySelector(`tr[data-log-id="${transferLogId}"]`);
            const transferStatus = selectedRow ? selectedRow.getAttribute('data-status') : '';
            
            if (transferStatus && transferStatus.toLowerCase() !== 'pending') {
                showAlert(`📱❌ SMS sending blocked: Only pending transfers can initiate token communication. Current status: ${transferStatus.toUpperCase()}`, 'error');
                return;
            }
            
            // Additional validation - check if log ID exists and is valid
            if (!selectedRow) {
                // Try to validate against API
                fetch(`token_logs_api_simple.php?action=get_token_logs&limit=1&search=${transferLogId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.logs && data.logs.length > 0) {
                            const log = data.logs[0];
                            if (log.status && log.status.toLowerCase() !== 'pending') {
                                showAlert(`📱❌ SMS sending blocked: Transfer ${transferLogId} status is ${log.status.toUpperCase()}. Only pending transfers allowed.`, 'error');
                                return;
                            }
                            // Proceed with SMS sending
                            proceedWithSMSSending(formData, this);
                        } else {
                            showAlert('Transfer log ID not found or invalid', 'error');
                        }
                    });
                return;
            }
            
            proceedWithSMSSending(formData, this);
        });

        // Proceed with SMS sending after validation
        function proceedWithSMSSending(formData, formElement) {
            // Prepare data for our new backend
            formData.append('action', 'send_token_sms');
            
            const submitBtn = formElement.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Sending SMS...';
            
            // Use our new token communication backend
            fetch('token_communication_backend.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    showAlert(`📱 SMS sent successfully! Token: ${result.details.token} to ${result.details.recipient}`, 'success');
                    formElement.reset();
                    loadCommunicationStats();
                    loadTransferLogs();
                } else {
                    showAlert(result.error || 'Failed to send SMS', 'error');
                }
            })
            .catch(error => {
                console.error('Error sending SMS:', error);
                showAlert('Error sending SMS. Please try again.', 'error');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        }
        
        // Handle bulk SMS form submission
        document.getElementById('sendBulkSMSForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = {
                campaign_type: formData.get('campaign_type'),
                sms_provider: formData.get('bulk_sms_provider'),
                custom_message: formData.get('bulk_custom_message'),
                send_type: 'bulk'
            };
            
            if (!data.custom_message) {
                showAlert('Please enter a bulk message template', 'error');
                return;
            }
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Sending Bulk SMS...';
            
            fetch('send_transfer_sms.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    showAlert(`Bulk SMS campaign completed! Sent: ${result.successful}, Failed: ${result.failed}, Total: ${result.total_sent}`, 'success');
                    this.reset();
                    loadCommunicationStats();
                } else {
                    showAlert(result.message || 'Failed to send bulk SMS', 'error');
                }
            })
            .catch(error => {
                console.error('Error sending bulk SMS:', error);
                showAlert('Error sending bulk SMS. Please try again.', 'error');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        });
        
        // SMS Character counter
        document.addEventListener('DOMContentLoaded', function() {
            const smsTextarea = document.querySelector('textarea[name="custom_message"]');
            const charCount = document.getElementById('smsCharCount');
            
            if (smsTextarea && charCount) {
                smsTextarea.addEventListener('input', function() {
                    const count = this.value.length;
                    charCount.textContent = count;
                    
                    // Color coding based on SMS limits
                    if (count <= 160) {
                        charCount.className = 'text-success';
                    } else if (count <= 320) {
                        charCount.className = 'text-warning';
                    } else {
                        charCount.className = 'text-danger';
                    }
                });
            }
            
            // Auto-populate transfer log details when ID is entered
            const transferLogIdInputs = document.querySelectorAll('input[name="transfer_log_id"]');
            transferLogIdInputs.forEach(input => {
                input.addEventListener('blur', function() {
                    const logId = this.value.trim();
                    if (logId) {
                        fetchTransferLogDetails(logId);
                    }
                });
            });
            

        });
        
        // Preview bulk SMS recipients
        function previewBulkSMS() {
            const formData = new FormData(document.getElementById('sendBulkSMSForm'));
            const campaignType = formData.get('campaign_type');
            
            // This would fetch and display eligible recipients
            showAlert('Bulk SMS preview feature coming soon...', 'info');
            
            // In future implementation:
            // - Fetch eligible recipients based on campaign type
            // - Show modal with recipient list
            // - Allow user to review before sending
        }
        
        // Confirm bulk SMS sending
        function confirmBulkSMS() {
            const modal = bootstrap.Modal.getInstance(document.getElementById('smsPreviewModal'));
            modal.hide();
            
            // Trigger the bulk SMS form submission
            document.getElementById('sendBulkSMSForm').dispatchEvent(new Event('submit'));
        }
        
        // Load communication statistics (both email and SMS)
        function loadCommunicationStats() {
            // Use our working token logs API to get stats
            fetch('token_logs_api_simple.php?action=get_token_stats')
                .then(response => response.json())
                .then(result => {
                    if (result.success && result.data) {
                        const stats = result.data;
                        
                        // Update token statistics in the Transfer Logs tab
                        if (document.getElementById('totalTransferLogs')) {
                            document.getElementById('totalTransferLogs').textContent = stats.total_logs || 0;
                        }
                        if (document.getElementById('completedLogs')) {
                            document.getElementById('completedLogs').textContent = stats.completed_transfers || 0;
                        }
                        if (document.getElementById('pendingLogs')) {
                            document.getElementById('pendingLogs').textContent = stats.pending_transfers || 0;
                        }
                        if (document.getElementById('logsWithTokens')) {
                            document.getElementById('logsWithTokens').textContent = stats.transfers_with_tokens || 0;
                        }
                        
                        // Set default values for email/SMS stats (can be extended later)
                        const emailElements = ['emailsToday', 'emailSuccessfulToday', 'emailFailedToday', 'emailPendingDeliveries'];
                        emailElements.forEach(id => {
                            const element = document.getElementById(id);
                            if (element) element.textContent = '0';
                        });
                        
                        const smsElements = ['smsToday', 'smsSuccessfulToday', 'smsFailedToday', 'smsPendingDeliveries'];
                        smsElements.forEach(id => {
                            const element = document.getElementById(id);
                            if (element) element.textContent = '0';
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading communication stats:', error);
                    // Set fallback values
                    const allElements = ['totalTransferLogs', 'completedLogs', 'pendingLogs', 'logsWithTokens', 
                                       'emailsToday', 'emailSuccessfulToday', 'emailFailedToday', 'emailPendingDeliveries',
                                       'smsToday', 'smsSuccessfulToday', 'smsFailedToday', 'smsPendingDeliveries'];
                    allElements.forEach(id => {
                        const element = document.getElementById(id);
                        if (element) element.textContent = '-';
                    });
                });
        }
        
        // Load email statistics only
        function loadEmailStats() {
            fetch('token_email_delivery.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ action: 'get_email_stats' })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const stats = result.stats;
                    document.getElementById('emailsToday').textContent = stats.emails_today || 0;
                    document.getElementById('emailSuccessfulToday').textContent = stats.successful_today || 0;
                    document.getElementById('emailFailedToday').textContent = stats.failed_today || 0;
                    document.getElementById('emailPendingDeliveries').textContent = stats.pending_deliveries || 0;
                }
            })
            .catch(error => {
                console.error('Error loading email stats:', error);
            });
        }
        
        // Load SMS statistics only
        function loadSMSStats() {
            fetch('token_email_delivery.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ action: 'get_sms_stats' })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const stats = result.stats;
                    document.getElementById('smsToday').textContent = stats.sms_today || 0;
                    document.getElementById('smsSuccessfulToday').textContent = stats.successful_today || 0;
                    document.getElementById('smsFailedToday').textContent = stats.failed_today || 0;
                    document.getElementById('smsPendingDeliveries').textContent = stats.pending_deliveries || 0;
                }
            })
            .catch(error => {
                console.error('Error loading SMS stats:', error);
            });
        }
        
        // Fetch transfer log details and auto-populate form
        function fetchTransferLogDetails(logId) {
            if (!logId) return;
            
            fetch(`get_transfer_logs.php?log_id=${encodeURIComponent(logId)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.log) {
                        const log = data.log;
                        
                        // Auto-populate custom message with transfer details
                        const customMessageTextarea = document.querySelector('textarea[name="custom_message"]');
                        if (customMessageTextarea) {
                            const messageTemplate = `Dear ${log.full_name || 'Valued Customer'},

Your transfer request has been processed successfully.

Transfer Details:
- Transfer Token: ${log.transfer_token || 'N/A'}
- Transaction ID: ${log.transaction_id || 'N/A'}
- Amount: €${log.amount_formatted || '0.00'}
- Beneficiary: ${log.beneficiary_name || 'N/A'}
- Bank: ${log.bank_name || 'N/A'}
- Reference: ${log.reference || 'N/A'}
- Status: ${(log.status || 'pending').toUpperCase()}

${log.transfer_token ? 'Please use the transfer token provided above to authorize this transaction.' : 'Your transfer token will be provided in a separate communication.'}

If you have any questions, please contact our support team.

Best regards,
EurosBank Team`;
                            
                            customMessageTextarea.value = messageTemplate;
                        }
                        
                        // Show success indicator
                        showAlert(`Transfer log details loaded for ${log.full_name || 'customer'}`, 'success');
                        
                    } else {
                        showAlert('Transfer log not found or invalid ID', 'error');
                        
                        // Clear the message if log not found
                        const customMessageTextarea = document.querySelector('textarea[name="custom_message"]');
                        if (customMessageTextarea) {
                            customMessageTextarea.value = '';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error fetching transfer log:', error);
                    showAlert('Error fetching transfer log details', 'error');
                });
        }
        
        // Load transfer logs for Token Communication Service
        function loadTransferLogs() {
            const search = document.getElementById('transferLogSearchInput')?.value || '';
            const statusFilter = document.getElementById('statusFilterSelect')?.value || '';
            const dateRange = document.getElementById('dateRangeFilter')?.value || '';
            const updatedDateFilter = document.getElementById('updatedDateFilter')?.value || '';
            const amountRange = document.getElementById('amountRangeFilter')?.value || '';
            
            // Show loading state
            const container = document.getElementById('transferLogsTableContainer');
            container.innerHTML = `
                <div class="text-center p-4">
                    <div class="spinner-border text-info" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading transfer logs from database...</p>
                </div>
            `;
            
            // Build query parameters for our working API
            const params = new URLSearchParams({
                action: 'get_token_logs',
                limit: 50,
                date_range: dateRange || 'all'
            });
            
            if (search) params.append('search', search);
            if (statusFilter) params.append('status', statusFilter);
            if (updatedDateFilter) params.append('updated_date_range', updatedDateFilter);
            
            // Use our working token_logs_api_simple.php
            fetch(`token_logs_api_simple.php?${params}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.logs) {
                        displayTransferLogsTable(data.logs);
                        updateTransferLogsStats(data.logs);
                    } else {
                        container.innerHTML = 
                            '<div class="alert alert-warning m-3">No transfer logs found matching your criteria</div>';
                        resetTransferLogsStats();
                    }
                })
                .catch(error => {
                    console.error('Error loading transfer logs:', error);
                    container.innerHTML = 
                        '<div class="alert alert-danger m-3">Error loading transfer logs. Please try again.</div>';
                    resetTransferLogsStats();
                });
        }
        
        // Filter transfer logs based on search and status
        function filterTransferLogs() {
            loadTransferLogs(); // Reload with current filter values for general logs
        }
        
        // Toggle custom date range visibility
        function toggleCustomDateRange() {
            const dateRange = document.getElementById('dateRangeFilter').value;
            const customDateRange = document.getElementById('customDateRange');
            
            if (dateRange === 'custom') {
                customDateRange.style.display = 'block';
            } else {
                customDateRange.style.display = 'none';
            }
        }
        
        // Display transfer logs in enhanced table format for Token Communication Service
        function displayTransferLogsTable(logs) {
            const container = document.getElementById('transferLogsTableContainer');
            
            if (logs.length === 0) {
                container.innerHTML = `
                    <div class="text-center p-4 text-muted">
                        <i class="fas fa-inbox fa-3x mb-3"></i>
                        <h6>No Transfer Logs Found</h6>
                        <p>No transfer records match your criteria</p>
                    </div>
                `;
                return;
            }
            
            let html = `
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th><i class="fas fa-hashtag me-1"></i>ID</th>
                                <th><i class="fas fa-user me-1"></i>Customer</th>
                                <th><i class="fas fa-euro-sign me-1"></i>Amount</th>
                                <th><i class="fas fa-building me-1"></i>Beneficiary</th>
                                <th><i class="fas fa-info-circle me-1"></i>Status</th>
                                <th><i class="fas fa-key me-1"></i>Token</th>
                                <th><i class="fas fa-calendar-plus me-1"></i>Created</th>
                                <th><i class="fas fa-calendar-check me-1"></i>Updated</th>
                                <th><i class="fas fa-cogs me-1"></i>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            logs.forEach(log => {
                const statusColor = getStatusBadgeColor(log.status);
                const hasToken = log.transfer_token && log.transfer_token !== 'N/A' && log.transfer_token !== '';
                const tokenDisplay = hasToken ? 
                    `<span class="badge bg-success"><i class="fas fa-key me-1"></i>${log.transfer_token}</span>` : 
                    '<span class="badge bg-secondary">No Token</span>';
                
                const createdDate = log.created_at ? new Date(log.created_at).toLocaleDateString() : 'N/A';
                const updatedDate = log.updated_at ? new Date(log.updated_at).toLocaleDateString() : 'N/A';
                const customerDisplay = log.customer_name && log.customer_name !== 'Unknown' ? 
                    log.customer_name : `Customer #${log.customer_id || log.user_id || 'Unknown'}`;
                
                const hasEmail = log.customer_email && log.customer_email !== 'no-email@example.com' && log.customer_email !== 'N/A';
                
                html += `
                    <tr class="${hasToken ? 'table-success-subtle' : ''}">
                        <td><code class="text-primary">${log.id || 'N/A'}</code></td>
                        <td>
                            <div><strong>${customerDisplay}</strong></div>
                            <small class="text-muted">
                                ${hasEmail ? 
                                    `<i class="fas fa-envelope me-1 text-success"></i>${log.customer_email}` : 
                                    '<i class="fas fa-exclamation-triangle text-warning me-1"></i>No email'}
                            </small>
                        </td>
                        <td>
                            <strong class="text-success">€${parseFloat(log.amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</strong>
                            ${log.fee && parseFloat(log.fee) > 0 ? 
                                `<br><small class="text-muted">Fee: €${parseFloat(log.fee).toLocaleString('en-US', {minimumFractionDigits: 2})}</small>` : ''}
                        </td>
                        <td>
                            <div><strong>${log.beneficiary_name || 'N/A'}</strong></div>
                            ${log.beneficiary_iban ? `<small class="text-muted">${log.beneficiary_iban}</small>` : ''}
                        </td>
                        <td><span class="badge bg-${statusColor}">${(log.status || 'unknown').toUpperCase()}</span></td>
                        <td>${tokenDisplay}</td>
                        <td>
                            <span class="text-muted">${createdDate}</span>
                            ${log.execution_date ? `<br><small class="text-info">Exec: ${new Date(log.execution_date).toLocaleDateString()}</small>` : ''}
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">

                                <button class="btn btn-outline-primary" onclick="viewTransaction('${log.transaction_id || log.id}')" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });
            
            html += '</tbody></table></div>';
            container.innerHTML = html;
        }
        
        // Update Transfer Logs statistics
        function updateTransferLogsStats(logs) {
            const totalLogs = logs.length;
            const completedLogs = logs.filter(log => log.status === 'completed').length;
            const pendingLogs = logs.filter(log => log.status === 'pending').length;
            const logsWithTokens = logs.filter(log => log.transfer_token && log.transfer_token !== 'N/A' && log.transfer_token !== '').length;
            
            document.getElementById('totalTransferLogs').textContent = totalLogs;
            document.getElementById('completedLogs').textContent = completedLogs;
            document.getElementById('pendingLogs').textContent = pendingLogs;
            document.getElementById('logsWithTokens').textContent = logsWithTokens;
        }
        
        // Reset Transfer Logs statistics
        function resetTransferLogsStats() {
            document.getElementById('totalTransferLogs').textContent = '-';
            document.getElementById('completedLogs').textContent = '-';
            document.getElementById('pendingLogs').textContent = '-';
            document.getElementById('logsWithTokens').textContent = '-';
        }
        

        
        // Populate email template with transfer details
        function populateEmailTemplate(transfer) {
            // Create a preview section showing the transfer details
            const emailPreview = document.createElement('div');
            emailPreview.id = 'transferPreview';
            emailPreview.className = 'alert alert-light border mb-3';
            emailPreview.innerHTML = `
                <h6 class="alert-heading"><i class="fas fa-info-circle me-2"></i>Transfer Information</h6>
                <div class="row g-2 small">
                    <div class="col-md-6">
                        <strong>Customer:</strong> ${transfer.display_name}<br>
                        <strong>Email:</strong> ${transfer.user_email || 'N/A'}<br>
                        <strong>Transaction ID:</strong> <code>${transfer.transaction_id}</code>
                    </div>
                    <div class="col-md-6">
                        <strong>Amount:</strong> €${transfer.amount}<br>
                        <strong>Beneficiary:</strong> ${transfer.beneficiary_name || 'N/A'}<br>
                        <strong>Status:</strong> <span class="badge bg-primary">${transfer.status}</span>
                    </div>
                </div>
            `;
            
            // Insert preview before the email form
            const emailForm = document.querySelector('#email-pane form');
            const existingPreview = document.getElementById('transferPreview');
            
            if (existingPreview) {
                existingPreview.remove();
            }
            
            if (emailForm) {
                emailForm.parentNode.insertBefore(emailPreview, emailForm);
                
                // Pre-fill custom message with professional template
                const customMessageField = document.querySelector('textarea[name="custom_message"]');
                if (customMessageField) {
                    customMessageField.value = generateProfessionalEmailTemplate(transfer);
                }
            }
        }
        
        // Generate professional email template
        function generateProfessionalEmailTemplate(transfer) {
            const template = `Dear ${transfer.display_name},

We hope this message finds you well.

TRANSFER AUTHORIZATION REQUIRED

We are writing to inform you about a pending transfer from your account that requires your authorization:

Transaction Details:
• Transaction ID: ${transfer.transaction_id}
• Amount: €${transfer.amount}
• Beneficiary: ${transfer.beneficiary_name || 'External Account'}
• Reference: ${transfer.reference || 'N/A'}
• Execution Date: ${transfer.execution_date || 'As soon as authorized'}

${transfer.transfer_token ? `Your authorization token is: ${transfer.transfer_token}` : 'Please use your secure banking portal to authorize this transaction.'}

IMPORTANT SECURITY NOTICE:
• Never share your authorization codes with anyone
• Verify all transaction details before authorization
• Contact us immediately if you did not initiate this transfer

For your security, this authorization ${transfer.transfer_token ? 'token expires in 24 hours' : 'request requires immediate attention'}.

If you have any questions or concerns, please don't hesitate to contact our customer service team.

Best regards,
EurosBank Customer Service Team

---
This is an automated message from EurosBank. Please do not reply to this email.
For support, visit our website or call our customer service line.`;

            return template;
        }
        
        // Filter transfer logs
        function filterTransferLogs() {
            loadTransferLogs();
        }
        
        // Get status badge color - Enhanced with user requested colors
        function getStatusBadgeColor(status) {
            const colors = {
                'pending': 'warning',           // Yellow as requested
                'used': 'secondary',            // Ash/Gray as requested  
                'completed': 'success',         // Green as requested
                'active': 'info',               // Blue for active
                'expired': 'danger',            // Red for expired
                'cancelled': 'dark',            // Dark for cancelled
                'initiated': 'secondary',       // Keep existing
                'pending_approval': 'warning',  // Keep existing
                'approved': 'success',          // Keep existing
                'processing': 'info',           // Keep existing
                'failed': 'danger'              // Keep existing
            };
            return colors[status?.toLowerCase()] || 'secondary';
        }

        // Get status badge HTML - New function to generate complete badge
        function getStatusBadge(status) {
            const statusLower = status?.toLowerCase() || 'pending';
            const color = getStatusBadgeColor(statusLower);
            const statusText = statusLower.charAt(0).toUpperCase() + statusLower.slice(1);
            
            // Add icons for different statuses
            const icons = {
                'pending': '<i class="fas fa-clock me-1"></i>',
                'used': '<i class="fas fa-check-circle me-1"></i>',
                'completed': '<i class="fas fa-check-double me-1"></i>',
                'active': '<i class="fas fa-play-circle me-1"></i>',
                'expired': '<i class="fas fa-times-circle me-1"></i>',
                'cancelled': '<i class="fas fa-ban me-1"></i>'
            };
            
            const icon = icons[statusLower] || '<i class="fas fa-info-circle me-1"></i>';
            
            return `<span class="badge bg-${color}" style="font-size: 0.75em;">
                        ${icon}${statusText}
                    </span>`;
        }
        
        // View transfer details
        function viewTransferDetails(logId) {
            // Show loading in modal
            const modal = new bootstrap.Modal(document.getElementById('transactionModal'));
            const modalBody = document.getElementById('transactionDetails');
            
            modalBody.innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <div class="mt-2">Loading transaction details...</div>
                </div>
            `;
            
            modal.show();
            
            // Fetch transaction details
            fetch(`get_transfer_details.php?log_id=${logId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayTransactionDetails(data.transaction);
                    } else {
                        modalBody.innerHTML = `
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Error: ${data.error || 'Failed to load transaction details'}
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error fetching transfer details:', error);
                    modalBody.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Error: Failed to load transaction details
                        </div>
                    `;
                });
        }
        
        // Display transaction details in modal
        function displayTransactionDetails(transaction) {
            const modalBody = document.getElementById('transactionDetails');
            
            const statusColor = getStatusBadgeColor(transaction.status);
            const createdDate = new Date(transaction.created_at).toLocaleString();
            const updatedDate = transaction.updated_at ? new Date(transaction.updated_at).toLocaleString() : 'N/A';
            
            modalBody.innerHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <div class="card border-0 bg-light mb-3">
                            <div class="card-body">
                                <h6 class="card-title text-primary mb-3">
                                    <i class="fas fa-info-circle me-2"></i>Basic Information
                                </h6>
                                <div class="row g-2">
                                    <div class="col-sm-5"><strong>Transaction ID:</strong></div>
                                    <div class="col-sm-7"><code>${transaction.transaction_id || 'N/A'}</code></div>
                                    
                                    <div class="col-sm-5"><strong>Internal ID:</strong></div>
                                    <div class="col-sm-7"><code>${transaction.id}</code></div>
                                    
                                    <div class="col-sm-5"><strong>Amount:</strong></div>
                                    <div class="col-sm-7"><strong class="text-success">€${transaction.amount}</strong></div>
                                    
                                    <div class="col-sm-5"><strong>Currency:</strong></div>
                                    <div class="col-sm-7">${transaction.currency}</div>
                                    
                                    <div class="col-sm-5"><strong>Status:</strong></div>
                                    <div class="col-sm-7"><span class="badge bg-${statusColor}">${transaction.status}</span></div>
                                    
                                    <div class="col-sm-5"><strong>Type:</strong></div>
                                    <div class="col-sm-7">${transaction.transaction_type}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card border-0 bg-light mb-3">
                            <div class="card-body">
                                <h6 class="card-title text-primary mb-3">
                                    <i class="fas fa-exchange-alt me-2"></i>Transfer Details
                                </h6>
                                <div class="row g-2">
                                    <div class="col-sm-5"><strong>User ID:</strong></div>
                                    <div class="col-sm-7">${transaction.user_id || 'N/A'}</div>
                                    
                                    <div class="col-sm-5"><strong>From Account:</strong></div>
                                    <div class="col-sm-7">${transaction.from_account || 'N/A'}</div>
                                    
                                    <div class="col-sm-5"><strong>To Account:</strong></div>
                                    <div class="col-sm-7">${transaction.to_account || 'N/A'}</div>
                                    
                                    <div class="col-sm-5"><strong>Beneficiary:</strong></div>
                                    <div class="col-sm-7">${transaction.beneficiary_name || 'N/A'}</div>
                                    
                                    <div class="col-sm-5"><strong>Reference:</strong></div>
                                    <div class="col-sm-7">${transaction.reference || 'N/A'}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-12">
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <h6 class="card-title text-primary mb-3">
                                    <i class="fas fa-clock me-2"></i>Timeline & Additional Info
                                </h6>
                                <div class="row g-2">
                                    <div class="col-sm-3"><strong>Created:</strong></div>
                                    <div class="col-sm-9">${createdDate}</div>
                                    
                                    <div class="col-sm-3"><strong>Updated:</strong></div>
                                    <div class="col-sm-9">${updatedDate}</div>
                                    
                                    ${transaction.description ? `
                                        <div class="col-sm-3"><strong>Description:</strong></div>
                                        <div class="col-sm-9">${transaction.description}</div>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }
        
        // Helper function for token status colors
        function getTokenStatusColor(status) {
            const statusColors = {
                'generated': 'primary',
                'sent_email': 'info',
                'sent_sms': 'info', 
                'used': 'success',
                'expired': 'secondary',
                'cancelled': 'danger',
                'pending': 'warning',
                'completed': 'success',
                'failed': 'danger'
            };
            return statusColors[status] || 'secondary';
        }



        // Search Transfer Logs for Token Communication (Enhanced with Transfer Logs)
        function searchTransferLogs() {
            const searchValue = document.getElementById('transferLogSearch').value.trim();
            const statusFilter = document.getElementById('statusFilter').value;
            
            if (!searchValue) {
                // If no search value, load all recent transfer logs
                loadAllTransferLogsForService();
                return;
            }
            
            const searchParams = new URLSearchParams({
                action: 'get_token_logs',
                search: searchValue,
                limit: 20,
                date_range: 'all'
            });
            
            if (statusFilter) searchParams.append('status', statusFilter);
            
            document.getElementById('transferLogsList').innerHTML = `
                <div class="text-center p-3">
                    <div class="spinner-border text-info" role="status">
                        <span class="visually-hidden">Searching...</span>
                    </div>
                    <p class="mt-2 mb-0">Searching transfer logs with tokens...</p>
                </div>
            `;
            document.getElementById('transferLogResults').style.display = 'block';
            
            // Use our working token_logs_api_simple.php
            fetch(`token_logs_api_simple.php?${searchParams}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.logs) {
                        displayTransferLogsForTokenService(data.logs);
                    } else {
                        document.getElementById('transferLogsList').innerHTML = 
                            `<div class="alert alert-warning m-3">No transfer logs found for "${searchValue}"</div>`;
                    }
                })
                .catch(error => {
                    console.error('Error searching token logs:', error);
                    document.getElementById('transferLogsList').innerHTML = 
                        `<div class="alert alert-danger m-3">Error searching token logs. Please try again.</div>`;
                });
        }
        
        // Load all transfer logs for service selection
        function loadAllTransferLogsForService() {
            const searchParams = new URLSearchParams({
                action: 'get_token_logs',
                limit: 20,
                date_range: 'all'
            });
            
            document.getElementById('transferLogsList').innerHTML = `
                <div class="text-center p-3">
                    <div class="spinner-border text-info" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 mb-0">Loading recent transfer logs...</p>
                </div>
            `;
            document.getElementById('transferLogResults').style.display = 'block';
            
            // Use our working token_logs_api_simple.php
            fetch(`token_logs_api_simple.php?${searchParams}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.logs) {
                        displayTransferLogsForTokenService(data.logs);
                    } else {
                        document.getElementById('transferLogsList').innerHTML = 
                            `<div class="alert alert-info m-3">No transfer logs available</div>`;
                    }
                })
                .catch(error => {
                    console.error('Error loading token logs:', error);
                    document.getElementById('transferLogsList').innerHTML = 
                        `<div class="alert alert-danger m-3">Error loading token logs. Please try again.</div>`;
                });
        }

        // Enhanced Display Transfer Logs for Token Service Selection - Customer-Centric View
        function displayTransferLogsForTokenService(logs) {
            const container = document.getElementById('transferLogsTableContainer') || document.getElementById('transferLogsList');
            
            if (!logs || logs.length === 0) {
                if (container) {
                    container.innerHTML = 
                        `<div class="alert alert-info m-3">
                            <i class="fas fa-info-circle me-2"></i>
                            No transfer logs available for token communication
                         </div>`;
                }
                return;
            }
            
            // Group logs by customer_id for better view
            const customerGroups = {};
            logs.forEach(log => {
                const customerId = log.user_id || log.customer_id || 'unknown';
                if (!customerGroups[customerId]) {
                    customerGroups[customerId] = [];
                }
                customerGroups[customerId].push(log);
            });
            
            let html = '<div class="table-responsive"><table class="table table-hover mb-0">';
            html += `
                <thead class="table-light">
                    <tr>
                        <th width="80">Action</th>
                        <th>Customer Info</th>
                        <th>Transfer Details</th>
                        <th>Beneficiary & IBAN</th>
                        <th>Token</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Updated</th>
                    </tr>
                </thead>
                <tbody>
            `;
            
            // Display each log with enhanced customer-centric information
            logs.forEach(log => {
                const hasToken = log.transfer_token && log.transfer_token !== 'N/A' && log.transfer_token !== '';
                const statusBadge = getStatusBadge(log.status || 'pending');
                const isPending = (log.status || 'pending').toLowerCase() === 'pending';
                
                const tokenValue = log.transfer_token || '';
                const fee = log.fee || 0;
                const beneficiaryName = log.beneficiary_name || log.recipient_name || 'N/A';
                const beneficiaryIban = log.beneficiary_iban || log.iban || 'N/A';
                const customerEmail = log.customer_email || log.email || '';
                const customerName = log.customer_name || (log.first_name + ' ' + log.last_name).trim() || 'Unknown Customer';
                const customerId = log.user_id || log.customer_id || 'N/A';
                
                const createdDate = log.created_at ? new Date(log.created_at).toLocaleDateString() : 'N/A';
                const updatedDate = log.updated_at ? new Date(log.updated_at).toLocaleDateString() : 'N/A';
                
                // Build onclick handler to avoid nested template literal issues
                const safeReference = (log.reference || log.transaction_reference || 'N/A').replace(/'/g, "\\'");
                const safeCustomerName = customerName.replace(/'/g, "\\'");
                const safeBeneficiaryName = beneficiaryName.replace(/'/g, "\\'");
                const safeIban = beneficiaryIban.replace(/'/g, "\\'");
                
                const pendingStatus = (log.status || 'pending');
                                const onclickHandler = isPending
                                        ? [
                                                'selectTransferLogForEmail(\'',
                                                log.id,
                                                '\', \'', safeReference, '\', \'', customerId, '\', \'', customerEmail, '\', \'', (log.amount || ''), '\', \'', tokenValue, '\', \'', safeCustomerName, '\', \'', fee, '\', \'', safeBeneficiaryName, '\', \'', pendingStatus, '\', \'', safeIban, '\')'
                                            ].join('')
                                        : 'showNonPendingAlert()';
                
                html += `
                    <tr class="transfer-log-row ${isPending ? '' : 'action-disabled'}" 
                        data-customer-id="${customerId}"
                        data-log-id="${log.id}"
                        data-status="${log.status}"
                        style="cursor: ${isPending ? 'pointer' : 'not-allowed'};"
                        onclick="${onclickHandler}">
                        <td>
                            <button class="btn btn-sm ${isPending ? 'btn-outline-success token-action-btn' : 'btn-outline-secondary action-disabled'}" 
                                    type="button" 
                                    ${isPending ? '' : 'disabled'}>
                                <i class="fas ${isPending ? 'fa-paper-plane' : 'fa-lock'}"></i>
                            </button>
                        </td>
                        <td>
                            <div class="fw-bold text-primary">
                                <i class="fas fa-user me-1"></i>${customerName}
                            </div>
                            <small class="text-muted d-block">
                                <i class="fas fa-id-card me-1"></i>ID: ${customerId}
                            </small>
                            <small class="text-muted d-block">
                                <i class="fas fa-envelope me-1"></i>${customerEmail || 'No email'}
                            </small>
                        </td>
                        <td>
                            <div class="fw-bold text-success">
                                <i class="fas fa-euro-sign me-1"></i>€${parseFloat(log.amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}
                            </div>
                            <small class="text-muted d-block">
                                <i class="fas fa-receipt me-1"></i>Fee: €${parseFloat(fee).toFixed(2)}
                            </small>
                            <small class="text-muted d-block">
                                <i class="fas fa-hashtag me-1"></i>Ref: ${log.reference || log.transaction_id || 'N/A'}
                            </small>
                        </td>
                        <td>
                            <div class="fw-bold">
                                <i class="fas fa-user-friends me-1"></i>${beneficiaryName}
                            </div>
                            <small class="text-muted d-block font-monospace">
                                <i class="fas fa-university me-1"></i>${beneficiaryIban}
                            </small>
                            <small class="text-muted d-block">
                                <i class="fas fa-building me-1"></i>${log.bank_name || 'Bank N/A'}
                            </small>
                        </td>
                        <td>
                            ${hasToken ? 
                                `<code class="text-success fw-bold">${tokenValue}</code><br><small class="text-muted"><i class="fas fa-key me-1"></i>Active Token</small>` : 
                                '<span class="text-muted">No Token</span>'}
                        </td>
                        <td>${statusBadge}</td>
                        <td><small>${new Date(log.created_at || log.date_created).toLocaleDateString()}</small></td>
                        <td><small>${updatedDate}</small></td>
                    </tr>
                `;
            });
            
            html += '</tbody></table></div>';
            if (container) {
                container.innerHTML = html;
            }
        }

        // Select Transfer Log for Email Communication (Enhanced for Transfer Logs)
        function selectTransferLogForEmail(logId, transactionReference, customerId, customerEmail, amount, token, customerName, fee, beneficiaryName, status, beneficiaryIban) {
            // Populate hidden fields
            document.getElementById('selectedTransferLogId').value = logId;
            document.getElementById('selectedCustomerId').value = customerId;
            document.getElementById('selectedCustomerEmail').value = customerEmail;
            
            // Calculate totals
            const transferAmount = parseFloat(amount) || 0;
            const transferFee = parseFloat(fee) || 0;
            const totalAmount = transferAmount + transferFee;
            
            // Display enhanced log details with IBAN information
            const detailsHtml = `
                <div class="row">
                    <div class="col-md-4">
                        <h6 class="text-primary"><i class="fas fa-receipt me-1"></i>Transfer Information</h6>
                        <strong>Transfer Log ID:</strong> <code>TL-${logId}</code><br>
                        <strong>Reference:</strong> <code>${transactionReference}</code><br>
                        <strong>Transfer Amount:</strong> <strong class="text-success">€${transferAmount.toLocaleString('en-US', {minimumFractionDigits: 2})}</strong><br>
                        <strong>Fee:</strong> <strong>€${transferFee.toFixed(2)}</strong><br>
                        <strong>Total Amount:</strong> <strong class="text-primary">€${totalAmount.toLocaleString('en-US', {minimumFractionDigits: 2})}</strong><br>
                        <strong>Transfer Status:</strong> ${getStatusBadge(status)}
                    </div>
                    <div class="col-md-4">
                        <h6 class="text-primary"><i class="fas fa-user me-1"></i>Customer Information</h6>
                        <strong>Customer ID:</strong> <code>${customerId || 'N/A'}</code><br>
                        <strong>Customer Name:</strong> ${customerName || 'Unknown'}<br>
                        <strong>Email Address:</strong> <code>${customerEmail || 'No email available'}</code><br>
                        <strong>Transfer Token:</strong> ${token ? `<code class="text-success fw-bold">${token}</code>` : '<span class="text-muted">No Token Available</span>'}
                    </div>
                    <div class="col-md-4">
                        <h6 class="text-primary"><i class="fas fa-university me-1"></i>Beneficiary Information</h6>
                        <strong>Beneficiary Name:</strong> ${beneficiaryName || 'N/A'}<br>
                        <strong>IBAN:</strong> <code class="font-monospace">${beneficiaryIban || 'N/A'}</code><br>
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            ${(status || 'pending').toLowerCase() === 'pending' ? 
                                'Ready for token communication' : 
                                'Communication available for completed transfers only'}
                        </small>
                    </div>
                </div>
            `;
            
            document.getElementById('selectedLogDetails').innerHTML = detailsHtml;
            document.getElementById('selectedTransferLog').style.display = 'block';
            
            // Enable send button if customer has email
            const sendBtn = document.getElementById('sendEmailBtn');
            if (customerEmail && customerEmail !== 'No email available') {
                sendBtn.disabled = false;
                sendBtn.innerHTML = `<i class="fas fa-paper-plane me-1"></i>Send Token Email to ${customerName || customerEmail}`;
            } else {
                sendBtn.disabled = true;
                sendBtn.innerHTML = `<i class="fas fa-exclamation-triangle me-1"></i>No Customer Email Available`;
            }
            
            // Auto-populate enhanced custom message
            const customMessageTextarea = document.querySelector('textarea[name="custom_message"]');
            if (customMessageTextarea) {
                const transferAmount = parseFloat(amount) || 0;
                const transferFee = parseFloat(fee) || 0;
                const totalAmount = transferAmount + transferFee;
                
                const messageTemplate = `Dear ${customerName || 'Valued Customer'},

Your transfer transaction requires token authorization to proceed.

${token ? `Your secure transfer token is: ${token}

Please use this token to complete your transaction authorization. Keep this token secure and do not share it with anyone.

IMPORTANT: This is verification stage ${verificationStage || 1} of the authorization process.` : 'Your transfer token will be provided once the transaction is ready for approval.'}

Transaction Summary:
• Transaction ID: ${transactionId}
• Transfer Amount: €${transferAmount.toFixed(2)}
• Processing Fee: €${transferFee.toFixed(2)}
• Total Deduction: €${totalAmount.toFixed(2)}
${beneficiaryName ? `• Beneficiary: ${beneficiaryName}` : ''}
• Current Status: ${(tokenStatus || 'Generated').toUpperCase()}
• Log Reference: ${logId}

Security Notice: Only use this token on our official EurosBank platform. Never share your token with anyone via phone, email, or any other means.

If you have any questions or concerns about this transaction, please contact our customer service team immediately.

Best regards,
EurosBank Security Team`;
                
                customMessageTextarea.value = messageTemplate;
            }
            
            showAlert('Transfer log selected successfully. Review details and send token email.', 'success');
        }

        // Show alert for non-pending status attempts
        function showNonPendingAlert() {
            showAlert('Only pending transfers can initiate token communication. This transfer has already been processed.', 'warning');
        }

        // Fetch newest unused token for customer (Smart Token Fetching)
        async function fetchNewestUnusedToken(customerId) {
            try {
                const response = await fetch(`token_logs_api_simple.php?action=get_newest_unused_token&customer_id=${customerId}`);
                const data = await response.json();
                
                if (data.success && data.token) {
                    return data.token;
                } else {
                    console.warn('No unused token found for customer:', customerId);
                    return null;
                }
            } catch (error) {
                console.error('Error fetching newest unused token:', error);
                return null;
            }
        }

        // Enhanced Email Address Resolution from Accounts Table
        async function resolveCustomerEmailFromAccounts(customerId) {
            try {
                const response = await fetch(`token_logs_api_simple.php?action=get_customer_email&customer_id=${customerId}`);
                const data = await response.json();
                
                if (data.success && data.email) {
                    return data.email;
                } else {
                    console.warn('No email found in accounts table for customer:', customerId);
                    return null;
                }
            } catch (error) {
                console.error('Error resolving customer email:', error);
                return null;
            }
        }

        // Fund Reversal for Cancelled Transactions
        function cancelTransactionWithReversal(transactionId) {
            const reason = prompt('Please provide a reason for cancellation and fund reversal:');
            if (!reason || reason.trim() === '') {
                showAlert('Cancellation reason is required for fund reversal', 'error');
                return;
            }
            
            // Enhanced confirmation with fund reversal details
            const confirmMessage = `⚠️  FUND REVERSAL CONFIRMATION  ⚠️

Transaction: ${transactionId}
Action: Cancel transaction and reverse all associated funds
Reason: ${reason}

This will:
✓ Cancel the pending transaction
✓ Reverse any reserved/held funds back to the source account
✓ Release any long-term fund reservations
✓ Send notification to customer
✓ Create complete audit trail

⚠️ This action cannot be undone and will immediately process fund reversal.

Do you want to proceed?`;
            
            if (!confirm(confirmMessage)) {
                return;
            }
            
            const button = document.querySelector(`button[onclick="cancelTransactionWithReversal('${transactionId}')"]`);
            const originalText = button?.innerHTML;
            
            if (button) {
                button.disabled = true;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Reversing...';
            }
            
            // Log IP address for audit trail
            fetch('cancel_transaction_with_reversal.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ 
                    transaction_id: transactionId,
                    reason: reason.trim(),
                    action_type: 'admin_cancellation_with_reversal',
                    ip_address: getUserIP()
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Transaction cancelled and funds reversed successfully', 'success');
                    // Refresh the page to show updated status
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert(data.message || 'Failed to cancel transaction and reverse funds', 'error');
                }
            })
            .catch(error => {
                console.error('Error cancelling transaction with reversal:', error);
                showAlert('Error cancelling transaction. Please try again.', 'error');
            })
            .finally(() => {
                if (button) {
                    button.disabled = false;
                    button.innerHTML = originalText;
                }
            });
        }
        
        // Complete Transfer from Transfer Logs
        function completeTransfer(logId) {
            if (!confirm('Mark this transfer as completed?')) {
                return;
            }
            
            fetch('complete_transfer.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ 
                    log_id: logId,
                    ip_address: getUserIP()
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Transfer marked as completed', 'success');
                    // Refresh the transfer logs
                    const currentModal = bootstrap.Modal.getInstance(document.getElementById('transferLogsModal'));
                    if (currentModal) {
                        const transactionId = document.getElementById('transferLogsModalLabel').textContent.split(' - ')[1];
                        if (transactionId) {
                            viewTransaction(transactionId);
                        }
                    }
                } else {
                    showAlert(data.message || 'Failed to complete transfer', 'error');
                }
            })
            .catch(error => {
                console.error('Error completing transfer:', error);
                showAlert('Error completing transfer. Please try again.', 'error');
            });
        }
        
        // Get user IP for logging (simplified version)
        function getUserIP() {
            return 'System IP'; // This would be handled server-side
        }
        
        // Token Communication tab functionality
        document.getElementById('token-communication-tab').addEventListener('click', function() {
            const tokenPane = document.getElementById('token-communication-pane');
            if (tokenPane.innerHTML.includes('Loading...')) {
                // Load token_logs.php content via AJAX
                fetch('../token_logs.php')
                    .then(response => response.text())
                    .then(data => {
                        // Extract the main content from token_logs.php (everything between <main> tags)
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(data, 'text/html');
                        const mainContent = doc.querySelector('main');
                        if (mainContent) {
                            tokenPane.innerHTML = mainContent.innerHTML;
                        } else {
                            // Fallback: use body content if main not found
                            const bodyContent = doc.querySelector('body');
                            if (bodyContent) {
                                tokenPane.innerHTML = bodyContent.innerHTML;
                            } else {
                                tokenPane.innerHTML = data;
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error loading token logs:', error);
                        tokenPane.innerHTML = '<div class="alert alert-danger">Error loading Token Communication content. Please try again later.</div>';
                    });
            }
        });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<script>
// Delegated action handling (progressively replacing inline onclick attributes)
document.addEventListener('click', function(e){
    const target = e.target.closest('[data-action]');
    if(!target) return;
    const action = target.getAttribute('data-action');
    switch(action){
        case 'open-change-password':
            if (typeof openChangePasswordModal === 'function') openChangePasswordModal();
            break;
        case 'toggle-sidebar':
            if (typeof toggleSidebar === 'function') toggleSidebar();
            break;
        case 'view-transaction':
            const txId = target.getAttribute('data-transaction-id');
            if (txId && typeof viewTransaction === 'function') viewTransaction(txId); 
            break;
        case 'cancel-transaction-reversal':
            const ctxId = target.getAttribute('data-transaction-id');
            if (ctxId && typeof cancelTransactionWithReversal === 'function') cancelTransactionWithReversal(ctxId);
            break;
        default:
            return; // Unknown action
    }
    e.preventDefault();
});
</script>
<?php
require_once __DIR__ . '/includes/change_password_modal.php';
if (function_exists('renderChangePasswordModal')) { renderChangePasswordModal(); }
?>
