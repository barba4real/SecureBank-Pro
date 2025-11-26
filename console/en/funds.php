<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

// Create tables if they don't exist
try {
    // Bank liquidity table for reserves management
    $conn->query("CREATE TABLE IF NOT EXISTS bank_liquidity (
        id INT AUTO_INCREMENT PRIMARY KEY,
        liquidity_id VARCHAR(20) UNIQUE NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        source ENUM('deposit', 'loan_repayment', 'investment', 'interbank', 'central_bank', 'loan_disbursement', 'admin_transfer') NOT NULL,
        purpose TEXT,
        status ENUM('active', 'pending', 'cancelled') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Fund transfers table
    $conn->query("CREATE TABLE IF NOT EXISTS fund_transfers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transfer_id VARCHAR(20) UNIQUE NOT NULL,
        from_account VARCHAR(50),
        to_account VARCHAR(50) NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        transfer_type ENUM('internal', 'wire', 'swift', 'sepa', 'ach') NOT NULL,
        status ENUM('pending', 'processing', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
        reference VARCHAR(100),
        description TEXT,
        fees DECIMAL(10,2) DEFAULT 0,
        processed_by VARCHAR(100),
        processed_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Add fees column if it doesn't exist
    $conn->query("ALTER TABLE fund_transfers ADD COLUMN IF NOT EXISTS fees DECIMAL(10,2) DEFAULT 0");
    
    // Investment portfolio table
    $conn->query("CREATE TABLE IF NOT EXISTS bank_investments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        investment_id VARCHAR(20) UNIQUE NOT NULL,
        investment_type ENUM('bonds', 'stocks', 'treasury', 'money_market', 'real_estate') NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        current_value DECIMAL(15,2) NOT NULL,
        return_rate DECIMAL(5,2),
        maturity_date DATE,
        risk_level ENUM('low', 'medium', 'high') DEFAULT 'medium',
        status ENUM('active', 'matured', 'sold') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {
    // Continue if table creation fails
}

// Handle success message from redirect
if (isset($_GET['success'])) {
    $success = $_GET['success'];
    // Clear the URL parameter to prevent persistent message
    echo '<script>if (window.history.replaceState) { window.history.replaceState(null, null, window.location.pathname); }</script>';
}

// Handle fund operations
if ($_POST && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    try {
        if ($action === 'add_liquidity') {
            $amount = floatval($_POST['amount']);
            $source = $_POST['source'];
            $purpose = $conn->real_escape_string($_POST['purpose']);
            $liquidity_id = 'LIQ_' . bin2hex(random_bytes(8));
            
            $stmt = $conn->prepare("INSERT INTO bank_liquidity (liquidity_id, amount, source, purpose, status, created_at) VALUES (?, ?, ?, ?, 'active', NOW())");
            $stmt->bind_param("sdss", $liquidity_id, $amount, $source, $purpose);
            $stmt->execute();
            $success = "€" . number_format($amount, 2) . " added to bank liquidity reserves";
            
        } elseif ($action === 'create_transfer') {
            $transfer_id = 'TXN_' . bin2hex(random_bytes(8));
            $from_account = $conn->real_escape_string($_POST['from_account']);
            $to_account = $conn->real_escape_string($_POST['to_account']);
            $amount = floatval($_POST['amount']);
            $transfer_type = $_POST['transfer_type'];
            $description = $conn->real_escape_string($_POST['description']);
            $fees = floatval($_POST['fees'] ?? 0);
            
            // Check transfer limits based on admin level
            $max_limit = isSuperAdmin() ? 1000000 : 120000; // €120K for admin, unlimited for super admin
            if ($amount > $max_limit) {
                $error = "Transfer amount exceeds your limit of €" . number_format($max_limit, 2);
            } else {
                $conn->begin_transaction();
                try {
                    // Insert transfer record
                    $stmt = $conn->prepare("INSERT INTO fund_transfers (transfer_id, from_account, to_account, amount, transfer_type, description, fees, processed_by, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'completed', NOW())");
                    $stmt->bind_param("sssdssds", $transfer_id, $from_account, $to_account, $amount, $transfer_type, $description, $fees, getAdminName());
                    $stmt->execute();
                    
                    // Update account balances if accounts exist
                    if (!empty($from_account)) {
                        $stmt = $conn->prepare("UPDATE accounts SET balance = balance - ? WHERE account_number = ? OR user_id = ? OR iban LIKE ?");
                        $iban_search = '%' . $from_account . '%';
                        $stmt->bind_param("dsss", $amount, $from_account, $from_account, $iban_search);
                        $stmt->execute();
                        if ($stmt->affected_rows == 0) {
                            throw new Exception("Source account not found: $from_account");
                        }
                    }
                    
                    if ($to_account === 'BANK_RESERVES') {
                        // Add to bank reserves
                        $liquidity_id = 'LIQ_' . bin2hex(random_bytes(8));
                        $stmt = $conn->prepare("INSERT INTO bank_liquidity (liquidity_id, amount, source, purpose, status) VALUES (?, ?, 'admin_transfer', 'Transfer to reserves', 'active')");
                        $stmt->bind_param('sd', $liquidity_id, $amount);
                        $stmt->execute();
                    } else {
                        $stmt = $conn->prepare("UPDATE accounts SET balance = balance + ? WHERE account_number = ? OR user_id = ? OR iban LIKE ?");
                        $iban_search = '%' . $to_account . '%';
                        $stmt->bind_param("dsss", $amount, $to_account, $to_account, $iban_search);
                        $stmt->execute();
                        if ($stmt->affected_rows == 0) {
                            throw new Exception("Destination account not found: $to_account");
                        }
                    }
                    
                    $conn->commit();
                    $success = "Transfer of €" . number_format($amount, 2) . " completed successfully";
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = "Transfer failed: " . $e->getMessage();
                }
            }
            
        } elseif ($action === 'process_transfer') {
            $transfer_id = $_POST['transfer_id'];
            $new_status = $_POST['status'];
            $stmt = $conn->prepare("UPDATE fund_transfers SET status = ?, processed_by = ?, processed_at = NOW() WHERE transfer_id = ?");
            $stmt->bind_param("sss", $new_status, getAdminName(), $transfer_id);
            $stmt->execute();
            $success = "Transfer $new_status successfully";
            
        } elseif ($action === 'delete_transfer') {
            $transfer_id = $_POST['transfer_id'];
            $stmt = $conn->prepare("DELETE FROM fund_transfers WHERE transfer_id = ?");
            $stmt->bind_param("s", $transfer_id);
            $stmt->execute();
            $success = "Transfer deleted successfully";
            
        } elseif ($action === 'add_investment') {
            $investment_id = 'INV_' . bin2hex(random_bytes(8));
            $investment_type = $_POST['investment_type'];
            $amount = floatval($_POST['amount']);
            $return_rate = floatval($_POST['return_rate']);
            $risk_level = $_POST['risk_level'];
            $maturity_date = $_POST['maturity_date'] ?: NULL;
            
            // Only super admin can create investments over €500K
            if (!isSuperAdmin() && $amount > 500000) {
                $error = "Investment amount exceeds admin limit of €500,000";
            } else {
                $stmt = $conn->prepare("INSERT INTO bank_investments (investment_id, investment_type, amount, current_value, return_rate, maturity_date, risk_level, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param("ssdddss", $investment_id, $investment_type, $amount, $amount, $return_rate, $maturity_date, $risk_level);
                $stmt->execute();
                $success = "Investment of €" . number_format($amount, 2) . " in $investment_type created successfully";
            }
            
        } elseif ($action === 'fund_account') {
            $account_number = $conn->real_escape_string($_POST['account_number']);
            $amount = floatval($_POST['amount']);
            $description = $conn->real_escape_string($_POST['description']);
            
            // First check if account exists
            $stmt = $conn->prepare("SELECT account_id, balance, user_id FROM accounts WHERE account_number = ? OR account_id = ? OR user_id = ? OR account_number LIKE ?");
            $iban_search = '%' . $account_number . '%';
            $stmt->bind_param('ssss', $account_number, $account_number, $account_number, $iban_search);
            $stmt->execute();
            $result = $stmt->get_result();
            $account = $result->fetch_assoc();
            
            // If no account found, check if it's a valid user_id format and create user + account
            if (!$account && (preg_match('/^USR_[a-f0-9]{16}$/', $account_number) || preg_match('/^USR[A-NP-Z][A-F0-9]{7}$/', $account_number))) {
                // First check if user exists with old format
                $stmt = $conn->prepare("SELECT user_id, full_name FROM users WHERE user_id = ?");
                $stmt->bind_param('s', $account_number);
                $stmt->execute();
                $user_result = $stmt->get_result();
                
                if ($user = $user_result->fetch_assoc()) {
                    // User exists, create account
                    $new_account_id = 'ACC_' . bin2hex(random_bytes(8));
                    $new_account_number = str_pad(random_int(1000000000, 9999999999), 10, '0', STR_PAD_LEFT);
                    
                    $stmt = $conn->prepare("INSERT INTO accounts (account_id, user_id, account_number, account_type, balance, status, created_at) VALUES (?, ?, ?, 'personal', 0, 'active', NOW())");
                    $stmt->bind_param('sss', $new_account_id, $user['user_id'], $new_account_number);
                    $stmt->execute();
                    
                    $account = ['account_id' => $new_account_id, 'balance' => 0, 'user_id' => $user['user_id']];
                    $success_msg = "Account created and funded for user: " . $user['full_name'];
                } else {
                    $error = "User not found: $account_number";
                }
            }
            
            if ($account && !isset($error)) {
                // Check reserve balance
                $reserve_result = $conn->query("SELECT SUM(amount) as total FROM bank_liquidity WHERE status = 'active'");
                $reserve_balance = $reserve_result ? ($reserve_result->fetch_assoc()['total'] ?? 0) : 0;
                
                if ($amount > $reserve_balance) {
                    $error = "Insufficient reserve funds. Available: €" . number_format($reserve_balance, 2);
                } else {
                    // Update account balance
                    $new_balance = $account['balance'] + $amount;
                    $stmt = $conn->prepare("UPDATE accounts SET balance = ? WHERE account_id = ?");
                    $stmt->bind_param('ds', $new_balance, $account['account_id']);
                    $stmt->execute();
                    
                    // Deduct from reserves
                    $liquidity_id = 'LIQ_' . bin2hex(random_bytes(8));
                    $stmt = $conn->prepare("INSERT INTO bank_liquidity (liquidity_id, amount, source, purpose, status) VALUES (?, ?, 'admin_transfer', ?, 'active')");
                    $deduct_amount = -$amount;
                    $purpose = "Account funding: $account_number - $description";
                    $stmt->bind_param('sds', $liquidity_id, $deduct_amount, $purpose);
                    $stmt->execute();
                    
                    $success = (isset($success_msg) ? $success_msg . " - " : "") . "€" . number_format($amount, 2) . " funded successfully";
                }
            } elseif (!isset($error)) {
                $error = "Account not found: $account_number";
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get fund statistics
$stats = [
    'total_reserves' => 0, 'total_transfers' => 0, 'pending_transfers' => 0, 
    'total_investments' => 0, 'investment_value' => 0, 'transfer_volume' => 0
];

try {
    // Bank reserves
    $result = $conn->query("SELECT SUM(amount) as total FROM bank_liquidity WHERE status = 'active'");
    $stats['total_reserves'] = $result ? ($result->fetch_assoc()['total'] ?? 0) : 0;
    
    // Transfers
    $result = $conn->query("SELECT COUNT(*) as total FROM fund_transfers");
    $stats['total_transfers'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as pending FROM fund_transfers WHERE status IN ('pending', 'processing')");
    $stats['pending_transfers'] = $result ? $result->fetch_assoc()['pending'] : 0;
    
    $result = $conn->query("SELECT SUM(amount) as volume FROM fund_transfers WHERE status = 'completed'");
    $stats['transfer_volume'] = $result ? ($result->fetch_assoc()['volume'] ?? 0) : 0;
    
    // Investments
    $result = $conn->query("SELECT COUNT(*) as total FROM bank_investments WHERE status = 'active'");
    $stats['total_investments'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    $result = $conn->query("SELECT SUM(current_value) as value FROM bank_investments WHERE status = 'active'");
    $stats['investment_value'] = $result ? ($result->fetch_assoc()['value'] ?? 0) : 0;
} catch (Exception $e) {
    $db_error = $e->getMessage();
}

// Get recent transfers
$transfers = [];
try {
    $result = $conn->query("SELECT * FROM fund_transfers ORDER BY created_at DESC LIMIT 20");
    $transfers = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    $transfer_error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fund Management - EurosBanks Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
            <nav id="sidebar" class="col-md-2 d-md-block sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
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
                            <a class="nav-link" href="document_management.php">
                                <i class="fas fa-file-alt me-2"></i>Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="loans.php">
                                <i class="fas fa-hand-holding-usd me-2"></i>Loan Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="funds.php">
                                <i class="fas fa-money-bill-wave me-2"></i>Fund Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="token_logs.php">
                                <i class="fas fa-key me-2"></i>Token Logs
                            </a>
                        </li>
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
                        <li class="nav-item">
                            <a class="nav-link" href="audit_logs.php">
                                <i class="fas fa-history me-2"></i>Audit Logs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="database_manager.php">
                                <i class="fas fa-database me-2"></i>Database Manager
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
                            <i class="fas fa-money-bill-wave me-2 text-primary"></i>Fund Management
                        </h1>
                        <p class="text-muted mb-0">Bank liquidity, transfers, and investment portfolio management</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary d-md-none me-2" onclick="toggleSidebar()">
                            <i class="fas fa-bars"></i>
                        </button>
                        <?php if (isSuperAdmin()): ?>
                        <button class="btn btn-success btn-sm me-2" onclick="showLiquidityModal()">
                            <i class="fas fa-plus me-1"></i>Add Liquidity
                        </button>
                        <?php endif; ?>
                        <button class="btn btn-primary btn-sm me-2" onclick="showNewTransferModal()">
                            <i class="fas fa-exchange-alt me-1"></i>New Transfer
                        </button>
                        <button class="btn btn-info btn-sm me-2" onclick="showInvestmentModal()">
                            <i class="fas fa-chart-line me-1"></i>New Investment
                        </button>
                        <button class="btn btn-warning btn-sm me-2" onclick="showFundAccountModal()">
                            <i class="fas fa-piggy-bank me-1"></i>Fund Account
                        </button>
                        <button class="btn btn-secondary btn-sm">
                            <i class="fas fa-download me-1"></i>Export Report
                        </button>
                    </div>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <script>if (window.history.replaceState) { window.history.replaceState(null, null, window.location.pathname); }</script>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Fund Management Dashboard -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="card border-success">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h4 class="text-success mb-0">€<?= number_format($stats['total_reserves'], 0) ?></h4>
                                    <i class="fas fa-university text-success fa-2x"></i>
                                </div>
                                <p class="text-muted mb-0 small">Bank Reserves</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card border-primary">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="text-primary mb-0"><?= $stats['total_transfers'] ?></h3>
                                    <i class="fas fa-exchange-alt text-primary fa-2x"></i>
                                </div>
                                <p class="text-muted mb-0 small">Total Transfers</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card border-warning">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="text-warning mb-0"><?= $stats['pending_transfers'] ?></h3>
                                    <i class="fas fa-clock text-warning fa-2x"></i>
                                </div>
                                <p class="text-muted mb-0 small">Pending Transfers</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card border-info">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h4 class="text-info mb-0">€<?= number_format($stats['transfer_volume'], 0) ?></h4>
                                    <i class="fas fa-chart-bar text-info fa-2x"></i>
                                </div>
                                <p class="text-muted mb-0 small">Transfer Volume</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card border-secondary">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="text-secondary mb-0"><?= $stats['total_investments'] ?></h3>
                                    <i class="fas fa-chart-line text-secondary fa-2x"></i>
                                </div>
                                <p class="text-muted mb-0 small">Active Investments</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card border-dark">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h4 class="text-dark mb-0">€<?= number_format($stats['investment_value'], 0) ?></h4>
                                    <i class="fas fa-coins text-dark fa-2x"></i>
                                </div>
                                <p class="text-muted mb-0 small">Investment Value</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Transfers Table -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Recent Fund Transfers</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Transfer ID</th>
                                        <th>Type</th>
                                        <th>From → To</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Processed By</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($transfers)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-5">
                                            <i class="fas fa-exchange-alt fa-3x mb-3 d-block"></i>
                                            <h5>No transfers found</h5>
                                            <p class="mb-0">Fund transfers will appear here</p>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($transfers as $transfer): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($transfer['transfer_id']) ?></code></td>
                                        <td>
                                            <?php 
                                            $type_icons = [
                                                'internal' => ['fa-building', 'primary'],
                                                'wire' => ['fa-bolt', 'warning'],
                                                'swift' => ['fa-globe', 'info'],
                                                'sepa' => ['fa-euro-sign', 'success'],
                                                'ach' => ['fa-university', 'secondary']
                                            ];
                                            $icon_data = $type_icons[$transfer['transfer_type']] ?? ['fa-exchange-alt', 'dark'];
                                            ?>
                                            <i class="fas <?= $icon_data[0] ?> text-<?= $icon_data[1] ?> me-1"></i>
                                            <?= strtoupper($transfer['transfer_type']) ?>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?= htmlspecialchars($transfer['from_account'] ?: 'External') ?><br>
                                                <i class="fas fa-arrow-down"></i><br>
                                                <?= htmlspecialchars($transfer['to_account']) ?>
                                            </small>
                                        </td>
                                        <td><strong class="text-primary">€<?= number_format($transfer['amount'], 2) ?></strong></td>
                                        <td>
                                            <?php 
                                            $status_config = [
                                                'pending' => ['warning', 'clock'],
                                                'processing' => ['info', 'spinner'],
                                                'completed' => ['success', 'check-circle'],
                                                'failed' => ['danger', 'times-circle'],
                                                'cancelled' => ['secondary', 'ban']
                                            ];
                                            $config = $status_config[$transfer['status']] ?? ['secondary', 'question'];
                                            ?>
                                            <span class="badge bg-<?= $config[0] ?>">
                                                <i class="fas fa-<?= $config[1] ?> me-1"></i><?= ucfirst($transfer['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($transfer['processed_by'] ?: 'System') ?></td>
                                        <td><?= date('M j, Y H:i', strtotime($transfer['created_at'])) ?></td>
                                        <td>
                                            <div class="btn-group-vertical btn-group-sm">
                                                <button class="btn btn-outline-primary btn-sm" onclick="viewTransfer('<?= $transfer['transfer_id'] ?>')">
                                                    <i class="fas fa-eye me-1"></i>View
                                                </button>
                                                <?php if ($transfer['status'] === 'pending'): ?>
                                                <button class="btn btn-success btn-sm" onclick="processTransfer('<?= $transfer['transfer_id'] ?>', 'completed')">
                                                    <i class="fas fa-check me-1"></i>Complete
                                                </button>
                                                <button class="btn btn-danger btn-sm" onclick="processTransfer('<?= $transfer['transfer_id'] ?>', 'failed')">
                                                    <i class="fas fa-times me-1"></i>Fail
                                                </button>
                                                <?php endif; ?>
                                                <button class="btn btn-outline-danger btn-sm" onclick="deleteTransfer('<?= $transfer['transfer_id'] ?>')">
                                                    <i class="fas fa-trash me-1"></i>Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Add Liquidity Modal (Super Admin Only) -->
    <div class="modal fade" id="liquidityModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add Bank Liquidity</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_liquidity">
                        
                        <div class="mb-3">
                            <label class="form-label">Amount (€) *</label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="1" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Source *</label>
                            <select name="source" class="form-select" required>
                                <option value="">Select source...</option>
                                <option value="deposit">Customer Deposits</option>
                                <option value="loan_repayment">Loan Repayments</option>
                                <option value="investment">Investment Returns</option>
                                <option value="interbank">Interbank Transfer</option>
                                <option value="central_bank">Central Bank</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Purpose</label>
                            <textarea name="purpose" class="form-control" rows="3" placeholder="Purpose of liquidity addition"></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            This will add funds to the bank's liquidity reserves for loan disbursements and operations.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Liquidity</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- New Transfer Modal -->
    <div class="modal fade" id="transferModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-exchange-alt me-2"></i>New Fund Transfer</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_transfer">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Transfer Type *</label>
                                    <select name="transfer_type" class="form-select" required>
                                        <option value="">Select type...</option>
                                        <option value="internal">Internal Transfer</option>
                                        <option value="wire">Wire Transfer</option>
                                        <option value="swift">SWIFT Transfer</option>
                                        <option value="sepa">SEPA Transfer</option>
                                        <option value="ach">ACH Transfer</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Amount (€) *</label>
                                    <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
                                    <small class="text-muted">
                                        Limit: €<?= number_format(isSuperAdmin() ? 1000000 : 120000, 0) ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">From Account</label>
                                    <input type="text" name="from_account" class="form-control" placeholder="Source account" onblur="validateAccount(this, 'from')">
                                    <small class="text-muted" id="from-account-info"></small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">To Account *</label>
                                    <input type="text" name="to_account" class="form-control" placeholder="Destination account" required onblur="validateAccount(this, 'to')">
                                    <small class="text-muted" id="to-account-info"></small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control" rows="2" placeholder="Transfer description"></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Fees (€)</label>
                                    <input type="number" name="fees" class="form-control" step="0.01" min="0" value="0">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Transfer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- New Investment Modal -->
    <div class="modal fade" id="investmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-chart-line me-2"></i>New Investment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_investment">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Investment Type *</label>
                                    <select name="investment_type" class="form-select" required>
                                        <option value="">Select type...</option>
                                        <option value="bonds">Government Bonds</option>
                                        <option value="stocks">Stock Portfolio</option>
                                        <option value="treasury">Treasury Bills</option>
                                        <option value="money_market">Money Market</option>
                                        <option value="real_estate">Real Estate</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Amount (€) *</label>
                                    <input type="number" name="amount" class="form-control" step="0.01" min="1000" required>
                                    <small class="text-muted">
                                        <?= !isSuperAdmin() ? 'Admin limit: €500,000' : 'No limit for Super Admin' ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Expected Return Rate (%)</label>
                                    <input type="number" name="return_rate" class="form-control" step="0.01" min="0" max="50">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Risk Level</label>
                                    <select name="risk_level" class="form-select">
                                        <option value="low">Low Risk</option>
                                        <option value="medium" selected>Medium Risk</option>
                                        <option value="high">High Risk</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Maturity Date (Optional)</label>
                            <input type="date" name="maturity_date" class="form-control">
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Investment funds will be deducted from bank reserves. Ensure adequate liquidity for operations.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-info">Create Investment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Fund Account Modal -->
    <div class="modal fade" id="fundAccountModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="fas fa-piggy-bank me-2"></i>Fund Customer Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="fund_account">
                        
                        <div class="mb-3">
                            <label class="form-label">Account Number/ID *</label>
                            <input type="text" name="account_number" class="form-control" placeholder="Enter account number or account ID" required onblur="validateFundAccount(this)">
                            <small class="text-muted" id="fund-account-info">Enter the customer's account number or account ID</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Amount (€) *</label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
                            <small class="text-muted">Amount will be deducted from bank reserves</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description *</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Reason for funding" required></textarea>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Warning:</strong> This action will immediately add funds to the customer account and deduct from bank reserves. This is not a loan.
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Current Bank Reserves: <strong>€<?= number_format($stats['total_reserves'], 2) ?></strong>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Fund Account</button>
                    </div>
                </form>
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
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 40px rgba(31, 38, 135, 0.5);
        }
        
        .table {
            border-radius: 15px;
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
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .badge {
            font-weight: 500;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
        }
        
        .btn-group-vertical .btn {
            margin-bottom: 2px;
        }
    </style>
    
    <script>
        function showLiquidityModal() {
            const modal = new bootstrap.Modal(document.getElementById('liquidityModal'));
            modal.show();
        }
        
        function showNewTransferModal() {
            const modal = new bootstrap.Modal(document.getElementById('transferModal'));
            modal.show();
        }
        
        function showInvestmentModal() {
            const modal = new bootstrap.Modal(document.getElementById('investmentModal'));
            modal.show();
        }
        
        function showFundAccountModal() {
            const modal = new bootstrap.Modal(document.getElementById('fundAccountModal'));
            modal.show();
        }
        
        function viewTransfer(transferId) {
            fetch('get_transfer_details.php?transfer_id=' + transferId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showTransferModal(data.transfer);
                    } else {
                        alert('Error loading transfer details');
                    }
                });
        }
        
        function showTransferModal(transfer) {
            const modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.innerHTML = `
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Transfer Details - ${transfer.transfer_id}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Transfer Information</h6>
                                    <p><strong>Amount:</strong> €${parseFloat(transfer.amount).toLocaleString()}</p>
                                    <p><strong>Type:</strong> ${transfer.transfer_type.toUpperCase()}</p>
                                    <p><strong>Status:</strong> <span class="badge bg-${transfer.status === 'completed' ? 'success' : transfer.status === 'pending' ? 'warning' : 'danger'}">${transfer.status}</span></p>
                                    <p><strong>Created:</strong> ${new Date(transfer.created_at).toLocaleString()}</p>
                                    <p><strong>Processed By:</strong> ${transfer.processed_by || 'System'}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Account Details</h6>
                                    <p><strong>From:</strong> ${transfer.from_account || 'External'}</p>
                                    <p><strong>To:</strong> ${transfer.to_account}</p>
                                    <p><strong>Reference:</strong> ${transfer.reference || 'N/A'}</p>
                                    <p><strong>Description:</strong> ${transfer.description || 'N/A'}</p>
                                    <p><strong>Fees:</strong> €${parseFloat(transfer.fees || 0).toFixed(2)}</p>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            new bootstrap.Modal(modal).show();
        }
        
        function processTransfer(transferId, status) {
            const action = status === 'completed' ? 'complete' : 'fail';
            if (confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} transfer ${transferId}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="process_transfer">
                    <input type="hidden" name="transfer_id" value="${transferId}">
                    <input type="hidden" name="status" value="${status}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function deleteTransfer(transferId) {
            if (confirm(`Delete transfer ${transferId}? This action cannot be undone.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_transfer">
                    <input type="hidden" name="transfer_id" value="${transferId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('show');
        }
        
        function validateAccount(input, type) {
            const accountNumber = input.value.trim();
            const infoElement = document.getElementById(type + '-account-info');
            
            if (!accountNumber) {
                infoElement.textContent = '';
                return;
            }
            
            fetch('validate_account.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'account_number=' + encodeURIComponent(accountNumber)
            })
            .then(response => response.json())
            .then(data => {
                if (data.exists) {
                    infoElement.innerHTML = '<span class="text-success"><i class="fas fa-check"></i> ' + data.account_holder + ' (Balance: €' + data.balance + ')</span>';
                } else {
                    infoElement.innerHTML = '<span class="text-danger"><i class="fas fa-times"></i> Account not found</span>';
                }
            })
            .catch(() => {
                infoElement.innerHTML = '<span class="text-warning"><i class="fas fa-exclamation-triangle"></i> Validation error</span>';
            });
        }
        
        function validateFundAccount(input) {
            const accountNumber = input.value.trim();
            const infoElement = document.getElementById('fund-account-info');
            
            if (!accountNumber) {
                infoElement.innerHTML = 'Enter the customer\'s account number or account ID';
                infoElement.className = 'text-muted';
                return;
            }
            
            fetch('validate_account.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'account_number=' + encodeURIComponent(accountNumber)
            })
            .then(response => response.json())
            .then(data => {
                if (data.exists) {
                    infoElement.innerHTML = '<i class="fas fa-check"></i> ' + data.account_holder + ' (Balance: €' + data.balance + ')';
                    infoElement.className = 'text-success';
                } else {
                    infoElement.innerHTML = '<i class="fas fa-times"></i> Account not found';
                    infoElement.className = 'text-danger';
                }
            })
            .catch(() => {
                infoElement.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Validation error';
                infoElement.className = 'text-warning';
            });
        }
        
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert-dismissible');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
require_once __DIR__ . '/includes/change_password_modal.php';
if (function_exists('renderChangePasswordModal')) { renderChangePasswordModal(); }
?>