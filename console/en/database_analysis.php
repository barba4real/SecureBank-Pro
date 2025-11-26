<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

// Fallback function for application approval and account creation
if (!function_exists('approveApplicationAndCreateAccount')) {
    function approveApplicationAndCreateAccount($app_id, $admin_username) {
        global $conn;
        
        try {
            // Get application details
            $stmt = $conn->prepare("SELECT * FROM applications WHERE id = ?");
            $stmt->bind_param("i", $app_id);
            $stmt->execute();
            $app = $stmt->get_result()->fetch_assoc();
            
            if (!$app) {
                return ['success' => false, 'message' => 'Application not found'];
            }
            
            $data = json_decode($app['form_data'], true);
            $type = $app['application_type'];
            
            // Generate user_id
            $letters = 'ABCDEFGHIJKLMNPQRSTUVWXYZ';
            $random_letter = $letters[random_int(0, 23)];
            $hex_part = bin2hex(random_bytes(4));
            $user_id = 'USR' . $random_letter . strtoupper(substr($hex_part, 0, 7));
            
            $conn->begin_transaction();
            
            // Extract user info
            $user_info = extractUserInfo($type, $data);
            
            // Create user - check if table exists
            $result = $conn->query("SHOW TABLES LIKE 'users'");
            if ($result->num_rows > 0) {
                $stmt = $conn->prepare("INSERT INTO users (user_id, full_name, email, status, created_at) VALUES (?, ?, ?, 'active', NOW())");
                $stmt->bind_param('sss', $user_id, $user_info['full_name'], $user_info['email']);
                $stmt->execute();
            }
            
            // Create account - check if table exists
            $result = $conn->query("SHOW TABLES LIKE 'accounts'");
            if ($result->num_rows > 0) {
                $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ123456789';
                $acc_random = '';
                for ($i = 0; $i < 12; $i++) {
                    $acc_random .= $chars[rand(0, strlen($chars) - 1)];
                }
                $account_id = 'ACC' . $acc_random;
                $account_number = '1000' . str_pad(rand(100000, 999999), 6, '0', STR_PAD_LEFT);
                $country = $data['country'] ?? 'DE';
                $iban = $country . '89' . $account_number . '0000000000';
                
                $stmt = $conn->prepare("INSERT INTO accounts (account_id, user_id, account_number, iban, balance, status, account_type) VALUES (?, ?, ?, ?, 0.00, 'active', 'savings')");
                $stmt->bind_param('ssss', $account_id, $user_id, $account_number, $iban);
                $stmt->execute();
            }
            
            // Create profile - check if table exists
            $result = $conn->query("SHOW TABLES LIKE 'user_profiles'");
            if ($result->num_rows > 0) {
                $mobile_number = $user_info['phone'];
                $address = $data['address'] ?? '';
                $city = $data['city'] ?? '';
                $date_of_birth = $data['date_of_birth'] ?? null;
                
                $stmt = $conn->prepare("INSERT INTO user_profiles (user_id, mobile_number, date_of_birth, address, city, country, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param('ssssss', $user_id, $mobile_number, $date_of_birth, $address, $city, $country);
                $stmt->execute();
            }
            
            $conn->commit();
            
            // Delete the application record after successful account creation
            $stmt = $conn->prepare("DELETE FROM applications WHERE id = ?");
            $stmt->bind_param('i', $app_id);
            $stmt->execute();
            
            return [
                'success' => true, 
                'user_id' => $user_id, 
                'account_number' => $account_number,
                'message' => 'Customer account created successfully'
            ];
            
        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollback();
            }
            return ['success' => false, 'message' => 'Account creation failed: ' . $e->getMessage()];
        }
    }
    
    function extractUserInfo($type, $data) {
        switch ($type) {
            case 'personal':
            case 'student':
            case 'teen':
                return [
                    'full_name' => trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? '')),
                    'email' => $data['email_address'] ?? $data['email'] ?? '',
                    'phone' => $data['phone_number'] ?? $data['phone'] ?? ''
                ];
            case 'business':
            case 'corporate':
                return [
                    'full_name' => $data['legal_business_name'] ?? $data['legal_name'] ?? '',
                    'email' => $data['contact_email'] ?? '',
                    'phone' => $data['contact_phone'] ?? ''
                ];
            case 'joint':
                return [
                    'full_name' => trim(($data['holder1_first_name'] ?? '') . ' ' . ($data['holder1_last_name'] ?? '')),
                    'email' => $data['holder1_email'] ?? '',
                    'phone' => $data['holder1_phone'] ?? ''
                ];
            default:
                return ['full_name' => '', 'email' => '', 'phone' => ''];
        }
    }
}

if (!isSuperAdmin()) {
    header('Location: dashboard.php');
    exit;
}

$analysis = [];

try {
    // Get table counts
    $tables = ['users', 'accounts', 'user_profiles', 'applications'];
    
    foreach ($tables as $table) {
        try {
            $result = $conn->query("SELECT COUNT(*) as count FROM $table");
            $analysis['counts'][$table] = $result ? $result->fetch_assoc()['count'] : 0;
        } catch (Exception $e) {
            $analysis['counts'][$table] = 'Table not found';
        }
    }
    
    // Enhanced Orphaned Records Analysis
    $orphaned_checks = [
        'users_without_accounts' => "SELECT COUNT(*) as count FROM users u LEFT JOIN accounts a ON u.user_id = a.user_id WHERE a.user_id IS NULL",
        'accounts_without_users' => "SELECT COUNT(*) as count FROM accounts a LEFT JOIN users u ON a.user_id = u.user_id WHERE u.user_id IS NULL",
        'users_without_profiles' => "SELECT COUNT(*) as count FROM users u LEFT JOIN user_profiles up ON u.user_id = up.user_id WHERE up.user_id IS NULL",
        'profiles_without_users' => "SELECT COUNT(*) as count FROM user_profiles up LEFT JOIN users u ON up.user_id = u.user_id WHERE u.user_id IS NULL",
        'documents_without_users' => "SELECT COUNT(*) as count FROM user_documents ud LEFT JOIN users u ON ud.user_id = u.user_id WHERE u.user_id IS NULL",
        'documents_without_profiles' => "SELECT COUNT(*) as count FROM user_documents ud LEFT JOIN user_profiles up ON ud.user_id = up.user_id WHERE up.user_id IS NULL",
        'documents_without_accounts' => "SELECT COUNT(*) as count FROM user_documents ud LEFT JOIN accounts a ON ud.user_id = a.user_id WHERE a.user_id IS NULL",
        'kyc_without_users' => "SELECT COUNT(*) as count FROM kyc_profiles kyc LEFT JOIN users u ON kyc.user_id = u.user_id WHERE u.user_id IS NULL",
        'transactions_without_accounts' => "SELECT COUNT(*) as count FROM transactions t LEFT JOIN accounts a ON t.account_id = a.account_id WHERE a.account_id IS NULL",
        'sessions_without_users' => "SELECT COUNT(*) as count FROM sessions s LEFT JOIN users u ON s.user_id = u.user_id WHERE u.user_id IS NULL",
        'applications_without_users' => "SELECT COUNT(*) as count FROM applications a LEFT JOIN users u ON a.user_id = u.user_id WHERE u.user_id IS NULL"
    ];
    
    foreach ($orphaned_checks as $key => $query) {
        try {
            $result = $conn->query($query);
            $analysis['orphaned'][$key] = $result ? $result->fetch_assoc()['count'] : 0;
        } catch (Exception $e) {
            $analysis['orphaned'][$key] = 'N/A';
        }
    }
    
    // Enhanced Duplicate Records Analysis
    $duplicate_checks = [
        'duplicate_user_ids' => "SELECT COUNT(*) as count FROM (SELECT user_id FROM users GROUP BY user_id HAVING COUNT(*) > 1) as dups",
        'duplicate_emails' => "SELECT COUNT(*) as count FROM (SELECT email FROM users WHERE email IS NOT NULL AND email != '' GROUP BY email HAVING COUNT(*) > 1) as dups",
        'duplicate_account_numbers' => "SELECT COUNT(*) as count FROM (SELECT account_number FROM accounts WHERE account_number IS NOT NULL GROUP BY account_number HAVING COUNT(*) > 1) as dups",
        'duplicate_ibans' => "SELECT COUNT(*) as count FROM (SELECT iban FROM accounts WHERE iban IS NOT NULL GROUP BY iban HAVING COUNT(*) > 1) as dups",
        'duplicate_phone_numbers' => "SELECT COUNT(*) as count FROM (SELECT phone FROM user_profiles WHERE phone IS NOT NULL AND phone != '' GROUP BY phone HAVING COUNT(*) > 1) as dups"
    ];
    
    foreach ($duplicate_checks as $key => $query) {
        try {
            $result = $conn->query($query);
            $analysis['duplicates'][$key] = $result ? $result->fetch_assoc()['count'] : 0;
        } catch (Exception $e) {
            $analysis['duplicates'][$key] = 'N/A';
        }
    }
    
    // Enhanced Invalid Data Analysis
    $invalid_checks = [
        'invalid_user_id_format' => "SELECT COUNT(*) as count FROM users WHERE user_id NOT REGEXP '^USR[A-Z][A-F0-9]{7}$'",
        'users_missing_name' => "SELECT COUNT(*) as count FROM users WHERE full_name IS NULL OR full_name = ''",
        'users_missing_email' => "SELECT COUNT(*) as count FROM users WHERE email IS NULL OR email = ''",
        'invalid_email_format' => "SELECT COUNT(*) as count FROM users WHERE email IS NOT NULL AND email != '' AND email NOT REGEXP '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\\.[A-Za-z]{2,}$'",
        'invalid_account_status' => "SELECT COUNT(*) as count FROM users WHERE status NOT IN ('active', 'inactive', 'suspended', 'pending')",
        'accounts_missing_iban' => "SELECT COUNT(*) as count FROM accounts WHERE iban IS NULL OR iban = ''",
        'accounts_missing_number' => "SELECT COUNT(*) as count FROM accounts WHERE account_number IS NULL OR account_number = ''",
        'negative_balances' => "SELECT COUNT(*) as count FROM accounts WHERE balance < 0"
    ];
    
    foreach ($invalid_checks as $key => $query) {
        try {
            $result = $conn->query($query);
            $analysis['invalid'][$key] = $result ? $result->fetch_assoc()['count'] : 0;
        } catch (Exception $e) {
            $analysis['invalid'][$key] = 'N/A';
        }
    }
    
    // Sample orphaned data for review
    
    // Sample users without accounts
    $result = $conn->query("SELECT u.user_id, u.full_name, u.email, u.status FROM users u LEFT JOIN accounts a ON u.user_id = a.user_id WHERE a.user_id IS NULL LIMIT 10");
    $analysis['samples']['users_without_accounts'] = [];
    while ($row = $result->fetch_assoc()) {
        $analysis['samples']['users_without_accounts'][] = $row;
    }
    
    // Sample users without profiles
    $result = $conn->query("SELECT u.user_id, u.full_name, u.email FROM users u LEFT JOIN user_profiles up ON u.user_id = up.user_id WHERE up.user_id IS NULL LIMIT 10");
    $analysis['samples']['users_without_profiles'] = [];
    while ($row = $result->fetch_assoc()) {
        $analysis['samples']['users_without_profiles'][] = $row;
    }
    
} catch (Exception $e) {
    $analysis['error'] = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Analysis Report - EurosBanks Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold">
                <i class="fas fa-university me-2"></i>EurosBanks Console
            </span>
            <div class="navbar-nav ms-auto">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                </a>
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
    
    <div class="container mt-4">
        <h2><i class="fas fa-chart-line me-2"></i>Database Analysis Report</h2>
        <p class="text-muted">Comprehensive analysis of user-related tables and data integrity</p>
        
        <?php if (isset($analysis['error'])): ?>
            <div class="alert alert-danger">Error: <?= htmlspecialchars($analysis['error']) ?></div>
        <?php endif; ?>
        
        <!-- Table Counts -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-table me-2"></i>Table Record Counts</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($analysis['counts'] ?? [] as $table => $count): ?>
                            <div class="col-md-3 mb-2">
                                <strong><?= ucfirst(str_replace('_', ' ', $table)) ?>:</strong> 
                                <span class="badge bg-info"><?= $count ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Orphaned Records -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-unlink me-2"></i>Orphaned Records Analysis</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($analysis['orphaned'] ?? [] as $type => $count): ?>
                            <div class="col-md-6 mb-2">
                                <strong><?= ucfirst(str_replace('_', ' ', $type)) ?>:</strong> 
                                <span class="badge <?= $count > 0 ? 'bg-warning' : 'bg-success' ?>"><?= $count ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs" id="analysisTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab">
                    <i class="fas fa-chart-pie me-1"></i>Overview
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="orphaned-tab" data-bs-toggle="tab" data-bs-target="#orphaned" type="button" role="tab">
                    <i class="fas fa-unlink me-1"></i>Orphaned Records
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="duplicates-tab" data-bs-toggle="tab" data-bs-target="#duplicates" type="button" role="tab">
                    <i class="fas fa-copy me-1"></i>Duplicate Records
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="invalid-tab" data-bs-toggle="tab" data-bs-target="#invalid" type="button" role="tab">
                    <i class="fas fa-exclamation-triangle me-1"></i>Invalid Data
                </button>
            </li>
        </ul>
        
        <div class="tab-content" id="analysisTabContent">
            <div class="tab-pane fade show active" id="overview" role="tabpanel">
                <!-- Data Integrity Summary Cards -->
                <div class="row mb-4 mt-3">
                    <div class="col-md-4">
                        <div class="card border-warning">
                            <div class="card-header bg-warning text-dark">
                                <h6><i class="fas fa-unlink me-2"></i>Orphaned Records</h6>
                            </div>
                            <div class="card-body">
                                <?php 
                                $orphaned_total = 0;
                                foreach ($analysis['orphaned'] ?? [] as $count) {
                                    if (is_numeric($count)) $orphaned_total += $count;
                                }
                                ?>
                                <h4 class="text-warning"><?= $orphaned_total ?></h4>
                                <small class="text-muted">Total orphaned records found</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-danger">
                            <div class="card-header bg-danger text-white">
                                <h6><i class="fas fa-copy me-2"></i>Duplicate Records</h6>
                            </div>
                            <div class="card-body">
                                <?php 
                                $duplicate_total = 0;
                                foreach ($analysis['duplicates'] ?? [] as $count) {
                                    if (is_numeric($count)) $duplicate_total += $count;
                                }
                                ?>
                                <h4 class="text-danger"><?= $duplicate_total ?></h4>
                                <small class="text-muted">Total duplicate records found</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-info">
                            <div class="card-header bg-info text-white">
                                <h6><i class="fas fa-exclamation-triangle me-2"></i>Invalid Data</h6>
                            </div>
                            <div class="card-body">
                                <?php 
                                $invalid_total = 0;
                                foreach ($analysis['invalid'] ?? [] as $count) {
                                    if (is_numeric($count)) $invalid_total += $count;
                                }
                                ?>
                                <h4 class="text-info"><?= $invalid_total ?></h4>
                                <small class="text-muted">Total invalid records found</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="tab-pane fade" id="orphaned" role="tabpanel">
                <div class="card mt-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-unlink me-2"></i>Orphaned Records Analysis</h5>
                        <button class="btn btn-outline-secondary btn-sm" onclick="toggleOrphanedRecords()" id="toggleOrphanedBtn">
                            <i class="fas fa-eye me-1"></i>Show Records
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="orphanedRecordsList" style="display: none;">
                            <div class="row">
                                <?php 
                                $orphaned_labels = [
                                    'users_without_accounts' => 'Users Without Accounts',
                                    'accounts_without_users' => 'Accounts Without Users',
                                    'users_without_profiles' => 'Users Without Profiles',
                                    'profiles_without_users' => 'Profiles Without Users',
                                    'documents_without_users' => 'Documents Without Users',
                                    'kyc_without_users' => 'KYC Records Without Users',
                                    'transactions_without_accounts' => 'Transactions Without Accounts',
                                    'sessions_without_users' => 'Sessions Without Users',
                                    'applications_without_users' => 'Applications Without Users'
                                ];
                                foreach ($orphaned_labels as $key => $label): 
                                    $count = $analysis['orphaned'][$key] ?? 'N/A';
                                ?>
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex justify-content-between align-items-center p-2 border rounded">
                                        <span><?= $label ?></span>
                                        <span class="badge <?= ($count === 'N/A') ? 'bg-secondary' : (($count > 0) ? 'bg-warning' : 'bg-success') ?>">
                                            <?= $count ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="tab-pane fade" id="duplicates" role="tabpanel">
                <div class="card mt-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-copy me-2"></i>Duplicate Records Details</h5>
                        <button class="btn btn-outline-secondary btn-sm" onclick="toggleDuplicateRecords()" id="toggleDuplicateBtn">
                            <i class="fas fa-eye me-1"></i>Show Records
                        </button>
                    </div>
                    <div class="card-body">
                        <?php
                        // Get duplicate emails
                        $duplicateEmails = $conn->query("SELECT email, COUNT(*) as count, GROUP_CONCAT(user_id) as user_ids FROM users WHERE email IS NOT NULL AND email != '' GROUP BY email HAVING COUNT(*) > 1");
                        ?>
                        
                        <div class="row mb-4">
                            <?php 
                            $duplicate_labels = [
                                'duplicate_user_ids' => 'Duplicate User IDs',
                                'duplicate_emails' => 'Duplicate Email Addresses',
                                'duplicate_account_numbers' => 'Duplicate Account Numbers',
                                'duplicate_ibans' => 'Duplicate IBANs',
                                'duplicate_phone_numbers' => 'Duplicate Phone Numbers'
                            ];
                            foreach ($duplicate_labels as $key => $label): 
                                $count = $analysis['duplicates'][$key] ?? 'N/A';
                            ?>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex justify-content-between align-items-center p-2 border rounded">
                                    <span><?= $label ?></span>
                                    <span class="badge <?= ($count === 'N/A') ? 'bg-secondary' : (($count > 0) ? 'bg-danger' : 'bg-success') ?>">
                                        <?= $count ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div id="duplicateRecordsList" style="display: none;">
                            <h6>Detailed Duplicate Analysis</h6>
                            <?php
                            $duplicateEmails = $conn->query("SELECT email, COUNT(*) as count, GROUP_CONCAT(user_id) as user_ids FROM users WHERE email IS NOT NULL AND email != '' GROUP BY email HAVING COUNT(*) > 1");
                            $duplicateAccounts = $conn->query("SELECT account_number, COUNT(*) as count, GROUP_CONCAT(user_id) as user_ids FROM accounts WHERE account_number IS NOT NULL GROUP BY account_number HAVING COUNT(*) > 1");
                            ?>
                            
                            <div class="accordion" id="duplicateAccordion">
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#emailDuplicates">
                                            Duplicate Email Addresses
                                        </button>
                                    </h2>
                                    <div id="emailDuplicates" class="accordion-collapse collapse" data-bs-parent="#duplicateAccordion">
                                        <div class="accordion-body">
                                            <?php if ($duplicateEmails && $duplicateEmails->num_rows > 0): ?>
                                            <div class="table-responsive">
                                                <table class="table table-sm">
                                                    <thead>
                                                        <tr><th>Email</th><th>Count</th><th>User IDs</th></tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php while ($row = $duplicateEmails->fetch_assoc()): ?>
                                                        <tr>
                                                            <td><?= htmlspecialchars($row['email']) ?></td>
                                                            <td><span class="badge bg-danger"><?= $row['count'] ?></span></td>
                                                            <td><?= htmlspecialchars($row['user_ids']) ?></td>
                                                        </tr>
                                                        <?php endwhile; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <?php else: ?>
                                            <p class="text-success">No duplicate email addresses found</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="tab-pane fade" id="invalid" role="tabpanel">
                <div class="card mt-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-exclamation-triangle me-2"></i>Invalid Data Details</h5>
                        <button class="btn btn-outline-secondary btn-sm" onclick="toggleInvalidRecords()" id="toggleInvalidBtn">
                            <i class="fas fa-eye me-1"></i>Show Records
                        </button>
                    </div>
                    <div class="card-body">
                        <?php
                        // Get users with invalid user_id format
                        $invalidUserIds = $conn->query("SELECT user_id, full_name, email FROM users WHERE user_id NOT REGEXP '^USR[A-Z][A-F0-9]{7}$' LIMIT 20");
                        
                        // Get users with missing essential data
                        $missingData = $conn->query("SELECT user_id, full_name, email, status FROM users WHERE full_name IS NULL OR full_name = '' OR email IS NULL OR email = '' LIMIT 20");
                        ?>
                        
                        <div class="row mb-4">
                            <?php 
                            $invalid_labels = [
                                'invalid_user_id_format' => 'Invalid User ID Format',
                                'users_missing_name' => 'Users Missing Name',
                                'users_missing_email' => 'Users Missing Email',
                                'invalid_email_format' => 'Invalid Email Format',
                                'invalid_account_status' => 'Invalid Account Status',
                                'accounts_missing_iban' => 'Accounts Missing IBAN',
                                'accounts_missing_number' => 'Accounts Missing Number',
                                'negative_balances' => 'Negative Account Balances'
                            ];
                            foreach ($invalid_labels as $key => $label): 
                                $count = $analysis['invalid'][$key] ?? 'N/A';
                            ?>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex justify-content-between align-items-center p-2 border rounded">
                                    <span><?= $label ?></span>
                                    <span class="badge <?= ($count === 'N/A') ? 'bg-secondary' : (($count > 0) ? 'bg-danger' : 'bg-success') ?>">
                                        <?= $count ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div id="invalidRecordsList" style="display: none;">
                            <h6>Detailed Invalid Data Analysis</h6>
                            <?php
                            $invalidUserIds = $conn->query("SELECT user_id, full_name, email FROM users WHERE user_id NOT REGEXP '^USR[A-Z][A-F0-9]{7}$' LIMIT 20");
                            $invalidEmails = $conn->query("SELECT user_id, full_name, email FROM users WHERE email IS NOT NULL AND email != '' AND email NOT REGEXP '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\\.[A-Za-z]{2,}$' LIMIT 20");
                            $negativeBalances = $conn->query("SELECT a.account_id, a.account_number, a.balance, u.full_name FROM accounts a JOIN users u ON a.user_id = u.user_id WHERE a.balance < 0 LIMIT 20");
                            $missingNames = $conn->query("SELECT user_id, full_name, email FROM users WHERE full_name IS NULL OR full_name = '' LIMIT 20");
                            $missingEmails = $conn->query("SELECT user_id, full_name, email FROM users WHERE email IS NULL OR email = '' LIMIT 20");
                            ?>
                            
                            <div class="accordion" id="invalidAccordion">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#invalidUserIds">
                                        Invalid User ID Formats
                                    </button>
                                </h2>
                                <div id="invalidUserIds" class="accordion-collapse collapse" data-bs-parent="#invalidAccordion">
                                    <div class="accordion-body">
                                        <?php if ($invalidUserIds && $invalidUserIds->num_rows > 0): ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr><th>User ID</th><th>Name</th><th>Email</th></tr>
                                                </thead>
                                                <tbody>
                                                    <?php while ($row = $invalidUserIds->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><span class="text-danger"><?= htmlspecialchars($row['user_id']) ?></span></td>
                                                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                                                        <td><?= htmlspecialchars($row['email']) ?></td>
                                                    </tr>
                                                    <?php endwhile; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <?php else: ?>
                                        <p class="text-success">All user IDs have valid format</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#invalidEmails">
                                        Invalid Email Formats
                                    </button>
                                </h2>
                                <div id="invalidEmails" class="accordion-collapse collapse" data-bs-parent="#invalidAccordion">
                                    <div class="accordion-body">
                                        <?php if ($invalidEmails && $invalidEmails->num_rows > 0): ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr><th>User ID</th><th>Name</th><th>Invalid Email</th></tr>
                                                </thead>
                                                <tbody>
                                                    <?php while ($row = $invalidEmails->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($row['user_id']) ?></td>
                                                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                                                        <td><span class="text-danger"><?= htmlspecialchars($row['email']) ?></span></td>
                                                    </tr>
                                                    <?php endwhile; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <?php else: ?>
                                        <p class="text-success">All emails have valid format</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#negativeBalances">
                                        Negative Account Balances
                                    </button>
                                </h2>
                                <div id="negativeBalances" class="accordion-collapse collapse" data-bs-parent="#invalidAccordion">
                                    <div class="accordion-body">
                                        <?php if ($negativeBalances && $negativeBalances->num_rows > 0): ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr><th>Account ID</th><th>Account Number</th><th>Balance</th><th>Account Holder</th></tr>
                                                </thead>
                                                <tbody>
                                                    <?php while ($row = $negativeBalances->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($row['account_id']) ?></td>
                                                        <td><?= htmlspecialchars($row['account_number']) ?></td>
                                                        <td><span class="text-danger">€<?= number_format($row['balance'], 2) ?></span></td>
                                                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                                                    </tr>
                                                    <?php endwhile; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <?php else: ?>
                                        <p class="text-success">No negative balances found</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Sample Data -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-users me-2"></i>Users Without Accounts</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($analysis['samples']['users_without_accounts'])): ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr><th>User ID</th><th>Name</th><th>Email</th><th>Status</th><th>Action</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($analysis['samples']['users_without_accounts'] as $user): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($user['user_id']) ?></td>
                                        <td><?= htmlspecialchars($user['full_name']) ?></td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($user['status']) ?></span></td>
                                        <td>
                                            <button class="btn btn-success btn-xs" onclick="createAccountForUser('<?= htmlspecialchars($user['user_id']) ?>')" title="Create account for this user">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                            <button class="btn btn-danger btn-xs" onclick="deleteUser('<?= htmlspecialchars($user['user_id']) ?>')" title="Delete this user">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-muted">No users without accounts found</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-user me-2"></i>Users Without Profiles</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($analysis['samples']['users_without_profiles'])): ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr><th>User ID</th><th>Name</th><th>Email</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($analysis['samples']['users_without_profiles'] as $user): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($user['user_id']) ?></td>
                                        <td><?= htmlspecialchars($user['full_name']) ?></td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-muted">No users without profiles found</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Applications Table Management -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-file-alt me-2"></i>Applications Table Management</h5>
                        <button class="btn btn-outline-light btn-sm" onclick="toggleApplicationsTable()" id="toggleApplicationsBtn">
                            <i class="fas fa-eye-slash me-1"></i>Hide Table
                        </button>
                    </div>
                    <div class="card-body" id="applicationsTableContainer">
                        <div class="table-responsive">
                            <table class="table table-striped" id="applicationsTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th style="width: 120px;">Application ID</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Processed By</th>
                                <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="applicationsTableBody">
                                    <!-- Applications will be loaded here -->
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>
        </div>
        
        <!-- Auto-Create Missing Records -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card border-success">
                    <div class="card-header bg-success text-white">
                        <h5><i class="fas fa-magic me-2"></i>Auto-Create Missing Records</h5>
                    </div>
                    <div class="card-body">
                        <p>Balance incomplete user records by creating missing records OR delete unwanted users:</p>
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Create Missing Records</h6>
                                <button class="btn btn-primary btn-sm mb-2" onclick="createMissingAccounts()" <?= ($analysis['orphaned']['users_without_accounts'] ?? 0) == 0 ? 'disabled' : '' ?>>
                                    <i class="fas fa-plus me-1"></i>Create Missing Accounts (<?= $analysis['orphaned']['users_without_accounts'] ?? 0 ?>)
                                </button><br>
                                <button class="btn btn-info btn-sm" onclick="createMissingProfiles()" <?= ($analysis['orphaned']['users_without_profiles'] ?? 0) == 0 ? 'disabled' : '' ?>>
                                    <i class="fas fa-user-plus me-1"></i>Create Missing Profiles (<?= $analysis['orphaned']['users_without_profiles'] ?? 0 ?>)
                                </button>
                            </div>
                            <div class="col-md-6">
                                <h6>Delete Unwanted Records</h6>
                                <button class="btn btn-warning btn-sm mb-2" onclick="deleteUsersWithoutAccounts()" <?= ($analysis['orphaned']['users_without_accounts'] ?? 0) == 0 ? 'disabled' : '' ?>>
                                    <i class="fas fa-trash me-1"></i>Delete Users Without Accounts (<?= $analysis['orphaned']['users_without_accounts'] ?? 0 ?>)
                                </button><br>
                                <button class="btn btn-secondary btn-sm mb-2" onclick="deleteOrphanedProfiles()" <?= ($analysis['orphaned']['profiles_without_users'] ?? 0) == 0 ? 'disabled' : '' ?>>
                                    <i class="fas fa-user-times me-1"></i>Delete Orphaned Profiles (<?= $analysis['orphaned']['profiles_without_users'] ?? 0 ?>)
                                </button><br>
                                <button class="btn btn-danger btn-sm mb-2" onclick="deleteOrphanedAccounts()" <?= ($analysis['orphaned']['accounts_without_users'] ?? 0) == 0 ? 'disabled' : '' ?>>
                                    <i class="fas fa-credit-card me-1"></i>Delete Orphaned Accounts (<?= $analysis['orphaned']['accounts_without_users'] ?? 0 ?>)
                                </button><br>
                                <button class="btn btn-outline-danger btn-sm" onclick="deleteOrphanedDocuments()" <?= ($analysis['orphaned']['documents_without_users'] ?? 0) == 0 ? 'disabled' : '' ?>>
                                    <i class="fas fa-file-times me-1"></i>Delete Orphaned Documents (<?= $analysis['orphaned']['documents_without_users'] ?? 0 ?>)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="alert alert-info mt-4">
            <i class="fas fa-info-circle me-2"></i>
            <strong>Analysis Complete:</strong> This report shows the current state of your database. 
            Review the findings before proceeding with any cleanup operations.
        </div>
    </div>
    
    <!-- Application View Modal -->
    <div class="modal fade" id="applicationViewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Application Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="applicationViewBody">
                    <!-- Application details will be loaded here -->
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function createMissingAccounts() {
            if (confirm('Create bank accounts for all users without accounts? This will generate account numbers and IBANs.')) {
                fetch('auto_create_records.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'create_accounts'})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Created ${data.count} bank accounts successfully!`);
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                });
            }
        }
        
        function createMissingProfiles() {
            if (confirm('Create user profiles for all users without profiles? This will create basic profile records.')) {
                fetch('auto_create_records.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'create_profiles'})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Created ${data.count} user profiles successfully!`);
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                });
            }
        }
        
        function deleteUsersWithoutAccounts() {
            if (confirm('Delete all users who don\'t have bank accounts? This will also delete their profiles and related data. This cannot be undone!')) {
                fetch('auto_create_records.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'delete_users_without_accounts'})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Deleted ${data.count} users without accounts successfully!`);
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                });
            }
        }
        
        function deleteOrphanedProfiles() {
            if (confirm('Delete all user profiles that don\'t have corresponding users? This cannot be undone!')) {
                fetch('auto_create_records.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'delete_orphaned_profiles'})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Deleted ${data.count} orphaned profiles successfully!`);
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                });
            }
        }
        
        function deleteOrphanedAccounts() {
            if (confirm('Delete all accounts that don\'t have corresponding users? This cannot be undone!')) {
                fetch('auto_create_records.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'delete_orphaned_accounts'})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Deleted ${data.count} orphaned accounts successfully!`);
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                });
            }
        }
        
        function deleteOrphanedDocuments() {
            if (confirm('Delete all documents that don\'t have corresponding users, profiles, or accounts? This cannot be undone!')) {
                fetch('auto_create_records.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'delete_orphaned_documents'})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Deleted ${data.count} orphaned documents successfully!`);
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                });
            }
        }
        
        function toggleInvalidRecords() {
            const recordsList = document.getElementById('invalidRecordsList');
            const toggleBtn = document.getElementById('toggleInvalidBtn');
            
            if (recordsList.style.display === 'none') {
                recordsList.style.display = 'block';
                toggleBtn.innerHTML = '<i class="fas fa-eye-slash me-1"></i>Hide Records';
            } else {
                recordsList.style.display = 'none';
                toggleBtn.innerHTML = '<i class="fas fa-eye me-1"></i>Show Records';
            }
        }
        
        function toggleDuplicateRecords() {
            const recordsList = document.getElementById('duplicateRecordsList');
            const toggleBtn = document.getElementById('toggleDuplicateBtn');
            
            if (recordsList.style.display === 'none') {
                recordsList.style.display = 'block';
                toggleBtn.innerHTML = '<i class="fas fa-eye-slash me-1"></i>Hide Records';
            } else {
                recordsList.style.display = 'none';
                toggleBtn.innerHTML = '<i class="fas fa-eye me-1"></i>Show Records';
            }
        }
        
        function toggleOrphanedRecords() {
            const recordsList = document.getElementById('orphanedRecordsList');
            const toggleBtn = document.getElementById('toggleOrphanedBtn');
            
            if (recordsList.style.display === 'none') {
                recordsList.style.display = 'block';
                toggleBtn.innerHTML = '<i class="fas fa-eye-slash me-1"></i>Hide Records';
            } else {
                recordsList.style.display = 'none';
                toggleBtn.innerHTML = '<i class="fas fa-eye me-1"></i>Show Records';
            }
        }
        
        function createAccountForUser(userId) {
            if (confirm('Create bank account for user ' + userId + '?')) {
                fetch('auto_create_records.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'create_single_account', user_id: userId})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Account created successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                });
            }
        }
        
        function deleteUser(userId) {
            if (confirm('Delete user ' + userId + ' and all related data? This cannot be undone!')) {
                fetch('auto_create_records.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'delete_single_user', user_id: userId})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('User deleted successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                });
            }
        }
        
        // Applications Table Management Functions
        function loadApplications() {
            fetch('../../backend/application_crud.php?action=list')
                .then(response => response.json())
                .then(data => {
                    console.log('Applications data:', data);
                    const tbody = document.getElementById('applicationsTableBody');
                    tbody.innerHTML = '';
                    
                    if (Array.isArray(data) && data.length > 0) {
                        data.forEach(app => {
                            const row = document.createElement('tr');
                            row.innerHTML = `
                                <td>${app.id}</td>
                                <td><span class="text-muted">${app.application_id || 'N/A'}</span></td>
                                <td>${app.application_type}</td>
                                <td><span class="badge bg-${app.status === 'approved' ? 'success' : app.status === 'rejected' ? 'danger' : 'warning'}">${app.status}</span></td>
                                <td>${new Date(app.created_at).toLocaleDateString()}</td>
                                <td><small class="text-muted">${app.processed_by ? 'Admin ID: ' + app.processed_by : 'N/A'}</small></td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="viewApplication(${app.id})">View</button>
                                    ${app.status === 'pending' ? `<button class="btn btn-sm btn-success" onclick="approveApplication(${app.id})">Approve</button>` : ''}
                                    <button class="btn btn-sm btn-primary" onclick="editAppData(${app.id})">Edit</button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteApplication(${app.id})">Delete</button>
                                </td>
                            `;
                            tbody.appendChild(row);
                        });
                    } else {
                        tbody.innerHTML = '<tr><td colspan="7" class="text-center">No applications found</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error loading applications:', error);
                    document.getElementById('applicationsTableBody').innerHTML = '<tr><td colspan="7" class="text-center text-danger">Error loading applications</td></tr>';
                });
        }
        
        function updateAppField(id, field, value) {
            fetch('../../backend/application_crud.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({action: 'update', id: id, field: field, value: value})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Status updated successfully');
                    loadApplications();
                } else {
                    alert('Error updating field: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating field');
            });
        }
        
        function viewApplication(id) {
            fetch(`../../backend/application_crud.php?action=get&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const app = data.application;
                        let formData = {};
                        try {
                            formData = JSON.parse(app.form_data || '{}');
                        } catch (e) {
                            formData = {};
                        }
                        
                        let html = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Basic Information</h6>
                                    <p><strong>ID:</strong> ${app.id}</p>
                                    <p><strong>Application ID:</strong> ${app.application_id || 'N/A'}</p>
                                    <p><strong>Type:</strong> ${app.application_type}</p>
                                    <p><strong>Status:</strong> <span class="badge bg-${app.status === 'approved' ? 'success' : app.status === 'rejected' ? 'danger' : 'warning'}">${app.status}</span></p>
                                    <p><strong>Created:</strong> ${new Date(app.created_at).toLocaleString()}</p>
                                    <p><strong>Processed By:</strong> ${app.processed_by ? 'Admin ID: ' + app.processed_by : 'N/A'}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Form Data</h6>
                        `;
                        
                        for (const [key, value] of Object.entries(formData)) {
                            if (key !== 'uploaded_files' && value) {
                                html += `<p><strong>${key.replace(/_/g, ' ')}:</strong> ${value}</p>`;
                            }
                        }
                        
                        html += `</div></div>`;
                        
                        document.getElementById('applicationViewBody').innerHTML = html;
                        new bootstrap.Modal(document.getElementById('applicationViewModal')).show();
                    } else {
                        alert('Error loading application details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading application details');
                });
        }
        
        function editAppData(id) {
            const modalHtml = `
                <div class="modal fade" id="editStatusModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Application Status</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <label class="form-label">Status:</label>
                                <select class="form-select" id="statusSelect">
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-primary" onclick="saveStatus(${id})">Save</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            new bootstrap.Modal(document.getElementById('editStatusModal')).show();
            
            document.getElementById('editStatusModal').addEventListener('hidden.bs.modal', function() {
                this.remove();
            });
        }
        
        function saveStatus(id) {
            const newStatus = document.getElementById('statusSelect').value;
            updateAppField(id, 'status', newStatus);
            bootstrap.Modal.getInstance(document.getElementById('editStatusModal')).hide();
        }
        
        function deleteApplication(id) {
            if (confirm('Delete this application? This cannot be undone!')) {
                fetch('../../backend/application_crud.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'delete', id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Application deleted successfully');
                        loadApplications();
                    } else {
                        alert('Error: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error deleting application');
                });
            }
        }
        

        
        function toggleApplicationsTable() {
            const container = document.getElementById('applicationsTableContainer');
            const toggleBtn = document.getElementById('toggleApplicationsBtn');
            
            if (container.style.display === 'none') {
                container.style.display = 'block';
                toggleBtn.innerHTML = '<i class="fas fa-eye-slash me-1"></i>Hide Table';
            } else {
                container.style.display = 'none';
                toggleBtn.innerHTML = '<i class="fas fa-eye me-1"></i>Show Table';
            }
        }
        
        function approveApplication(id) {
            if (confirm('Approve this application and create customer account?')) {
                fetch('approve_application.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({app_id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Application approved and account created successfully!');
                        loadApplications();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error approving application');
                });
            }
        }
        
        // Load applications when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadApplications();
        });
        
    </script>
</body>
</html>
<?php
require_once __DIR__ . '/includes/change_password_modal.php';
if (function_exists('renderChangePasswordModal')) { renderChangePasswordModal(); }
?>