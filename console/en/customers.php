<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';
require_once '../iban_generator.php';

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle edit customer action
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'edit_customer') {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request';
    } else {
        $user_id = trim($_POST['user_id']);
        $full_name = trim($_POST['full_name']);
        $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
        $mobile_number = trim($_POST['mobile_number']);
        $address = trim($_POST['address']);
        $city = trim($_POST['city']);
        $country = trim($_POST['country']);
        $status = in_array($_POST['status'], ['active', 'inactive']) ? $_POST['status'] : 'inactive';
        
        if (empty($user_id) || !$email) {
            $error = 'Invalid user ID or email';
        } else {
    
    try {
        $date_of_birth = $_POST['date_of_birth'] ?? '';
        $employment_status = $_POST['employment_status'] ?? '';
        $monthly_income = $_POST['monthly_income'] ?? 0;
        
        // Convert old user ID format to new format if needed
        $new_user_id = $user_id;
        if (preg_match('/^USR_[a-f0-9]{16}$/', $user_id)) {
            $letters = 'ABCDEFGHIJKLMNPQRSTUVWXYZ';
            $random_letter = $letters[random_int(0, 24)];
            $hex_part = substr($user_id, 4, 7);
            $new_user_id = 'USR' . $random_letter . strtoupper($hex_part);
            
            // Update user_id in all related tables
            $conn->prepare("UPDATE users SET user_id = ? WHERE user_id = ?")->execute([$new_user_id, $user_id]);
            $conn->prepare("UPDATE user_profiles SET user_id = ? WHERE user_id = ?")->execute([$new_user_id, $user_id]);
            $conn->prepare("UPDATE accounts SET user_id = ? WHERE user_id = ?")->execute([$new_user_id, $user_id]);
            $conn->prepare("UPDATE user_kyc_profiles SET user_id = ? WHERE user_id = ?")->execute([$new_user_id, $user_id]);
            $conn->prepare("UPDATE user_documents SET user_id = ? WHERE user_id = ?")->execute([$new_user_id, $user_id]);
            $conn->prepare("UPDATE transactions SET user_id = ? WHERE user_id = ?")->execute([$new_user_id, $user_id]);
            
            $user_id = $new_user_id;
        }
        
        // Update users table
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, status = ? WHERE user_id = ?");
        $stmt->bind_param("ssss", $full_name, $email, $status, $user_id);
        $stmt->execute();
        
        // Update user_profiles table
        $postcode = trim($_POST['postcode'] ?? '');
        $stmt = $conn->prepare("UPDATE user_profiles SET mobile_number = ?, address = ?, city = ?, postcode = ?, country = ?, date_of_birth = ?, employment_status = ?, monthly_income = ? WHERE user_id = ?");
        $stmt->bind_param("sssssssds", $mobile_number, $address, $city, $postcode, $country, $date_of_birth, $employment_status, $monthly_income, $user_id);
        $stmt->execute();
        
        // Check and fix IBAN if invalid
        $stmt = $conn->prepare("SELECT iban FROM accounts WHERE user_id = ?");
        $stmt->bind_param("s", $user_id);
        $stmt->execute();
        $account_result = $stmt->get_result();
        
        if ($account_result && $account_row = $account_result->fetch_assoc()) {
            $current_iban = $account_row['iban'];
            if ($current_iban && !validateIBAN($current_iban)) {
                // Generate new valid IBAN
                $new_iban = generateIBAN($country ?: 'DE', '20041');
                $stmt = $conn->prepare("UPDATE accounts SET iban = ? WHERE user_id = ?");
                $stmt->bind_param("ss", $new_iban, $user_id);
                $stmt->execute();
                $success = "Customer updated successfully. Invalid IBAN was automatically corrected.";
            } else {
                $success = "Customer updated successfully";
            }
        } else {
            $success = "Customer updated successfully";
        }
        } catch (Exception $e) {
            $error = "Error updating customer: " . $e->getMessage();
        }
        }
    }
}

// Modify status column to only allow active/inactive
try {
    // First update existing values
    $conn->query("UPDATE users SET status = 'active' WHERE status = 'pending'");
    $conn->query("UPDATE users SET status = 'inactive' WHERE status = 'suspended'");
    $conn->query("UPDATE users SET status = 'inactive' WHERE status IS NULL");
    
    // Then modify column to only allow active/inactive and make it NOT NULL
    $conn->query("ALTER TABLE users MODIFY COLUMN status ENUM('active', 'inactive') NOT NULL DEFAULT 'inactive'");
} catch (Exception $e) {
    // Continue if modification fails
}

$customers = [];
$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? 'all';
$account_type_filter = $_GET['account_type'] ?? 'all';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;
$stats = ['total' => 0, 'active' => 0, 'inactive' => 0];

try {
    // Get account statistics
    $result = $conn->query("SELECT COUNT(*) as total FROM users");
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['total'] = $row['total'] ?? 0;
    }
    
    $result = $conn->query("SELECT COUNT(*) as active FROM users WHERE status = 'active'");
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['active'] = $row['active'] ?? 0;
    }
    
    $result = $conn->query("SELECT COUNT(*) as inactive FROM users WHERE status = 'inactive'");
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['inactive'] = $row['inactive'] ?? 0;
    }
    $sql = "SELECT u.*, up.date_of_birth, up.mobile_number, up.address, up.city, up.postcode, up.country, 
                   up.employment_status, up.monthly_income, ukp.status as kyc_status, ukp.tier_level,
                   COALESCE((SELECT account_type FROM accounts WHERE user_id COLLATE utf8mb4_unicode_ci = u.user_id COLLATE utf8mb4_unicode_ci LIMIT 1), 'Standard') as account_type,
                   (SELECT COUNT(*) FROM user_documents WHERE user_id COLLATE utf8mb4_unicode_ci = u.user_id COLLATE utf8mb4_unicode_ci) as document_count,
                   COALESCE(u.phone_verified, 0) as phone_verified
            FROM users u 
            LEFT JOIN user_profiles up ON u.user_id COLLATE utf8mb4_unicode_ci = up.user_id COLLATE utf8mb4_unicode_ci
            LEFT JOIN user_kyc_profiles ukp ON u.user_id COLLATE utf8mb4_unicode_ci = ukp.user_id COLLATE utf8mb4_unicode_ci";
    
    $conditions = [];
    $params = [];
    $types = '';
    
    if ($search) {
        $search_param = '%' . $search . '%';
        $conditions[] = "(u.full_name LIKE ? OR u.email LIKE ? OR u.user_id LIKE ?)";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= 'sss';
    }
    
    if ($filter !== 'all') {
        if ($filter === 'active') {
            $conditions[] = "u.status = 'active'";
        } elseif ($filter === 'inactive') {
            $conditions[] = "u.status = 'inactive'";
        }
    }
    
    if ($account_type_filter !== 'all') {
        $conditions[] = "(SELECT account_type FROM accounts WHERE user_id COLLATE utf8mb4_unicode_ci = u.user_id COLLATE utf8mb4_unicode_ci LIMIT 1) = ?";
        $params[] = $account_type_filter;
        $types .= 's';
    }
    
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(' AND ', $conditions);
    }
    
    $sql .= " ORDER BY u.created_at DESC LIMIT $limit OFFSET $offset";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($sql);
    }
    $customers = $result->fetch_all(MYSQLI_ASSOC);
    
    // Get total count for pagination
    $count_sql = "SELECT COUNT(*) as total FROM users u 
                  LEFT JOIN user_profiles up ON u.user_id COLLATE utf8mb4_unicode_ci = up.user_id COLLATE utf8mb4_unicode_ci
                  LEFT JOIN user_kyc_profiles ukp ON u.user_id COLLATE utf8mb4_unicode_ci = ukp.user_id COLLATE utf8mb4_unicode_ci";
    
    if (!empty($conditions)) {
        $count_sql .= " WHERE " . implode(' AND ', $conditions);
    }
    
    if (!empty($params)) {
        $count_stmt = $conn->prepare($count_sql);
        $count_stmt->bind_param($types, ...$params);
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
    } else {
        $count_result = $conn->query($count_sql);
    }
    if ($count_result) {
        $count_row = $count_result->fetch_assoc();
        $total_customers = $count_row['total'] ?? 0;
    } else {
        $total_customers = 0;
    }
    $total_pages = ceil($total_customers / $limit);
} catch (Exception $e) {
    $db_error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management - EurosBanks Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/responsive.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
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
            position: relative;
            overflow: hidden;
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
            border: 1px solid rgba(255, 255, 255, 0.18);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(31, 38, 135, 0.5);
        }
        
        .section {
            background: rgba(255, 255, 255, 0.9);
            border: none;
            border-radius: 25px;
            padding: 1.2rem;
            margin-bottom: 1rem;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .section:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(31, 38, 135, 0.5);
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #495057;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid #dee2e6;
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
        
        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        
        .status-active { background: #28a745; }
        .status-pending { background: #ffc107; }
        .status-inactive { background: #6c757d; }
        
        .form-control {
            font-size: 0.875rem;
            border-radius: 15px;
            border: 2px solid rgba(102, 126, 234, 0.2);
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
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
        
        .user-avatar {
            width: 24px;
            height: 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            margin-right: 8px;
            color: #fff;
        }
        
        .user-avatar-large {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #fff;
            font-weight: bold;
            margin: 0 auto;
        }
    </style>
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
            <nav class="col-md-2 d-md-block sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="customers.php">
                                <i class="fas fa-users me-2"></i>Customers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="transactions.php">
                                <i class="fas fa-exchange-alt me-2"></i>Transactions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="applications.php">
                                <i class="fas fa-file-alt me-2"></i>Applications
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
                            <i class="fas fa-users me-2 text-primary"></i>Customer Management
                        </h1>
                        <p class="text-muted mb-0">Manage and monitor customers</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary d-md-none me-2" onclick="toggleSidebar()" aria-label="Toggle navigation menu">
                            <i class="fas fa-bars"></i>
                        </button>
                        <button class="btn btn-success btn-sm me-2" aria-label="Export customer data">
                            <i class="fas fa-download me-1" aria-hidden="true"></i>Export Data
                        </button>
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-primary"><?= $stats['total'] ?></h3>
                                <p class="text-muted mb-0">Total Accounts</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?= $stats['active'] ?></h3>
                                <p class="text-muted mb-0">Active</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-secondary"><?= $stats['inactive'] ?></h3>
                                <p class="text-muted mb-0">Inactive</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Live Operational Alerts -->
                <div class="section mb-4">
                    <div class="section-title">Operational Alerts</div>
                    <div id="operationalAlerts">
                        <div class="text-center text-muted">
                            <i class="fas fa-spinner fa-spin me-2"></i>Loading alerts...
                        </div>
                    </div>
                </div>
                
            <div class="section">
                <div class="section-title">User Management</div>
                
                <div class="row mb-3">
                    <div class="col-md-8">
                        <form method="GET" class="d-flex">
                            <input type="text" class="form-control me-2" name="search" 
                                   placeholder="Search users..." 
                                   value="<?= htmlspecialchars($search) ?>"
                                   aria-label="Search customers">
                            <button type="submit" class="btn btn-primary" aria-label="Search">
                                <i class="fas fa-search" aria-hidden="true"></i>
                                <span class="visually-hidden">Search</span>
                            </button>
                        </form>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="btn-group" role="group">
                            <?php if (isSuperAdmin()): ?>
                            <a href="bulk_edit_safe.php" class="btn btn-outline-secondary" aria-label="Bulk edit customers">
                                <i class="fas fa-edit me-1" aria-hidden="true"></i>Bulk Edit
                            </a>
                            <?php endif; ?>
                            <a href="add_customer.php" class="btn btn-outline-primary" aria-label="Add new customer">
                                <i class="fas fa-plus me-1" aria-hidden="true"></i>Add User
                            </a>
                        </div>
                    </div>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?= $success ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($db_error)): ?>
                    <div class="alert alert-danger">Database Error: <?= htmlspecialchars($db_error) ?></div>
                <?php endif; ?>
                
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="btn-group me-2" role="group">
                            <a href="?filter=all<?= $search ? '&search=' . urlencode($search) : '' ?><?= $account_type_filter !== 'all' ? '&account_type=' . urlencode($account_type_filter) : '' ?>" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">All</a>
                            <a href="?filter=active<?= $search ? '&search=' . urlencode($search) : '' ?><?= $account_type_filter !== 'all' ? '&account_type=' . urlencode($account_type_filter) : '' ?>" class="btn <?= $filter === 'active' ? 'btn-success' : 'btn-outline-success' ?>">Active</a>
                            <a href="?filter=inactive<?= $search ? '&search=' . urlencode($search) : '' ?><?= $account_type_filter !== 'all' ? '&account_type=' . urlencode($account_type_filter) : '' ?>" class="btn <?= $filter === 'inactive' ? 'btn-secondary' : 'btn-outline-secondary' ?>">Inactive</a>
                        </div>
                        <div class="btn-group" role="group">
                            <a href="?account_type=all<?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . urlencode($filter) : '' ?>" class="btn <?= $account_type_filter === 'all' ? 'btn-info' : 'btn-outline-info' ?>">All Types</a>
                            <a href="?account_type=personal<?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . urlencode($filter) : '' ?>" class="btn <?= $account_type_filter === 'personal' ? 'btn-info' : 'btn-outline-info' ?>">Personal</a>
                            <a href="?account_type=business<?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . urlencode($filter) : '' ?>" class="btn <?= $account_type_filter === 'business' ? 'btn-info' : 'btn-outline-info' ?>">Business</a>
                            <a href="?account_type=student<?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . urlencode($filter) : '' ?>" class="btn <?= $account_type_filter === 'student' ? 'btn-info' : 'btn-outline-info' ?>">Student</a>
                            <a href="?account_type=teen<?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . urlencode($filter) : '' ?>" class="btn <?= $account_type_filter === 'teen' ? 'btn-info' : 'btn-outline-info' ?>">Teen</a>
                            <a href="?account_type=joint<?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . urlencode($filter) : '' ?>" class="btn <?= $account_type_filter === 'joint' ? 'btn-info' : 'btn-outline-info' ?>">Joint</a>
                            <a href="?account_type=corporate<?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . urlencode($filter) : '' ?>" class="btn <?= $account_type_filter === 'corporate' ? 'btn-info' : 'btn-outline-info' ?>">Corporate</a>
                        </div>
                    </div>
                </div>
                
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" role="table" aria-label="Customer list">
                                <thead>
                                    <tr>
                                        <th scope="col">Customer</th>
                                        <th scope="col">Email</th>
                                        <th scope="col">Phone</th>
                                        <th scope="col">Account Type</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($customers as $customer): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($customer['full_name']) ?></strong><br>
                                            <small>ID: <?= htmlspecialchars($customer['user_id']) ?></small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($customer['email']) ?><br>
                                            <button class="btn btn-xs <?= $customer['email_verified'] ? 'btn-success' : 'btn-warning' ?>" 
                                                    onclick="toggleEmailVerification('<?= $customer['user_id'] ?>', '<?= $customer['email_verified'] ?? 0 ?>')" 
                                                    style="font-size: 10px; padding: 2px 6px;">
                                                <?= $customer['email_verified'] ? 'Verified' : 'Unverified' ?>
                                            </button>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($customer['mobile_number'] ?? 'N/A') ?><br>
                                            <button class="btn btn-xs <?= $customer['phone_verified'] ? 'btn-success' : 'btn-warning' ?>" 
                                                    onclick="togglePhoneVerification('<?= $customer['user_id'] ?>', '<?= $customer['phone_verified'] ?? 0 ?>')" 
                                                    style="font-size: 10px; padding: 2px 6px;">
                                                <?= $customer['phone_verified'] ? 'Verified' : 'Unverified' ?>
                                            </button>
                                        </td>
                                        <td><span class="badge bg-info"><?= htmlspecialchars($customer['account_type'] ?? 'Standard') ?></span></td>
                                        <td>
                                            <?php 
                                            $status = $customer['status'] ?? 'inactive';
                                            if ($status === 'active') {
                                                echo '<span class="badge bg-success">Active</span>';
                                            } else {
                                                echo '<span class="badge bg-secondary">Inactive</span>';
                                            }
                                            ?>
                                        </td>
                                        <td style="width: 350px;">
                                            <div class="d-flex gap-2">
                                                <?php if ($status === 'active'): ?>
                                                    <button class="btn btn-sm btn-warning" style="width: 90px;" onclick="deactivateCustomer('<?= $customer['user_id'] ?>')" aria-label="Deactivate <?= htmlspecialchars($customer['full_name']) ?>">Deactivate</button>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-success" style="width: 90px;" onclick="activateCustomer('<?= $customer['user_id'] ?>')" aria-label="Activate <?= htmlspecialchars($customer['full_name']) ?>">Activate</button>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-primary" style="width: 60px;" onclick="editCustomer('<?= $customer['user_id'] ?>')" aria-label="Edit <?= htmlspecialchars($customer['full_name']) ?>">Edit</button>
                                                <button class="btn btn-sm btn-warning" style="width: 70px;" onclick="resetPassword('<?= $customer['user_id'] ?>')" aria-label="Reset password for <?= htmlspecialchars($customer['full_name']) ?>">Reset</button>
                                                <a href="kyc_management.php?filter=all" class="btn btn-sm btn-info" style="width: 50px;" aria-label="View KYC for <?= htmlspecialchars($customer['full_name']) ?>">KYC</a>
                                                <?php if (isSuperAdmin()): ?>
                                                <a href="delete_customer.php?user_id=<?= urlencode($customer['user_id']) ?>" class="btn btn-sm btn-danger" style="width: 60px;" onclick="return confirm('Are you sure you want to delete this customer? This action cannot be undone!')" aria-label="Delete <?= htmlspecialchars($customer['full_name']) ?>">Delete</a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page - 1 ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . $filter : '' ?><?= $account_type_filter !== 'all' ? '&account_type=' . $account_type_filter : '' ?>">&laquo; Previous</a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . $filter : '' ?><?= $account_type_filter !== 'all' ? '&account_type=' . $account_type_filter : '' ?>"><?= $i ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page + 1 ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $filter !== 'all' ? '&filter=' . $filter : '' ?><?= $account_type_filter !== 'all' ? '&account_type=' . $account_type_filter : '' ?>">Next &raquo;</a>
                        </li>
                        <?php endif; ?>
                    </ul>
                    <div class="text-center text-muted">
                        Showing <?= ($offset + 1) ?> to <?= min($offset + $limit, $total_customers) ?> of <?= $total_customers ?> customers
                    </div>
                </nav>
                <?php endif; ?>
            </div>
            </main>
        </div>
    </div>
    
    <!-- Edit Customer Modal -->
    <div class="modal fade" id="editCustomerModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Customer Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Customer Overview -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="text-center">
                                                <div class="user-avatar-large mb-2" id="customer_avatar"></div>
                                                <h6 id="customer_name_display"></h6>
                                                <small class="text-muted" id="customer_id_display"></small>
                                            </div>
                                        </div>
                                        <div class="col-md-9">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <strong>Account Balance:</strong><br>
                                                    <span class="text-success h5" id="account_balance"></span>
                                                </div>
                                                <div class="col-md-4">
                                                    <strong>IBAN:</strong><br>
                                                    <span id="account_iban" style="font-family: monospace;"></span>
                                                </div>
                                                <div class="col-md-4">
                                                    <strong>KYC Status:</strong><br>
                                                    <span id="kyc_status_badge"></span>
                                                </div>
                                            </div>
                                            <div class="row mt-3">
                                                <div class="col-md-4">
                                                    <strong>Account Type:</strong><br>
                                                    <span id="account_type_badge"></span>
                                                </div>
                                                <div class="col-md-4">
                                                    <strong>Loan Status:</strong><br>
                                                    <div id="loan_status_summary"></div>
                                                </div>
                                                <div class="col-md-4">
                                                    <strong>Transactions:</strong><br>
                                                    <span id="transaction_count"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Edit Form -->
                    <form method="POST" id="editCustomerForm">
                        <input type="hidden" name="action" value="edit_customer">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="user_id" id="edit_user_id">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="mb-3"><i class="fas fa-user me-2"></i>Personal Information</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="email" id="edit_email" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Mobile Number</label>
                                    <input type="text" name="mobile_number" id="edit_mobile_number" class="form-control">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Date of Birth</label>
                                    <input type="date" name="date_of_birth" id="edit_date_of_birth" class="form-control">
                                </div>
                                

                            </div>
                            
                            <div class="col-md-6">
                                <h6 class="mb-3"><i class="fas fa-briefcase me-2"></i>Employment & Status</h6>
                                

                                
                                <div class="mb-3">
                                    <label class="form-label">Employment Status</label>
                                    <select name="employment_status" id="edit_employment_status" class="form-select">
                                        <option value="">Select Status</option>
                                        <option value="employed">Employed</option>
                                        <option value="self_employed">Self Employed</option>
                                        <option value="unemployed">Unemployed</option>
                                        <option value="student">Student</option>
                                        <option value="retired">Retired</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Monthly Income</label>
                                    <input type="number" name="monthly_income" id="edit_monthly_income" class="form-control" step="0.01">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Account Status *</label>
                                    <select name="status" id="edit_status" class="form-select" required>
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <h6 class="mb-3"><i class="fas fa-map-marker-alt me-2"></i>Address Information</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea name="address" id="edit_address" class="form-control" rows="2"></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">City</label>
                                            <input type="text" name="city" id="edit_city" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Postal Code</label>
                                            <input type="text" name="postcode" id="edit_postcode" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Country</label>
                                            <input type="text" name="country" id="edit_country" class="form-control">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="editCustomerForm" class="btn btn-primary">Update Customer</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Custom Change Password Modal -->
    <div id="passwordModal" class="password-modal" style="display: none;">
        <div class="password-modal-overlay"></div>
        <div class="password-modal-content">
            <div class="password-modal-header">
                <div class="password-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3>Secure Password Change</h3>
                <button class="password-close" onclick="closePasswordModal()">&times;</button>
            </div>
            <div class="password-modal-body">
                <div id="passwordAlert"></div>
                <form id="customChangePasswordForm">
                    <div class="password-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="current_password" placeholder="Current Password" required>
                    </div>
                    <div class="password-field">
                        <i class="fas fa-key"></i>
                        <input type="password" name="new_password" placeholder="New Password" required>
                    </div>
                    <div class="password-field">
                        <i class="fas fa-check-circle"></i>
                        <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                    </div>
                </form>
            </div>
            <div class="password-modal-footer">
                <button class="btn-cancel" onclick="closePasswordModal()">Cancel</button>
                <button class="btn-change" onclick="submitPasswordChange()">Change Password</button>
            </div>
        </div>
    </div>
    
    <style>
    .password-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .password-modal-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(8px);
    }
    
    .password-modal-content {
        position: relative;
        width: 400px;
        background: linear-gradient(145deg, #ffffff, #f0f0f0);
        border-radius: 20px;
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
        overflow: hidden;
        animation: modalSlideIn 0.3s ease;
    }
    
    @keyframes modalSlideIn {
        from { transform: translateY(-50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    
    .password-modal-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 25px;
        text-align: center;
        position: relative;
    }
    
    .password-icon {
        font-size: 2.5rem;
        margin-bottom: 10px;
    }
    
    .password-modal-header h3 {
        margin: 0;
        font-weight: 600;
    }
    
    .password-close {
        position: absolute;
        top: 15px;
        right: 20px;
        background: none;
        border: none;
        color: white;
        font-size: 24px;
        cursor: pointer;
        opacity: 0.8;
    }
    
    .password-close:hover {
        opacity: 1;
    }
    
    .password-modal-body {
        padding: 30px;
    }
    
    .password-field {
        position: relative;
        margin-bottom: 20px;
    }
    
    .password-field i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #667eea;
        z-index: 1;
    }
    
    .password-field input {
        width: 100%;
        padding: 15px 15px 15px 45px;
        border: 2px solid #e1e5e9;
        border-radius: 12px;
        font-size: 14px;
        transition: all 0.3s ease;
        background: #f8f9fa;
    }
    
    .password-field input:focus {
        outline: none;
        border-color: #667eea;
        background: white;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    .password-modal-footer {
        padding: 20px 30px 30px;
        display: flex;
        gap: 15px;
        justify-content: flex-end;
    }
    
    .btn-cancel, .btn-change {
        padding: 12px 25px;
        border: none;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .btn-cancel {
        background: #6c757d;
        color: white;
    }
    
    .btn-cancel:hover {
        background: #5a6268;
        transform: translateY(-2px);
    }
    
    .btn-change {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .btn-change:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
    }
    
    #passwordAlert .alert {
        border-radius: 10px;
        margin-bottom: 20px;
    }
    </style>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('show');
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth < 768 && !e.target.closest('.sidebar') && !e.target.closest('[onclick="toggleSidebar()"]')) {
                document.querySelector('.sidebar').classList.remove('show');
            }
        });
        
        function editCustomer(userId) {
            // Fetch fresh customer data from database
            fetch('get_customer_data.php?user_id=' + encodeURIComponent(userId))
                .then(response => {
                    console.log('Response status:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('Response data:', data);
                    if (data.success && data.customer) {
                        const customer = data.customer;
                        
                        // Set overview data with null checks
                        const nameEl = document.getElementById('customer_name_display');
                        if (nameEl) nameEl.textContent = customer.full_name || 'N/A';
                        
                        const idEl = document.getElementById('customer_id_display');
                        if (idEl) idEl.textContent = 'ID: ' + customer.user_id;
                        
                        const avatarEl = document.getElementById('customer_avatar');
                        if (avatarEl) avatarEl.textContent = (customer.full_name || 'U').charAt(0).toUpperCase();
                        
                        const balanceEl = document.getElementById('account_balance');
                        if (balanceEl) balanceEl.textContent = '€' + parseFloat(customer.balance || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
                        
                        const iban = customer.iban || 'No IBAN';
                        const ibanEl = document.getElementById('account_iban');
                        if (ibanEl) ibanEl.textContent = iban.length > 4 ? iban.replace(/.{4}/g, '$& ').trim() : iban;
                        
                        const typeEl = document.getElementById('account_type_badge');
                        if (typeEl) typeEl.innerHTML = '<span class="badge bg-info">' + (customer.account_type || 'Standard') + '</span>';
                        
                        const kycStatus = customer.kyc_status || 'pending';
                        const kycClass = kycStatus === 'verified' ? 'success' : kycStatus === 'rejected' ? 'danger' : 'warning';
                        const kycEl = document.getElementById('kyc_status_badge');
                        if (kycEl) kycEl.innerHTML = '<span class="badge bg-' + kycClass + '">' + kycStatus.charAt(0).toUpperCase() + kycStatus.slice(1) + '</span>';
                        
                        const transEl = document.getElementById('transaction_count');
                        if (transEl) transEl.textContent = (customer.transaction_count || 0) + ' transactions';
                        
                        // Set loan status
                        const loanEl = document.getElementById('loan_status_summary');
                        if (loanEl) {
                            if (customer.loans && customer.loans.length > 0) {
                                let loanHtml = '';
                                customer.loans.forEach(loan => {
                                    const statusClass = loan.status === 'active' ? 'success' : 
                                                      loan.status === 'approved' ? 'info' : 
                                                      loan.status === 'pending' ? 'warning' : 
                                                      loan.status === 'defaulted' ? 'danger' : 'secondary';
                                    loanHtml += `<span class="badge bg-${statusClass} me-1 mb-1">${loan.loan_type} €${parseFloat(loan.amount).toLocaleString()} (${loan.status})</span>`;
                                });
                                loanEl.innerHTML = loanHtml;
                            } else {
                                loanEl.innerHTML = '<span class="text-muted">No active loans</span>';
                            }
                        }
                        
                        // Show modal
                        const modal = new bootstrap.Modal(document.getElementById('editCustomerModal'));
                        modal.show();
                        
                        // Set form data
                        document.getElementById('edit_user_id').value = customer.user_id;
                        document.getElementById('edit_full_name').value = customer.full_name || '';
                        document.getElementById('edit_email').value = customer.email || '';
                        document.getElementById('edit_mobile_number').value = customer.mobile_number || '';
                        document.getElementById('edit_date_of_birth').value = customer.date_of_birth || '';
                        document.getElementById('edit_employment_status').value = customer.employment_status || '';
                        document.getElementById('edit_monthly_income').value = customer.monthly_income || '';
                        document.getElementById('edit_status').value = customer.status || 'inactive';
                        document.getElementById('edit_address').value = customer.address || '';
                        document.getElementById('edit_city').value = customer.city || '';
                        document.getElementById('edit_postcode').value = customer.postcode || '';
                        document.getElementById('edit_country').value = customer.country || '';
                        

                    } else {
                        alert('Error loading customer data: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to load customer data: ' + error.message);
                });
        }
        
        function activateCustomer(userId) {
            if (confirm('Activate this customer account?')) {
                window.location.href = 'quick_customer_edit.php?id=' + userId + '&action=activate';
            }
        }
        
        function deactivateCustomer(userId) {
            if (confirm('Deactivate this customer account?')) {
                window.location.href = 'quick_customer_edit.php?id=' + userId + '&action=deactivate';
            }
        }
        
        function toggleEmailVerification(userId, currentStatus) {
            const action = currentStatus == '1' ? 'unverify' : 'verify';
            if (confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} this customer's email?`)) {
                window.location.href = 'toggle_email_verification.php?user_id=' + userId + '&status=' + currentStatus;
            }
        }
        
        function togglePhoneVerification(userId, currentStatus) {
            const action = currentStatus == '1' ? 'unverify' : 'verify';
            if (confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} this customer's phone?`)) {
                window.location.href = 'toggle_phone_verification.php?user_id=' + userId + '&status=' + currentStatus;
            }
        }
        
        // Password modal functions removed here - using shared include version
        
        function resetPassword(userId) {
            if (confirm('Reset password for this customer?')) {
                window.open('../reset_customer_password.php?user_id=' + userId, 'resetPassword', 'width=600,height=500,scrollbars=yes,resizable=yes');
            }
        }
        
        // Load operational alerts
        function loadOperationalAlerts() {
            fetch('get_live_activities.php')
                .then(response => response.json())
                .then(data => {
                    const alertsContainer = document.getElementById('operationalAlerts');
                    if (data.success && data.alerts && data.alerts.length > 0) {
                        let html = '';
                        data.alerts.forEach(alert => {
                            const alertClass = alert.type === 'error' ? 'danger' : 
                                             alert.type === 'warning' ? 'warning' : 
                                             alert.type === 'success' ? 'success' : 'info';
                            const icon = alert.type === 'error' ? 'exclamation-triangle' : 
                                       alert.type === 'warning' ? 'exclamation-circle' : 
                                       alert.type === 'success' ? 'check-circle' : 'info-circle';
                            
                            html += `<div class="alert alert-${alertClass} alert-dismissible fade show mb-2">
                                        <i class="fas fa-${icon} me-2"></i>
                                        <strong>${alert.title}:</strong> ${alert.message}
                                        <small class="d-block mt-1 text-muted">${alert.timestamp}</small>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                     </div>`;
                        });
                        alertsContainer.innerHTML = html;
                    } else {
                        alertsContainer.innerHTML = '<div class="text-center text-muted"><i class="fas fa-check-circle me-2 text-success"></i>All systems operational</div>';
                    }
                })
                .catch(error => {
                    document.getElementById('operationalAlerts').innerHTML = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>Unable to load alerts</div>';
                });
        }
        
        // Load alerts on page load and refresh every 30 seconds
        document.addEventListener('DOMContentLoaded', function() {
            loadOperationalAlerts();
            setInterval(loadOperationalAlerts, 30000);
        });

    </script>
</body>
</html>

