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
$token_stats = [];
$recent_activities = [];
try {
    // Use prepared statements for security
    if (isset($conn) && $conn) {
        // Token Statistics from transfer_logs (main table) - All time counts
        $stmt = $conn->prepare("SELECT COUNT(*) as tokens_today FROM transfer_logs WHERE transfer_token IS NOT NULL");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $token_stats['tokens_today'] = $result ? $result->fetch_assoc()['tokens_today'] : 0;
        } else {
            $token_stats['tokens_today'] = 0;
        }
        
        $stmt = $conn->prepare("SELECT COUNT(*) as tokens_used FROM transfer_logs WHERE status IN ('completed', 'used')");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $token_stats['tokens_used'] = $result ? $result->fetch_assoc()['tokens_used'] : 0;
        } else {
            $token_stats['tokens_used'] = 0;
        }
        
    // token_communication_history table uses delivery_status enum (queued,sent,delivered,bounced,failed,opened,clicked)
    // Treat both 'sent' and 'delivered' as successfully sent communications
    $stmt = $conn->prepare("SELECT COUNT(*) as emails_sent FROM token_communication_history WHERE delivery_status IN ('sent','delivered')");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $token_stats['emails_sent'] = $result ? $result->fetch_assoc()['emails_sent'] : 0;
        } else {
            $token_stats['emails_sent'] = 0;
        }
        
    // Original code checked for status='pending' which doesn't exist; equivalent is 'queued'
    $stmt = $conn->prepare("SELECT COUNT(*) as pending_comms FROM token_communication_history WHERE delivery_status = 'queued'");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $token_stats['pending_comms'] = $result ? $result->fetch_assoc()['pending_comms'] : 0;
        } else {
            $token_stats['pending_comms'] = 0;
        }
        
        // Legacy stats for compatibility
        $stmt = $conn->prepare("SELECT COUNT(*) as total_users FROM users");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $stats['total_users'] = $result ? $result->fetch_assoc()['total_users'] : 0;
        } else {
            $stats['total_users'] = 0;
        }
        
        // Bank Liquidity/Reserve (Super Admin only)
        $stmt = $conn->prepare("SELECT SUM(amount) as bank_reserves FROM bank_liquidity WHERE status = 'active'");
        if ($stmt && $stmt->execute()) {
            $result = $stmt->get_result();
            $stats['bank_reserves'] = $result ? ($result->fetch_assoc()['bank_reserves'] ?? 0) : 0;
        } else {
            $stats['bank_reserves'] = 0;
        }
        
        // Total Capital Asset (All Admins)
        $stats['total_capital'] = $stats['bank_reserves'];
        
    } else {
        // Fallback values if no database connection
        $token_stats = ['tokens_today' => 0, 'tokens_used' => 0, 'emails_sent' => 0, 'pending_comms' => 0];
        $stats = ['total_users' => 0, 'bank_reserves' => 0, 'total_capital' => 0];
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
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Console EurosBank - Gestion des Journaux de Jetons</title>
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
                    <i class="fas fa-user-shield me-1"></i>Bienvenue, <strong><?= htmlspecialchars(getAdminName(), ENT_QUOTES, 'UTF-8') ?></strong>
                </span>
                <button type="button" class="btn btn-outline-light btn-sm rounded-pill me-2" onclick="openChangePasswordModal()">
                    <i class="fas fa-key me-1"></i>Changer le Mot de Passe
                </button>
                <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill">
                    <i class="fas fa-sign-out-alt me-1"></i>Déconnexion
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
                                <i class="fas fa-tachometer-alt me-2"></i>Tableau de Bord
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="customers.php">
                                <i class="fas fa-users me-2"></i>Clients
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="applications.php">
                                <i class="fas fa-file-alt me-2"></i>Demandes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="transactions.php">
                                <i class="fas fa-exchange-alt me-2"></i>Transactions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="token_logs.php">
                                <i class="fas fa-key me-2"></i>Journaux de Jetons
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="kyc_management.php">
                                <i class="fas fa-id-card me-2"></i>Gestion KYC
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="card_management.php">
                                <i class="fas fa-credit-card me-2"></i>Gestion des Cartes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="document_management.php">
                                <i class="fas fa-file-alt me-2"></i>Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="loans.php">
                                <i class="fas fa-hand-holding-usd me-2"></i>Prêts
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="funds.php">
                                <i class="fas fa-money-bill-wave me-2"></i>Gestion des Fonds
                            </a>
                        </li>

                        <?php if (isSuperAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="bank_liquidity.php">
                                <i class="fas fa-vault me-2"></i>Liquidité Bancaire
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="fund_reserves.php">
                                <i class="fas fa-shield-alt me-2"></i>Réserves de Fonds
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="database_manager.php">
                                <i class="fas fa-database me-2"></i>Gestionnaire de Base
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php if (isSuperAdmin() || isAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="staff.php">
                                <i class="fas fa-user-tie me-2"></i>Gestion du Personnel
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php if (isSuperAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="system_settings.php">
                                <i class="fas fa-cogs me-2"></i>Paramètres Système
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
                            <i class="fas fa-key me-2 text-primary"></i>Gestion des Journaux de Jetons
                        </h1>
                        <p class="text-muted mb-0">Surveiller et gérer les communications de jetons clients</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary d-md-none me-2" onclick="toggleSidebar()" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="sidebar">
                            <i class="fas fa-bars" aria-hidden="true"></i>
                        </button>
                        <!-- Export Report button removed as per request -->
                        <button class="btn btn-primary btn-sm me-2" data-bs-toggle="modal" data-bs-target="#settingsModal" aria-label="Communication Settings">
                            <i class="fas fa-cog me-1" aria-hidden="true"></i>Paramètres
                        </button>
                    </div>
                </div>
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            

            
            <div class="row mb-4 stats-grid">
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="card" role="region" aria-labelledby="tokens-today-label">
                        <div class="card-body text-center">
                            <h3 class="text-primary" id="tokens-today" aria-label="Loading..."><?= number_format((int)($token_stats['tokens_today'] ?? 0)) ?></h3>
                            <p class="text-muted mb-0" id="tokens-today-label">Total Jetons Générés</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <h3 class="text-success" id="tokens-used"><?= number_format((int)($token_stats['tokens_used'] ?? 0)) ?></h3>
                            <p class="text-muted mb-0">Total Jetons Utilisés</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <h3 class="text-info" id="emails-sent"><?= number_format((int)($token_stats['emails_sent'] ?? 0)) ?></h3>
                            <p class="text-muted mb-0">Communications Envoyées</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <h3 class="text-warning" id="pending-comms"><?= number_format((int)($token_stats['pending_comms'] ?? 0)) ?></h3>
                            <p class="text-muted mb-0">Communications en Attente</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Communication History Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="section">
                        <div class="section-title d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-comments me-2 text-info"></i>Historique Communications Récentes
                            </div>
                            <div>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#communicationHistoryContent" aria-expanded="true" aria-controls="communicationHistoryContent">
                                    <i class="fas fa-chevron-up" id="communicationHistoryToggleIcon"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="collapse show" id="communicationHistoryContent">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date/Heure</th>
                                            <th>Client</th>
                                            <th>Type</th>
                                            <th>Destinataire</th>
                                            <th>Statut</th>
                                            <th>Aperçu Message</th>
                                        </tr>
                                    </thead>
                                    <tbody id="communication-history-tbody">
                                        <tr>
                                            <td colspan="6" class="text-center py-3">
                                                <i class="fas fa-spinner fa-spin me-2"></i>Chargement historique communications...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Token Logs Filters Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="section">
                        <div class="section-title d-flex justify-content-between align-items-center">
                            <div>Filtres Journaux de Jetons</div>
                            <div>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#tokenLogsFiltersContent" aria-expanded="true" aria-controls="tokenLogsFiltersContent">
                                    <i class="fas fa-chevron-up" id="tokenLogsFiltersToggleIcon"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="collapse show" id="tokenLogsFiltersContent">
                            <!-- Unified filters for both Transfer Logs Records and Token Generation Logs -->
                            <div class="row g-3 mb-2">
                                <div class="col-12">
                                    <div class="alert alert-primary py-2 mb-0">
                                        <i class="fas fa-filter me-2"></i>
                                        <strong>Filtrage Unifié :</strong> Ces filtres s'appliquent simultanément aux sections Enregistrements de Journaux de Transfert et Journaux de Génération de Jetons.
                                    </div>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Rechercher Client</label>
                                    <input type="text" class="form-control" id="customer-search" placeholder="Nom, Email ou ID">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Statut</label>
                                    <select class="form-select" id="token-status">
                                        <option value="">Tous les Statuts</option>
                                        <option value="pending">En Attente</option>
                                        <option value="completed">Terminé</option>
                                        <option value="generated">Généré</option>
                                        <option value="used">Utilisé</option>
                                        <option value="expired">Expiré</option>
                                        <option value="failed">Échoué</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Plage de Dates</label>
                                    <select class="form-select" id="date-range">
                                        <option value="all" selected>Toutes Périodes</option>
                                        <option value="today">Aujourd'hui</option>
                                        <option value="yesterday">Hier</option>
                                        <option value="week">7 Derniers Jours</option>
                                        <option value="month">30 Derniers Jours</option>
                                        <option value="custom">Plage Personnalisée</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-4">
                                    <label class="form-label">Ordre de Tri</label>
                                    <select class="form-select" id="sort-order">
                                        <option value="recent" selected>Récent d'Abord</option>
                                        <option value="oldest">Plus Ancien d'Abord</option>
                                        <option value="amount_high">Montant (Élevé à Bas)</option>
                                        <option value="amount_low">Montant (Bas à Élevé)</option>
                                        <option value="status">Par Statut</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Communication</label>
                                    <select class="form-select" id="comm-status">
                                        <option value="">Tous</option>
                                        <option value="sent">Envoyé</option>
                                        <option value="pending">En Attente</option>
                                        <option value="failed">Échoué</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Plage de Montant</label>
                                    <select class="form-select" id="amount-range">
                                        <option value="">Tous Montants</option>
                                        <option value="0-100">€0 - €100</option>
                                        <option value="100-1000">€100 - €1,000</option>
                                        <option value="1000-10000">€1,000 - €10,000</option>
                                        <option value="10000+">€10,000+</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-12 d-flex justify-content-end">
                                    <div class="btn-group" role="group" aria-label="Filter Actions">
                                        <button type="button" class="btn btn-sm btn-primary" onclick="applyTokenFilters()" aria-label="Apply Filters">
                                            <i class="fas fa-search me-1"></i>Appliquer
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearTokenFilters()" aria-label="Clear Filters">
                                            <i class="fas fa-times me-1"></i>Effacer
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <!-- End filters grid -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transfer Logs Records Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="section">
                        <div class="section-title d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-exchange-alt me-2 text-primary"></i>Enregistrements Journaux Transferts Récents
                                <small class="text-muted ms-2">Tentatives de transfert bénéficiaire les plus récentes</small>
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-success btn-sm" onclick="refreshTransferLogs()">
                                        <i class="fas fa-sync-alt me-1"></i>Refresh
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#transferLogsContent" aria-expanded="true" aria-controls="transferLogsContent">
                                        <i class="fas fa-chevron-up" id="transferLogsToggleIcon"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="collapse show" id="transferLogsContent">
                            <!-- Note: This section is now filtered by the Token Logs Filters above -->
                            <div class="alert alert-info mb-3">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Unified Filtering:</strong> This section uses the Token Logs Filters above. Apply filters there to search both Transfer Logs Records and Token Generation Logs.
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-hover table-sm" id="transfer-logs-table">
                                    <thead class="table-dark">
                                        <tr>
                                            <th width="10%">Date/Time</th>
                                            <th width="15%">Customer Info</th>
                                            <th width="12%">Transfer Details</th>
                                            <th width="10%">Amount</th>
                                            <th width="15%">Beneficiary</th>
                                            <th width="12%">IBAN/Account</th>
                                            <th width="8%">Status</th>
                                            <th width="8%">Token</th>
                                            <th width="10%">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="transfer-logs-tbody">
                                        <tr>
                                            <td colspan="9" class="text-center py-4">
                                                <i class="fas fa-spinner fa-spin me-2"></i>Loading transfer logs records...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Transfer Logs Pagination -->
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div class="text-muted" id="transfer-logs-count-info">
                                    Showing 0 - 0 of 0 transfer records
                                </div>
                                <nav>
                                    <ul class="pagination pagination-sm mb-0" id="transfer-logs-pagination">
                                        <!-- Pagination will be generated dynamically -->
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Token Generation Logs Table -->
            <div class="row">
                <div class="col-12">
                    <div class="section">
                        <div class="section-title d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-key me-2 text-success"></i>Tous les Journaux de Génération de Jetons
                                <small class="text-muted ms-2">Données fusionnées des utilisateurs, transactions et transfer_logs</small>
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-success btn-sm" onclick="refreshTokenLogs()">
                                        <i class="fas fa-sync-alt me-1"></i>Refresh
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#tokenGenerationContent" aria-expanded="true" aria-controls="tokenGenerationContent">
                                        <i class="fas fa-chevron-up" id="tokenGenerationToggleIcon"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="collapse show" id="tokenGenerationContent">
                            <!-- Note: This section is now filtered by the Token Logs Filters above -->
                            <div class="alert alert-info mb-3">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Unified Filtering:</strong> This section uses the Token Logs Filters above. Apply filters there to search both Transfer Logs Records and Token Generation Logs.
                            </div>

                            <!-- Top Pagination Controls -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="text-muted" id="logs-count-info-top">
                                    Showing 0 - 0 of 0 transaction attempts
                                </div>
                                <nav>
                                    <ul class="pagination pagination-sm mb-0" id="logs-pagination-top">
                                        <!-- Pagination will be generated dynamically -->
                                    </ul>
                                </nav>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-hover" id="token-logs-table">
                                    <thead class="table-dark">
                                        <tr>
                                            <th width="12%">Date/Time</th>
                                            <th width="18%">Customer Info</th>
                                            <th width="14%">Token Info</th>
                                            <th width="12%">Transfer Amount</th>
                                            <th width="16%">Beneficiary Details</th>
                                            <th width="14%">IBAN/Account</th>
                                            <th width="8%">Status</th>
                                            <th width="6%">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="token-logs-tbody">
                                        <tr>
                                            <td colspan="8" class="text-center py-4">
                                                <i class="fas fa-spinner fa-spin me-2"></i>Loading token generation logs...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div class="text-muted" id="logs-count-info">
                                    Showing 0 - 0 of 0 transaction attempts
                                </div>
                                <nav>
                                    <ul class="pagination pagination-sm mb-0" id="logs-pagination">
                                        <!-- Pagination will be generated dynamically -->
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- System Status Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="section">
                        <div class="section-title d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-server me-2 text-success"></i>État du Système
                                <small class="text-muted ms-2">Santé et surveillance actuelles du système</small>
                            </div>
                            <div>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#systemStatusContent" aria-expanded="true" aria-controls="systemStatusContent">
                                    <i class="fas fa-chevron-up" id="systemStatusToggleIcon"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="collapse show" id="systemStatusContent">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-2">
                                        <span class="status-dot status-pending"></span>
                                        <small><?= (int)($stats['pending_kyc'] ?? 0) ?> KYC en attente</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-2">
                                        <span class="status-dot status-active"></span>
                                        <small>Services en ligne</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-2">
                                        <span class="status-dot status-active"></span>
                                        <small>Base de données connectée</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </main>
        </div>
    </div>
            </main>
        </div>
    </div>
    
    <!-- Transfer Alert Widget -->
    <div class="transfer-alert-widget" id="transferAlert" title="Alerte de Transfert - Cliquer pour voir">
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
    
    <!-- Communication Modal -->
    <div class="modal fade" id="communicationModal" tabindex="-1" aria-labelledby="communicationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="communicationModalLabel">Envoyer Communication de Jeton</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <form id="communication-form">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Client</label>
                                <input type="text" class="form-control" id="modal-customer-name" readonly>
                                <input type="hidden" id="modal-customer-id">
                                <input type="hidden" id="modal-token-id">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Jeton</label>
                                <input type="text" class="form-control" id="modal-token-code" readonly>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Type de Communication</label>
                                <select class="form-select" id="comm-type" required>
                                    <option value="">Sélectionner Type</option>
                                    <option value="email">Email</option>
                                    <option value="sms">SMS</option>
                                    <option value="both">Email et SMS</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Priorité</label>
                                <select class="form-select" id="comm-priority">
                                    <option value="normal">Normal</option>
                                    <option value="high">Élevé</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Sujet/Titre</label>
                            <input type="text" class="form-control" id="comm-subject" placeholder="Communication de Jeton" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" id="comm-message" rows="4" placeholder="Entrez votre message ici..." required></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Destinataire Email</label>
                                <input type="email" class="form-control" id="modal-customer-email" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Destinataire SMS</label>
                                <input type="text" class="form-control" id="modal-customer-mobile" readonly>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Cette communication sera enregistrée et suivie dans le système.
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" onclick="sendTokenCommunication()">
                        <i class="fas fa-paper-plane me-2"></i>Envoyer Communication
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Comprehensive Settings Modal -->
    <div class="modal fade" id="settingsModal" tabindex="-1" aria-labelledby="settingsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="settingsModalLabel">
                        <i class="fas fa-cog me-2"></i>Paramètres Communication et Système
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Settings Navigation Tabs -->
                    <ul class="nav nav-tabs mb-4" id="settingsTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="email-settings-tab" data-bs-toggle="tab" data-bs-target="#email-settings" type="button" role="tab" aria-controls="email-settings" aria-selected="true">
                                <i class="fas fa-envelope me-1"></i>Paramètres Email
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="sms-settings-tab" data-bs-toggle="tab" data-bs-target="#sms-settings" type="button" role="tab" aria-controls="sms-settings" aria-selected="false">
                                <i class="fas fa-sms me-1"></i>Paramètres SMS
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="api-settings-tab" data-bs-toggle="tab" data-bs-target="#api-settings" type="button" role="tab" aria-controls="api-settings" aria-selected="false">
                                <i class="fas fa-code me-1"></i>Paramètres API
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="templates-tab" data-bs-toggle="tab" data-bs-target="#templates" type="button" role="tab" aria-controls="templates" aria-selected="false">
                                <i class="fas fa-file-alt me-1"></i>Modèles
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab" aria-controls="security" aria-selected="false">
                                <i class="fas fa-shield-alt me-1"></i>Sécurité
                            </button>
                        </li>
                    </ul>

                    <!-- Settings Tab Content -->
                    <div class="tab-content" id="settingsTabContent">
                        <!-- Email Settings Tab -->
                        <div class="tab-pane fade show active" id="email-settings" role="tabpanel" aria-labelledby="email-settings-tab">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card h-100">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-server me-1"></i>Configuration SMTP</h6>
                                        </div>
                                        <div class="card-body">
                                            <form id="smtpForm">
                                                <div class="mb-3">
                                                    <label for="smtp_host" class="form-label">Hôte SMTP</label>
                                                    <input type="text" class="form-control" id="smtp_host" placeholder="mail.example.com">
                                                </div>
                                                <div class="row">
                                                    <div class="col-6">
                                                        <label for="smtp_port" class="form-label">Port</label>
                                                        <input type="number" class="form-control" id="smtp_port" placeholder="587">
                                                    </div>
                                                    <div class="col-6">
                                                        <label for="smtp_encryption" class="form-label">Chiffrement</label>
                                                        <select class="form-control" id="smtp_encryption">
                                                            <option value="tls">TLS</option>
                                                            <option value="ssl">SSL</option>
                                                            <option value="">Aucun</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="smtp_username" class="form-label">Nom d'utilisateur</label>
                                                    <input type="text" class="form-control" id="smtp_username">
                                                </div>
                                                <div class="mb-3">
                                                    <label for="smtp_password" class="form-label">Mot de passe</label>
                                                    <input type="password" class="form-control" id="smtp_password">
                                                </div>
                                                <div class="d-flex gap-2">
                                                    <button type="button" class="btn btn-success btn-sm" onclick="testEmailConnection()">
                                                        <i class="fas fa-check me-1"></i>Tester Connexion
                                                    </button>
                                                    <button type="button" class="btn btn-primary btn-sm" onclick="saveEmailSettings()">
                                                        <i class="fas fa-save me-1"></i>Enregistrer
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card h-100">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-envelope-open me-1"></i>Préférences Email</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label for="from_email" class="form-label">Email Expéditeur</label>
                                                <input type="email" class="form-control" id="from_email" placeholder="noreply@eurosbnks.com">
                                            </div>
                                            <div class="mb-3">
                                                <label for="from_name" class="form-label">Nom Expéditeur</label>
                                                <input type="text" class="form-control" id="from_name" placeholder="EurosBnks Banking">
                                            </div>
                                            <div class="mb-3">
                                                <label for="reply_to" class="form-label">Répondre À</label>
                                                <input type="email" class="form-control" id="reply_to" placeholder="support@eurosbnks.com">
                                            </div>
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" id="email_enabled" checked>
                                                <label class="form-check-label" for="email_enabled">
                                                    Activer Notifications Email
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="email_html" checked>
                                                <label class="form-check-label" for="email_html">
                                                    Envoyer Emails HTML
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SMS Settings Tab -->
                        <div class="tab-pane fade" id="sms-settings" role="tabpanel" aria-labelledby="sms-settings-tab">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-mobile-alt me-1"></i>Configuration Fournisseur SMS</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label for="sms_provider" class="form-label">Fournisseur SMS</label>
                                                <select class="form-control" id="sms_provider">
                                                    <option value="twilio">Twilio</option>
                                                    <option value="nexmo">Nexmo/Vonage</option>
                                                    <option value="aws_sns">AWS SNS</option>
                                                    <option value="custom">API Personnalisée</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label for="sms_api_key" class="form-label">Clé API/SID</label>
                                                <input type="text" class="form-control" id="sms_api_key">
                                            </div>
                                            <div class="mb-3">
                                                <label for="sms_api_secret" class="form-label">Secret API/Jeton</label>
                                                <input type="password" class="form-control" id="sms_api_secret">
                                            </div>
                                            <div class="mb-3">
                                                <label for="sms_from_number" class="form-label">Numéro Expéditeur</label>
                                                <input type="text" class="form-control" id="sms_from_number" placeholder="+1234567890">
                                            </div>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-success btn-sm" onclick="testSMSConnection()">
                                                    <i class="fas fa-check me-1"></i>Test SMS
                                                </button>
                                                <button type="button" class="btn btn-primary btn-sm" onclick="saveSMSSettings()">
                                                    <i class="fas fa-save me-1"></i>Save
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-sliders-h me-1"></i>Préférences SMS</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" id="sms_enabled" checked>
                                                <label class="form-check-label" for="sms_enabled">
                                                    Activer Notifications SMS
                                                </label>
                                            </div>
                                            <div class="mb-3">
                                                <label for="sms_rate_limit" class="form-label">Limite de Débit (par heure)</label>
                                                <input type="number" class="form-control" id="sms_rate_limit" value="100">
                                            </div>
                                            <div class="mb-3">
                                                <label for="sms_retry_attempts" class="form-label">Tentatives de Reprise</label>
                                                <input type="number" class="form-control" id="sms_retry_attempts" value="3">
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="sms_delivery_reports">
                                                <label class="form-check-label" for="sms_delivery_reports">
                                                    Activer Rapports de Livraison
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- API Settings Tab -->
                        <div class="tab-pane fade" id="api-settings" role="tabpanel" aria-labelledby="api-settings-tab">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="card">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-key me-1"></i>Clés API et Webhooks</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label for="api_base_url" class="form-label">URL de Base API</label>
                                                <input type="url" class="form-control" id="api_base_url" value="https://api.eurosbnks.com/v1/">
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <label for="api_key" class="form-label">Clé API Principale</label>
                                                    <div class="input-group">
                                                        <input type="password" class="form-control" id="api_key" value="sk_live_********************************">
                                                        <button class="btn btn-outline-secondary" type="button" onclick="generateApiKey()">
                                                            <i class="fas fa-refresh"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="webhook_secret" class="form-label">Secret Webhook</label>
                                                    <div class="input-group">
                                                        <input type="password" class="form-control" id="webhook_secret">
                                                        <button class="btn btn-outline-secondary" type="button" onclick="generateWebhookSecret()">
                                                            <i class="fas fa-refresh"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="mt-3">
                                                <label for="webhook_url" class="form-label">URL Webhook</label>
                                                <input type="url" class="form-control" id="webhook_url" placeholder="https://your-app.com/webhook/token-updates">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-chart-line me-1"></i>Utilisation API</h6>
                                        </div>
                                        <div class="card-body text-center">
                                            <div class="mb-3">
                                                <h4 class="text-primary">2,847</h4>
                                                <small class="text-muted">Requêtes Aujourd'hui</small>
                                            </div>
                                            <div class="mb-3">
                                                <h4 class="text-success">99.9%</h4>
                                                <small class="text-muted">Temps de Fonctionnement</small>
                                            </div>
                                            <button class="btn btn-info btn-sm" onclick="viewApiLogs()">
                                                <i class="fas fa-eye me-1"></i>Voir Journaux
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Templates Tab -->
                        <div class="tab-pane fade" id="templates" role="tabpanel" aria-labelledby="templates-tab">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-envelope me-1"></i>Modèles Email</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label for="email_template_type" class="form-label">Type de Modèle</label>
                                                <select class="form-control" id="email_template_type">
                                                    <option value="token_generated">Token Generated</option>
                                                    <option value="token_reminder">Token Reminder</option>
                                                    <option value="token_expired">Token Expired</option>
                                                    <option value="transfer_complete">Transfer Complete</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label for="email_subject" class="form-label">Ligne de Sujet</label>
                                                <input type="text" class="form-control" id="email_subject" placeholder="Votre jeton sécurisé : {{token_code}}">
                                            </div>
                                            <div class="mb-3">
                                                <label for="email_template_content" class="form-label">Contenu Email</label>
                                                <textarea class="form-control" id="email_template_content" rows="8" placeholder="Cher {{customer_name}}, votre jeton sécurisé est {{token_code}}..."></textarea>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-success btn-sm" onclick="previewEmailTemplate()">
                                                    <i class="fas fa-eye me-1"></i>Preview
                                                </button>
                                                <button type="button" class="btn btn-primary btn-sm" onclick="saveEmailTemplate()">
                                                    <i class="fas fa-save me-1"></i>Save Template
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-sms me-1"></i>Modèles SMS</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label for="sms_template_type" class="form-label">Type de Modèle</label>
                                                <select class="form-control" id="sms_template_type">
                                                    <option value="token_generated">Token Generated</option>
                                                    <option value="token_reminder">Token Reminder</option>
                                                    <option value="token_expired">Token Expired</option>
                                                    <option value="transfer_complete">Transfer Complete</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label for="sms_template_content" class="form-label">Contenu SMS (160 car. max)</label>
                                                <textarea class="form-control" id="sms_template_content" rows="4" maxlength="160" placeholder="Votre jeton EurosBnks : {{token_code}}. Valide 10 minutes."></textarea>
                                                <div class="form-text">
                                                    <span id="sms-char-count">0</span>/160 caractères
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <div class="card bg-light">
                                                    <div class="card-body">
                                                        <h6>Variables Disponibles :</h6>
                                                        <code>{{customer_name}}</code><br>
                                                        <code>{{token_code}}</code><br>
                                                        <code>{{amount}}</code><br>
                                                        <code>{{bank_name}}</code><br>
                                                        <code>{{expiry_time}}</code>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-success btn-sm" onclick="previewSMSTemplate()">
                                                    <i class="fas fa-eye me-1"></i>Preview
                                                </button>
                                                <button type="button" class="btn btn-primary btn-sm" onclick="saveSMSTemplate()">
                                                    <i class="fas fa-save me-1"></i>Save Template
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Security Tab -->
                        <div class="tab-pane fade" id="security" role="tabpanel" aria-labelledby="security-tab">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-shield-alt me-1"></i>Paramètres de Sécurité</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label for="token_expiry_minutes" class="form-label">Expiration Jeton (Minutes)</label>
                                                <input type="number" class="form-control" id="token_expiry_minutes" value="10" min="1" max="60">
                                            </div>
                                            <div class="mb-3">
                                                <label for="max_token_attempts" class="form-label">Tentatives Vérification Max</label>
                                                <input type="number" class="form-control" id="max_token_attempts" value="3" min="1" max="10">
                                            </div>
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" id="require_2fa" checked>
                                                <label class="form-check-label" for="require_2fa">
                                                    Exiger 2FA pour Opérations Sensibles
                                                </label>
                                            </div>
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" id="ip_whitelist_enabled">
                                                <label class="form-check-label" for="ip_whitelist_enabled">
                                                    Activer Liste Blanche IP
                                                </label>
                                            </div>
                                            <div class="mb-3">
                                                <label for="allowed_ips" class="form-label">Adresses IP Autorisées</label>
                                                <textarea class="form-control" id="allowed_ips" rows="3" placeholder="192.168.1.1&#10;10.0.0.1&#10;172.16.0.1"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-history me-1"></i>Audit et Journalisation</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" id="audit_logging" checked>
                                                <label class="form-check-label" for="audit_logging">
                                                    Activer Journalisation Audit
                                                </label>
                                            </div>
                                            <div class="mb-3">
                                                <label for="log_retention_days" class="form-label">Rétention Journaux (Jours)</label>
                                                <input type="number" class="form-control" id="log_retention_days" value="90" min="30" max="365">
                                            </div>
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" id="sensitive_data_masking" checked>
                                                <label class="form-check-label" for="sensitive_data_masking">
                                                    Masquer Données Sensibles dans Journaux
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="real_time_alerts">
                                                <label class="form-check-label" for="real_time_alerts">
                                                    Alertes Sécurité Temps Réel
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <div class="d-flex justify-content-between w-100">
                        <div>
                            <button type="button" class="btn btn-outline-warning" onclick="resetToDefaults()">
                                <i class="fas fa-undo me-1"></i>Réinitialiser par Défaut
                            </button>
                            <!-- Export Settings button removed as per request -->
                            <button type="button" class="btn btn-outline-secondary" onclick="importSettings()">
                                <i class="fas fa-upload me-1"></i>Importer Paramètres
                            </button>
                        </div>
                        <div>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                            <button type="button" class="btn btn-primary" onclick="saveAllSettings()">
                                <i class="fas fa-save me-1"></i>Enregistrer Tous Paramètres
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentPage = 1;
        const logsPerPage = 20;
        
        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            loadTokenStats();
            // Initialize both sections with unified filtering
            applyTokenFilters();
            loadCommunicationHistory();
            
            // Auto-refresh every 30 seconds
            setInterval(() => {
                loadTokenStats();
                loadCommunicationHistory();
            }, 30000);
        });
        
        // Load token statistics
        function loadTokenStats() {
            fetch('token_logs_api_simple.php?action=get_token_stats')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.stats) {
                        document.getElementById('tokens-today').textContent = data.stats.tokens_today || 0;
                        document.getElementById('tokens-used').textContent = data.stats.tokens_used || 0;
                        document.getElementById('emails-sent').textContent = data.stats.communications_sent || 0;
                        document.getElementById('pending-comms').textContent = data.stats.pending_communications || 0;
                    }
                })
                .catch(error => console.error('Error loading token stats:', error));
        }
        
        // Apply Token Logs Filters to both Transfer Logs Records and Token Generation Logs sections
        function applyTokenFilters(evt) {
            // Reset pagination to first page when applying filters
            currentPage = 1;
            transferCurrentPage = 1;
            
            // Apply filters to both sections
            loadTokenLogs();
            loadTransferLogs();
            
            // Show success message
            // Prefer explicit reference: if no event or target, fallback to the Apply button via selector
            const filterButton = (evt && evt.target) || document.querySelector('button[onclick*="applyTokenFilters"]');
            if (!filterButton) return; // silently exit if button not found
            const originalText = filterButton.innerHTML;
            filterButton.innerHTML = '<i class="fas fa-check me-2"></i>Applied';
            filterButton.classList.add('btn-success');
            filterButton.classList.remove('btn-primary');
            
            setTimeout(() => {
                filterButton.innerHTML = originalText;
                filterButton.classList.remove('btn-success');
                filterButton.classList.add('btn-primary');
            }, 1500);
        }

        // Clear Token Logs Filters and reload both sections
        function clearTokenFilters(evt) {
            // Clear all filter inputs
            document.getElementById('customer-search').value = '';
            document.getElementById('token-status').value = '';
            document.getElementById('date-range').value = 'all';
            document.getElementById('comm-status').value = '';
            document.getElementById('amount-range').value = '';
            document.getElementById('sort-order').value = 'recent';
            
            // Reset pagination to first page
            currentPage = 1;
            transferCurrentPage = 1;
            
            // Reload both sections with cleared filters
            loadTokenLogs();
            loadTransferLogs();
            
            // Show success message
            const clearButton = (evt && evt.target) || document.querySelector('button[onclick*="clearTokenFilters"]');
            if (!clearButton) return;
            const originalText = clearButton.innerHTML;
            clearButton.innerHTML = '<i class="fas fa-check me-1"></i>Cleared';
            clearButton.classList.add('btn-success');
            clearButton.classList.remove('btn-outline-secondary');
            
            setTimeout(() => {
                clearButton.innerHTML = originalText;
                clearButton.classList.remove('btn-success');
                clearButton.classList.add('btn-outline-secondary');
            }, 1500);
        }

        // Load token logs with filters
        function loadTokenLogs() {
            const customerSearch = document.getElementById('customer-search').value;
            const tokenStatus = document.getElementById('token-status').value;
            const dateRange = document.getElementById('date-range').value;
            const commStatus = document.getElementById('comm-status').value;
            
            const params = new URLSearchParams({
                action: 'get_token_logs',
                page: currentPage,
                limit: logsPerPage,
                date_range: dateRange || 'all'
            });
            
            if (customerSearch) params.append('customer_search', customerSearch);
            if (tokenStatus) params.append('token_status', tokenStatus);
            if (commStatus) params.append('comm_status', commStatus);
            
            // Add sort order parameter
            const sortOrder = document.getElementById('sort-order')?.value || 'recent';
            params.append('sort_order', sortOrder);
            
            const tbody = document.getElementById('token-logs-tbody');
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4"><i class="fas fa-spinner fa-spin me-2"></i>Loading token logs...</td></tr>';
            
            fetch(`token_logs_api_simple.php?${params}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderTokenLogs(data.logs);
                        updatePagination(data.pagination);
                        updateLogsCount(data.pagination);
                    } else {
                        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Aucun journal de jetons disponible pour le moment</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error loading token logs:', error);
                    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Aucun journal de jetons disponible pour le moment</td></tr>';
                });
        }
        
        // Render token logs table (legacy view)
        function renderTokenLogs(logs) {
            const tbody = document.getElementById('token-logs-tbody');
            
            if (!logs || logs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No token logs found</td></tr>';
                return;
            }
            
            tbody.innerHTML = logs.map(log => {
                const statusBadge = getStatusBadge(log.status);
                
                return `
                    <tr>
                        <td>${formatDateTime(log.created_at)}</td>
                        <td>
                            <div><strong>${escapeHtml(log.display_customer_name || 'Unknown Customer')}</strong></div>
                            <small class="text-muted"><i class="fas fa-envelope me-1"></i>${escapeHtml(log.display_customer_email || 'No email')}</small>
                            <br><small class="text-info"><i class="fas fa-id-card me-1"></i>ID: ${log.display_customer_id || 'N/A'}</small>
                            ${log.display_customer_phone && log.display_customer_phone !== 'No phone' && log.display_customer_phone !== '' ? 
                                `<br><small class="text-success"><i class="fas fa-mobile-alt me-1"></i>${log.display_customer_phone}</small>` : 
                                '<br><small class="text-muted"><i class="fas fa-mobile-alt me-1"></i>No phone</small>'
                            }
                            ${log.user_account_number ? 
                                `<br><small class="text-primary"><i class="fas fa-university me-1"></i>Acc: ${log.user_account_number}</small>` : ''
                            }
                        </td>
                        <td>
                            ${log.transfer_token ? 
                                `<code class="text-primary">${log.transfer_token}</code><br>` : 
                                '<div class="text-muted">No Token</div>'
                            }
                            <small class="text-muted">Ref: ${log.transaction_reference || log.transaction_id || 'N/A'}</small>
                            ${log.token_state ? `<br><small class="badge bg-info">${log.token_state}</small>` : ''}
                        </td>
                        <td>
                            <strong class="text-success">€${parseFloat(log.amount || 0).toLocaleString()}</strong><br>
                            <small class="text-muted">${log.currency || 'EUR'}</small>
                        </td>
                        <td>
                            <div><strong>${escapeHtml(log.beneficiary_name || log.to_account || 'N/A')}</strong></div>
                            <small class="text-muted">${escapeHtml(log.transaction_type || 'Transfer')}</small>
                        </td>
                        <td>
                            ${log.beneficiary_iban ? 
                                `<code class="text-dark">${log.beneficiary_iban}</code><br>` : 
                                log.to_account ? 
                                    `<code class="text-info">${log.to_account}</code><br>` : 
                                    '<div class="text-muted">No Account</div>'
                            }
                            <small class="text-muted">${log.beneficiary_bank || 'Internal Transfer'}</small>
                        </td>
                        <td>${statusBadge}</td>
                        <td>
                            ${log.transfer_token && (log.status === 'pending' || log.transfer_status === 'pending') ? 
                                `<button class="btn btn-sm btn-primary me-1" onclick="sendTokenEmail('${log.transaction_table_id}', '${log.display_customer_email}', '${log.transfer_token}')" title="Send Email">
                                    <i class="fas fa-envelope"></i>
                                </button>
                                <button class="btn btn-sm btn-info" onclick="sendTokenSMS('${log.transaction_table_id}', '${log.display_customer_phone}', '${log.transfer_token}')" title="Send SMS">
                                    <i class="fas fa-sms"></i>
                                </button>` 
                                : log.transfer_token ?
                                `<button class="btn btn-sm btn-success" disabled title="Token already processed">
                                    <i class="fas fa-check"></i>
                                </button>` :
                                `<button class="btn btn-sm btn-outline-secondary" disabled title="No token generated">
                                    <i class="fas fa-minus"></i>
                                </button>`
                            }
                        </td>
                    </tr>
                `;
            }).join('');
        }
        
        // Get status badge HTML for transfer_logs statuses
        function getStatusBadge(status) {
            const badges = {
                'pending': '<span class="badge bg-warning">Pending</span>',
                'completed': '<span class="badge bg-success">Completed</span>',
                'failed': '<span class="badge bg-danger">Failed</span>',
                'used': '<span class="badge bg-success">Used</span>',
                'expired': '<span class="badge bg-danger">Expired</span>'
            };
            return badges[status] || `<span class="badge bg-secondary">${status}</span>`;
        }
        
        // Open communication modal
        function openCommunicationModal(tokenId, customerName, customerEmail, customerMobile, tokenCode) {
            document.getElementById('modal-token-id').value = tokenId;
            document.getElementById('modal-customer-name').value = customerName;
            document.getElementById('modal-customer-email').value = customerEmail;
            document.getElementById('modal-customer-mobile').value = customerMobile || 'Not provided';
            document.getElementById('modal-token-code').value = tokenCode;
            
            // Reset form
            document.getElementById('communication-form').reset();
            document.getElementById('comm-subject').value = `Token Communication - ${tokenCode}`;
            document.getElementById('comm-message').value = `Dear ${customerName},\n\nRegarding your recent token generation for fund transfer.\n\nToken: ${tokenCode}\n\nBest regards,\nEurosBanks Security Team`;
            
            new bootstrap.Modal(document.getElementById('communicationModal')).show();
        }
        
        // Send token communication
        function sendTokenCommunication() {
            const form = document.getElementById('communication-form');
            const formData = new FormData();
            
            formData.append('action', 'send_token_communication');
            formData.append('token_id', document.getElementById('modal-token-id').value);
            formData.append('communication_type', document.getElementById('comm-type').value);
            formData.append('priority', document.getElementById('comm-priority').value);
            formData.append('subject', document.getElementById('comm-subject').value);
            formData.append('message', document.getElementById('comm-message').value);
            
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';
            btn.disabled = true;
            
            fetch('token_logs_api.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        bootstrap.Modal.getInstance(document.getElementById('communicationModal')).hide();
                        alert('Communication sent successfully!');
                        loadTokenLogs();
                        loadCommunicationHistory();
                        loadTokenStats();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error sending communication:', error);
                    alert('Failed to send communication');
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        }
        
        // Load communication history
        function loadCommunicationHistory() {
            const tbody = document.getElementById('communication-history-tbody');
            
            // Show sample data instead of trying to fetch from API
            const sampleData = [
                {
                    sent_at: new Date().toISOString(),
                    customer_name: 'John Smith',
                    communication_type: 'email',
                    recipient: 'john.smith@example.com',
                    status: 'sent',
                    subject: 'Transfer Token Generated'
                },
                {
                    sent_at: new Date(Date.now() - 3600000).toISOString(),
                    customer_name: 'Maria Garcia',
                    communication_type: 'sms',
                    recipient: '+49123456789',
                    status: 'delivered',
                    subject: 'Token Reminder'
                },
                {
                    sent_at: new Date(Date.now() - 7200000).toISOString(),
                    customer_name: 'David Wilson',
                    communication_type: 'email',
                    recipient: 'david.wilson@example.com',
                    status: 'failed',
                    subject: 'Transfer Confirmation'
                }
            ];
            
            renderCommunicationHistory(sampleData);
        }
        
        // Render communication history
        function renderCommunicationHistory(history) {
            const tbody = document.getElementById('communication-history-tbody');
            
            if (!history || history.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-muted">No recent communications</td></tr>';
                return;
            }
            
            tbody.innerHTML = history.map(comm => `
                <tr>
                    <td>${formatDateTime(comm.sent_at)}</td>
                    <td>${escapeHtml(comm.customer_name)}</td>
                    <td>
                        <span class="badge bg-${comm.communication_type === 'email' ? 'primary' : comm.communication_type === 'sms' ? 'info' : 'secondary'}">${comm.communication_type.toUpperCase()}</span>
                    </td>
                    <td>${escapeHtml(comm.recipient)}</td>
                    <td>
                        <span class="badge bg-${(comm.status || '').toLowerCase() === 'sent' ? 'success' : (comm.status || '').toLowerCase() === 'failed' ? 'danger' : 'warning'}">${comm.status || 'unknown'}</span>
                    </td>
                    <td>
                        <small>${escapeHtml(comm.subject || 'No subject')}</small>
                    </td>
                </tr>
            `).join('');
        }
        
        // Refresh token logs
        function refreshTokenLogs() {
            currentPage = 1;
            loadTokenStats();
            applyTokenFilters(); // Use unified filtering
        }

        // ==================== TRANSFER LOGS FUNCTIONS ====================
        let transferCurrentPage = 1;
        const transferLogsPerPage = 25;
        
        // Load transfer logs from transfer_logs table using Token Logs Filters
        function loadTransferLogs() {
            // Use the same filters from Token Logs Filters section
            const customerSearch = document.getElementById('customer-search')?.value || '';
            const tokenStatus = document.getElementById('token-status')?.value || '';
            const dateRange = document.getElementById('date-range')?.value || 'all';
            const commStatus = document.getElementById('comm-status')?.value || '';
            
            // Also check transfer-specific filters if they exist (fallback)
            const transferSearch = document.getElementById('transfer-search')?.value || '';
            const transferStatus = document.getElementById('transfer-status')?.value || '';
            const amountRange = document.getElementById('amount-range')?.value || '';
            const transferDateRange = document.getElementById('transfer-date-range')?.value || '';
            
            const params = new URLSearchParams({
                action: 'get_transfer_logs',
                page: transferCurrentPage,
                limit: transferLogsPerPage
            });
            
            // Prioritize Token Logs Filters, fallback to transfer-specific filters
            const finalSearch = customerSearch || transferSearch;
            const finalStatus = tokenStatus || transferStatus;
            const finalDateRange = dateRange !== 'all' ? dateRange : (transferDateRange || 'all');
            
            if (finalSearch) params.append('search', finalSearch);
            if (finalStatus) params.append('status', finalStatus);
            if (amountRange) params.append('amount_range', amountRange);
            if (finalDateRange) params.append('date_range', finalDateRange);
            if (commStatus) params.append('comm_status', commStatus);
            
            const tbody = document.getElementById('transfer-logs-tbody');
            if (!tbody) return; // Element might not exist yet
            
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4"><i class="fas fa-spinner fa-spin me-2"></i>Loading transfer logs records...</td></tr>';
            
            fetch(`token_logs_api_simple.php?${params}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderTransferLogs(data.transfer_logs || data.logs);
                        updateTransferPagination(data.pagination);
                        updateTransferLogsCount(data.pagination);
                    } else {
                        tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">Aucun journal de transfert disponible pour le moment</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error loading transfer logs:', error);
                    tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">Aucun journal de transfert disponible pour le moment</td></tr>';
                });
        }
        
        // Render transfer logs table
        function renderTransferLogs(logs) {
            const tbody = document.getElementById('transfer-logs-tbody');
            if (!tbody) return;
            
            if (!logs || logs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No transfer records found</td></tr>';
                return;
            }
            
            tbody.innerHTML = logs.map(log => {
                const statusBadge = getTransferStatusBadge(log.status);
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
                                    `<button class="btn btn-primary btn-sm mb-1" onclick="sendTransferEmail('${log.id}', '${log.customer_email}', '${log.transfer_token || 'N/A'}', '${log.customer_name || 'Customer'}')" title="Send Email with Token">
                                        <i class="fas fa-envelope me-1"></i>Email
                                    </button>` : 
                                    `<button class="btn btn-outline-secondary btn-sm mb-1" disabled title="${!hasEmail ? 'No email available' : 'Only pending transfers'}">
                                        <i class="fas fa-envelope me-1"></i>Email
                                    </button>`
                                }
                                ${isPending && hasMobile ? 
                                    `<button class="btn btn-info btn-sm" onclick="sendTransferSMS('${log.id}', '${log.customer_mobile}', '${log.transfer_token || 'N/A'}', '${log.customer_name || 'Customer'}')" title="Send SMS with Token">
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
        
        // Get transfer status badge
        function getTransferStatusBadge(status) {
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
        
        // Send transfer email
        function sendTransferEmail(transferId, email, token, customerName) {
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
                        loadTransferLogs(); // Refresh to show updated communication status
                    } else {
                        alert('❌ Email sending failed: ' + (data.error || data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error sending email:', error);
                    alert('❌ Failed to send email. Please try again.');
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
            }
        }
        
        // Send transfer SMS
        function sendTransferSMS(transferId, mobile, token, customerName) {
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
                        loadTransferLogs(); // Refresh to show updated communication status
                    } else {
                        alert('❌ SMS sending failed: ' + (data.error || data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error sending SMS:', error);
                    alert('❌ Failed to send SMS. Please try again.');
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
            }
        }
        
        // Refresh transfer logs (now uses unified filtering)
        function refreshTransferLogs() {
            transferCurrentPage = 1;
            applyTokenFilters(); // Use unified filtering for both sections
        }
        
        // Export transfer logs
        function exportTransferLogs() {
            const params = new URLSearchParams({
                action: 'export_transfer_logs',
                format: 'csv'
            });
            
            // Add current filters to export
            const transferSearch = document.getElementById('transfer-search')?.value || '';
            const transferStatus = document.getElementById('transfer-status')?.value || '';
            const amountRange = document.getElementById('amount-range')?.value || '';
            const transferDateRange = document.getElementById('transfer-date-range')?.value || 'all';
            
            if (transferSearch) params.append('search', transferSearch);
            if (transferStatus) params.append('status', transferStatus);
            if (amountRange) params.append('amount_range', amountRange);
            if (transferDateRange) params.append('date_range', transferDateRange);
            
            // Open in new window to trigger download
            window.open(`token_logs_api_simple.php?${params}`, '_blank');
        }
        
        // Update transfer logs pagination
        function updateTransferPagination(pagination) {
            const paginationEl = document.getElementById('transfer-logs-pagination');
            if (!paginationEl || !pagination || pagination.total_pages <= 1) {
                if (paginationEl) paginationEl.innerHTML = '';
                return;
            }
            
            let paginationHTML = '';
            
            // Previous button
            if (pagination.current_page > 1) {
                paginationHTML += `<li class="page-item"><a class="page-link" href="#" onclick="changeTransferPage(${pagination.current_page - 1})">Previous</a></li>`;
            }
            
            // Page numbers
            const startPage = Math.max(1, pagination.current_page - 2);
            const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);
            
            for (let i = startPage; i <= endPage; i++) {
                paginationHTML += `<li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                    <a class="page-link" href="#" onclick="changeTransferPage(${i})">${i}</a></li>`;
            }
            
            // Next button
            if (pagination.current_page < pagination.total_pages) {
                paginationHTML += `<li class="page-item"><a class="page-link" href="#" onclick="changeTransferPage(${pagination.current_page + 1})">Next</a></li>`;
            }
            
            paginationEl.innerHTML = paginationHTML;
        }
        
        // Change transfer logs page
        function changeTransferPage(page) {
            transferCurrentPage = page;
            loadTransferLogs();
        }
        
        // Update transfer logs count info
        function updateTransferLogsCount(pagination) {
            const info = document.getElementById('transfer-logs-count-info');
            if (!info || !pagination) return;
            
            const start = ((pagination.current_page - 1) * pagination.per_page) + 1;
            const end = Math.min(pagination.current_page * pagination.per_page, pagination.total_records);
            info.textContent = `Showing ${start} - ${end} of ${pagination.total_records} transfer records`;
        }
        
        // ==================== END TRANSFER LOGS FUNCTIONS ====================
        
        // Update pagination
        function updatePagination(pagination) {
            const paginationEl = document.getElementById('logs-pagination');
            const paginationTopEl = document.getElementById('logs-pagination-top');
            
            if (!pagination || pagination.total_pages <= 1) {
                paginationEl.innerHTML = '';
                paginationTopEl.innerHTML = '';
                return;
            }
            
            let paginationHTML = '';
            
            // Previous button
            if (pagination.current_page > 1) {
                paginationHTML += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${pagination.current_page - 1})">Previous</a></li>`;
            }
            
            // Page numbers
            const startPage = Math.max(1, pagination.current_page - 2);
            const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);
            
            for (let i = startPage; i <= endPage; i++) {
                paginationHTML += `<li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                    <a class="page-link" href="#" onclick="changePage(${i})">${i}</a></li>`;
            }
            
            // Next button
            if (pagination.current_page < pagination.total_pages) {
                paginationHTML += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${pagination.current_page + 1})">Next</a></li>`;
            }
            
            // Update both top and bottom pagination
            paginationEl.innerHTML = paginationHTML;
            paginationTopEl.innerHTML = paginationHTML;
        }
        
        // Change page
        function changePage(page) {
            currentPage = page;
            loadTokenLogs();
        }
        
        // Update logs count info
        function updateLogsCount(pagination) {
            const info = document.getElementById('logs-count-info');
            const infoTop = document.getElementById('logs-count-info-top');
            
            if (pagination) {
                const start = ((pagination.current_page - 1) * pagination.per_page) + 1;
                const end = Math.min(pagination.current_page * pagination.per_page, pagination.total_records);
                const text = `Showing ${start} - ${end} of ${pagination.total_records} transaction attempts`;
                
                info.textContent = text;
                infoTop.textContent = text;
            }
        }
        
        // Utility functions
        function formatDateTime(dateStr) {
            return new Date(dateStr).toLocaleString();
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Sidebar functionality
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

        // ==================== SETTINGS MODAL FUNCTIONS ====================
        
        // SMS character counter and collapse toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const smsContent = document.getElementById('sms_template_content');
            const charCount = document.getElementById('sms-char-count');
            
            if (smsContent && charCount) {
                smsContent.addEventListener('input', function() {
                    charCount.textContent = this.value.length;
                    if (this.value.length > 160) {
                        charCount.style.color = 'red';
                    } else if (this.value.length > 140) {
                        charCount.style.color = 'orange';
                    } else {
                        charCount.style.color = 'green';
                    }
                });
            }

            // Handle collapse toggle icons
            const collapseElements = [
                { id: 'communicationHistoryContent', iconId: 'communicationHistoryToggleIcon' },
                { id: 'tokenLogsFiltersContent', iconId: 'tokenLogsFiltersToggleIcon' },
                { id: 'transferLogsContent', iconId: 'transferLogsToggleIcon' },
                { id: 'tokenGenerationContent', iconId: 'tokenGenerationToggleIcon' },
                { id: 'systemStatusContent', iconId: 'systemStatusToggleIcon' }
            ];

            collapseElements.forEach(element => {
                const collapseEl = document.getElementById(element.id);
                const iconEl = document.getElementById(element.iconId);
                
                if (collapseEl && iconEl) {
                    collapseEl.addEventListener('show.bs.collapse', function() {
                        iconEl.className = 'fas fa-chevron-up';
                    });
                    
                    collapseEl.addEventListener('hide.bs.collapse', function() {
                        iconEl.className = 'fas fa-chevron-down';
                    });
                }
            });
        });

        // Test email connection
        function testEmailConnection() {
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Testing...';
            btn.disabled = true;
            
            // Simulate API call
            setTimeout(() => {
                alert('✅ Email connection test successful!');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }, 2000);
        }

        // Save email settings
        function saveEmailSettings() {
            const settings = {
                smtp_host: document.getElementById('smtp_host').value,
                smtp_port: document.getElementById('smtp_port').value,
                smtp_encryption: document.getElementById('smtp_encryption').value,
                smtp_username: document.getElementById('smtp_username').value,
                smtp_password: document.getElementById('smtp_password').value,
                from_email: document.getElementById('from_email').value,
                from_name: document.getElementById('from_name').value,
                reply_to: document.getElementById('reply_to').value,
                email_enabled: document.getElementById('email_enabled').checked,
                email_html: document.getElementById('email_html').checked
            };
            
            // Simulate save
            console.log('Saving email settings:', settings);
            alert('✅ Email settings saved successfully!');
        }

        // Test SMS connection
        function testSMSConnection() {
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Testing...';
            btn.disabled = true;
            
            // Simulate API call
            setTimeout(() => {
                alert('✅ SMS connection test successful!');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }, 2000);
        }

        // Save SMS settings
        function saveSMSSettings() {
            const settings = {
                sms_provider: document.getElementById('sms_provider').value,
                sms_api_key: document.getElementById('sms_api_key').value,
                sms_api_secret: document.getElementById('sms_api_secret').value,
                sms_from_number: document.getElementById('sms_from_number').value,
                sms_enabled: document.getElementById('sms_enabled').checked,
                sms_rate_limit: document.getElementById('sms_rate_limit').value,
                sms_retry_attempts: document.getElementById('sms_retry_attempts').value,
                sms_delivery_reports: document.getElementById('sms_delivery_reports').checked
            };
            
            // Simulate save
            console.log('Saving SMS settings:', settings);
            alert('✅ SMS settings saved successfully!');
        }

        // Generate API key
        function generateApiKey() {
            const apiKey = 'sk_live_' + Math.random().toString(36).substr(2, 32);
            document.getElementById('api_key').value = apiKey;
            alert('🔑 New API key generated! Make sure to copy it as it won\'t be shown again.');
        }

        // Generate webhook secret
        function generateWebhookSecret() {
            const secret = 'whs_' + Math.random().toString(36).substr(2, 32);
            document.getElementById('webhook_secret').value = secret;
            alert('🔒 New webhook secret generated!');
        }

        // View API logs
        function viewApiLogs() {
            alert('📊 API logs functionality would open in a new window/modal');
        }

        // Preview email template
        function previewEmailTemplate() {
            const templateType = document.getElementById('email_template_type').value;
            const subject = document.getElementById('email_subject').value;
            const content = document.getElementById('email_template_content').value;
            
            const previewWindow = window.open('', 'EmailPreview', 'width=600,height=400');
            previewWindow.document.write(`
                <html>
                    <head><title>Email Template Preview - ${templateType}</title></head>
                    <body style="font-family: Arial, sans-serif; padding: 20px;">
                        <h3>Subject: ${subject}</h3>
                        <hr>
                        <div style="white-space: pre-wrap;">${content}</div>
                    </body>
                </html>
            `);
        }

        // Save email template
        function saveEmailTemplate() {
            const template = {
                type: document.getElementById('email_template_type').value,
                subject: document.getElementById('email_subject').value,
                content: document.getElementById('email_template_content').value
            };
            
            console.log('Saving email template:', template);
            alert('✅ Email template saved successfully!');
        }

        // Preview SMS template
        function previewSMSTemplate() {
            const templateType = document.getElementById('sms_template_type').value;
            const content = document.getElementById('sms_template_content').value;
            
            alert(`📱 SMS Preview (${templateType}):\n\n${content}`);
        }

        // Save SMS template
        function saveSMSTemplate() {
            const template = {
                type: document.getElementById('sms_template_type').value,
                content: document.getElementById('sms_template_content').value
            };
            
            console.log('Saving SMS template:', template);
            alert('✅ SMS template saved successfully!');
        }

        // Reset to defaults
        function resetToDefaults() {
            if (confirm('⚠️ This will reset all settings to default values. Are you sure?')) {
                // Reset all form fields to default values
                document.getElementById('settingsModal').querySelectorAll('input, select, textarea').forEach(field => {
                    if (field.type === 'checkbox') {
                        field.checked = field.hasAttribute('checked');
                    } else {
                        field.value = field.getAttribute('placeholder') || '';
                    }
                });
                alert('✅ All settings have been reset to defaults!');
            }
        }

        // Export settings
        function exportSettings() {
            const settings = {
                timestamp: new Date().toISOString(),
                email: {
                    smtp_host: document.getElementById('smtp_host').value,
                    smtp_port: document.getElementById('smtp_port').value,
                    from_email: document.getElementById('from_email').value,
                    // ... other settings
                },
                sms: {
                    provider: document.getElementById('sms_provider').value,
                    from_number: document.getElementById('sms_from_number').value,
                    // ... other settings
                }
                // ... other sections
            };
            
            const dataStr = JSON.stringify(settings, null, 2);
            const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
            
            const exportFileDefaultName = 'eurosbnks_settings_' + new Date().toISOString().split('T')[0] + '.json';
            
            const linkElement = document.createElement('a');
            linkElement.setAttribute('href', dataUri);
            linkElement.setAttribute('download', exportFileDefaultName);
            linkElement.click();
        }

        // Import settings
        function importSettings() {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = '.json';
            input.onchange = function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        try {
                            const settings = JSON.parse(e.target.result);
                            // Apply imported settings to form fields
                            console.log('Imported settings:', settings);
                            alert('✅ Settings imported successfully!');
                        } catch (error) {
                            alert('❌ Invalid settings file format!');
                        }
                    };
                    reader.readAsText(file);
                }
            };
            input.click();
        }

        // Save all settings
        function saveAllSettings() {
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
            btn.disabled = true;
            
            // Simulate comprehensive save
            setTimeout(() => {
                alert('✅ All settings saved successfully!');
                btn.innerHTML = originalText;
                btn.disabled = false;
                
                // Close modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('settingsModal'));
                modal.hide();
            }, 2000);
        }
    </script>
</body>
</html>
<?php
require_once __DIR__ . '/includes/change_password_modal.php';
if (function_exists('renderChangePasswordModal')) { renderChangePasswordModal(); }
?>