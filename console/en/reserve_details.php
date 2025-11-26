<?php
require_once 'auth.php';
checkAuth();

if (!isSuperAdmin()) {
    header('Location: dashboard.php');
    exit;
}

require_once '../../backend/db_connect.php';

// Ensure bank_liquidity table has proper status column
try {
    $conn->query("ALTER TABLE bank_liquidity MODIFY COLUMN status ENUM('active', 'withdrawn', 'frozen') DEFAULT 'active'");
} catch (Exception $e) {
    // Column may already exist with correct values
}

// Handle reserve operations
if ($_POST && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    try {
        if ($action === 'add_reserve') {
            $amount = floatval($_POST['amount']);
            $source = $conn->real_escape_string($_POST['source']);
            $purpose = $conn->real_escape_string($_POST['purpose']);
            $reserve_id = 'RSV_' . uniqid();
            
            $conn->query("INSERT INTO bank_liquidity (liquidity_id, amount, source, purpose, status, added_by, created_at) 
                         VALUES ('$reserve_id', $amount, '$source', '$purpose', 'active', '" . getAdminName() . "', NOW())");
            $success = "Reserve of €" . number_format($amount, 2) . " added successfully";
            
        } elseif ($action === 'freeze_reserve') {
            $reserve_id = $conn->real_escape_string($_POST['reserve_id']);
            $conn->query("UPDATE bank_liquidity SET status = 'frozen' WHERE liquidity_id = '$reserve_id'");
            $success = "Reserve frozen successfully";
            
        } elseif ($action === 'unfreeze_reserve') {
            $reserve_id = $conn->real_escape_string($_POST['reserve_id']);
            $conn->query("UPDATE bank_liquidity SET status = 'active' WHERE liquidity_id = '$reserve_id'");
            $success = "Reserve unfrozen successfully";
            
        } elseif ($action === 'withdraw_reserve') {
            $reserve_id = $conn->real_escape_string($_POST['reserve_id']);
            $reason = $conn->real_escape_string($_POST['reason']);
            $conn->query("UPDATE bank_liquidity SET status = 'withdrawn', purpose = CONCAT(purpose, ' - Withdrawn: $reason') WHERE liquidity_id = '$reserve_id'");
            $success = "Reserve withdrawn successfully";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get reserve statistics
$stats = ['total_reserves' => 0, 'active_reserves' => 0, 'frozen_reserves' => 0, 'withdrawn_reserves' => 0];
try {
    $result = $conn->query("SELECT SUM(amount) as total FROM bank_liquidity");
    $stats['total_reserves'] = $result ? ($result->fetch_assoc()['total'] ?? 0) : 0;
    
    $result = $conn->query("SELECT SUM(amount) as active FROM bank_liquidity WHERE status = 'active'");
    $stats['active_reserves'] = $result ? ($result->fetch_assoc()['active'] ?? 0) : 0;
    
    $result = $conn->query("SELECT SUM(amount) as frozen FROM bank_liquidity WHERE status = 'frozen'");
    $stats['frozen_reserves'] = $result ? ($result->fetch_assoc()['frozen'] ?? 0) : 0;
    
    $result = $conn->query("SELECT SUM(amount) as withdrawn FROM bank_liquidity WHERE status = 'withdrawn'");
    $stats['withdrawn_reserves'] = $result ? ($result->fetch_assoc()['withdrawn'] ?? 0) : 0;
} catch (Exception $e) {
    $db_error = $e->getMessage();
}

// Get reserve details
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$reserves = [];

try {
    $sql = "SELECT * FROM bank_liquidity";
    
    $conditions = [];
    if ($search) {
        $conditions[] = "(liquidity_id LIKE '%$search%' OR source LIKE '%$search%' OR purpose LIKE '%$search%' OR added_by LIKE '%$search%')";
    }
    
    if ($filter !== 'all') {
        $conditions[] = "status = '$filter'";
    }
    
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(' AND ', $conditions);
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    $result = $conn->query($sql);
    $reserves = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    $reserve_error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reserve Details - EurosBanks Console</title>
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
            <nav class="col-md-2 d-md-block sidebar">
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
                                <i class="fas fa-hand-holding-usd me-2"></i>Loans
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="funds.php">
                                <i class="fas fa-money-bill-wave me-2"></i>Fund Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="reserve_details.php">
                                <i class="fas fa-vault me-2"></i>Reserve Details
                            </a>
                        </li>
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
                    </ul>
                </div>
            </nav>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4">
                    <div>
                        <h1 class="h2 mb-0">
                            <i class="fas fa-vault me-2 text-primary"></i>Bank Reserve Details
                        </h1>
                        <p class="text-muted mb-0">Manage bank liquidity and reserve funds</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-success btn-sm me-2" data-bs-toggle="modal" data-bs-target="#addReserveModal">
                            <i class="fas fa-plus me-1"></i>Add Reserve
                        </button>
                        <button class="btn btn-info btn-sm">
                            <i class="fas fa-download me-1"></i>Export Report
                        </button>
                    </div>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">Error: <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if (isset($db_error)): ?>
                    <div class="alert alert-danger">Database Error: <?= htmlspecialchars($db_error) ?></div>
                <?php endif; ?>
                
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card border-primary">
                            <div class="card-body text-center">
                                <h3 class="text-primary">€<?= number_format($stats['total_reserves'], 2) ?></h3>
                                <p class="text-muted mb-0">Total Reserves</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-success">
                            <div class="card-body text-center">
                                <h3 class="text-success">€<?= number_format($stats['active_reserves'], 2) ?></h3>
                                <p class="text-muted mb-0">Active Reserves</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-warning">
                            <div class="card-body text-center">
                                <h3 class="text-warning">€<?= number_format($stats['frozen_reserves'], 2) ?></h3>
                                <p class="text-muted mb-0">Frozen Reserves</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-danger">
                            <div class="card-body text-center">
                                <h3 class="text-danger">€<?= number_format($stats['withdrawn_reserves'], 2) ?></h3>
                                <p class="text-muted mb-0">Withdrawn</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-8">
                        <form method="GET" class="d-flex">
                            <input type="text" class="form-control me-2" name="search" 
                                   placeholder="Search reserves, sources, purposes..." 
                                   value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                    <div class="col-md-4">
                        <div class="btn-group w-100" role="group">
                            <a href="?filter=all<?= $search ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">All</a>
                            <a href="?filter=active<?= $search ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $filter === 'active' ? 'btn-success' : 'btn-outline-success' ?>">Active</a>
                            <a href="?filter=frozen<?= $search ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $filter === 'frozen' ? 'btn-warning' : 'btn-outline-warning' ?>">Frozen</a>
                            <a href="?filter=withdrawn<?= $search ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $filter === 'withdrawn' ? 'btn-danger' : 'btn-outline-danger' ?>">Withdrawn</a>
                        </div>
                    </div>
                </div>
                
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Reserve ID</th>
                                        <th>Amount</th>
                                        <th>Source</th>
                                        <th>Purpose</th>
                                        <th>Status</th>
                                        <th>Added By</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($reserves)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            <i class="fas fa-vault fa-2x mb-2"></i><br>
                                            No reserves found
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($reserves as $reserve): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($reserve['liquidity_id']) ?></code></td>
                                        <td>
                                            <strong class="text-success">€<?= number_format($reserve['amount'], 2) ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($reserve['source']) ?></td>
                                        <td>
                                            <span class="text-truncate" style="max-width: 200px; display: inline-block;" title="<?= htmlspecialchars($reserve['purpose']) ?>">
                                                <?= htmlspecialchars($reserve['purpose']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            $status = $reserve['status'];
                                            $status_class = $status === 'active' ? 'bg-success' : 
                                                           ($status === 'frozen' ? 'bg-warning' : 'bg-danger');
                                            ?>
                                            <span class="badge <?= $status_class ?>"><?= ucfirst($status) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($reserve['added_by']) ?></td>
                                        <td><?= date('M j, Y H:i', strtotime($reserve['created_at'])) ?></td>
                                        <td style="width: 180px;">
                                            <div class="d-flex gap-1">
                                                <?php if ($status === 'active'): ?>
                                                <button class="btn btn-sm btn-warning" onclick="freezeReserve('<?= $reserve['liquidity_id'] ?>')">
                                                    <i class="fas fa-snowflake"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" onclick="withdrawReserve('<?= $reserve['liquidity_id'] ?>')">
                                                    <i class="fas fa-minus-circle"></i>
                                                </button>
                                                <?php elseif ($status === 'frozen'): ?>
                                                <button class="btn btn-sm btn-success" onclick="unfreezeReserve('<?= $reserve['liquidity_id'] ?>')">
                                                    <i class="fas fa-unlock"></i>
                                                </button>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-info" onclick="viewReserveDetails('<?= $reserve['liquidity_id'] ?>')">
                                                    <i class="fas fa-eye"></i>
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
    
    <!-- Add Reserve Modal -->
    <div class="modal fade" id="addReserveModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add Bank Reserve</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_reserve">
                        
                        <div class="mb-3">
                            <label class="form-label">Amount (€) *</label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="0" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Source *</label>
                            <select name="source" class="form-select" required>
                                <option value="">Select source...</option>
                                <option value="Capital Injection">Capital Injection</option>
                                <option value="Profit Retention">Profit Retention</option>
                                <option value="External Funding">External Funding</option>
                                <option value="Asset Sale">Asset Sale</option>
                                <option value="Regulatory Requirement">Regulatory Requirement</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Purpose *</label>
                            <textarea name="purpose" class="form-control" rows="3" placeholder="Describe the purpose of this reserve..." required></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            This reserve will be added to the bank's liquidity pool and marked as active.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Reserve</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Withdraw Reserve Modal -->
    <div class="modal fade" id="withdrawModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-minus-circle me-2"></i>Withdraw Reserve</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="withdraw_reserve">
                        <input type="hidden" name="reserve_id" id="withdraw_reserve_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Withdrawal Reason *</label>
                            <select name="reason" class="form-select" required>
                                <option value="">Select reason...</option>
                                <option value="Operational expenses">Operational expenses</option>
                                <option value="Loan disbursement">Loan disbursement</option>
                                <option value="Regulatory compliance">Regulatory compliance</option>
                                <option value="Emergency funding">Emergency funding</option>
                                <option value="Investment opportunity">Investment opportunity</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Warning:</strong> This action will permanently withdraw the reserve from the liquidity pool.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Withdraw Reserve</button>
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
    </style>
    
    <script>
        function freezeReserve(reserveId) {
            if (confirm('Freeze this reserve? It will be temporarily unavailable.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="freeze_reserve">
                    <input type="hidden" name="reserve_id" value="${reserveId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function unfreezeReserve(reserveId) {
            if (confirm('Unfreeze this reserve? It will become available again.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="unfreeze_reserve">
                    <input type="hidden" name="reserve_id" value="${reserveId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function withdrawReserve(reserveId) {
            document.getElementById('withdraw_reserve_id').value = reserveId;
            const modal = new bootstrap.Modal(document.getElementById('withdrawModal'));
            modal.show();
        }
        
        function viewReserveDetails(reserveId) {
            alert('Reserve details view - Feature coming soon');
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
require_once __DIR__ . '/includes/change_password_modal.php';
if (function_exists('renderChangePasswordModal')) { renderChangePasswordModal(); }
?>
