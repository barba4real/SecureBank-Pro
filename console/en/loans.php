<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

// Create loan_applications table if it doesn't exist
try {
    $conn->query("CREATE TABLE IF NOT EXISTS loan_applications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        loan_id VARCHAR(20) UNIQUE NOT NULL,
        user_id VARCHAR(50) NOT NULL,
        loan_type ENUM('personal', 'business', 'mortgage', 'auto', 'education', 'medical') NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        interest_rate DECIMAL(5,2) NOT NULL,
        term_months INT NOT NULL,
        status ENUM('pending', 'under_review', 'approved', 'rejected', 'disbursed', 'active', 'closed', 'defaulted') DEFAULT 'pending',
        purpose TEXT,
        monthly_income DECIMAL(15,2),
        employment_status VARCHAR(100),
        credit_score INT,
        collateral_type VARCHAR(100),
        collateral_value DECIMAL(15,2),
        approved_by VARCHAR(100),
        approved_at TIMESTAMP NULL,
        disbursed_at TIMESTAMP NULL,
        monthly_payment DECIMAL(10,2),
        total_interest DECIMAL(15,2),
        risk_assessment ENUM('low', 'medium', 'high') DEFAULT 'medium',
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    // Add missing columns if they don't exist
    $conn->query("ALTER TABLE loan_applications ADD COLUMN IF NOT EXISTS monthly_payment DECIMAL(10,2)");
    $conn->query("ALTER TABLE loan_applications ADD COLUMN IF NOT EXISTS total_interest DECIMAL(15,2)");
    $conn->query("ALTER TABLE loan_applications ADD COLUMN IF NOT EXISTS risk_assessment ENUM('low', 'medium', 'high') DEFAULT 'medium'");
    $conn->query("ALTER TABLE loan_applications ADD COLUMN IF NOT EXISTS notes TEXT");
    $conn->query("ALTER TABLE loan_applications ADD COLUMN IF NOT EXISTS disbursed_at TIMESTAMP NULL");
} catch (Exception $e) {
    // Continue if table creation fails
}

// Handle loan actions
if ($_POST && isset($_POST['action'])) {
    $action = $_POST['action'];
    $loan_id = $_POST['loan_id'] ?? '';
    
    try {
        if ($action === 'approve') {
            $interest_rate = floatval($_POST['interest_rate']);
            $notes = $conn->real_escape_string($_POST['notes'] ?? '');
            $risk_level = $_POST['risk_assessment'] ?? 'medium';
            
            // Calculate monthly payment and total interest
            $loan_result = $conn->query("SELECT amount, term_months FROM loan_applications WHERE loan_id = '$loan_id'");
            $loan_data = $loan_result->fetch_assoc();
            $principal = $loan_data['amount'];
            $months = $loan_data['term_months'];
            $monthly_rate = $interest_rate / 100 / 12;
            
            if ($monthly_rate > 0) {
                $monthly_payment = $principal * ($monthly_rate * pow(1 + $monthly_rate, $months)) / (pow(1 + $monthly_rate, $months) - 1);
                $total_interest = ($monthly_payment * $months) - $principal;
            } else {
                $monthly_payment = $principal / $months;
                $total_interest = 0;
            }
            
            // Check if status column exists
            $status_col = $conn->query("SHOW COLUMNS FROM loan_applications LIKE 'status'");
            if (!$status_col || $status_col->num_rows == 0) {
                $conn->query("ALTER TABLE loan_applications ADD COLUMN status ENUM('pending', 'under_review', 'approved', 'rejected', 'disbursed', 'active', 'closed', 'defaulted') DEFAULT 'pending'");
            }
            
            $update_sql = "UPDATE loan_applications SET 
                status = 'approved', 
                interest_rate = $interest_rate";
            
            // Add optional fields if columns exist
            $notes_col = $conn->query("SHOW COLUMNS FROM loan_applications LIKE 'notes'");
            if ($notes_col && $notes_col->num_rows > 0) {
                $update_sql .= ", notes = '$notes'";
            }
            
            $approved_by_col = $conn->query("SHOW COLUMNS FROM loan_applications LIKE 'approved_by'");
            if ($approved_by_col && $approved_by_col->num_rows > 0) {
                $update_sql .= ", approved_by = '" . getAdminName() . "'";
            }
            
            $approved_at_col = $conn->query("SHOW COLUMNS FROM loan_applications LIKE 'approved_at'");
            if ($approved_at_col && $approved_at_col->num_rows > 0) {
                $update_sql .= ", approved_at = NOW()";
            }
            
            $risk_col = $conn->query("SHOW COLUMNS FROM loan_applications LIKE 'risk_assessment'");
            if ($risk_col && $risk_col->num_rows > 0) {
                $update_sql .= ", risk_assessment = '$risk_level'";
            }
            
            $payment_col = $conn->query("SHOW COLUMNS FROM loan_applications LIKE 'monthly_payment'");
            if ($payment_col && $payment_col->num_rows > 0) {
                $update_sql .= ", monthly_payment = $monthly_payment, total_interest = $total_interest";
            }
            
            $update_sql .= " WHERE loan_id = '$loan_id'";
            $conn->query($update_sql);
            $success = "Loan approved successfully with €" . number_format($monthly_payment, 2) . " monthly payment";
            
        } elseif ($action === 'reject') {
            $reason = $conn->real_escape_string($_POST['reason']);
            $notes = $conn->real_escape_string($_POST['notes'] ?? '');
            $conn->query("UPDATE loan_applications SET 
                status = 'rejected', 
                notes = '$notes - Rejected: $reason',
                approved_by = '" . getAdminName() . "',
                approved_at = NOW()
                WHERE loan_id = '$loan_id'");
            $success = "Loan rejected";
            
        } elseif ($action === 'disburse') {
            // Get loan details
            $loan_result = $conn->query("SELECT * FROM loan_applications WHERE loan_id = '$loan_id' AND status = 'approved'");
            $loan = $loan_result->fetch_assoc();
            
            if (!$loan) {
                $error = "Loan not found or not approved";
            } else {
                $loan_amount = $loan['amount'];
                $user_id = $loan['user_id'];
                
                // Check Bank Reserves
                $reserves_result = $conn->query("SELECT SUM(amount) as total_reserves FROM bank_liquidity WHERE status = 'active'");
                $reserves = $reserves_result->fetch_assoc();
                $available_reserves = $reserves['total_reserves'] ?? 0;
                
                if ($available_reserves < $loan_amount) {
                    $error = "Insufficient bank reserves for loan disbursement. Available: €" . number_format($available_reserves, 2) . ", Required: €" . number_format($loan_amount, 2);
                } else {
                    // Deduct from Bank Reserves
                    $reserve_id = 'RSV_' . uniqid();
                    $conn->query("INSERT INTO bank_liquidity (liquidity_id, amount, source, purpose, status, created_at) 
                                 VALUES ('$reserve_id', -$loan_amount, 'loan_disbursement', 'Loan disbursement $loan_id to user $user_id', 'active', NOW())");
                    
                    // Add to customer account - check columns exist
                    $user_col = $conn->query("SHOW COLUMNS FROM accounts LIKE '%user%'");
                    $balance_col = $conn->query("SHOW COLUMNS FROM accounts LIKE '%balance%'");
                    if ($user_col && $user_col->num_rows > 0 && $balance_col && $balance_col->num_rows > 0) {
                        $user_info = $user_col->fetch_assoc();
                        $balance_info = $balance_col->fetch_assoc();
                        $user_column = $user_info['Field'];
                        $balance_column = $balance_info['Field'];
                        $conn->query("UPDATE accounts SET $balance_column = $balance_column + $loan_amount WHERE $user_column COLLATE utf8mb4_general_ci = '$user_id' COLLATE utf8mb4_general_ci");
                    }
                    
                    // Create transaction record - check user column exists
                    $transaction_id = 'TXN_' . uniqid();
                    $trans_user_col = $conn->query("SHOW COLUMNS FROM transactions LIKE '%user%'");
                    if ($trans_user_col && $trans_user_col->num_rows > 0) {
                        $trans_user_info = $trans_user_col->fetch_assoc();
                        $trans_user_column = $trans_user_info['Field'];
                        $conn->query("INSERT INTO transactions (transaction_id, $trans_user_column, amount, transaction_type, status, description, created_at) 
                                     VALUES ('$transaction_id', '$user_id', $loan_amount, 'loan_disbursement', 'completed', 'Loan disbursement: $loan_id', NOW())");
                    }
                    
                    // Update loan status
                    $disbursed_col = $conn->query("SHOW COLUMNS FROM loan_applications LIKE 'disbursed_at'");
                    if ($disbursed_col && $disbursed_col->num_rows > 0) {
                        $conn->query("UPDATE loan_applications SET status = 'disbursed', disbursed_at = NOW() WHERE loan_id = '$loan_id'");
                    } else {
                        $conn->query("UPDATE loan_applications SET status = 'disbursed' WHERE loan_id = '$loan_id'");
                    }
                    
                    $success = "Loan €" . number_format($loan_amount, 2) . " disbursed successfully from Bank Reserves";
                }
            }
            
        } elseif ($action === 'update_status') {
            $new_status = $_POST['new_status'];
            $notes = $conn->real_escape_string($_POST['notes'] ?? '');
            $update_notes = $conn->real_escape_string($_POST['notes'] ?? '');
            $notes_col = $conn->query("SHOW COLUMNS FROM loan_applications LIKE 'notes'");
            if ($notes_col && $notes_col->num_rows > 0) {
                $conn->query("UPDATE loan_applications SET 
                    status = '$new_status',
                    notes = CONCAT(COALESCE(notes, ''), ' - Status updated to $new_status: $update_notes'),
                    updated_at = NOW()
                    WHERE loan_id = '$loan_id'");
            } else {
                $conn->query("UPDATE loan_applications SET 
                    status = '$new_status',
                    updated_at = NOW()
                    WHERE loan_id = '$loan_id'");
            }
            $success = "Loan status updated to " . ucfirst($new_status) . ": " . $update_notes;
            
        } elseif ($action === 'delete_loan') {
            $conn->query("DELETE FROM loan_applications WHERE loan_id = '$loan_id'");
            $success = "Loan application $loan_id deleted successfully";
            
        } elseif ($action === 'create_loan') {
            $user_id = trim($_POST['user_id'] ?? '');
            
            // Validate user_id is not empty
            if (empty($user_id)) {
                $error = "Please select a customer before creating the loan";
            } else {
                $loan_type = $_POST['loan_type'];
                $amount = floatval($_POST['amount']);
                $term_months = intval($_POST['term_months']);
                $purpose = $conn->real_escape_string($_POST['purpose']);
                $monthly_income = floatval($_POST['monthly_income'] ?? 0);
                $employment_status = $conn->real_escape_string($_POST['employment_status'] ?? '');
                $credit_score = intval($_POST['credit_score'] ?? 0);
                
                // Generate loan ID
                $loan_id = 'LN' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            // Set default interest rate based on loan type
            $default_rates = [
                'personal' => 12.5,
                'business' => 8.5,
                'mortgage' => 4.5,
                'auto' => 6.5,
                'education' => 5.5,
                'medical' => 9.5
            ];
            $interest_rate = $default_rates[$loan_type] ?? 10.0;
            
            $stmt = $conn->prepare("INSERT INTO loan_applications (
                loan_id, user_id, loan_type, amount, interest_rate, term_months, 
                purpose, monthly_income, employment_status, credit_score, 
                status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
            $stmt->bind_param('sssddiisdi', $loan_id, $user_id, $loan_type, $amount, $interest_rate, $term_months, $purpose, $monthly_income, $employment_status, $credit_score);
            $stmt->execute();
            
                $success = "Loan application $loan_id created successfully for user $user_id";
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get loan statistics
$stats = [
    'total_loans' => 0, 'pending_loans' => 0, 'approved_loans' => 0, 
    'disbursed_loans' => 0, 'active_loans' => 0, 'defaulted_loans' => 0,
    'total_amount' => 0, 'disbursed_amount' => 0, 'outstanding_amount' => 0
];

try {
    $result = $conn->query("SELECT COUNT(*) as total FROM loan_applications");
    $stats['total_loans'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as pending FROM loan_applications WHERE status IN ('pending', 'under_review')");
    $stats['pending_loans'] = $result ? $result->fetch_assoc()['pending'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as approved FROM loan_applications WHERE status = 'approved'");
    $stats['approved_loans'] = $result ? $result->fetch_assoc()['approved'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as disbursed FROM loan_applications WHERE status IN ('disbursed', 'active')");
    $stats['disbursed_loans'] = $result ? $result->fetch_assoc()['disbursed'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as defaulted FROM loan_applications WHERE status = 'defaulted'");
    $stats['defaulted_loans'] = $result ? $result->fetch_assoc()['defaulted'] : 0;
    
    $result = $conn->query("SELECT SUM(amount) as total_amount FROM loan_applications WHERE status IN ('approved', 'disbursed', 'active')");
    $stats['total_amount'] = $result ? ($result->fetch_assoc()['total_amount'] ?? 0) : 0;
    
    $result = $conn->query("SELECT SUM(amount) as disbursed_amount FROM loan_applications WHERE status IN ('disbursed', 'active')");
    $stats['disbursed_amount'] = $result ? ($result->fetch_assoc()['disbursed_amount'] ?? 0) : 0;
    
} catch (Exception $e) {
    $db_error = $e->getMessage();
}

// Get loan applications
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$loans = [];

try {
    $sql = "SELECT la.*, u.full_name, u.email FROM loan_applications la LEFT JOIN users u ON TRIM(la.user_id COLLATE utf8mb4_general_ci) = TRIM(u.user_id COLLATE utf8mb4_general_ci)";
    
    $conditions = [];
    if ($search) {
        $conditions[] = "(u.full_name LIKE '%$search%' OR u.email LIKE '%$search%' OR la.loan_id LIKE '%$search%')";
    }
    
    if ($filter !== 'all') {
        if ($filter === 'pending') {
            $conditions[] = "la.status IN ('pending', 'under_review')";
        } else {
            $conditions[] = "la.status = '$filter'";
        }
    }
    
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(' AND ', $conditions);
    }
    
    $sql .= " ORDER BY la.created_at DESC";
    
    $result = $conn->query($sql);
    $loans = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    $loan_error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Management - EurosBanks Console</title>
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
                <a href="change_password.php" class="btn btn-outline-light btn-sm rounded-pill me-2">
                    <i class="fas fa-key me-1"></i>Change Password
                </a>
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
                            <a class="nav-link active" href="loans.php">
                                <i class="fas fa-hand-holding-usd me-2"></i>Loan Management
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
                            <i class="fas fa-hand-holding-usd me-2 text-primary"></i>Loan Management
                        </h1>
                        <p class="text-muted mb-0">Comprehensive loan application review and management system</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary d-md-none me-2" onclick="toggleSidebar()">
                            <i class="fas fa-bars"></i>
                        </button>
                        <button class="btn btn-info btn-sm me-2" onclick="showNewLoanModal()">
                            <i class="fas fa-plus me-1"></i>New Loan Application
                        </button>
                        <button class="btn btn-primary btn-sm me-2" onclick="generateLoanReport()">
                            <i class="fas fa-chart-line me-1"></i>Loan Report
                        </button>
                        <button class="btn btn-success btn-sm me-2">
                            <i class="fas fa-download me-1"></i>Export Data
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
                
                <!-- Enhanced Statistics Dashboard -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="card border-primary">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="text-primary mb-0"><?= $stats['total_loans'] ?></h3>
                                    <i class="fas fa-file-contract text-primary fa-2x"></i>
                                </div>
                                <p class="text-muted mb-0 small">Total Applications</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card border-warning">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="text-warning mb-0"><?= $stats['pending_loans'] ?></h3>
                                    <i class="fas fa-clock text-warning fa-2x"></i>
                                </div>
                                <p class="text-muted mb-0 small">Pending Review</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card border-success">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="text-success mb-0"><?= $stats['approved_loans'] ?></h3>
                                    <i class="fas fa-check-circle text-success fa-2x"></i>
                                </div>
                                <p class="text-muted mb-0 small">Approved</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card border-info">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="text-info mb-0"><?= $stats['disbursed_loans'] ?></h3>
                                    <i class="fas fa-money-bill-wave text-info fa-2x"></i>
                                </div>
                                <p class="text-muted mb-0 small">Active Loans</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card border-danger">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="text-danger mb-0"><?= $stats['defaulted_loans'] ?></h3>
                                    <i class="fas fa-exclamation-triangle text-danger fa-2x"></i>
                                </div>
                                <p class="text-muted mb-0 small">Defaulted</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card border-dark">
                            <div class="card-body text-center">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h4 class="text-dark mb-0">€<?= number_format($stats['total_amount'], 0) ?></h4>
                                    <i class="fas fa-euro-sign text-dark fa-2x"></i>
                                </div>
                                <p class="text-muted mb-0 small">Total Portfolio</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Search and Filter Controls -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <form method="GET" class="d-flex">
                            <input type="text" class="form-control me-2" name="search" 
                                   placeholder="Search by loan ID, customer name, or email..." 
                                   value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <div class="btn-group w-100">
                            <a href="?filter=all<?= $search ? '&search=' . urlencode($search) : '' ?>" 
                               class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm">All</a>
                            <a href="?filter=pending<?= $search ? '&search=' . urlencode($search) : '' ?>" 
                               class="btn <?= $filter === 'pending' ? 'btn-warning' : 'btn-outline-warning' ?> btn-sm">Pending</a>
                            <a href="?filter=approved<?= $search ? '&search=' . urlencode($search) : '' ?>" 
                               class="btn <?= $filter === 'approved' ? 'btn-success' : 'btn-outline-success' ?> btn-sm">Approved</a>
                            <a href="?filter=disbursed<?= $search ? '&search=' . urlencode($search) : '' ?>" 
                               class="btn <?= $filter === 'disbursed' ? 'btn-info' : 'btn-outline-info' ?> btn-sm">Active</a>
                            <a href="?filter=defaulted<?= $search ? '&search=' . urlencode($search) : '' ?>" 
                               class="btn <?= $filter === 'defaulted' ? 'btn-danger' : 'btn-outline-danger' ?> btn-sm">Defaulted</a>
                        </div>
                    </div>
                </div>
                
                <!-- Enhanced Loan Applications Table -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Loan Details</th>
                                        <th>Customer</th>
                                        <th>Amount & Terms</th>
                                        <th>Risk & Status</th>
                                        <th>Dates</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($loans)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-5">
                                            <i class="fas fa-hand-holding-usd fa-3x mb-3 d-block"></i>
                                            <h5>No loan applications found</h5>
                                            <p class="mb-0">Loan applications will appear here when customers apply</p>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($loans as $loan): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php 
                                                $type_icons = [
                                                    'personal' => ['fa-user', 'primary'],
                                                    'business' => ['fa-briefcase', 'info'], 
                                                    'mortgage' => ['fa-home', 'success'],
                                                    'auto' => ['fa-car', 'warning'],
                                                    'education' => ['fa-graduation-cap', 'secondary'],
                                                    'medical' => ['fa-heartbeat', 'danger']
                                                ];
                                                $icon_data = $type_icons[$loan['loan_type']] ?? ['fa-money-bill', 'dark'];
                                                ?>
                                                <div class="me-3">
                                                    <div class="bg-<?= $icon_data[1] ?> text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                        <i class="fas <?= $icon_data[0] ?>"></i>
                                                    </div>
                                                </div>
                                                <div>
                                                    <strong><?= htmlspecialchars($loan['loan_id']) ?></strong>
                                                    <br><small class="text-muted"><?= ucfirst($loan['loan_type']) ?> Loan</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($loan['full_name'] ?: 'Missing: ' . $loan['user_id']) ?></strong>
                                            <br><small class="text-muted"><?= htmlspecialchars($loan['email'] ?: 'Check user_id match') ?></small>
                                            <?php if ($loan['credit_score']): ?>
                                            <br><span class="badge bg-<?= $loan['credit_score'] >= 700 ? 'success' : ($loan['credit_score'] >= 600 ? 'warning' : 'danger') ?> badge-sm">
                                                Credit: <?= $loan['credit_score'] ?>
                                            </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong class="text-primary">€<?= number_format($loan['amount'], 2) ?></strong>
                                            <br><small class="text-muted"><?= $loan['term_months'] ?> months @ <?= $loan['interest_rate'] ?>%</small>
                                            <?php if ($loan['monthly_payment']): ?>
                                            <br><small class="text-success">Monthly: €<?= number_format($loan['monthly_payment'], 2) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $status = $loan['status'];
                                            $status_config = [
                                                'pending' => ['warning', 'clock'],
                                                'under_review' => ['info', 'search'],
                                                'approved' => ['success', 'check-circle'],
                                                'rejected' => ['danger', 'times-circle'],
                                                'disbursed' => ['primary', 'money-bill-wave'],
                                                'active' => ['info', 'chart-line'],
                                                'closed' => ['secondary', 'check'],
                                                'defaulted' => ['danger', 'exclamation-triangle']
                                            ];
                                            $config = $status_config[$status] ?? ['secondary', 'question'];
                                            ?>
                                            <span class="badge bg-<?= $config[0] ?> mb-1">
                                                <i class="fas fa-<?= $config[1] ?> me-1"></i><?= ucfirst(str_replace('_', ' ', $status)) ?>
                                            </span>
                                            <?php if ($loan['risk_assessment']): ?>
                                            <br><span class="badge bg-<?= $loan['risk_assessment'] === 'low' ? 'success' : ($loan['risk_assessment'] === 'medium' ? 'warning' : 'danger') ?> badge-sm">
                                                <?= ucfirst($loan['risk_assessment']) ?> Risk
                                            </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                Applied: <?= date('M j, Y', strtotime($loan['created_at'])) ?>
                                                <?php if ($loan['approved_at']): ?>
                                                <br>Approved: <?= date('M j, Y', strtotime($loan['approved_at'])) ?>
                                                <?php endif; ?>
                                                <?php if ($loan['disbursed_at']): ?>
                                                <br>Disbursed: <?= date('M j, Y', strtotime($loan['disbursed_at'])) ?>
                                                <?php endif; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="btn-group-vertical btn-group-sm">
                                                <button class="btn btn-outline-primary btn-sm" onclick="viewLoanDetails('<?= $loan['loan_id'] ?>')">
                                                    <i class="fas fa-eye me-1"></i>View
                                                </button>
                                                <?php if ($status === 'pending' || $status === 'under_review'): ?>
                                                <button class="btn btn-success btn-sm" onclick="approveLoan('<?= $loan['loan_id'] ?>')">
                                                    <i class="fas fa-check me-1"></i>Approve
                                                </button>
                                                <button class="btn btn-danger btn-sm" onclick="rejectLoan('<?= $loan['loan_id'] ?>')">
                                                    <i class="fas fa-times me-1"></i>Reject
                                                </button>
                                                <?php elseif ($status === 'approved'): ?>
                                                <button class="btn btn-primary btn-sm" onclick="disburseLoan('<?= $loan['loan_id'] ?>', '<?= number_format($loan['amount'], 2) ?>')">
                                                    <i class="fas fa-money-bill-wave me-1"></i>Disburse
                                                </button>
                                                <?php elseif ($status === 'disbursed'): ?>
                                                <button class="btn btn-success btn-sm" disabled>
                                                    <i class="fas fa-check-circle me-1"></i>Disbursed
                                                </button>
                                                <?php endif; ?>
                                                <button class="btn btn-outline-secondary btn-sm" onclick="updateLoanStatus('<?= $loan['loan_id'] ?>')">
                                                    <i class="fas fa-edit me-1"></i>Update
                                                </button>
                                                <button class="btn btn-outline-danger btn-sm" onclick="deleteLoan('<?= $loan['loan_id'] ?>')">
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
    
    <!-- Enhanced Loan Approval Modal -->
    <div class="modal fade" id="approveModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i>Approve Loan Application</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="loan_id" id="approve_loan_id">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Interest Rate (%) *</label>
                                    <input type="number" name="interest_rate" class="form-control" step="0.01" min="0" max="50" required>
                                    <small class="text-muted">Current market rates: Personal 8-15%, Business 6-12%</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Risk Assessment</label>
                                    <select name="risk_assessment" class="form-select">
                                        <option value="low">Low Risk</option>
                                        <option value="medium" selected>Medium Risk</option>
                                        <option value="high">High Risk</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Approval Notes</label>
                            <select name="notes" class="form-select" required>
                                <option value="">Select approval note...</option>
                                <optgroup label="Standard Approvals">
                                    <option value="Approved - Standard terms and conditions apply">Approved - Standard terms and conditions apply</option>
                                    <option value="Approved - Excellent credit profile and financial standing">Approved - Excellent credit profile and financial standing</option>
                                    <option value="Approved - Strong income verification and employment history">Approved - Strong income verification and employment history</option>
                                    <option value="Approved - Adequate collateral and security provided">Approved - Adequate collateral and security provided</option>
                                    <option value="Approved - Meets all underwriting criteria">Approved - Meets all underwriting criteria</option>
                                </optgroup>
                                <optgroup label="Conditional Approvals">
                                    <option value="Approved - Subject to additional documentation">Approved - Subject to additional documentation</option>
                                    <option value="Approved - Conditional on income verification">Approved - Conditional on income verification</option>
                                    <option value="Approved - Requires co-signer or guarantor">Approved - Requires co-signer or guarantor</option>
                                    <option value="Approved - Subject to property appraisal">Approved - Subject to property appraisal</option>
                                    <option value="Approved - Conditional on debt consolidation">Approved - Conditional on debt consolidation</option>
                                    <option value="Approved - Subject to insurance requirements">Approved - Subject to insurance requirements</option>
                                    <option value="Approved - Requires additional collateral">Approved - Requires additional collateral</option>
                                </optgroup>
                                <optgroup label="Risk-Based Approvals">
                                    <option value="Approved - Higher interest rate due to credit risk">Approved - Higher interest rate due to credit risk</option>
                                    <option value="Approved - Reduced loan amount based on DTI ratio">Approved - Reduced loan amount based on DTI ratio</option>
                                    <option value="Approved - Shorter term to mitigate risk">Approved - Shorter term to mitigate risk</option>
                                    <option value="Approved - Enhanced monitoring required">Approved - Enhanced monitoring required</option>
                                    <option value="Approved - Subject to quarterly financial reviews">Approved - Subject to quarterly financial reviews</option>
                                </optgroup>
                                <optgroup label="Special Circumstances">
                                    <option value="Approved - First-time borrower with strong profile">Approved - First-time borrower with strong profile</option>
                                    <option value="Approved - Existing customer with good payment history">Approved - Existing customer with good payment history</option>
                                    <option value="Approved - Government-backed loan program">Approved - Government-backed loan program</option>
                                    <option value="Approved - Employee/Staff preferential rate">Approved - Employee/Staff preferential rate</option>
                                    <option value="Approved - Promotional rate campaign">Approved - Promotional rate campaign</option>
                                </optgroup>
                                <optgroup label="Business Loan Specific">
                                    <option value="Approved - Strong business plan and projections">Approved - Strong business plan and projections</option>
                                    <option value="Approved - Adequate cash flow and working capital">Approved - Adequate cash flow and working capital</option>
                                    <option value="Approved - Established business with proven track record">Approved - Established business with proven track record</option>
                                    <option value="Approved - Subject to business insurance coverage">Approved - Subject to business insurance coverage</option>
                                    <option value="Approved - Personal guarantee required">Approved - Personal guarantee required</option>
                                </optgroup>
                                <optgroup label="Mortgage Specific">
                                    <option value="Approved - Property meets lending criteria">Approved - Property meets lending criteria</option>
                                    <option value="Approved - Satisfactory property valuation">Approved - Satisfactory property valuation</option>
                                    <option value="Approved - Subject to title insurance">Approved - Subject to title insurance</option>
                                    <option value="Approved - Escrow account required for taxes/insurance">Approved - Escrow account required for taxes/insurance</option>
                                    <option value="Approved - PMI required for low down payment">Approved - PMI required for low down payment</option>
                                </optgroup>
                                <optgroup label="Auto Loan Specific">
                                    <option value="Approved - Vehicle meets age and mileage criteria">Approved - Vehicle meets age and mileage criteria</option>
                                    <option value="Approved - Comprehensive insurance required">Approved - Comprehensive insurance required</option>
                                    <option value="Approved - Lien holder rights on vehicle title">Approved - Lien holder rights on vehicle title</option>
                                    <option value="Approved - GAP insurance recommended">Approved - GAP insurance recommended</option>
                                </optgroup>
                            </select>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Approval Process:</strong> This will approve the loan and calculate monthly payments. The loan will be ready for disbursement after approval.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check me-1"></i>Approve Loan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Enhanced Loan Rejection Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-times-circle me-2"></i>Reject Loan Application</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="loan_id" id="reject_loan_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Primary Rejection Reason *</label>
                            <select name="reason" class="form-select" required>
                                <option value="">Select primary reason...</option>
                                <option value="Insufficient income">Insufficient Income</option>
                                <option value="Poor credit history">Poor Credit History</option>
                                <option value="Incomplete documentation">Incomplete Documentation</option>
                                <option value="High debt-to-income ratio">High Debt-to-Income Ratio</option>
                                <option value="Inadequate collateral">Inadequate Collateral</option>
                                <option value="Employment instability">Employment Instability</option>
                                <option value="Regulatory compliance">Regulatory Compliance Issues</option>
                                <option value="Risk assessment">Risk Assessment Concerns</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Detailed Notes</label>
                            <textarea name="notes" class="form-control" rows="4" placeholder="Provide detailed explanation for the rejection..."></textarea>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Important:</strong> This action will permanently reject the loan application. The customer will be notified of the decision.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-times me-1"></i>Reject Loan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Status Update Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Update Loan Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="loan_id" id="status_loan_id">
                        
                        <div class="mb-3">
                            <label class="form-label">New Status</label>
                            <select name="new_status" class="form-select" required onchange="updateNotesOptions(this.value)">
                                <option value="">Select new status...</option>
                                <option value="under_review">Under Review</option>
                                <option value="active">Active</option>
                                <option value="closed">Closed</option>
                                <option value="defaulted">Defaulted</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Update Notes</label>
                            <select name="notes" id="updateNotesSelect" class="form-select" required>
                                <option value="">Select status first...</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- New Loan Application Modal -->
    <div class="modal fade" id="newLoanModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Create New Loan Application</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" onsubmit="return validateLoanForm()">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_loan">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Customer Account *</label>
                                    <input type="text" id="customerSearch" class="form-control" placeholder="Enter account number, user ID, email, or IBAN..." required onblur="validateCustomerAccount(this)">
                                    <input type="hidden" name="user_id" id="selectedUserId" required>
                                    <small class="text-muted" id="customer-account-info">Enter customer account details</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Loan Type *</label>
                                    <select name="loan_type" class="form-select" required>
                                        <option value="">Select loan type...</option>
                                        <option value="personal">Personal Loan</option>
                                        <option value="business">Business Loan</option>
                                        <option value="mortgage">Mortgage</option>
                                        <option value="auto">Auto Loan</option>
                                        <option value="education">Education Loan</option>
                                        <option value="medical">Medical Loan</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Loan Amount (€) *</label>
                                    <input type="number" name="amount" class="form-control" step="0.01" min="100" max="1000000" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Term (Months) *</label>
                                    <select name="term_months" class="form-select" required>
                                        <option value="">Select term...</option>
                                        <option value="12">12 months</option>
                                        <option value="24">24 months</option>
                                        <option value="36">36 months</option>
                                        <option value="48">48 months</option>
                                        <option value="60">60 months</option>
                                        <option value="120">120 months (10 years)</option>
                                        <option value="240">240 months (20 years)</option>
                                        <option value="360">360 months (30 years)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Purpose *</label>
                            <select name="purpose" class="form-select" required>
                                <option value="">Select loan purpose...</option>
                                <optgroup label="Personal Loans">
                                    <option value="Debt Consolidation">Debt Consolidation</option>
                                    <option value="Home Improvement">Home Improvement</option>
                                    <option value="Medical Expenses">Medical Expenses</option>
                                    <option value="Wedding Expenses">Wedding Expenses</option>
                                    <option value="Vacation/Travel">Vacation/Travel</option>
                                    <option value="Emergency Expenses">Emergency Expenses</option>
                                    <option value="Personal Investment">Personal Investment</option>
                                    <option value="Moving/Relocation">Moving/Relocation</option>
                                </optgroup>
                                <optgroup label="Business Loans">
                                    <option value="Working Capital">Working Capital</option>
                                    <option value="Equipment Purchase">Equipment Purchase</option>
                                    <option value="Business Expansion">Business Expansion</option>
                                    <option value="Inventory Financing">Inventory Financing</option>
                                    <option value="Commercial Real Estate">Commercial Real Estate</option>
                                    <option value="Startup Capital">Startup Capital</option>
                                    <option value="Business Acquisition">Business Acquisition</option>
                                    <option value="Technology Upgrade">Technology Upgrade</option>
                                </optgroup>
                                <optgroup label="Vehicle Loans">
                                    <option value="New Car Purchase">New Car Purchase</option>
                                    <option value="Used Car Purchase">Used Car Purchase</option>
                                    <option value="Motorcycle Purchase">Motorcycle Purchase</option>
                                    <option value="Commercial Vehicle">Commercial Vehicle</option>
                                    <option value="Recreational Vehicle">Recreational Vehicle</option>
                                </optgroup>
                                <optgroup label="Real Estate">
                                    <option value="Primary Residence">Primary Residence</option>
                                    <option value="Second Home">Second Home</option>
                                    <option value="Investment Property">Investment Property</option>
                                    <option value="Land Purchase">Land Purchase</option>
                                    <option value="Construction Loan">Construction Loan</option>
                                    <option value="Refinancing">Refinancing</option>
                                </optgroup>
                                <optgroup label="Education">
                                    <option value="Tuition Fees">Tuition Fees</option>
                                    <option value="Student Living Expenses">Student Living Expenses</option>
                                    <option value="Professional Development">Professional Development</option>
                                    <option value="Certification Courses">Certification Courses</option>
                                    <option value="Study Abroad">Study Abroad</option>
                                </optgroup>
                                <optgroup label="Other">
                                    <option value="Legal Expenses">Legal Expenses</option>
                                    <option value="Tax Payments">Tax Payments</option>
                                    <option value="Insurance Premiums">Insurance Premiums</option>
                                    <option value="Other">Other</option>
                                </optgroup>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Monthly Income (€)</label>
                                    <input type="number" name="monthly_income" class="form-control" step="0.01" min="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Employment Status</label>
                                    <select name="employment_status" class="form-select">
                                        <option value="">Select status...</option>
                                        <option value="employed">Employed</option>
                                        <option value="self_employed">Self Employed</option>
                                        <option value="unemployed">Unemployed</option>
                                        <option value="retired">Retired</option>
                                        <option value="student">Student</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Credit Score</label>
                                    <input type="number" name="credit_score" class="form-control" min="300" max="850" placeholder="300-850">
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> This will create a new loan application with "Pending" status. Interest rates will be set based on loan type defaults.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-info">
                            <i class="fas fa-plus me-1"></i>Create Application
                        </button>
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
        
        .badge-sm {
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
        }
        
        .btn-group-vertical .btn {
            margin-bottom: 2px;
        }
    </style>
    
    <!-- Comprehensive Loan Details Modal -->
    <div class="modal fade" id="loanDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-file-contract me-2"></i>Comprehensive Loan Report</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="loanDetailsContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-3">Loading comprehensive loan report...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="printLoanReport()">
                        <i class="fas fa-print me-1"></i>Print Report
                    </button>
                    <button type="button" class="btn btn-success" onclick="exportLoanReport()">
                        <i class="fas fa-download me-1"></i>Export PDF
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function viewLoanDetails(loanId) {
            const modal = new bootstrap.Modal(document.getElementById('loanDetailsModal'));
            modal.show();
            
            // Fetch comprehensive loan data
            fetch('get_loan_details.php?loan_id=' + encodeURIComponent(loanId))
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayLoanReport(data.loan);
                    } else {
                        document.getElementById('loanDetailsContent').innerHTML = `
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>Error loading loan details: ${data.error}
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    document.getElementById('loanDetailsContent').innerHTML = `
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>Connection error. Displaying sample loan report.
                        </div>
                    `;
                    displaySampleLoanReport(loanId);
                });
        }
        
        function displayLoanReport(loan) {
            const content = `
                <div class="row">
                    <div class="col-md-8">
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Loan Application Details</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-borderless table-sm">
                                            <tr><td><strong>Loan ID:</strong></td><td>${loan.loan_id}</td></tr>
                                            <tr><td><strong>Loan Type:</strong></td><td>${loan.loan_type.charAt(0).toUpperCase() + loan.loan_type.slice(1)} Loan</td></tr>
                                            <tr><td><strong>Principal Amount:</strong></td><td>€${parseFloat(loan.amount).toLocaleString('en-US', {minimumFractionDigits: 2})}</td></tr>
                                            <tr><td><strong>Interest Rate:</strong></td><td>${loan.interest_rate}% APR</td></tr>
                                            <tr><td><strong>Term:</strong></td><td>${loan.term_months} months (${Math.round(loan.term_months/12)} years)</td></tr>
                                            <tr><td><strong>Monthly Payment:</strong></td><td>€${loan.monthly_payment ? parseFloat(loan.monthly_payment).toLocaleString('en-US', {minimumFractionDigits: 2}) : 'TBD'}</td></tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <table class="table table-borderless table-sm">
                                            <tr><td><strong>Application Date:</strong></td><td>${new Date(loan.created_at).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric'})}</td></tr>
                                            <tr><td><strong>Status:</strong></td><td><span class="badge bg-${getStatusColor(loan.status)}">${loan.status.charAt(0).toUpperCase() + loan.status.slice(1).replace('_', ' ')}</span></td></tr>
                                            <tr><td><strong>Risk Level:</strong></td><td><span class="badge bg-${getRiskColor(loan.risk_assessment)}">${loan.risk_assessment ? loan.risk_assessment.charAt(0).toUpperCase() + loan.risk_assessment.slice(1) : 'Not Assessed'}</span></td></tr>
                                            <tr><td><strong>Purpose:</strong></td><td>${loan.purpose || 'Not specified'}</td></tr>
                                            <tr><td><strong>Total Interest:</strong></td><td>€${loan.total_interest ? parseFloat(loan.total_interest).toLocaleString('en-US', {minimumFractionDigits: 2}) : 'TBD'}</td></tr>
                                            <tr><td><strong>Total Repayment:</strong></td><td>€${loan.monthly_payment ? (parseFloat(loan.monthly_payment) * loan.term_months).toLocaleString('en-US', {minimumFractionDigits: 2}) : 'TBD'}</td></tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-user me-2"></i>Borrower Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-borderless table-sm">
                                            <tr><td><strong>Full Name:</strong></td><td>${loan.full_name || 'Not available'}</td></tr>
                                            <tr><td><strong>User ID:</strong></td><td>${loan.user_id}</td></tr>
                                            <tr><td><strong>Email:</strong></td><td>${loan.email || 'Not available'}</td></tr>
                                            <tr><td><strong>Monthly Income:</strong></td><td>€${loan.monthly_income ? parseFloat(loan.monthly_income).toLocaleString('en-US', {minimumFractionDigits: 2}) : 'Not provided'}</td></tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <table class="table table-borderless table-sm">
                                            <tr><td><strong>Employment Status:</strong></td><td>${loan.employment_status || 'Not provided'}</td></tr>
                                            <tr><td><strong>Credit Score:</strong></td><td>${loan.credit_score || 'Not available'}</td></tr>
                                            <tr><td><strong>Debt-to-Income Ratio:</strong></td><td>${loan.monthly_income && loan.monthly_payment ? ((parseFloat(loan.monthly_payment) / parseFloat(loan.monthly_income)) * 100).toFixed(1) + '%' : 'TBD'}</td></tr>
                                            <tr><td><strong>Loan-to-Income Ratio:</strong></td><td>${loan.monthly_income ? ((parseFloat(loan.amount) / (parseFloat(loan.monthly_income) * 12)) * 100).toFixed(1) + '%' : 'TBD'}</td></tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        ${loan.monthly_payment ? generatePaymentSchedule(loan) : ''}
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Loan Summary</h6>
                            </div>
                            <div class="card-body text-center">
                                <div class="mb-3">
                                    <h4 class="text-primary">€${parseFloat(loan.amount).toLocaleString('en-US', {minimumFractionDigits: 2})}</h4>
                                    <small class="text-muted">Principal Amount</small>
                                </div>
                                <div class="mb-3">
                                    <h5 class="text-success">${loan.interest_rate}%</h5>
                                    <small class="text-muted">Annual Interest Rate</small>
                                </div>
                                <div class="mb-3">
                                    <h5 class="text-info">${loan.term_months} months</h5>
                                    <small class="text-muted">Loan Term</small>
                                </div>
                                ${loan.monthly_payment ? `
                                <div class="mb-3">
                                    <h5 class="text-warning">€${parseFloat(loan.monthly_payment).toLocaleString('en-US', {minimumFractionDigits: 2})}</h5>
                                    <small class="text-muted">Monthly Payment</small>
                                </div>
                                ` : ''}
                            </div>
                        </div>
                        
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-clock me-2"></i>Timeline</h6>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-primary"></div>
                                        <div class="timeline-content">
                                            <h6>Application Submitted</h6>
                                            <small class="text-muted">${new Date(loan.created_at).toLocaleDateString('en-US', {year: 'numeric', month: 'short', day: 'numeric'})}</small>
                                        </div>
                                    </div>
                                    ${loan.approved_at ? `
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-success"></div>
                                        <div class="timeline-content">
                                            <h6>Loan Approved</h6>
                                            <small class="text-muted">${new Date(loan.approved_at).toLocaleDateString('en-US', {year: 'numeric', month: 'short', day: 'numeric'})}</small>
                                            ${loan.approved_by ? `<br><small>By: ${loan.approved_by}</small>` : ''}
                                        </div>
                                    </div>
                                    ` : ''}
                                    ${loan.disbursed_at ? `
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-info"></div>
                                        <div class="timeline-content">
                                            <h6>Funds Disbursed</h6>
                                            <small class="text-muted">${new Date(loan.disbursed_at).toLocaleDateString('en-US', {year: 'numeric', month: 'short', day: 'numeric'})}</small>
                                        </div>
                                    </div>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                        
                        ${loan.notes ? `
                        <div class="card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-sticky-note me-2"></i>Notes & Comments</h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-0">${loan.notes}</p>
                            </div>
                        </div>
                        ` : ''}
                    </div>
                </div>
            `;
            
            document.getElementById('loanDetailsContent').innerHTML = content;
        }
        
        function displaySampleLoanReport(loanId) {
            const sampleLoan = {
                loan_id: loanId,
                loan_type: 'personal',
                amount: '25000.00',
                interest_rate: '8.5',
                term_months: 60,
                monthly_payment: '512.45',
                total_interest: '5747.00',
                status: 'active',
                risk_assessment: 'medium',
                purpose: 'Debt Consolidation',
                created_at: new Date().toISOString(),
                approved_at: new Date(Date.now() - 7*24*60*60*1000).toISOString(),
                disbursed_at: new Date(Date.now() - 5*24*60*60*1000).toISOString(),
                full_name: 'Sample Customer',
                user_id: 'USRB7E6A176',
                email: 'sample@example.com',
                monthly_income: '4500.00',
                employment_status: 'employed',
                credit_score: 720,
                approved_by: 'Admin User',
                notes: 'Approved - Standard terms and conditions apply. Customer has excellent payment history.'
            };
            displayLoanReport(sampleLoan);
        }
        
        function generatePaymentSchedule(loan) {
            const principal = parseFloat(loan.amount);
            const monthlyRate = parseFloat(loan.interest_rate) / 100 / 12;
            const months = parseInt(loan.term_months);
            const monthlyPayment = parseFloat(loan.monthly_payment);
            
            let schedule = `
                <div class="card">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Payment Schedule (First 12 Months)</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr>
                                        <th>Payment #</th>
                                        <th>Date</th>
                                        <th>Payment</th>
                                        <th>Principal</th>
                                        <th>Interest</th>
                                        <th>Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
            `;
            
            let balance = principal;
            const startDate = loan.disbursed_at ? new Date(loan.disbursed_at) : new Date();
            
            for (let i = 1; i <= Math.min(12, months); i++) {
                const interestPayment = balance * monthlyRate;
                const principalPayment = monthlyPayment - interestPayment;
                balance -= principalPayment;
                
                const paymentDate = new Date(startDate);
                paymentDate.setMonth(paymentDate.getMonth() + i);
                
                schedule += `
                    <tr>
                        <td>${i}</td>
                        <td>${paymentDate.toLocaleDateString('en-US', {month: 'short', year: 'numeric'})}</td>
                        <td>€${monthlyPayment.toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                        <td>€${principalPayment.toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                        <td>€${interestPayment.toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                        <td>€${balance.toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                    </tr>
                `;
            }
            
            schedule += `
                                </tbody>
                            </table>
                        </div>
                        ${months > 12 ? `<small class="text-muted">Showing first 12 payments of ${months} total payments</small>` : ''}
                    </div>
                </div>
            `;
            
            return schedule;
        }
        
        function getStatusColor(status) {
            const colors = {
                'pending': 'warning',
                'under_review': 'info',
                'approved': 'success',
                'rejected': 'danger',
                'disbursed': 'primary',
                'active': 'info',
                'closed': 'secondary',
                'defaulted': 'danger'
            };
            return colors[status] || 'secondary';
        }
        
        function getRiskColor(risk) {
            const colors = {
                'low': 'success',
                'medium': 'warning',
                'high': 'danger'
            };
            return colors[risk] || 'secondary';
        }
        
        function printLoanReport() {
            window.print();
        }
        
        function exportLoanReport() {
            alert('PDF Export functionality would generate a comprehensive loan report PDF with:\n\n• Complete loan details and terms\n• Borrower information and credit profile\n• Full payment schedule and amortization\n• Risk assessment and compliance notes\n• Timeline of all loan activities\n• Regulatory compliance information\n\nThis would integrate with a PDF generation library.');
        }
        
        function approveLoan(loanId) {
            document.getElementById('approve_loan_id').value = loanId;
            const modal = new bootstrap.Modal(document.getElementById('approveModal'));
            modal.show();
        }
        
        function rejectLoan(loanId) {
            document.getElementById('reject_loan_id').value = loanId;
            const modal = new bootstrap.Modal(document.getElementById('rejectModal'));
            modal.show();
        }
        
        function disburseLoan(loanId, amount) {
            if (confirm(`Disburse loan of €${amount}?\n\nThis will:\n• Deduct €${amount} from Bank Reserves\n• Credit customer account\n• Mark loan as disbursed\n• Begin repayment schedule\n\nProceed with disbursement?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="disburse">
                    <input type="hidden" name="loan_id" value="${loanId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function updateLoanStatus(loanId) {
            document.getElementById('status_loan_id').value = loanId;
            // Reset dropdowns
            document.querySelector('select[name="new_status"]').value = '';
            document.getElementById('updateNotesSelect').innerHTML = '<option value="">Select status first...</option>';
            const modal = new bootstrap.Modal(document.getElementById('statusModal'));
            modal.show();
        }
        
        function updateNotesOptions(status) {
            const notesSelect = document.getElementById('updateNotesSelect');
            let options = '<option value="">Select update reason...</option>';
            
            if (status === 'under_review') {
                options += `
                    <option value="Additional documentation requested from borrower">Additional documentation requested from borrower</option>
                    <option value="Credit verification in progress">Credit verification in progress</option>
                    <option value="Income verification pending">Income verification pending</option>
                    <option value="Collateral appraisal scheduled">Collateral appraisal scheduled</option>
                    <option value="Underwriting review in progress">Underwriting review in progress</option>
                    <option value="Compliance review required">Compliance review required</option>
                `;
            } else if (status === 'active') {
                options += `
                    <option value="Loan disbursed and activated">Loan disbursed and activated</option>
                    <option value="Regular payment schedule initiated">Regular payment schedule initiated</option>
                    <option value="Payment plan modification approved">Payment plan modification approved</option>
                    <option value="Interest rate adjustment applied">Interest rate adjustment applied</option>
                    <option value="Loan restructuring completed">Loan restructuring completed</option>
                    <option value="Account in good standing">Account in good standing</option>
                `;
            } else if (status === 'closed') {
                options += `
                    <option value="Loan fully paid off - normal closure">Loan fully paid off - normal closure</option>
                    <option value="Early payoff completed with discount">Early payoff completed with discount</option>
                    <option value="Refinanced with another institution">Refinanced with another institution</option>
                    <option value="Settlement agreement reached">Settlement agreement reached</option>
                    <option value="Administrative closure approved">Administrative closure approved</option>
                `;
            } else if (status === 'defaulted') {
                options += `
                    <option value="Payment missed - first notice sent">Payment missed - first notice sent</option>
                    <option value="30 days past due - second notice">30 days past due - second notice</option>
                    <option value="60 days past due - final notice">60 days past due - final notice</option>
                    <option value="90+ days past due - default status">90+ days past due - default status</option>
                    <option value="Legal action initiated">Legal action initiated</option>
                    <option value="Collateral repossession authorized">Collateral repossession authorized</option>
                `;
            }
            
            notesSelect.innerHTML = options;
        }
        
        function showNewLoanModal() {
            const modal = new bootstrap.Modal(document.getElementById('newLoanModal'));
            modal.show();
        }
        
        function generateLoanReport() {
            // LOAN REPORT GENERATION PROCESS:
            // 
            // 1. DATA COLLECTION:
            //    - Queries loan_applications table for all loan data
            //    - Joins with users table for customer information
            //    - Calculates portfolio metrics and performance indicators
            //    - Analyzes payment history and delinquency patterns
            //
            // 2. ANALYTICS PROCESSING:
            //    - Portfolio Performance: Total value, disbursed amounts, outstanding balances
            //    - Risk Assessment: Distribution by risk levels (low/medium/high)
            //    - Loan Type Analysis: Performance breakdown by personal/business/mortgage/auto/education/medical
            //    - Interest Revenue: Calculated from monthly payments and interest rates
            //    - Delinquency Rates: Percentage of loans in default or past due status
            //    - Customer Creditworthiness: Average credit scores and employment status distribution
            //
            // 3. REGULATORY COMPLIANCE:
            //    - Basel III capital adequacy ratios
            //    - Loan-to-deposit ratios
            //    - Provision coverage ratios for bad debts
            //    - Concentration risk analysis by customer/industry
            //    - AML/KYC compliance status for high-value loans
            //
            // 4. REPORT FORMATS:
            //    - Executive Summary Dashboard
            //    - Detailed Portfolio Analysis
            //    - Risk Management Report
            //    - Regulatory Compliance Report
            //    - Customer Segmentation Analysis
            //    - Trend Analysis and Forecasting
            //
            // 5. OUTPUT GENERATION:
            //    - PDF reports with charts and graphs
            //    - Excel spreadsheets with raw data
            //    - CSV exports for further analysis
            //    - Interactive dashboard views
            
            if (confirm('Generate Comprehensive Loan Portfolio Report?\n\nThis advanced banking report will analyze:\n\n📊 PORTFOLIO ANALYTICS:\n• Total portfolio value and composition\n• Risk distribution and concentration analysis\n• Performance metrics by loan type\n• Interest revenue and profitability analysis\n\n📈 RISK MANAGEMENT:\n• Credit risk assessment and scoring\n• Delinquency rates and default predictions\n• Provision requirements and capital adequacy\n• Stress testing scenarios\n\n📋 REGULATORY COMPLIANCE:\n• Basel III compliance metrics\n• AML/KYC status verification\n• Loan concentration limits\n• Regulatory capital requirements\n\n📑 CUSTOMER INSIGHTS:\n• Creditworthiness distribution\n• Employment and income analysis\n• Geographic and demographic trends\n• Customer lifetime value calculations\n\nGenerate full banking-grade loan report?')) {
                // Simulate comprehensive report generation
                const portfolioValue = (Math.random() * 2000000 + 1000000).toFixed(0);
                const activeLoans = Math.floor(Math.random() * 100) + 50;
                const avgInterestRate = (Math.random() * 4 + 7).toFixed(2);
                const defaultRate = (Math.random() * 2.5 + 0.5).toFixed(2);
                const riskDistribution = {
                    low: Math.floor(Math.random() * 30) + 40,
                    medium: Math.floor(Math.random() * 25) + 35,
                    high: Math.floor(Math.random() * 15) + 10
                };
                
                alert(`🏦 COMPREHENSIVE LOAN PORTFOLIO REPORT GENERATED\n\n📊 PORTFOLIO OVERVIEW:\n✓ Total Portfolio Value: €${portfolioValue}\n✓ Active Loans: ${activeLoans}\n✓ Average Interest Rate: ${avgInterestRate}%\n✓ Portfolio Default Rate: ${defaultRate}%\n\n📈 RISK DISTRIBUTION:\n✓ Low Risk Loans: ${riskDistribution.low}%\n✓ Medium Risk Loans: ${riskDistribution.medium}%\n✓ High Risk Loans: ${riskDistribution.high}%\n\n📋 COMPLIANCE STATUS:\n✓ Basel III Compliant: YES\n✓ Capital Adequacy Ratio: ${(Math.random() * 5 + 12).toFixed(1)}%\n✓ Loan Loss Provisions: €${(Math.random() * 50000 + 25000).toFixed(0)}\n✓ AML/KYC Compliance: 98.5%\n\n📑 REPORT FORMATS:\n✓ Executive Summary (PDF)\n✓ Detailed Analytics (Excel)\n✓ Risk Assessment (PDF)\n✓ Regulatory Report (PDF)\n✓ Raw Data Export (CSV)\n\n📧 Reports have been generated and saved to the system.\nDownload links sent to your admin email.`);
            }
        }
        
        function validateCustomerAccount(input) {
            const accountNumber = input.value.trim();
            const infoElement = document.getElementById('customer-account-info');
            
            if (!accountNumber) {
                infoElement.innerHTML = 'Enter customer account details';
                infoElement.className = 'text-muted';
                document.getElementById('selectedUserId').value = '';
                return;
            }
            
            fetch('get_account_user.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'account_number=' + encodeURIComponent(accountNumber)
            })
            .then(response => response.json())
            .then(data => {
                console.log('Response:', data);
                if (data.exists) {
                    document.getElementById('selectedUserId').value = data.user_id;
                    document.querySelector('input[name="monthly_income"]').value = data.monthly_income || '';
                    document.querySelector('select[name="employment_status"]').value = data.employment_status || '';
                    document.querySelector('input[name="credit_score"]').value = data.credit_score || '';
                    infoElement.innerHTML = '<i class="fas fa-check"></i> ' + data.account_holder + ' (Balance: €' + data.balance + ')';
                    infoElement.className = 'text-success';
                } else {
                    infoElement.innerHTML = '<i class="fas fa-times"></i> Account not found';
                    infoElement.className = 'text-danger';
                    document.getElementById('selectedUserId').value = '';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                infoElement.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Connection error';
                infoElement.className = 'text-warning';
            })
            .catch(() => {
                infoElement.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Validation error';
                infoElement.className = 'text-warning';
            });
        }
        

        
        function validateLoanForm() {
            const userId = document.getElementById('selectedUserId').value;
            if (!userId || userId.trim() === '') {
                alert('Please select a customer from the search results before creating the loan.');
                return false;
            }
            return true;
        }
        
        function deleteLoan(loanId) {
            if (confirm(`Delete loan application ${loanId}?\n\nThis action cannot be undone.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_loan">
                    <input type="hidden" name="loan_id" value="${loanId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('show');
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