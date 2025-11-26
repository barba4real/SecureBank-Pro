<?php
require_once 'auth.php';
checkAuth();

if (!isSuperAdmin()) {
    header('Location: dashboard.php');
    exit;
}

require_once '../../backend/db_connect.php';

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
} catch (Exception $e) {
    // Continue if table creation fails
}

if ($_POST) {
    try {
        if (isset($_POST['add_liquidity'])) {
            $liquidity_id = 'LIQ' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
            $amount = $_POST['amount'];
            $source = $_POST['source'];
            $purpose = $_POST['purpose'];
            
            $conn->query("INSERT INTO bank_liquidity (liquidity_id, amount, source, purpose, added_by, created_at) 
                         VALUES ('$liquidity_id', '$amount', '$source', '$purpose', '" . getAdminName() . "', NOW())");
            
            $success = "Bank liquidity of €" . number_format($amount, 2) . " added successfully";
        }
        
        if (isset($_POST['withdraw_liquidity'])) {
            $liquidity_id = $_POST['liquidity_id'];
            $conn->query("UPDATE bank_liquidity SET status = 'withdrawn' WHERE liquidity_id = '$liquidity_id'");
            $success = "Liquidity withdrawn successfully";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$liquidity_records = [];
$stats = ['total_active' => 0, 'total_withdrawn' => 0, 'available_balance' => 0];

try {
    $result = $conn->query("SELECT SUM(amount) as total FROM bank_liquidity WHERE status = 'active'");
    $stats['total_active'] = $result->fetch_assoc()['total'] ?? 0;
    
    $result = $conn->query("SELECT SUM(amount) as total FROM bank_liquidity WHERE status = 'withdrawn'");
    $stats['total_withdrawn'] = $result->fetch_assoc()['total'] ?? 0;
    
    // Calculate available balance (active minus any frozen amounts)
    $result = $conn->query("SELECT SUM(amount) as total FROM bank_liquidity WHERE status = 'frozen'");
    $frozen_amount = $result->fetch_assoc()['total'] ?? 0;
    $stats['available_balance'] = $stats['total_active'] - $frozen_amount;
    
    $result = $conn->query("SELECT * FROM bank_liquidity ORDER BY created_at DESC");
    $liquidity_records = $result->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $db_error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank Liquidity Management - EurosBanks Console</title>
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
                            <a class="nav-link active" href="bank_liquidity.php">
                                <i class="fas fa-vault me-2"></i>Trésorerie
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="fund_reserves.php">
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
                            <i class="fas fa-vault me-2 text-success"></i>Bank Liquidity Management
                        </h1>
                        <p class="text-muted mb-0">Manage bank reserves and operational liquidity</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary d-md-none me-2" onclick="toggleSidebar()" aria-label="Toggle navigation menu">
                            <i class="fas fa-bars"></i>
                        </button>
                        <div class="alert alert-success alert-sm mb-0 me-2">
                            <i class="fas fa-shield-alt me-1"></i>Super Admin Only
                        </div>
                        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addLiquidityModal">
                            <i class="fas fa-plus me-1"></i>Add Liquidity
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
                
                <div class="row mb-4 stats-grid">
                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="card border-success">
                            <div class="card-body text-center">
                                <h3 class="text-success">€<?= number_format($stats['available_balance'], 2) ?></h3>
                                <p class="text-muted mb-0">Available Balance</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="card border-primary">
                            <div class="card-body text-center">
                                <h3 class="text-primary">€<?= number_format($stats['total_active'], 2) ?></h3>
                                <p class="text-muted mb-0">Total Active</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="card border-secondary">
                            <div class="card-body text-center">
                                <h3 class="text-secondary">€<?= number_format($stats['total_withdrawn'], 2) ?></h3>
                                <p class="text-muted mb-0">Total Withdrawn</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card border-0 shadow-sm">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Liquidity History</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Liquidity ID</th>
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
                                    <?php if (empty($liquidity_records)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">No liquidity records found</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($liquidity_records as $record): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($record['liquidity_id']) ?></code></td>
                                        <td><strong>€<?= number_format($record['amount'], 2) ?></strong></td>
                                        <td><?= htmlspecialchars($record['source']) ?></td>
                                        <td><?= htmlspecialchars($record['purpose']) ?></td>
                                        <td>
                                            <?php 
                                            $status_class = $record['status'] === 'active' ? 'bg-success' : 
                                                          ($record['status'] === 'withdrawn' ? 'bg-secondary' : 'bg-warning');
                                            ?>
                                            <span class="badge <?= $status_class ?>"><?= ucfirst($record['status']) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($record['added_by']) ?></td>
                                        <td><?= date('M j, Y H:i', strtotime($record['created_at'])) ?></td>
                                        <td>
                                            <?php if ($record['status'] === 'active'): ?>
                                            <button class="btn btn-sm btn-outline-danger" onclick="withdrawLiquidity('<?= $record['liquidity_id'] ?>')">
                                                <i class="fas fa-minus"></i> Withdraw
                                            </button>
                                            <?php endif; ?>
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
    
    <!-- Add Liquidity Modal -->
    <div class="modal fade" id="addLiquidityModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-vault me-2"></i>Add Bank Liquidity</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="add_liquidity" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Amount (€) *</label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="0" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Source *</label>
                            <select name="source" class="form-select" required>
                                <option value="">Select Source</option>
                                <option value="Capital Injection">Capital Injection</option>
                                <option value="Retained Earnings">Retained Earnings</option>
                                <option value="External Funding">External Funding</option>
                                <option value="Asset Sale">Asset Sale</option>
                                <option value="Credit Line">Credit Line</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Purpose *</label>
                            <textarea name="purpose" class="form-control" rows="3" required placeholder="Describe the purpose of this liquidity addition..."></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            This liquidity will be immediately available for bank operations and customer transactions.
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
            .container-fluid { padding: 0; }
            .sidebar { position: fixed; top: 0; left: -100%; height: 100vh; z-index: 1050; transition: left 0.3s ease; background: white; box-shadow: 2px 0 5px rgba(0,0,0,0.1); }
            .sidebar.show { left: 0; }
            main { margin-left: 0 !important; padding: 15px; }
            .navbar-brand { font-size: 1.1rem; }
            .navbar-text { font-size: 0.9rem; }
            .card { margin-bottom: 15px; }
            .table-responsive { font-size: 0.9rem; }
            .btn-toolbar { flex-direction: column; gap: 10px; }
            .modal-dialog { margin: 10px; }
            
            /* Mobile Card Layout */
            .stats-grid .col-12 { margin-bottom: 15px; }
            .stats-grid [class*="col-"] { flex: 0 0 100% !important; max-width: 100% !important; }
        }
        
        @media (max-width: 480px) {
            .navbar { padding: 0.5rem 1rem; }
            .navbar-brand { font-size: 1rem; }
            .btn-sm { font-size: 0.8rem; padding: 0.25rem 0.5rem; }
            main { padding: 10px; }
            .table { font-size: 0.8rem; }
            .card-body { padding: 1rem 0.75rem; }
        }
        
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1040; display: none; }
        .sidebar-overlay.show { display: block; }
    </style>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function withdrawLiquidity(id) {
            if (confirm('Withdraw this liquidity? This will reduce available bank reserves.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="withdraw_liquidity" value="1">
                    <input type="hidden" name="liquidity_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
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
