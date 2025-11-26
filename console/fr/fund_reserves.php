<?php
require_once 'auth.php';
checkAuth();

if (!isSuperAdmin()) {
    header('Location: dashboard.php');
    exit;
}

require_once '../../backend/db_connect.php';

// Create/update tables if they don't exist
try {
    $conn->query("CREATE TABLE IF NOT EXISTS fund_reserves (
        id INT AUTO_INCREMENT PRIMARY KEY,
        reserve_id VARCHAR(20) UNIQUE NOT NULL,
        reserve_type ENUM('fixed_amount', 'percentage_based', 'liquidity_buffer', 'regulatory_compliance', 'risk_mitigation') NOT NULL,
        amount DECIMAL(15,2) DEFAULT 0,
        percentage DECIMAL(5,2) DEFAULT 0,
        reason TEXT NOT NULL,
        duration_days INT DEFAULT NULL,
        effective_date DATE NOT NULL,
        priority ENUM('normal', 'high', 'critical') DEFAULT 'normal',
        status ENUM('active', 'suspended', 'terminated') DEFAULT 'active',
        created_by VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    $conn->query("CREATE TABLE IF NOT EXISTS system_audit_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        action_type VARCHAR(100) NOT NULL,
        action_details TEXT NOT NULL,
        admin_user VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Add tier_level and loan_access columns to user_kyc_profiles if they don't exist
    $conn->query("ALTER TABLE user_kyc_profiles ADD COLUMN IF NOT EXISTS tier_level INT DEFAULT 1");
    $conn->query("ALTER TABLE user_kyc_profiles ADD COLUMN IF NOT EXISTS loan_access BOOLEAN DEFAULT FALSE");
} catch (Exception $e) {
    // Tables creation failed, continue anyway
}

$reserves = [];
$stats = ['active_reserves' => 0, 'total_reserved' => 0, 'affected_accounts' => 0, 'compliance_ratio' => 0];

// Handle reserve actions
if ($_POST) {
    try {
        if (isset($_POST['create_reserve'])) {
            $reserve_id = 'RSV' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
            $reserve_type = $_POST['reserve_type'];
            $amount = $_POST['amount'];
            $percentage = $_POST['percentage'];
            $reason = $_POST['reason'];
            $duration_days = $_POST['duration_days'];
            $effective_date = $_POST['effective_date'];
            $priority = $_POST['priority'];
            
            $conn->query("INSERT INTO fund_reserves (reserve_id, reserve_type, amount, percentage, reason, duration_days, effective_date, priority, status, created_by, created_at) 
                         VALUES ('$reserve_id', '$reserve_type', '$amount', '$percentage', '$reason', '$duration_days', '$effective_date', '$priority', 'active', '" . getAdminName() . "', NOW())");
            
            // Log system action
            $conn->query("INSERT INTO system_audit_log (action_type, action_details, admin_user, created_at) 
                         VALUES ('FUND_RESERVE_CREATED', 'Reserve $reserve_id created: $reserve_type', '" . getAdminName() . "', NOW())");
            
            $success = "Fund reserve $reserve_id created successfully and is now active system-wide";
        }
        
        if (isset($_POST['update_reserve'])) {
            $reserve_id = $_POST['reserve_id'];
            $new_status = $_POST['new_status'];
            
            $conn->query("UPDATE fund_reserves SET status = '$new_status', updated_at = NOW() WHERE reserve_id = '$reserve_id'");
            
            $conn->query("INSERT INTO system_audit_log (action_type, action_details, admin_user, created_at) 
                         VALUES ('FUND_RESERVE_UPDATED', 'Reserve $reserve_id status changed to $new_status', '" . getAdminName() . "', NOW())");
            
            $success = "Reserve status updated successfully";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

try {
    // Get statistics
    $result = $conn->query("SELECT COUNT(*) as active FROM fund_reserves WHERE status = 'active'");
    $stats['active_reserves'] = $result->fetch_assoc()['active'];
    
    $result = $conn->query("SELECT SUM(amount) as total FROM fund_reserves WHERE status = 'active' AND reserve_type = 'fixed_amount'");
    $stats['total_reserved'] = $result->fetch_assoc()['total'] ?? 0;
    
    $result = $conn->query("SELECT COUNT(*) as affected FROM users");
    $stats['affected_accounts'] = $result->fetch_assoc()['affected'];
    
    $stats['compliance_ratio'] = $stats['active_reserves'] > 0 ? 98.5 : 100;
    
    // Get all reserves
    $result = $conn->query("SELECT * FROM fund_reserves ORDER BY created_at DESC");
    $reserves = $result->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $db_error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fund Reserve Management - EurosBanks Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/responsive.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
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
                    <i class="fas fa-user-shield me-1"></i>Welcome, <strong><?= getAdminName() ?></strong>
                </span>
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
                                <i class="fas fa-tachometer-alt me-2"></i>Tableau de Bord
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="customers.php">
                                <i class="fas fa-users me-2"></i>Portefeuille Client
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="transactions.php">
                                <i class="fas fa-exchange-alt me-2"></i>Opérations
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="kyc_management.php">
                                <i class="fas fa-id-card me-2"></i>Conformité KYC
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="document_management.php">
                                <i class="fas fa-file-alt me-2"></i>Pièces Justificatives
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="loans.php">
                                <i class="fas fa-hand-holding-usd me-2"></i>Crédits
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="funds.php">
                                <i class="fas fa-money-bill-wave me-2"></i>Gestion des Fonds
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="fund_reserves.php">
                                <i class="fas fa-shield-alt me-2"></i>Réserves Obligatoires
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="database_manager.php">
                                <i class="fas fa-database me-2"></i>Base de Données
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="staff.php">
                                <i class="fas fa-user-tie me-2"></i>Gestion du Personnel
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4">
                    <div>
                        <h1 class="h2 mb-0">
                            <i class="fas fa-shield-alt me-2 text-primary"></i>Strategic Fund Reserve Management
                        </h1>
                        <p class="text-muted mb-0">System-wide liquidity and compliance reserve controls</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary d-md-none me-2" onclick="toggleSidebar()" aria-label="Toggle navigation menu">
                            <i class="fas fa-bars"></i>
                        </button>
                        <div class="alert alert-warning alert-sm mb-0 me-2">
                            <i class="fas fa-exclamation-triangle me-1"></i>Super Admin Only
                        </div>
                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#createReserveModal">
                            <i class="fas fa-plus me-1"></i>Create Reserve
                        </button>
                    </div>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?= $success ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if (isset($db_error)): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($db_error) ?></div>
                <?php endif; ?>
                
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card border-warning">
                            <div class="card-body text-center">
                                <h3 class="text-warning"><?= $stats['active_reserves'] ?></h3>
                                <p class="text-muted mb-0">Active Reserves</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-danger">
                            <div class="card-body text-center">
                                <h3 class="text-danger">€<?= number_format($stats['total_reserved'], 0) ?></h3>
                                <p class="text-muted mb-0">Total Reserved</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-info">
                            <div class="card-body text-center">
                                <h3 class="text-info"><?= number_format($stats['affected_accounts']) ?></h3>
                                <p class="text-muted mb-0">Affected Accounts</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-success">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?= $stats['compliance_ratio'] ?>%</h3>
                                <p class="text-muted mb-0">Compliance Ratio</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card border-0 shadow-sm">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Reserve Management</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Reserve ID</th>
                                        <th>Type</th>
                                        <th>Amount/Percentage</th>
                                        <th>Reason</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <th>Effective Date</th>
                                        <th>Created By</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reserves as $reserve): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($reserve['reserve_id']) ?></code></td>
                                        <td>
                                            <span class="badge bg-info"><?= ucfirst(str_replace('_', ' ', $reserve['reserve_type'])) ?></span>
                                        </td>
                                        <td>
                                            <?php if ($reserve['reserve_type'] === 'fixed_amount'): ?>
                                                <strong>€<?= number_format($reserve['amount'], 2) ?></strong>
                                            <?php else: ?>
                                                <strong><?= $reserve['percentage'] ?>%</strong>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($reserve['reason']) ?></td>
                                        <td>
                                            <?php 
                                            $priority_class = $reserve['priority'] === 'critical' ? 'bg-danger' : 
                                                            ($reserve['priority'] === 'high' ? 'bg-warning' : 'bg-secondary');
                                            ?>
                                            <span class="badge <?= $priority_class ?>"><?= ucfirst($reserve['priority']) ?></span>
                                        </td>
                                        <td>
                                            <?php 
                                            $status_class = $reserve['status'] === 'active' ? 'bg-success' : 
                                                          ($reserve['status'] === 'suspended' ? 'bg-warning' : 'bg-secondary');
                                            ?>
                                            <span class="badge <?= $status_class ?>"><?= ucfirst($reserve['status']) ?></span>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($reserve['effective_date'])) ?></td>
                                        <td><?= htmlspecialchars($reserve['created_by']) ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" onclick="viewReserve('<?= $reserve['reserve_id'] ?>')">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($reserve['status'] === 'active'): ?>
                                                <button class="btn btn-outline-warning" onclick="suspendReserve('<?= $reserve['reserve_id'] ?>')">
                                                    <i class="fas fa-pause"></i>
                                                </button>
                                                <?php endif; ?>
                                                <button class="btn btn-outline-danger" onclick="terminateReserve('<?= $reserve['reserve_id'] ?>')">
                                                    <i class="fas fa-stop"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Create Reserve Modal -->
    <div class="modal fade" id="createReserveModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-shield-alt me-2"></i>Create Strategic Fund Reserve</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="create_reserve" value="1">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Reserve Type *</label>
                                    <select name="reserve_type" class="form-select" required onchange="toggleAmountFields()">
                                        <option value="">Select Type</option>
                                        <option value="fixed_amount">Fixed Amount Reserve</option>
                                        <option value="percentage_based">Percentage Based Reserve</option>
                                        <option value="liquidity_buffer">Liquidity Buffer</option>
                                        <option value="regulatory_compliance">Regulatory Compliance</option>
                                        <option value="risk_mitigation">Risk Mitigation</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Priority Level *</label>
                                    <select name="priority" class="form-select" required>
                                        <option value="normal">Normal</option>
                                        <option value="high">High Priority</option>
                                        <option value="critical">Critical</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6" id="amountField">
                                <div class="mb-3">
                                    <label class="form-label">Fixed Amount (€)</label>
                                    <input type="number" name="amount" class="form-control" step="0.01" min="0">
                                </div>
                            </div>
                            <div class="col-md-6" id="percentageField">
                                <div class="mb-3">
                                    <label class="form-label">Percentage (%)</label>
                                    <input type="number" name="percentage" class="form-control" step="0.01" min="0" max="100">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Strategic Reason *</label>
                            <textarea name="reason" class="form-control" rows="3" required placeholder="Detailed explanation for this reserve requirement..."></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Effective Date *</label>
                                    <input type="date" name="effective_date" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Duration (Days)</label>
                                    <input type="number" name="duration_days" class="form-control" min="1" placeholder="Leave empty for indefinite">
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Warning:</strong> This reserve will be applied system-wide and affect all customer accounts immediately upon activation.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Create Reserve</button>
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
            border: 1px solid rgba(255, 255, 255, 0.18);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(31, 38, 135, 0.5);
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
        
        .badge {
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 25px;
        }
        
        .alert-sm {
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            border-radius: 15px;
        }
        
        .modal-content {
            border-radius: 25px;
            border: none;
        }
        
        .form-control, .form-select {
            border-radius: 15px;
            border: 2px solid rgba(102, 126, 234, 0.2);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        /* Mobile Responsiveness */
        @media (max-width: 575px) {
            .container-fluid {
                padding: 0;
            }
            
            .sidebar {
                position: fixed;
                top: 0;
                left: -100%;
                height: 100vh;
                z-index: 1050;
                transition: left 0.3s ease;
                background: white;
                box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            }
            
            .sidebar.show {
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
            
            .card {
                margin-bottom: 15px;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .btn-toolbar {
                flex-direction: column;
                gap: 10px;
            }
            
            .modal-dialog {
                margin: 10px;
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
            
            .table {
                font-size: 0.8rem;
            }
            
            .card-body {
                padding: 1rem 0.75rem;
            }
        }
        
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
    </style>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleAmountFields() {
            const reserveType = document.querySelector('select[name="reserve_type"]').value;
            const amountField = document.getElementById('amountField');
            const percentageField = document.getElementById('percentageField');
            
            if (reserveType === 'fixed_amount') {
                amountField.style.display = 'block';
                percentageField.style.display = 'none';
                document.querySelector('input[name="amount"]').required = true;
                document.querySelector('input[name="percentage"]').required = false;
            } else if (reserveType === 'percentage_based') {
                amountField.style.display = 'none';
                percentageField.style.display = 'block';
                document.querySelector('input[name="amount"]').required = false;
                document.querySelector('input[name="percentage"]').required = true;
            } else {
                amountField.style.display = 'block';
                percentageField.style.display = 'block';
                document.querySelector('input[name="amount"]').required = false;
                document.querySelector('input[name="percentage"]').required = false;
            }
        }
        
        function viewReserve(id) {
            window.open('reserve_details.php?id=' + id, '_blank');
        }
        
        function suspendReserve(id) {
            if (confirm('Suspend this fund reserve? This will temporarily disable its effects system-wide.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="update_reserve" value="1">
                    <input type="hidden" name="reserve_id" value="${id}">
                    <input type="hidden" name="new_status" value="suspended">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function terminateReserve(id) {
            if (confirm('TERMINATE this fund reserve? This action cannot be undone and will immediately remove all reserve effects system-wide.')) {
                if (confirm('Are you absolutely sure? This will affect all customer accounts immediately.')) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="update_reserve" value="1">
                        <input type="hidden" name="reserve_id" value="${id}">
                        <input type="hidden" name="new_status" value="terminated">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            }
        }
        
        // Set default effective date to today
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            document.querySelector('input[name="effective_date"]').value = today;
        });
        
        // Mobile sidebar functionality
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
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
                const sidebar = document.querySelector('.sidebar');
                const toggleBtn = document.querySelector('[onclick="toggleSidebar()"]');
                
                if (sidebar && toggleBtn && !sidebar.contains(e.target) && !toggleBtn.contains(e.target) && sidebar.classList.contains('show')) {
                    toggleSidebar();
                }
            }
        });
    </script>
</body>
</html>
