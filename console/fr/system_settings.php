<?php
require_once 'auth.php';
checkAuth();

if (!isSuperAdmin()) {
    header('Location: dashboard.php');
    exit;
}

require_once '../../backend/db_connect.php';

// Create system_settings table if it doesn't exist
try {
    $conn->query("CREATE TABLE IF NOT EXISTS system_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT NOT NULL,
        description TEXT,
        updated_by VARCHAR(100),
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Insert default settings if table is empty
    $check = $conn->query("SELECT COUNT(*) as count FROM system_settings");
    if ($check && $check->fetch_assoc()['count'] == 0) {
        $defaults = [
            ['max_login_attempts', '5', 'Maximum failed login attempts before lockout'],
            ['lockout_duration', '30', 'Account lockout duration in minutes'],
            ['session_timeout', '120', 'Session timeout in minutes'],
            ['daily_transaction_limit', '50000', 'Daily transaction limit in EUR'],
            ['aml_threshold', '10000', 'AML reporting threshold in EUR'],
            ['kyc_document_expiry', '365', 'KYC document expiry in days']
        ];
        
        foreach ($defaults as $default) {
            $conn->query("INSERT INTO system_settings (setting_key, setting_value, description) VALUES ('{$default[0]}', '{$default[1]}', '{$default[2]}')");
        }
    }
} catch (Exception $e) {
    // Continue if table creation fails
}

// Handle settings updates
if ($_POST && isset($_POST['update_settings'])) {
    try {
        foreach ($_POST as $key => $value) {
            if ($key !== 'update_settings') {
                $stmt = $conn->prepare("UPDATE system_settings SET setting_value = ?, updated_by = ? WHERE setting_key = ?");
                $stmt->bind_param("sss", $value, $_SESSION['admin_id'], $key);
                $stmt->execute();
            }
        }
        $success = 'Settings updated successfully';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get current settings
$settings = [];
try {
    $result = $conn->query("SELECT * FROM system_settings ORDER BY setting_key");
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row;
    }
} catch (Exception $e) {
    $db_error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - EurosBanks Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/responsive.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="../../js/floating-language-widget.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold">
                <i class="fas fa-university me-2"></i>EurosBanks Console
            </span>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-shield me-1"></i>Welcome, <strong><?= htmlspecialchars(getAdminName()) ?></strong>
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
                            <a class="nav-link active" href="system_settings.php">
                                <i class="fas fa-cogs me-2"></i>Configuration
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
                    <h1 class="h2"><i class="fas fa-cogs me-2 text-primary"></i>System Settings</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary d-md-none me-2" onclick="toggleSidebar()" aria-label="Toggle navigation menu">
                            <i class="fas fa-bars"></i>
                        </button>
                        <div class="alert alert-warning alert-sm mb-0">
                            <i class="fas fa-exclamation-triangle me-1"></i>Super Admin Only
                        </div>
                    </div>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="update_settings" value="1">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm mb-4">
                                <div class="card-header">
                                    <h5><i class="fas fa-shield-alt me-2"></i>Security Settings</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Max Login Attempts</label>
                                        <input type="number" name="max_login_attempts" class="form-control" 
                                               value="<?= htmlspecialchars($settings['max_login_attempts']['setting_value'] ?? 5) ?>">
                                        <small class="text-muted">Maximum failed login attempts before lockout</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Lockout Duration (minutes)</label>
                                        <input type="number" name="lockout_duration" class="form-control" 
                                               value="<?= htmlspecialchars($settings['lockout_duration']['setting_value'] ?? 30) ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Session Timeout (minutes)</label>
                                        <input type="number" name="session_timeout" class="form-control" 
                                               value="<?= htmlspecialchars($settings['session_timeout']['setting_value'] ?? 120) ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm mb-4">
                                <div class="card-header">
                                    <h5><i class="fas fa-money-bill-wave me-2"></i>Transaction Limits</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Daily Transaction Limit (€)</label>
                                        <input type="number" name="daily_transaction_limit" class="form-control" 
                                               value="<?= htmlspecialchars($settings['daily_transaction_limit']['setting_value'] ?? 50000) ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">AML Threshold (€)</label>
                                        <input type="number" name="aml_threshold" class="form-control" 
                                               value="<?= htmlspecialchars($settings['aml_threshold']['setting_value'] ?? 10000) ?>">
                                        <small class="text-muted">Amount requiring AML reporting</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">KYC Document Expiry (days)</label>
                                        <input type="number" name="kyc_document_expiry" class="form-control" 
                                               value="<?= htmlspecialchars($settings['kyc_document_expiry']['setting_value'] ?? 365) ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i>Save Settings
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary btn-lg ms-2">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </form>
            </main>
        </div>
    </div>
    
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh; }
        .sidebar { position: fixed; top: 56px; bottom: 0; left: 0; z-index: 100; padding: 0; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(20px); box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37); border-radius: 0 25px 25px 0; }
        .sidebar .nav-link { color: #5a5c69; padding: 1rem 1.5rem; border-radius: 20px; margin: 0.5rem 1rem; transition: all 0.4s ease; font-weight: 500; }
        .sidebar .nav-link:hover { color: white; transform: translateX(8px); background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .sidebar .nav-link.active { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; transform: translateX(5px); }
        .card { border-radius: 25px; background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(20px); transition: all 0.4s ease; }
        .form-control { border-radius: 15px; border: 2px solid rgba(102, 126, 234, 0.2); }
        .form-control:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25); }
        .btn { border-radius: 15px; font-weight: 500; transition: all 0.3s ease; }
        
        /* Mobile Responsiveness */
        @media (max-width: 575px) {
            .container-fluid { padding: 0; }
            .sidebar { position: fixed; top: 0; left: -100%; height: 100vh; z-index: 1050; transition: left 0.3s ease; background: white; box-shadow: 2px 0 5px rgba(0,0,0,0.1); }
            .sidebar.show { left: 0; }
            main { margin-left: 0 !important; padding: 15px; }
            .navbar-brand { font-size: 1.1rem; }
            .navbar-text { font-size: 0.9rem; }
            .card { margin-bottom: 15px; }
            .btn-toolbar { flex-direction: column; gap: 10px; }
        }
        
        @media (max-width: 480px) {
            .navbar { padding: 0.5rem 1rem; }
            .navbar-brand { font-size: 1rem; }
            .btn-sm { font-size: 0.8rem; padding: 0.25rem 0.5rem; }
            main { padding: 10px; }
            .card-body { padding: 1rem 0.75rem; }
        }
        
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1040; display: none; }
        .sidebar-overlay.show { display: block; }
    </style>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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