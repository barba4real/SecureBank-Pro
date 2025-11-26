<?php
session_start();
// Include required files
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();

$customer_id = getCustomerId();
$customer_name = getCustomerName();

// Fetch customer data
$customer_data = [];
$accounts = [];
$recent_transactions = [];
$all_transactions = [];
$recent_beneficiaries = [];
$transfer_templates = [];
$card_settings = [];
$card_info = [];
$total_balance = 0;
$daily_transfer_used = 0;
$monthly_transfer_used = 0;

// Pagination and filtering for transactions
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = isset($_GET['per_page']) && in_array($_GET['per_page'], [5, 10, 20]) ? intval($_GET['per_page']) : 20;
$offset = ($page - 1) * $per_page;
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$transaction_type = $_GET['type'] ?? '';
$account_filter = $_GET['account'] ?? '';
$total_transactions = 0;
$total_pages = 0;

try {
    // Get customer profile with comprehensive data
    $stmt = $conn->prepare("SELECT u.*, up.mobile_number, up.address, up.date_of_birth, up.nationality, up.city, up.postcode, up.country, up.employment_status as occupation FROM users u LEFT JOIN user_profiles up ON u.user_id = up.user_id WHERE u.user_id = ?");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $customer_data = $stmt->get_result()->fetch_assoc();
    
    // Get all customer accounts
    $stmt = $conn->prepare("SELECT * FROM accounts WHERE user_id = ? ORDER BY account_type, account_id");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $accounts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Calculate total balance across all accounts
    foreach ($accounts as $account) {
        $total_balance += floatval($account['balance'] ?? 0);
    }
    
    // Get recent customer activities
    $stmt = $conn->prepare("SELECT action, description, created_at FROM customer_activity_log WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $recent_transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get recent beneficiaries from transactions
    $stmt = $conn->prepare("SELECT DISTINCT REPLACE(REPLACE(name, 'Transfer to ', ''), 'Virement vers ', '') as beneficiary_name, to_account as beneficiary_iban, 'Bank' as bank_name FROM transactions WHERE user_id = ? AND transaction_type = 'transfer' AND status = 'completed' ORDER BY transaction_id DESC LIMIT 5");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $recent_beneficiaries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get transfer templates (if table exists)
    $transfer_templates = [];
    try {
        $stmt = $conn->prepare("SELECT * FROM transfer_templates WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
        $stmt->bind_param('s', $customer_id);
        $stmt->execute();
        $transfer_templates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $e) {
        $transfer_templates = [];
    }
    
    // Calculate daily and monthly transfer usage
    $today = date('Y-m-d');
    $month_start = date('Y-m-01');
    
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as daily_total FROM transactions WHERE user_id = ? AND DATE(created_at) = ? AND transaction_type = 'transfer' AND status IN ('completed', 'pending')");
    $stmt->bind_param('ss', $customer_id, $today);
    $stmt->execute();
    $daily_transfer_used = $stmt->get_result()->fetch_assoc()['daily_total'];
    
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as monthly_total FROM transactions WHERE user_id = ? AND DATE(created_at) >= ? AND transaction_type = 'transfer' AND status IN ('completed', 'pending')");
    $stmt->bind_param('ss', $customer_id, $month_start);
    $stmt->execute();
    $monthly_transfer_used = $stmt->get_result()->fetch_assoc()['monthly_total'];
    
    // Get or create card settings
    $stmt = $conn->prepare("SELECT * FROM card_settings WHERE user_id = ?");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $card_settings_result = $stmt->get_result()->fetch_assoc();
    
    if (!$card_settings_result) {
        try {
            $stmt = $conn->prepare("INSERT IGNORE INTO card_settings (user_id, atm_daily_limit, pos_daily_limit, online_daily_limit, contactless_limit, atm_enabled, pos_enabled, online_enabled, contactless_enabled, international_enabled, notifications_enabled) VALUES (?, 1000, 5000, 3000, 50, 1, 1, 1, 1, 0, 1)");
            $stmt->bind_param('s', $customer_id);
            $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            // Ignore duplicate entry errors
        }
        $card_settings_result = ['atm_daily_limit' => 1000, 'pos_daily_limit' => 5000, 'online_daily_limit' => 3000, 'contactless_limit' => 50, 'atm_enabled' => 1, 'pos_enabled' => 1, 'online_enabled' => 1, 'contactless_enabled' => 1, 'international_enabled' => 0, 'notifications_enabled' => 1];
    }
    $card_settings = $card_settings_result;
    
    // Get or create card information
    $stmt = $conn->prepare("SELECT * FROM cards WHERE user_id = ? AND is_primary = 1");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $card_info_result = $stmt->get_result()->fetch_assoc();
    
    if (!$card_info_result) {
        $card_number = '4532' . str_pad(substr(hash('sha256', $customer_id), 0, 12), 12, '0');
        try {
            $stmt = $conn->prepare("INSERT IGNORE INTO cards (user_id, card_number, card_type, card_brand, status, issue_date, expiry_date, is_primary) VALUES (?, ?, 'debit', 'visa', 'active', '2024-01-15', '2028-12-31', 1)");
            $stmt->bind_param('ss', $customer_id, $card_number);
            $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            // Ignore duplicate entry errors
        }
        $card_info_result = ['card_number' => $card_number, 'card_type' => 'debit', 'card_brand' => 'visa', 'status' => 'active', 'issue_date' => '2024-01-15', 'expiry_date' => '2028-12-31'];
    }
    $card_info = $card_info_result;
    
    // Get real card usage statistics
    $atm_usage = 0;
    $pos_usage = 0;
    
    $stmt = $conn->prepare("SELECT transaction_type, SUM(amount) as total FROM transactions WHERE user_id = ? AND DATE(created_at) = CURDATE() AND transaction_type IN ('withdrawal', 'payment') GROUP BY transaction_type");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $daily_usage = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    foreach ($daily_usage as $usage) {
        if ($usage['transaction_type'] === 'withdrawal') $atm_usage = floatval($usage['total']);
        if ($usage['transaction_type'] === 'payment') $pos_usage = floatval($usage['total']);
    }
    
    // Build WHERE clause for filters
    $where_conditions = ['user_id = ?'];
    $params = [$customer_id];
    $param_types = 's';
    
    if ($date_from) {
        $where_conditions[] = 'DATE(created_at) >= ?';
        $params[] = $date_from;
        $param_types .= 's';
    }
    if ($date_to) {
        $where_conditions[] = 'DATE(created_at) <= ?';
        $params[] = $date_to;
        $param_types .= 's';
    }
    if ($transaction_type) {
        $where_conditions[] = 'transaction_type = ?';
        $params[] = $transaction_type;
        $param_types .= 's';
    }
    if ($account_filter) {
        $where_conditions[] = 'from_account = ?';
        $params[] = $account_filter;
        $param_types .= 's';
    }
    
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
    
    // Get filtered transactions
    $stmt = $conn->prepare("SELECT * FROM transactions {$where_clause} ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $params[] = $per_page;
    $params[] = $offset;
    $param_types .= 'ii';
    $stmt->bind_param($param_types, ...$params);
    $stmt->execute();
    $all_transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get total count with filters
    $count_params = array_slice($params, 0, -2); // Remove LIMIT and OFFSET
    $count_param_types = substr($param_types, 0, -2);
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM transactions {$where_clause}");
    $stmt->bind_param($count_param_types, ...$count_params);
    $stmt->execute();
    $total_transactions = $stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total_transactions / $per_page);
    
    // Add display_type for each transaction
    foreach ($all_transactions as &$transaction) {
        $transaction['display_type'] = $transaction['transaction_type'];
    }
    
} catch (PDOException $e) {
    error_log('Database error in dashboard: ' . $e->getMessage());
    $total_transactions = 0;
    $total_pages = 0;
    $all_transactions = [];
} catch (mysqli_sql_exception $e) {
    error_log('MySQL error in dashboard: ' . $e->getMessage());
    $total_transactions = 0;
    $total_pages = 0;
    $all_transactions = [];
} catch (Exception $e) {
    error_log('General error in dashboard: ' . $e->getMessage());
    $total_transactions = 0;
    $total_pages = 0;
    $all_transactions = [];
}

logCustomerActivity('dashboard_view');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord Client - SecureBank</title>
    <link rel="apple-touch-icon" sizes="180x180" href="../../assets/favicon_io/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../../assets/favicon_io/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../../assets/favicon_io/favicon-16x16.png">
    <link rel="manifest" href="../../assets/favicon_io/site.webmanifest">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../css/dashboard.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/mobile-responsive.css">
<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll("form").forEach(f=>{f.setAttribute("novalidate","novalidate");f.noValidate=true;});});</script>
</head>
<body>
    <div class="d-flex" id="wrapper">

        <div class="bg-white border-end" id="sidebar-wrapper">
            <div class="sidebar-heading text-center py-4 px-4 mb-4">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid" style="max-height: 40px;">
            </div>
            <div class="list-group list-group-flush" id="sidebar-nav">
                <a href="#dashboard-section" class="list-group-item list-group-item-action list-group-item-light p-3 spa-link active"><i class="bi bi-grid-fill me-2"></i> Tableau de Bord</a>
                <a href="#accounts-section" class="list-group-item list-group-item-action list-group-item-light p-3 spa-link"><i class="bi bi-wallet-fill me-2"></i> Mes Comptes</a>
                <a href="#transactions-section" class="list-group-item list-group-item-action list-group-item-light p-3 spa-link"><i class="bi bi-journal-richtext me-2"></i> Historique des Transactions</a>
                <a href="#transfer-section" class="list-group-item list-group-item-action list-group-item-light p-3 spa-link"><i class="bi bi-arrow-left-right me-2"></i> Virement de Fonds</a>
                <?php if (($card_info['status'] ?? 'active') !== 'disabled'): ?>
                <a href="#cards-section" class="list-group-item list-group-item-action list-group-item-light p-3 spa-link"><i class="bi bi-credit-card-2-front-fill me-2"></i> Gestion des Cartes</a>
                <?php endif; ?>
                <a href="#profile-section" class="list-group-item list-group-item-action list-group-item-light p-3 spa-link"><i class="bi bi-person-fill me-2"></i> Mon Profil</a>
                <a href="logout.php" class="list-group-item list-group-item-action list-group-item-light p-3 text-danger"><i class="bi bi-box-arrow-right me-2"></i> Déconnexion</a>
            </div>
        </div>

        <div id="page-content-wrapper">
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <div class="container-fluid">
                    <button class="btn btn-outline-secondary" id="sidebarToggle"><i class="bi bi-list"></i></button>
                    <h2 class="fs-4 mb-0 ms-3" id="page-title">Tableau de Bord</h2>
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Basculer la navigation"><span class="navbar-toggler-icon"></span></button>
                    <div class="collapse navbar-collapse" id="navbarSupportedContent">
                        <ul class="navbar-nav ms-auto mt-2 mt-lg-0">
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="bi bi-person-circle me-1"></i> Bonjour, <?= Security::sanitizeOutput($customer_name) ?>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <a class="dropdown-item spa-link" href="#profile-section"><i class="bi bi-person me-2"></i> Profil</a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Déconnexion</a>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>
            
            <div class="container-fluid px-4 py-4">
                <div class="dashboard-content" id="dashboard-section">
                    <h1 class="mb-4">Bienvenue, <span class="text-primary"><?= Security::sanitizeOutput($customer_name) ?> !</span></h1>
                    <div class="row mb-4">
                        <div class="col-lg-8">
                            <div class="card shadow-sm border-0 mb-4">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h5 class="card-title text-muted mb-0">Solde Total Disponible</h5>
                                        <button class="btn btn-sm btn-outline-secondary" id="toggleBalance">
                                            <i class="bi bi-eye" id="balanceIcon"></i>
                                        </button>
                                    </div>
                                    <h2 class="card-text text-primary display-4 fw-bold mb-3" id="totalBalance">€<?= number_format($total_balance, 2) ?></h2>
                                    <div class="row">
                                        <?php foreach ($accounts as $index => $account): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="p-3 bg-light rounded">
                                                <small class="text-muted">Compte <?= ucfirst($account['account_type']) ?></small>
                                                <h6 class="mb-0 text-dark">
                                                    <span class="account-balance">€<?= number_format($account['balance'], 2) ?></span> 
                                                    <small class="float-end text-muted">****<?= substr($account['account_number'], -4) ?></small>
                                                </h6>
                                                <small class="text-muted d-block text-end">Solde Comptable : €<?= number_format($account['ledger_balance'], 2) ?></small>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card shadow-sm border-0">
                                <div class="card-body text-center">
                                    <h5 class="card-title text-muted mb-3">Actions Rapides</h5>
                                    <div class="row row-cols-2 g-3">
                                        <div class="col">
                                            <a href="#transfer-section" class="btn btn-outline-primary w-100 py-3 d-flex flex-column align-items-center spa-link">
                                                <i class="bi bi-send-fill fs-4 mb-1"></i> Virement
                                            </a>
                                        </div>
                                        <div class="col">
                                            <a href="#cards-section" class="btn btn-outline-primary w-100 py-3 d-flex flex-column align-items-center spa-link">
                                                <i class="bi bi-credit-card fs-4 mb-1"></i> Cartes
                                            </a>
                                        </div>
                                        <div class="col">
                                            <a href="#accounts-section" class="btn btn-outline-primary w-100 py-3 d-flex flex-column align-items-center spa-link">
                                                <i class="bi bi-wallet2 fs-4 mb-1"></i> Comptes
                                            </a>
                                        </div>
                                        <div class="col">
                                            <a href="#profile-section" class="btn btn-outline-primary w-100 py-3 d-flex flex-column align-items-center spa-link">
                                                <i class="bi bi-person fs-4 mb-1"></i> Profil
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Activité Récente</h5>
                            <a href="#transactions-section" class="btn btn-sm btn-outline-primary spa-link">Voir Tout</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_transactions)): ?>
                                <p class="text-muted text-center">Aucune activité récente</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <tbody>
                                            <?php foreach ($recent_transactions as $activity): ?>
                                            <tr>
                                                <td><small class="text-muted"><?= date('d/m/Y', strtotime($activity['created_at'])) ?></small></td>
                                                <td><i class="bi bi-activity text-muted me-2"></i><?= Security::sanitizeOutput($activity['action']) ?></td>
                                                <td><small class="text-muted"><?= date('H:i', strtotime($activity['created_at'])) ?></small></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="dashboard-content d-none" id="accounts-section">
                    <h1 class="mb-4">Mes Comptes</h1>
                    <div class="row">
                        <?php foreach ($accounts as $index => $account): ?>
                        <div class="col-lg-4 mb-3">
                            <div class="card shadow-sm <?= $index === 0 ? 'border-primary' : '' ?>">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5>Compte <?= ucfirst($account['account_type']) ?></h5>
                                        <?php if ($index === 0): ?>
                                        <span class="badge bg-primary">Principal</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h3 class="fw-bold account-balance mb-0">€<?= number_format($account['balance'], 2) ?></h3>
                                        <span class="badge bg-<?= $account['status'] === 'active' ? 'success' : 'warning' ?>"><?= ucfirst($account['status']) ?></span>
                                    </div>
                                    <div class="mb-2">
                                        <small class="text-muted">Solde Comptable :</small>
                                        <div class="fw-bold text-success">€<?= number_format($account['ledger_balance'], 2) ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-6">
                                            <small class="text-muted">Numéro de Compte :</small>
                                            <div class="fw-bold"><?= substr($account['account_number'], 4) ?></div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">IBAN :</small>
                                            <div class="fw-bold"><?= htmlspecialchars($account['account_number']) ?></div>
                                        </div>
                                    </div>

                                    
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-primary" onclick="showAccountDetails('<?= $account['account_id'] ?>', '<?= ucfirst($account['account_type']) ?>', '<?= $account['account_number'] ?>', '<?= number_format($account['balance'], 2) ?>', '<?= $account['status'] ?>')">
                                            <i class="bi bi-info-circle"></i> Détails
                                        </button>
                                        <button class="btn btn-sm btn-outline-secondary" onclick="showAccountSettings('<?= $account['account_id'] ?>', '<?= ucfirst($account['account_type']) ?>')">
                                            <i class="bi bi-gear"></i> Paramètres
                                        </button>
                                        <button class="btn btn-sm btn-outline-success" onclick="downloadStatement('<?= $account['account_id'] ?>')">
                                            <i class="bi bi-download"></i> Relevé
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card shadow-sm">
                                <div class="card-header">
                                    <h5 class="mb-0">Résumé des Comptes</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="text-center">
                                                <h3 class="text-primary"><?= count($accounts) ?></h3>
                                                <small class="text-muted">Total Comptes</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="text-center">
                                                <h3 class="text-success account-balance">€<?= number_format($total_balance, 2) ?></h3>
                                                <small class="text-muted">Solde Total</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="text-center">
                                                <h3 class="text-info"><?php 
                                                    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM accounts WHERE user_id = ? AND status = 'active'");
                                                    $stmt->bind_param('s', $customer_id);
                                                    $stmt->execute();
                                                    echo $stmt->get_result()->fetch_assoc()['total'];
                                                ?></h3>
                                                <small class="text-muted">Comptes Actifs</small>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="dashboard-content d-none" id="transactions-section">
                    <h1 class="mb-4">Historique des Transactions</h1>
                    
                    <!-- Filters -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3" id="transaction-filters" novalidate>
                                <input type="hidden" name="section" value="transactions">
                                <div class="col-md-2">
                                    <label class="form-label">Date de Début</label>
                                    <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($date_from) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Date de Fin</label>
                                    <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($date_to) ?>" max="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Type</label>
                                    <select name="type" class="form-select">
                                        <option value="">Tous Types</option>
                                        <option value="transfer" <?= $transaction_type === 'transfer' ? 'selected' : '' ?>>Virement</option>
                                        <option value="deposit" <?= $transaction_type === 'deposit' ? 'selected' : '' ?>>Dépôt</option>
                                        <option value="withdrawal" <?= $transaction_type === 'withdrawal' ? 'selected' : '' ?>>Retrait</option>
                                        <option value="payment" <?= $transaction_type === 'payment' ? 'selected' : '' ?>>Paiement</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Compte</label>
                                    <select name="account" class="form-select">
                                        <option value="">Tous Comptes</option>
                                        <?php foreach ($accounts as $account): ?>
                                        <option value="<?= $account['account_number'] ?>" <?= $account_filter == $account['account_number'] ? 'selected' : '' ?>>
                                            <?= ucfirst($account['account_type']) ?> (****<?= substr($account['account_number'], -4) ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label">Par Page</label>
                                    <select name="per_page" class="form-select form-select-sm">
                                        <option value="5" <?= ($_GET['per_page'] ?? 20) == 5 ? 'selected' : '' ?>>5</option>
                                        <option value="10" <?= ($_GET['per_page'] ?? 20) == 10 ? 'selected' : '' ?>>10</option>
                                        <option value="20" <?= ($_GET['per_page'] ?? 20) == 20 ? 'selected' : '' ?>>20</option>
                                    </select>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2">Filtrer</button>
                                    <a href="?section=transactions" class="btn btn-outline-secondary">Effacer</a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Transaction Summary -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card bg-primary text-white">
                                <div class="card-body text-center">
                                    <h5>Total Transactions</h5>
                                    <h3><?= number_format($total_transactions) ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-success text-white">
                                <div class="card-body text-center">
                                    <h5>Crédits</h5>
                                    <h3><?php 
                                        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM transactions {$where_clause} AND transaction_type IN ('deposit', 'credit')");
                                        $stmt->bind_param($count_param_types, ...$count_params);
                                        $stmt->execute();
                                        echo $stmt->get_result()->fetch_assoc()['total'];
                                    ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-danger text-white">
                                <div class="card-body text-center">
                                    <h5>Débits</h5>
                                    <h3><?php 
                                        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM transactions {$where_clause} AND transaction_type IN ('transfer', 'withdrawal', 'payment')");
                                        $stmt->bind_param($count_param_types, ...$count_params);
                                        $stmt->execute();
                                        echo $stmt->get_result()->fetch_assoc()['total'];
                                    ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Transactions Table -->
                    <div class="card shadow-sm">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Transactions (<?= number_format($total_transactions) ?> au total)</h5>
                            <button class="btn btn-sm btn-outline-primary" onclick="exportTransactions()">Exporter CSV</button>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($all_transactions)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-journal-x fs-1 text-muted"></i>
                                    <p class="text-muted mt-3">Aucune transaction trouvée pour les critères sélectionnés.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Date</th>
                                                <th>Description</th>
                                                <th>Type</th>
                                                <th>Compte</th>
                                                <th>Montant</th>
                                                <th>Solde Après</th>
                                                <th>Statut</th>
                                                <th>Référence</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($all_transactions as $transaction): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold"><?= date('d/m/Y', strtotime($transaction['created_at'])) ?></div>
                                                    <small class="text-muted"><?= date('H:i', strtotime($transaction['created_at'])) ?></small>
                                                </td>
                                                <td>
                                                    <div><?= Security::sanitizeOutput($transaction['name'] ?? 'Transaction') ?></div>
                                                    <?php if ($transaction['to_account']): ?>
                                                    <small class="text-muted">Vers : ****<?= substr($transaction['to_account'], -4) ?></small>
                                                    <?php elseif ($transaction['from_account']): ?>
                                                    <small class="text-muted">De : ****<?= substr($transaction['from_account'], -4) ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $type_badges = [
                                                        'transfer' => 'info',
                                                        'deposit' => 'success',
                                                        'withdrawal' => 'warning',
                                                        'payment' => 'secondary'
                                                    ];
                                                    $badge_class = $type_badges[$transaction['transaction_type']] ?? 'secondary';
                                                    ?>
                                                    <span class="badge bg-<?= $badge_class ?>"><?= ucwords(str_replace('_', ' ', $transaction['transaction_type'])) ?></span>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $account_type = 'Account';
                                                    foreach ($accounts as $acc) {
                                                        if ($acc['account_number'] === $transaction['from_account']) {
                                                            $account_type = ucfirst($acc['account_type']);
                                                            break;
                                                        }
                                                    }
                                                    ?>
                                                    <div><?= $account_type ?></div>
                                                    <small class="text-muted">****<?= substr($transaction['from_account'], -4) ?></small>
                                                </td>
                                                <td>
                                                    <?php
                                                    // Determine if this is a debit or credit for the customer
                                                    $is_debit = false;
                                                    foreach ($accounts as $acc) {
                                                        if ($acc['account_number'] === $transaction['from_account']) {
                                                            $is_debit = true;
                                                            break;
                                                        }
                                                    }
                                                    $amount_class = $is_debit ? 'text-danger' : 'text-success';
                                                    $amount_sign = $is_debit ? '-' : '+';
                                                    ?>
                                                    <span class="fw-bold <?= $amount_class ?> account-balance">
                                                        <?= $amount_sign ?>€<?= number_format($transaction['amount'], 2) ?>
                                                    </span>
                                                </td>
                                                <td class="account-balance">
                                                    <?php 
                                                    $balance_after = 0;
                                                    foreach ($accounts as $acc) {
                                                        if ($acc['account_number'] === $transaction['from_account']) {
                                                            $balance_after = $acc['balance'];
                                                            break;
                                                        }
                                                    }
                                                    ?>
                                                    €<?= number_format($balance_after, 2) ?>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $status_badges = [
                                                        'completed' => 'success',
                                                        'pending' => 'warning',
                                                        'failed' => 'danger',
                                                        'cancelled' => 'secondary'
                                                    ];
                                                    $status_class = $status_badges[$transaction['status']] ?? 'secondary';
                                                    ?>
                                                    <span class="badge bg-<?= $status_class ?>"><?= ucfirst($transaction['status']) ?></span>
                                                </td>
                                                <td>
                                                    <small class="text-muted"><?= Security::sanitizeOutput($transaction['transaction_id']) ?></small>
                                                </td>
                                            </tr>
                                            <?php if ($transaction['transaction_type'] === 'transfer'): ?>
                                            <tr class="table-secondary">
                                                <td>
                                                    <div class="fw-bold"><?= date('d/m/Y', strtotime($transaction['created_at'])) ?></div>
                                                    <small class="text-muted"><?= date('H:i', strtotime($transaction['created_at'])) ?></small>
                                                </td>
                                                <td>
                                                    <div>Frais de Virement</div>
                                                    <small class="text-muted">Pour : <?= Security::sanitizeOutput($transaction['name'] ?? 'Virement') ?></small>
                                                </td>
                                                <td><span class="badge bg-warning">Frais</span></td>
                                                <td>
                                                    <div><?= $account_type ?></div>
                                                    <small class="text-muted">****<?= substr($transaction['from_account'], -4) ?></small>
                                                </td>
                                                <td>
                                                    <?php
                                                    // Try to get fee from transfer_logs table, fallback to standard fee
                                                    try {
                                                        $fee_stmt = $conn->prepare("SELECT fee FROM transfer_logs WHERE transaction_id = ? LIMIT 1");
                                                        $fee_stmt->bind_param('s', $transaction['transaction_id']);
                                                        $fee_stmt->execute();
                                                        $fee_result = $fee_stmt->get_result()->fetch_assoc();
                                                        $transfer_fee = $fee_result ? $fee_result['fee'] : 1.50;
                                                    } catch (Exception $e) {
                                                        $transfer_fee = 1.50; // Standard fee fallback
                                                    }
                                                    ?>
                                                    <span class="fw-bold text-danger account-balance">-€<?= number_format($transfer_fee, 2) ?></span>
                                                </td>
                                                <td class="account-balance">€<?= number_format($balance_after, 2) ?></td>
                                                <td><span class="badge bg-success">Terminé</span></td>
                                                <td><small class="text-muted"><?= Security::sanitizeOutput($transaction['transaction_id']) ?>-FRAIS</small></td>
                                            </tr>
                                            <?php endif; ?>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- Pagination -->
                                <?php if ($total_pages > 1): ?>
                                <div class="card-footer">
                                    <nav>
                                        <ul class="pagination justify-content-center mb-0">
                                            <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">Précédent</a>
                                            </li>
                                            <?php endif; ?>
                                            
                                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                                            </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $total_pages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Suivant</a>
                                            </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="dashboard-content d-none" id="transfer-section">
                    <h1 class="mb-4">Virement de Fonds</h1>
                    
                    <!-- Success/Error Messages -->
                    <?php if (isset($_GET['transfer'])): ?>
                        <?php if ($_GET['transfer'] === 'success'): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert" id="transfer-success-alert">
                            <i class="bi bi-check-circle me-2"></i>
                            <strong>Virement Soumis !</strong> ID Transaction : <?= Security::sanitizeOutput($_GET['txn'] ?? '') ?><br>
                            <small>Jeton de Virement : <?= Security::sanitizeOutput($_GET['token'] ?? '') ?> (En attente d'approbation admin)</small>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <script>
                        setTimeout(() => {
                            const alert = document.getElementById('transfer-success-alert');
                            if (alert) alert.style.display = 'none';
                            const url = new URL(window.location);
                            url.searchParams.delete('transfer');
                            url.searchParams.delete('txn');
                            url.searchParams.delete('token');
                            url.searchParams.delete('approval');
                            url.searchParams.delete('msg');
                            window.history.replaceState({}, '', url);
                        }, 5000);
                        </script>
                        <?php elseif ($_GET['transfer'] === 'error'): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <strong>Échec du Virement :</strong> <?= Security::sanitizeOutput($_GET['msg'] ?? 'Erreur inconnue') ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <script>
                        setTimeout(() => {
                            const url = new URL(window.location);
                            url.searchParams.delete('transfer');
                            url.searchParams.delete('msg');
                            window.history.replaceState({}, '', url);
                        }, 5000);
                        </script>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <!-- Transfer Type Selection -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title mb-3">Type de Virement</h5>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <div class="card border-primary transfer-type-card" data-type="sepa">
                                                <div class="card-body text-center">
                                                    <i class="bi bi-bank2 fs-1 text-primary mb-2"></i>
                                                    <h6>Virement SEPA</h6>
                                                    <small class="text-muted">Pays UE/EEE • Même jour</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card border-secondary transfer-type-card" data-type="internal">
                                                <div class="card-body text-center">
                                                    <i class="bi bi-arrow-left-right fs-1 text-success mb-2"></i>
                                                    <h6>Virement Interne</h6>
                                                    <small class="text-muted">Entre vos comptes • Instantané</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card border-secondary transfer-type-card" data-type="international">
                                                <div class="card-body text-center">
                                                    <i class="bi bi-globe fs-1 text-warning mb-2"></i>
                                                    <h6>International</h6>
                                                    <small class="text-muted">Mondial • 1-3 jours ouvrés</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Transfer Form -->
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="card shadow-sm">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><i class="bi bi-send me-2"></i><span id="transfer-title">Virement SEPA</span></h5>
                                </div>
                                <div class="card-body">
                                    <form id="transfer-form" method="POST" action="process_transfer.php" novalidate onsubmit="return false;">
                                        <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                                        <input type="hidden" name="transfer_type" id="transfer_type" value="sepa">
                                        
                                        <!-- From Account -->
                                        <div class="mb-4">
                                            <label class="form-label fw-bold">Compte Débiteur <span class="text-danger">*</span></label>
                                            <select name="from_account" id="from_account" class="form-select" required>
                                                <option value="">Sélectionner un compte...</option>
                                                <?php foreach ($accounts as $account): ?>
                                                <option value="<?= $account['account_number'] ?>" data-balance="<?= $account['balance'] ?>" data-type="<?= $account['account_type'] ?>">
                                                    <?= ucfirst($account['account_type']) ?> Account (****<?= substr($account['account_number'], -4) ?>) - €<?= number_format($account['balance'], 2) ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="form-text">Solde disponible : <span id="available-balance" class="fw-bold text-success">€<?= number_format($total_balance, 2) ?></span></div>
                                        </div>
                                        
                                        <!-- Beneficiary Details -->
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Nom du Bénéficiaire <span class="text-danger">*</span></label>
                                                <input type="text" name="beneficiary_name" id="beneficiary_name" class="form-control" required maxlength="70">
                                                <div class="form-text">Nom complet tel qu'enregistré à la banque</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">IBAN du Bénéficiaire <span class="text-danger">*</span></label>
                                                <input type="text" name="beneficiary_iban" id="beneficiary_iban" class="form-control" required placeholder="FR14 2004 1010 0505 0001 3M02 606">
                                                <div class="invalid-feedback" id="iban-feedback"></div>
                                                <div class="form-text">Numéro de Compte Bancaire International</div>
                                            </div>
                                        </div>
                                        
                                        <!-- Bank Details (for SEPA/International) -->
                                        <div class="row mb-4" id="bank-details">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Nom de la Banque</label>
                                                <input type="text" name="bank_name" id="bank_name" class="form-control" placeholder="Saisir le nom de la banque">
                                                <div class="form-text">Saisir le nom de la banque du bénéficiaire</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Code BIC/SWIFT</label>
                                                <input type="text" name="bic_code" id="bic_code" class="form-control" placeholder="BNPAFRPP">
                                                <div class="form-text">Requis pour certains virements</div>
                                            </div>
                                        </div>
                                        
                                        <!-- Transfer Details -->
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Montant <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <span class="input-group-text">€</span>
                                                    <input type="number" name="amount" id="amount" class="form-control" step="0.01" min="0.01" max="50000" required>
                                                </div>
                                                <div class="form-text">Maximum : €50 000 par transaction</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Priorité</label>
                                                <select name="priority" id="priority" class="form-select">
                                                    <option value="standard">Standard (frais €1,50)</option>
                                                    <option value="express">Express (frais €3,50)</option>
                                                    <option value="instant">Instantané (frais €6,00)</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <!-- Reference -->
                                        <div class="row mb-4">
                                            <div class="col-md-12">
                                                <label class="form-label fw-bold">Référence de Paiement</label>
                                                <input type="text" name="reference" id="reference" class="form-control" maxlength="140" placeholder="Paiement facture, salaire, etc.">
                                                <div class="form-text">Ceci apparaîtra sur les deux relevés</div>
                                            </div>
                                        </div>
                                        
                                        <!-- Transfer Summary -->
                                        <div class="card bg-light mb-4" id="transfer-summary">
                                            <div class="card-body">
                                                <h6 class="card-title">Résumé du Virement</h6>
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <small class="text-muted">Montant du Virement :</small>
                                                        <div class="fw-bold" id="summary-amount">€0,00</div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <small class="text-muted">Frais de Traitement :</small>
                                                        <div class="fw-bold text-danger" id="summary-fee">€1,50</div>
                                                    </div>
                                                    <div class="col-12 mt-2">
                                                        <hr class="my-2">
                                                        <small class="text-muted">Débit Total :</small>
                                                        <div class="fw-bold text-primary fs-5" id="summary-total">€1,50</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Action Buttons -->
                                        <div class="d-flex gap-3">
                                            <button type="button" class="btn btn-primary" id="submit-transfer" disabled>
                                                <i class="bi bi-shield-check me-2"></i>Autoriser le Virement
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Transfer Information Panel -->
                        <div class="col-lg-4">
                            <!-- Transfer Limits -->
                            <div class="card shadow-sm mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Limites de Virement</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <small class="text-muted">Limite Quotidienne :</small>
                                        <div class="fw-bold">€50 000</div>
                                        <div class="progress" style="height: 5px;">
                                            <?php $daily_percentage = ($daily_transfer_used / 50000) * 100; ?>
                                            <div class="progress-bar" role="progressbar" style="width: <?= min($daily_percentage, 100) ?>%"></div>
                                        </div>
                                        <small class="text-muted">Utilisé : €<?= number_format($daily_transfer_used, 2) ?> / €50 000</small>
                                    </div>
                                    <div class="mb-3">
                                        <small class="text-muted">Limite Mensuelle :</small>
                                        <div class="fw-bold">€200 000</div>
                                        <div class="progress" style="height: 5px;">
                                            <?php $monthly_percentage = ($monthly_transfer_used / 200000) * 100; ?>
                                            <div class="progress-bar bg-success" role="progressbar" style="width: <?= min($monthly_percentage, 100) ?>%"></div>
                                        </div>
                                        <small class="text-muted">Utilisé : €<?= number_format($monthly_transfer_used, 2) ?> / €200 000</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Recent Beneficiaries -->
                            <div class="card shadow-sm mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="bi bi-people me-2"></i>Bénéficiaires Récents</h6>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_beneficiaries)): ?>
                                        <p class="text-muted text-center mb-0">Aucun bénéficiaire récent</p>
                                    <?php else: ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($recent_beneficiaries as $beneficiary): ?>
                                            <div class="list-group-item px-0 py-2 border-0 beneficiary-item" 
                                                 data-name="<?= Security::sanitizeOutput($beneficiary['beneficiary_name']) ?>" 
                                                 data-iban="<?= Security::sanitizeOutput($beneficiary['beneficiary_iban']) ?>"
                                                 data-bank="<?= Security::sanitizeOutput($beneficiary['bank_name']) ?>">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <div class="fw-bold"><?= Security::sanitizeOutput($beneficiary['beneficiary_name']) ?></div>
                                                        <small class="text-muted"><?= Security::sanitizeOutput(chunk_split($beneficiary['beneficiary_iban'], 4, ' ')) ?></small>
                                                    </div>
                                                    <button class="btn btn-sm btn-outline-primary use-beneficiary">Utiliser</button>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Security Notice -->
                            <div class="card shadow-sm border-warning">
                                <div class="card-body">
                                    <h6 class="text-warning"><i class="bi bi-shield-exclamation me-2"></i>Avis de Sécurité</h6>
                                    <small class="text-muted">
                                        • Toujours vérifier les détails du bénéficiaire<br>
                                        • Les virements ne peuvent pas être annulés<br>
                                        • Signaler toute activité suspecte<br>
                                        • Conserver les reçus de transaction
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (($card_info['status'] ?? 'active') !== 'disabled'): ?>
                <div class="dashboard-content d-none" id="cards-section">
                    <h1 class="mb-4">Gestion des Cartes</h1>
                    
                    <!-- Card Overview -->
                    <div class="row mb-4">
                        <div class="col-lg-4 mb-4">
                            <div class="bank-card position-relative" id="main-card" style="transform: scale(0.85);">
                                <div class="d-flex justify-content-between">
                                    <img src="../../assets/images/logo_tp.png" alt="Logo" class="bank-card-logo">
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-wifi fs-3 me-2"></i>
                                        <?php 
                                        $status_classes = ['active' => 'bg-success', 'blocked' => 'bg-warning', 'cancelled' => 'bg-danger'];
                                        $status_class = $status_classes[$card_info['status'] ?? 'active'] ?? 'bg-secondary';
                                        // Generate card number using last 4 digits of user_id
                                        $last_4_digits = preg_replace('/[^0-9]/', '', $customer_id);
                                        $last_4_digits = substr($last_4_digits, -4);
                                        $card_number = '4532' . str_pad('12345678', 8, '0') . $last_4_digits;
                                        ?>
                                        <span class="badge <?= $status_class ?>" id="card-status"><?= ucfirst($card_info['status'] ?? 'active') ?></span>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <i class="bi bi-cpu-fill fs-2 text-warning"></i>
                                </div>
                                <div class="card-number fs-5 my-3" id="card-number-display" data-full="<?= $card_number ?>">
                                    <span>****</span><span>****</span><span>****</span>
                                    <span><?= substr($card_number, -4) ?></span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <small>CARD HOLDER</small>
                                        <div class="fw-bold" style="font-size: 0.9rem;"><?= strtoupper(Security::sanitizeOutput($customer_name)) ?></div>
                                    </div>
                                    <div>
                                        <small>EXPIRES</small>
                                        <div class="fw-bold">MM/YY</div>
                                    </div>
                                </div>
                                <div class="position-absolute top-0 end-0 m-2">
                                    <button class="btn btn-sm btn-outline-light" id="toggle-card-details">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <div class="card shadow-sm">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="bi bi-credit-card me-2"></i>Informations de la Carte</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <small class="text-muted">Type de Carte :</small>
                                            <div class="fw-bold"><?= ucfirst($card_info['card_brand'] ?? 'visa') ?> <?= ucfirst($card_info['card_type'] ?? 'debit') ?></div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <small class="text-muted">Date d'Émission :</small>
                                            <div class="fw-bold"><?= date('d/m/Y', strtotime($card_info['issue_date'] ?? '2024-01-15')) ?></div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <small class="text-muted">Limite DAB Quotidienne :</small>
                                            <div class="fw-bold">€<?= number_format($card_settings['atm_daily_limit'] ?? 1000) ?></div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <small class="text-muted">Limite TPE Quotidienne :</small>
                                            <div class="fw-bold">€<?= number_format($card_settings['pos_daily_limit'] ?? 5000) ?></div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <small class="text-muted">Paiements en Ligne :</small>
                                            <div class="fw-bold <?= ($card_settings['online_enabled'] ?? 1) ? 'text-success' : 'text-danger' ?>"><?= ($card_settings['online_enabled'] ?? 1) ? 'Activé' : 'Désactivé' ?></div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <small class="text-muted">Sans Contact :</small>
                                            <div class="fw-bold <?= ($card_settings['contactless_enabled'] ?? 1) ? 'text-success' : 'text-danger' ?>"><?= ($card_settings['contactless_enabled'] ?? 1) ? 'Activé' : 'Désactivé' ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card Controls -->
                    <div class="row mb-4">
                        <div class="col-lg-8">
                            <div class="card shadow-sm">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="bi bi-sliders me-2"></i>Contrôles de Carte</h5>
                                </div>
                                <div class="card-body">
                                    <form id="card-controls-form" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                                        
                                        <!-- Card Status -->
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <h6 class="fw-bold mb-3">Statut de la Carte</h6>
                                                <div class="d-flex gap-3">
                                                    <button type="button" class="btn btn-success" onclick="updateCardStatus('active')">
                                                        <i class="bi bi-play-circle me-2"></i>Activer
                                                    </button>
                                                    <button type="button" class="btn btn-warning" onclick="updateCardStatus('blocked')">
                                                        <i class="bi bi-pause-circle me-2"></i>Blocage Temporaire
                                                    </button>
                                                    <button type="button" class="btn btn-danger" onclick="updateCardStatus('cancelled')">
                                                        <i class="bi bi-x-circle me-2"></i>Annuler la Carte
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <h6 class="fw-bold mb-3">Actions Rapides</h6>
                                                <div class="d-flex gap-2">
                                                    <button type="button" class="btn btn-outline-primary" onclick="showCardPinModal()">
                                                        <i class="bi bi-key me-2"></i>Changer le PIN
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#cardReplacementModal">
                                                        <i class="bi bi-arrow-repeat me-2"></i>Remplacer la Carte
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Transaction Limits -->
                                        <h6 class="fw-bold mb-3">Limites de Transaction</h6>
                                        <div class="row mb-4">
                                            <?php $card_disabled = ($card_info['status'] ?? 'active') !== 'active'; ?>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Limite Quotidienne de Retrait DAB</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">€</span>
                                                    <input type="number" class="form-control" id="atm_limit" name="atm_limit" value="<?= $card_settings['atm_daily_limit'] ?? 1000 ?>" min="100" max="2000" <?= $card_disabled ? 'disabled' : '' ?>>
                                                </div>
                                                <div class="form-text">Maximum : €2 000</div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Limite Quotidienne d'Achat TPE</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">€</span>
                                                    <input type="number" class="form-control" id="pos_limit" name="pos_limit" value="<?= $card_settings['pos_daily_limit'] ?? 5000 ?>" min="500" max="10000" <?= $card_disabled ? 'disabled' : '' ?>>
                                                </div>
                                                <div class="form-text">Maximum : €10 000</div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Limite de Paiement en Ligne</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">€</span>
                                                    <input type="number" class="form-control" id="online_limit" name="online_limit" value="<?= $card_settings['online_daily_limit'] ?? 3000 ?>" min="100" max="5000" <?= $card_disabled ? 'disabled' : '' ?>>
                                                </div>
                                                <div class="form-text">Maximum : €5 000</div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Limite de Paiement Sans Contact</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">€</span>
                                                    <input type="number" class="form-control" id="contactless_limit" name="contactless_limit" value="<?= $card_settings['contactless_limit'] ?? 50 ?>" min="25" max="100" <?= $card_disabled ? 'disabled' : '' ?>>
                                                </div>
                                                <div class="form-text">Maximum : €100</div>
                                            </div>
                                        </div>
                                        
                                        <!-- Payment Controls -->
                                        <h6 class="fw-bold mb-3">Contrôles de Paiement</h6>
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="atm_enabled" name="atm_enabled" <?= ($card_settings['atm_enabled'] ?? 1) && !$card_disabled ? 'checked' : '' ?> <?= $card_disabled ? 'disabled' : '' ?>>
                                                    <label class="form-check-label" for="atm_enabled">
                                                        <i class="bi bi-bank me-2"></i>Retraits DAB
                                                    </label>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="pos_enabled" name="pos_enabled" <?= ($card_settings['pos_enabled'] ?? 1) && !$card_disabled ? 'checked' : '' ?> <?= $card_disabled ? 'disabled' : '' ?>>
                                                    <label class="form-check-label" for="pos_enabled">
                                                        <i class="bi bi-credit-card me-2"></i>Paiements TPE
                                                    </label>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="online_enabled" name="online_enabled" <?= ($card_settings['online_enabled'] ?? 1) && !$card_disabled ? 'checked' : '' ?> <?= $card_disabled ? 'disabled' : '' ?>>
                                                    <label class="form-check-label" for="online_enabled">
                                                        <i class="bi bi-globe me-2"></i>Paiements en Ligne
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="contactless_enabled" name="contactless_enabled" <?= ($card_settings['contactless_enabled'] ?? 1) && !$card_disabled ? 'checked' : '' ?> <?= $card_disabled ? 'disabled' : '' ?>>
                                                    <label class="form-check-label" for="contactless_enabled">
                                                        <i class="bi bi-wifi me-2"></i>Paiements Sans Contact
                                                    </label>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="international_enabled" name="international_enabled" <?= ($card_settings['international_enabled'] ?? 0) && !$card_disabled ? 'checked' : '' ?> <?= $card_disabled ? 'disabled' : '' ?>>
                                                    <label class="form-check-label" for="international_enabled">
                                                        <i class="bi bi-airplane me-2"></i>Usage International
                                                    </label>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="notifications_enabled" name="notifications_enabled" <?= ($card_settings['notifications_enabled'] ?? 1) && !$card_disabled ? 'checked' : '' ?> <?= $card_disabled ? 'disabled' : '' ?>>
                                                    <label class="form-check-label" for="notifications_enabled">
                                                        <i class="bi bi-bell me-2"></i>Notifications de Transaction
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex gap-3">
                                            <button type="button" class="btn btn-primary" onclick="saveCardSettings()">
                                                <i class="bi bi-check-circle me-2"></i>Enregistrer les Paramètres
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary" onclick="resetCardSettings()">
                                                <i class="bi bi-arrow-clockwise me-2"></i>Réinitialiser par Défaut
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card Usage Statistics -->
                        <div class="col-lg-4">
                            <div class="card shadow-sm mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Statistiques d'Utilisation</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <small class="text-muted">Utilisation d'Aujourd'hui :</small>
                                        <div class="d-flex justify-content-between">
                                            <span>Retraits DAB</span>
                                            <span class="fw-bold">€<?= number_format($atm_usage, 2) ?> / €<?= number_format($card_settings['atm_daily_limit']) ?></span>
                                        </div>
                                        <div class="progress mb-2" style="height: 5px;">
                                            <?php $atm_percentage = $card_settings['atm_daily_limit'] > 0 ? ($atm_usage / $card_settings['atm_daily_limit']) * 100 : 0; ?>
                                            <div class="progress-bar" style="width: <?= min($atm_percentage, 100) ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between">
                                            <span>Paiements TPE</span>
                                            <span class="fw-bold">€<?= number_format($pos_usage, 2) ?> / €<?= number_format($card_settings['pos_daily_limit']) ?></span>
                                        </div>
                                        <div class="progress mb-2" style="height: 5px;">
                                            <?php $pos_percentage = $card_settings['pos_daily_limit'] > 0 ? ($pos_usage / $card_settings['pos_daily_limit']) * 100 : 0; ?>
                                            <div class="progress-bar bg-success" style="width: <?= min($pos_percentage, 100) ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between">
                                            <span>Paiements en Ligne</span>
                                            <span class="fw-bold">€<?= number_format($pos_usage * 0.3, 2) ?> / €<?= number_format($card_settings['online_daily_limit']) ?></span>
                                        </div>
                                        <div class="progress mb-2" style="height: 5px;">
                                            <?php $online_percentage = $card_settings['online_daily_limit'] > 0 ? (($pos_usage * 0.3) / $card_settings['online_daily_limit']) * 100 : 0; ?>
                                            <div class="progress-bar bg-info" style="width: <?= min($online_percentage, 100) ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Recent Transactions -->
                            <div class="card shadow-sm">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Transactions de Carte Récentes</h6>
                                </div>
                                <div class="card-body">
                                    <?php 
                                    // Get recent card transactions
                                    $stmt = $conn->prepare("SELECT t.*, CASE WHEN t.from_account IN (SELECT account_number FROM accounts WHERE user_id = ?) THEN 'debit' ELSE 'credit' END as type FROM transactions t WHERE (t.from_account IN (SELECT account_number FROM accounts WHERE user_id = ?) OR t.to_account IN (SELECT account_number FROM accounts WHERE user_id = ?)) AND t.transaction_type IN ('payment', 'withdrawal') ORDER BY t.transaction_id DESC LIMIT 3");
                                    $stmt->bind_param('sss', $customer_id, $customer_id, $customer_id);
                                    $stmt->execute();
                                    $card_transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                                    ?>
                                    <div class="list-group list-group-flush">
                                        <?php if (empty($card_transactions)): ?>
                                        <div class="text-muted text-center py-3">Aucune transaction de carte récente</div>
                                        <?php else: ?>
                                        <?php foreach ($card_transactions as $txn): ?>
                                        <div class="list-group-item px-0 py-2 border-0">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <div class="fw-bold"><?= Security::sanitizeOutput($txn['name'] ?? 'Transaction de Carte') ?></div>
                                                    <small class="text-muted"><?= ucfirst($txn['transaction_type']) ?> • <?= date('j M, H:i', strtotime($txn['created_at'])) ?></small>
                                                </div>
                                                <div class="text-end">
                                                    <div class="fw-bold <?= $txn['type'] === 'debit' ? 'text-danger' : 'text-success' ?>">
                                                        <?= $txn['type'] === 'debit' ? '-' : '+' ?>€<?= number_format($txn['amount'], 2) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Additional Services -->
                    <div class="row">
                        <div class="col-lg-6 mb-4">
                            <div class="card shadow-sm">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Services Additionnels</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="d-grid">
                                                <button class="btn btn-outline-primary" id="order-additional-card">
                                                    <i class="bi bi-credit-card-2-front me-2"></i>Commander une Carte Supplémentaire
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="d-grid">
                                                <button class="btn btn-outline-success" id="upgrade-card">
                                                    <i class="bi bi-arrow-up-circle me-2"></i>Passer au Premium
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="d-grid">
                                                <button class="btn btn-outline-info" id="virtual-card">
                                                    <i class="bi bi-phone me-2"></i>Créer une Carte Virtuelle
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="d-grid">
                                                <button class="btn btn-outline-warning" id="travel-notification">
                                                    <i class="bi bi-airplane me-2"></i>Notification de Voyage
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-6 mb-4">
                            <div class="card shadow-sm border-info">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0"><i class="bi bi-shield-check me-2"></i>Fonctionnalités de Sécurité</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <div class="fw-bold">3D Secure</div>
                                                <small class="text-muted">Sécurité renforcée des paiements en ligne</small>
                                            </div>
                                            <span class="badge bg-success">Actif</span>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <div class="fw-bold">Notifications SMS</div>
                                                <small class="text-muted">Alertes de transaction en temps réel</small>
                                            </div>
                                            <span class="badge bg-success">Actif</span>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <div class="fw-bold">Surveillance Anti-Fraude</div>
                                                <small class="text-muted">Surveillance des transactions 24h/24 7j/7</small>
                                            </div>
                                            <span class="badge bg-success">Actif</span>
                                        </div>
                                    </div>
                                    <div class="alert alert-info mb-0">
                                        <small>
                                            <i class="bi bi-info-circle me-2"></i>
                                            Signalez immédiatement les cartes perdues ou volées : <strong>+33 1 42 77 11 90</strong>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="dashboard-content d-none" id="profile-section">
                    <h1 class="mb-4">Mon Profil</h1>
                    
                    <?php
                    // Check if profile_updates table exists before querying
                    $pending_update = null;
                    try {
                        $stmt = $conn->prepare("SELECT * FROM profile_updates WHERE user_id = ? AND status = 'pending' ORDER BY created_at DESC LIMIT 1");
                        $stmt->bind_param('s', $customer_id);
                        $stmt->execute();
                        $pending_update = $stmt->get_result()->fetch_assoc();
                    } catch (mysqli_sql_exception $e) {
                        // Table doesn't exist, continue without pending updates
                        $pending_update = null;
                    }
                    
                    $account_status = $customer_data['account_status'] ?? 'active';
                    ?>
                    

                    
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="card shadow-sm mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="bi bi-person me-2"></i>Informations Personnelles</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-4">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nom Complet <i class="bi bi-lock text-muted"></i></label>
                                            <input type="text" class="form-control" value="<?= Security::sanitizeOutput($customer_data['full_name'] ?? '') ?>" readonly>
                                            <small class="text-muted">Ne peut pas être modifié</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Adresse E-mail <i class="bi bi-lock text-muted"></i></label>
                                            <input type="email" class="form-control" value="<?= Security::sanitizeOutput($customer_data['email'] ?? '') ?>" readonly>
                                            <small class="text-muted">Ne peut pas être modifié</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Numéro de Téléphone Mobile <i class="bi bi-lock text-muted"></i></label>
                                            <input type="text" class="form-control" value="<?= Security::sanitizeOutput($customer_data['mobile_number'] ?? '') ?>" readonly>
                                            <small class="text-muted">Ne peut pas être modifié</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Date de Naissance <i class="bi bi-lock text-muted"></i></label>
                                            <input type="date" class="form-control" value="<?= Security::sanitizeOutput($customer_data['date_of_birth'] ?? '') ?>" readonly>
                                            <small class="text-muted">Ne peut pas être modifié</small>
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Adresse <i class="bi bi-lock text-muted"></i></label>
                                            <textarea class="form-control" rows="2" readonly><?= Security::sanitizeOutput($customer_data['address'] ?? '') ?></textarea>
                                            <small class="text-muted">Ne peut pas être modifié</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Ville <i class="bi bi-lock text-muted"></i></label>
                                            <input type="text" class="form-control" value="<?= Security::sanitizeOutput($customer_data['city'] ?? '') ?>" readonly>
                                            <small class="text-muted">Ne peut pas être modifié</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Code Postal</label>
                                            <input type="text" class="form-control" name="postal_code" value="<?= Security::sanitizeOutput($customer_data['postcode'] ?? '') ?>">
                                            <small class="text-muted">Peut être mis à jour</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Pays <i class="bi bi-lock text-muted"></i></label>
                                            <input type="text" class="form-control" value="<?= Security::sanitizeOutput($customer_data['country'] ?? '') ?>" readonly>
                                            <small class="text-muted">Ne peut pas être modifié</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Profession <i class="bi bi-lock text-muted"></i></label>
                                            <input type="text" class="form-control" value="<?= Security::sanitizeOutput($customer_data['occupation'] ?? '') ?>" readonly>
                                            <small class="text-muted">Ne peut pas être modifié</small>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex gap-3">
                                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#passwordModal">
                                            <i class="bi bi-key me-2"></i>Changer le Mot de Passe
                                        </button>
                                        <button type="button" class="btn btn-outline-primary" onclick="showChangePinModalDirect()">
                                            <i class="bi bi-shield-lock me-2"></i>Changer le PIN
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4">
                            <div class="card shadow-sm mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="bi bi-shield-check me-2"></i>Statut du Compte</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <small class="text-muted">Statut :</small>
                                        <div><span class="badge bg-<?= $account_status === 'active' ? 'success' : 'warning' ?>"><?= ucwords(str_replace('_', ' ', $account_status)) ?></span></div>
                                    </div>
                                    <div class="mb-3">
                                        <small class="text-muted">ID Client :</small>
                                        <div class="fw-bold"><?= Security::sanitizeOutput($customer_id) ?></div>
                                    </div>
                                    <div class="mb-3">
                                        <small class="text-muted">Statut KYC :</small>
                                        <div><span class="badge bg-success">Vérifié</span></div>
                                    </div>
                                    <div class="mb-3">
                                        <small class="text-muted">Type de Compte :</small>
                                        <div class="fw-bold">Premium Individuel</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card shadow-sm">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Important</h6>
                                </div>
                                <div class="card-body">
                                    <small class="text-muted">
                                        • Toutes les informations de profil sont verrouillées<br>
                                        • Seul le mot de passe peut être modifié<br>
                                        • Contactez le support pour les mises à jour de profil
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Transfer Process Modal -->
    <div class="modal fade" id="transferProcessModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title"><i class="bi bi-shield-check me-2"></i>Autoriser le Virement</h5>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <i class="bi bi-exclamation-triangle fs-1 text-warning mb-3"></i>
                        <h6>Veuillez confirmer les détails de votre virement</h6>
                    </div>
                    
                    <div class="card bg-light mb-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-6">
                                    <small class="text-muted">Compte Débiteur :</small>
                                    <div class="fw-bold" id="modal-from-account">-</div>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted">Montant :</small>
                                    <div class="fw-bold text-primary" id="modal-amount">€0.00</div>
                                </div>
                                <div class="col-12 mt-2">
                                    <small class="text-muted">Bénéficiaire :</small>
                                    <div class="fw-bold" id="modal-beneficiary">-</div>
                                    <small class="text-muted" id="modal-iban">-</small>
                                    <small class="text-muted d-block" id="modal-bank">-</small>
                                    <small class="text-muted d-block" id="modal-bic">-</small>
                                </div>
                                <div class="col-12 mt-2" id="modal-reference-section" style="display: none;">
                                    <small class="text-muted">Référence :</small>
                                    <div id="modal-reference">-</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <small><i class="bi bi-info-circle me-1"></i>Ce virement ne peut pas être annulé une fois autorisé. Veuillez vérifier que tous les détails sont corrects.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Annuler
                    </button>
                    <button type="button" class="btn btn-primary" id="confirm-transfer">
                        <i class="bi bi-check-circle me-1"></i>Confirmer le Virement
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Transfer Progress Modal -->
    <div class="modal fade" id="transferProgressModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title"><i class="bi bi-clock-history me-2"></i>Traitement du Virement</h5>
                </div>
                <div class="modal-body text-center py-4">
                    <div class="mb-4">
                        <i class="bi bi-arrow-right-circle fs-1 text-primary mb-3"></i>
                        <h6>Votre virement est en cours de traitement...</h6>
                        <small class="text-muted">Veuillez patienter pendant que nous validons votre transaction</small>
                    </div>
                    
                    <div class="progress mb-3" style="height: 8px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" id="transferProgress" role="progressbar" style="width: 0%"></div>
                    </div>
                    
                    <div class="row text-center">
                        <div class="col-4">
                            <small class="text-muted">Validation</small>
                            <div><i class="bi bi-check-circle text-success" id="step1"></i></div>
                        </div>
                        <div class="col-4">
                            <small class="text-muted">Traitement</small>
                            <div><i class="bi bi-clock text-muted" id="step2"></i></div>
                        </div>
                        <div class="col-4">
                            <small class="text-muted">Finalisation</small>
                            <div><i class="bi bi-clock text-muted" id="step3"></i></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- PIN Entry Modal -->
    <div class="modal fade" id="pinEntryModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white border-0">
                    <h5 class="modal-title" id="pin-modal-title"><i class="bi bi-shield-lock me-2"></i>Saisir le PIN</h5>
                </div>
                <div class="modal-body p-4">
                    <div id="pin-message" class="alert d-none mb-3"></div>
                    
                    <!-- PIN Entry View -->
                    <div id="pin-entry-view">
                        <div class="text-center mb-4">
                            <div class="pin-display d-flex justify-content-center gap-2 mb-4">
                                <div class="pin-dot" id="pin1"></div>
                                <div class="pin-dot" id="pin2"></div>
                                <div class="pin-dot" id="pin3"></div>
                                <div class="pin-dot" id="pin4"></div>
                            </div>
                            <div class="keypad">
                                <div class="row g-2">
                                    <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="1">1</button></div>
                                    <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="2">2</button></div>
                                    <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="3">3</button></div>
                                    <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="4">4</button></div>
                                    <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="5">5</button></div>
                                    <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="6">6</button></div>
                                    <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="7">7</button></div>
                                    <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="8">8</button></div>
                                    <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="9">9</button></div>
                                    <div class="col-4"><button class="btn btn-outline-secondary w-100" id="pin-clear"><i class="bi bi-arrow-counterclockwise"></i></button></div>
                                    <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="0">0</button></div>
                                    <div class="col-4"><button class="btn btn-outline-danger w-100" id="pin-delete"><i class="bi bi-backspace"></i></button></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- PIN Change View -->
                    <div id="pin-change-view" class="d-none">
                        <div class="mb-3">
                            <h6 id="pin-step-title">Saisir le PIN Actuel</h6>
                            <div class="pin-display d-flex justify-content-center gap-2 mb-3">
                                <div class="pin-dot" id="change-pin1"></div>
                                <div class="pin-dot" id="change-pin2"></div>
                                <div class="pin-dot" id="change-pin3"></div>
                                <div class="pin-dot" id="change-pin4"></div>
                            </div>
                        </div>
                        <div class="keypad">
                            <div class="row g-2">
                                <div class="col-4"><button class="btn btn-outline-primary w-100 change-keypad-btn" data-num="1">1</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 change-keypad-btn" data-num="2">2</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 change-keypad-btn" data-num="3">3</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 change-keypad-btn" data-num="4">4</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 change-keypad-btn" data-num="5">5</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 change-keypad-btn" data-num="6">6</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 change-keypad-btn" data-num="7">7</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 change-keypad-btn" data-num="8">8</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 change-keypad-btn" data-num="9">9</button></div>
                                <div class="col-4"><button class="btn btn-outline-secondary w-100" id="change-pin-clear"><i class="bi bi-arrow-counterclockwise"></i></button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 change-keypad-btn" data-num="0">0</button></div>
                                <div class="col-4"><button class="btn btn-outline-danger w-100" id="change-pin-delete"><i class="bi bi-backspace"></i></button></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-success" id="pin-confirm" disabled>Confirmer</button>
                    <button type="button" class="btn btn-primary d-none" id="change-pin-confirm" disabled>Changer le PIN</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Token Error Modal -->
    <div class="modal fade" id="tokenErrorModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Erreur de Jeton</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p id="tokenErrorMessage">Jeton invalide ou expiré</p>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Password Change Modal -->
    <div class="modal fade" id="passwordModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-gradient text-white border-0" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <h5 class="modal-title"><i class="bi bi-shield-lock-fill me-2"></i>Changer le Mot de Passe</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="password-message" class="alert d-none mb-3"></div>
                    <form id="passwordForm">
                        <div class="mb-3">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                                <input type="password" class="form-control border-start-0 ps-0" id="currentPassword" placeholder="Mot de passe actuel" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-key text-muted"></i></span>
                                <input type="password" class="form-control border-start-0 ps-0" id="newPassword" placeholder="Nouveau mot de passe" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-check-circle text-muted"></i></span>
                                <input type="password" class="form-control border-start-0 ps-0" id="confirmPassword" placeholder="Confirmer le mot de passe" required>
                            </div>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-primary" onclick="changePassword()" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none;">
                                <i class="bi bi-arrow-right-circle me-2"></i>Mettre à Jour le Mot de Passe
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Replacement Modal -->
    <div class="modal fade" id="cardReplacementModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="bi bi-arrow-repeat me-2"></i>Remplacer la Carte</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="card-message" class="alert d-none mb-3"></div>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>Votre carte actuelle sera bloquée et une nouvelle carte sera émise.
                    </div>
                    <form id="cardReplacementForm">
                        <div class="mb-3">
                            <label class="form-label">Raison du Remplacement</label>
                            <select class="form-select" id="replacementReason" required>
                                <option value="">Sélectionner une raison...</option>
                                <option value="lost">Carte Perdue</option>
                                <option value="stolen">Carte Volée</option>
                                <option value="damaged">Carte Endommagée</option>
                                <option value="expired">Carte Expirée</option>
                                <option value="other">Autre</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Adresse de Livraison</label>
                            <textarea class="form-control" id="deliveryAddress" rows="3" placeholder="Saisir l'adresse de livraison..." required></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="urgentDelivery">
                                <label class="form-check-label" for="urgentDelivery">
                                    Livraison Urgente (+15,00 €)
                                </label>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-warning" onclick="requestCardReplacement()">Demander un Remplacement</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/dashboard.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>

    
    // Session timeout (30 minutes)
    let sessionTimeout = setTimeout(() => {
        alert('Session expired. You will be redirected to login.');
        window.location.href = 'logout.php';
    }, 30 * 60 * 1000);
    
    // Reset timeout on user activity
    ['click', 'keypress', 'scroll', 'mousemove'].forEach(event => {
        document.addEventListener(event, () => {
            clearTimeout(sessionTimeout);
            sessionTimeout = setTimeout(() => {
                alert('Session expired. You will be redirected to login.');
                window.location.href = 'logout.php';
            }, 30 * 60 * 1000);
        }, true);
    });
    
    // Transfer modal functionality
    document.addEventListener('DOMContentLoaded', function() {
        // Shuffle keypad on page load for security
        scrambleKeypad();
        scrambleChangePinKeypad();
        // Handle priority dropdown change
        document.getElementById('priority').addEventListener('change', updateTransferSummary);
        
        // Update summary when amount changes
        document.getElementById('amount').addEventListener('input', updateTransferSummary);
        
        function updateTransferSummary() {
            const amount = parseFloat(document.getElementById('amount').value) || 0;
            const priority = document.getElementById('priority').value;
            
            let fee = 1.50; // Standard fee
            if (priority === 'express') fee = 3.50;
            if (priority === 'instant') fee = 6.00;
            
            const total = amount + fee;
            
            document.getElementById('summary-amount').textContent = '€' + amount.toFixed(2);
            document.getElementById('summary-fee').textContent = '€' + fee.toFixed(2);
            document.getElementById('summary-total').textContent = '€' + total.toFixed(2);
            
            // Enable/disable submit button
            const submitBtn = document.getElementById('submit-transfer');
            const fromAccount = document.getElementById('from_account').value;
            const beneficiaryName = document.getElementById('beneficiary_name').value;
            const beneficiaryIban = document.getElementById('beneficiary_iban').value;
            
            if (amount > 0 && fromAccount && beneficiaryName && beneficiaryIban) {
                submitBtn.disabled = false;
            } else {
                submitBtn.disabled = true;
            }
        }
        
        // Initialize summary
        updateTransferSummary();
        const submitBtn = document.getElementById('submit-transfer');
        const confirmBtn = document.getElementById('confirm-transfer');
        const transferForm = document.getElementById('transfer-form');
        
        // Add event listeners for form validation
        ['beneficiary_name', 'beneficiary_iban', 'from_account'].forEach(id => {
            document.getElementById(id).addEventListener('input', updateTransferSummary);
        });
        
        // Populate modal when authorize button is clicked
        document.getElementById('transferProcessModal').addEventListener('show.bs.modal', function() {
            const fromAccount = document.getElementById('from_account');
            const amount = document.getElementById('amount');
            const beneficiaryName = document.getElementById('beneficiary_name');
            const beneficiaryIban = document.getElementById('beneficiary_iban');
            const bankName = document.getElementById('bank_name');
            const bicCode = document.getElementById('bic_code');
            const reference = document.getElementById('reference');
            
            // Update modal content
            document.getElementById('modal-from-account').textContent = fromAccount.selectedOptions[0]?.text || '-';
            document.getElementById('modal-amount').textContent = '€' + (parseFloat(amount.value) || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
            document.getElementById('modal-beneficiary').textContent = beneficiaryName.value || '-';
            document.getElementById('modal-iban').textContent = beneficiaryIban.value || '-';
            document.getElementById('modal-bank').textContent = bankName.value ? 'Bank: ' + bankName.value : '';
            document.getElementById('modal-bic').textContent = bicCode.value ? 'BIC: ' + bicCode.value : '';
            
            if (reference.value) {
                document.getElementById('modal-reference').textContent = reference.value;
                document.getElementById('modal-reference-section').style.display = 'block';
            } else {
                document.getElementById('modal-reference-section').style.display = 'none';
            }
        });
        
        // Handle transfer confirmation
        confirmBtn.addEventListener('click', function() {
            // Hide process modal properly
            const processModal = bootstrap.Modal.getInstance(document.getElementById('transferProcessModal'));
            processModal.hide();
            
            // Wait for modal to hide before showing progress modal
            document.getElementById('transferProcessModal').addEventListener('hidden.bs.modal', function() {
                const progressModal = new bootstrap.Modal(document.getElementById('transferProgressModal'));
                progressModal.show();
                startTokenVerification();
            }, { once: true });
        });
        
        // Token verification process
        let currentTokenStep = 1;
        let transferId = null;

        function startTokenVerification() {
            const modalBody = document.querySelector('#transferProgressModal .modal-body');
            modalBody.innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                    <h6 class="mt-3">Initiation du Virement Sécurisé...</h6>
                    <p class="text-muted">Veuillez patienter pendant que nous vérifions le statut du bénéficiaire.</p>
                </div>
            `;
            
            generateToken();
        }

        function generateToken() {
            const formData = new FormData(document.getElementById('transfer-form'));
            
            fetch('../shared/generate_token.php', {
                method: 'POST',
                body: new URLSearchParams(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    transferId = data.transaction_id;
                    showTokenInput();
                } else {
                    showErrorInModal(data.error || 'Échec de l\'initiation du virement.');
                }
            })
            .catch(error => {
                console.error('Error initiating transfer:', error);
                showErrorInModal('Erreur réseau lors de l\'initiation du virement.');
            });
        }

        function getTokenStageInfo(stage) {
            const stages = {
                1: 'Vérification de sécurité en cours',
                2: 'Validation de transaction en cours',
                3: 'Contrôle de conformité en cours',
                4: 'Autorisation finale requise'
            };
            return stages[stage] || 'Traitement de la vérification';
        }
        
        function getTokenPrefix(stage) {
            const prefixes = {1: 'AUTH', 2: 'AUTH', 3: 'AUTH', 4: 'AUTH'};
            return prefixes[stage] || 'TKN';
        }
        
        // PIN Entry Logic
        let currentPin = '';
        
        document.getElementById('submit-transfer').addEventListener('click', function() {
            if (!this.disabled) {
                scrambleKeypad();
                new bootstrap.Modal(document.getElementById('pinEntryModal')).show();
            }
        });
        
        function scrambleKeypad() {
            const digits = [0,1,2,3,4,5,6,7,8,9];
            const shuffled = digits.sort(() => Math.random() - 0.5);
            const keypadBtns = document.querySelectorAll('.keypad-btn');
            
            keypadBtns.forEach((btn, index) => {
                const digit = index === 9 ? shuffled[0] : shuffled[index + 1];
                btn.dataset.num = digit;
                btn.textContent = digit;
            });
        }
        
        window.showChangePinModalDirect = function() {
            scrambleKeypad();
            scrambleChangePinKeypad();
            new bootstrap.Modal(document.getElementById('pinEntryModal')).show();
            setTimeout(() => showChangePinModal(), 100);
        };
        
        document.querySelectorAll('.keypad-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                if (currentPin.length < 4) {
                    currentPin += this.dataset.num;
                    updatePinDisplay();
                }
            });
        });
        
        document.getElementById('pin-delete').addEventListener('click', function() {
            if (currentPin.length > 0) {
                currentPin = currentPin.slice(0, -1);
                updatePinDisplay();
            }
        });
        
        document.getElementById('pin-clear').addEventListener('click', function() {
            currentPin = '';
            updatePinDisplay();
        });
        
        document.getElementById('pin-confirm').addEventListener('click', function() {
            if (currentPin.length === 4) {
                verifyPin(currentPin);
            }
        });
        
        function verifyPin(pin) {
            const pinType = document.getElementById('pin-modal-title').textContent.includes('Card') ? 'card' : 'transfer';
            fetch('verify_pin.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'pin=' + pin + '&type=' + pinType
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('pinEntryModal')).hide();
                    new bootstrap.Modal(document.getElementById('transferProcessModal')).show();
                } else if (data.first_login) {
                    showPinMessage('Veuillez d\'abord changer votre PIN par défaut', 'warning');
                    setTimeout(() => showChangePinModal(), 2000);
                } else {
                    showPinMessage(data.error, 'danger');
                    if (data.error.includes('verrouillé')) {
                        setTimeout(() => bootstrap.Modal.getInstance(document.getElementById('pinEntryModal')).hide(), 3000);
                    }
                }
                currentPin = '';
                updatePinDisplay();
            })
            .catch(() => {
                showPinMessage('Échec de la vérification du PIN. Veuillez réessayer.', 'danger');
                currentPin = '';
                updatePinDisplay();
            });
        }
        
        function showPinMessage(message, type) {
            const messageDiv = document.getElementById('pin-message');
            messageDiv.className = `alert alert-${type}`;
            messageDiv.textContent = message;
            messageDiv.classList.remove('d-none');
            setTimeout(() => messageDiv.classList.add('d-none'), 5000);
        }
        
        let changePinCurrentPin = '';
        let changePinNewPin = '';
        let changePinStep = 'current';
        
        window.showChangePinModal = function() {
            document.getElementById('pin-entry-view').classList.add('d-none');
            document.getElementById('pin-change-view').classList.remove('d-none');
            document.getElementById('pin-modal-title').innerHTML = '<i class="bi bi-key me-2"></i>Changer le PIN';
            document.getElementById('pin-confirm').classList.add('d-none');
            document.getElementById('change-pin-confirm').classList.remove('d-none');
            changePinCurrentPin = '';
            changePinNewPin = '';
            changePinStep = 'current';
            updateChangePinDisplay();
            scrambleChangePinKeypad();
            showPinMessage('Saisissez votre PIN actuel', 'info');
        };
        
        function scrambleChangePinKeypad() {
            const digits = [0,1,2,3,4,5,6,7,8,9];
            const shuffled = digits.sort(() => Math.random() - 0.5);
            const keypadBtns = document.querySelectorAll('.change-keypad-btn');
            
            keypadBtns.forEach((btn, index) => {
                const digit = index === 9 ? shuffled[0] : shuffled[index + 1];
                btn.dataset.num = digit;
                btn.textContent = digit;
            });
        }
        
        document.querySelectorAll('.change-keypad-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const pin = changePinStep === 'current' ? changePinCurrentPin : changePinNewPin;
                if (pin.length < 4) {
                    if (changePinStep === 'current') {
                        changePinCurrentPin += this.dataset.num;
                    } else {
                        changePinNewPin += this.dataset.num;
                    }
                    updateChangePinDisplay();
                }
            });
        });
        
        document.getElementById('change-pin-delete').addEventListener('click', function() {
            if (changePinStep === 'current' && changePinCurrentPin.length > 0) {
                changePinCurrentPin = changePinCurrentPin.slice(0, -1);
            } else if (changePinStep === 'new' && changePinNewPin.length > 0) {
                changePinNewPin = changePinNewPin.slice(0, -1);
            }
            updateChangePinDisplay();
        });
        
        document.getElementById('change-pin-clear').addEventListener('click', function() {
            if (changePinStep === 'current') {
                changePinCurrentPin = '';
            } else {
                changePinNewPin = '';
            }
            updateChangePinDisplay();
        });
        
        document.getElementById('change-pin-confirm').addEventListener('click', function() {
            if (changePinCurrentPin.length === 4 && changePinNewPin.length === 4) {
                changePin();
            }
        });
        
        function updateChangePinDisplay() {
            for (let i = 1; i <= 4; i++) {
                const dot = document.getElementById('change-pin' + i);
                const pin = changePinStep === 'current' ? changePinCurrentPin : changePinNewPin;
                dot.classList.toggle('filled', i <= pin.length);
            }
            
            if (changePinCurrentPin.length === 4 && changePinStep === 'current') {
                changePinStep = 'new';
                document.getElementById('pin-step-title').textContent = 'Saisir le Nouveau PIN';
                showPinMessage('Maintenant saisissez votre nouveau PIN', 'info');
                scrambleChangePinKeypad();
            }
            
            document.getElementById('change-pin-confirm').disabled = !(changePinCurrentPin.length === 4 && changePinNewPin.length === 4);
        }
        
        function changePin() {
            if (changePinNewPin === '1234') {
                showPinMessage('Le PIN ne peut pas être 1234', 'danger');
                return;
            }
            
            const pinType = document.getElementById('pin-modal-title').textContent.includes('Card') ? 'card' : 'transfer';
            
            fetch('change_pin.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'current_pin=' + changePinCurrentPin + '&new_pin=' + changePinNewPin + '&type=' + pinType
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showPinMessage('PIN changé avec succès !', 'success');
                    setTimeout(() => {
                        bootstrap.Modal.getInstance(document.getElementById('pinEntryModal')).hide();
                        location.reload();
                    }, 2000);
                } else {
                    showPinMessage(data.error, 'danger');
                    changePinCurrentPin = '';
                    changePinNewPin = '';
                    changePinStep = 'current';
                    document.getElementById('pin-step-title').textContent = 'Saisir le PIN Actuel';
                    updateChangePinDisplay();
                    scrambleChangePinKeypad();
                }
            })
            .catch(() => {
                showPinMessage('Échec du changement de PIN. Veuillez réessayer.', 'danger');
            });
        }
        
        function updatePinDisplay() {
            for (let i = 1; i <= 4; i++) {
                const dot = document.getElementById('pin' + i);
                dot.classList.toggle('filled', i <= currentPin.length);
            }
            document.getElementById('pin-confirm').disabled = currentPin.length !== 4;
        }
        
        function showErrorInModal(message) {
            const modalBody = document.querySelector('#transferProgressModal .modal-body');
            if (modalBody) {
                modalBody.innerHTML = `
                    <div class="text-center py-4">
                        <i class="bi bi-x-circle fs-1 text-danger mb-3"></i>
                        <h6>Error</h6>
                        <p class="text-danger">${message.replace(/'/g, '&apos;')}</p>
                        <button class="btn btn-secondary" onclick="cancelTransfer()">Close</button>
                    </div>
                `;
            }
        }
        
        function showTokenInput() {
            const modalBody = document.querySelector('#transferProgressModal .modal-body');
            const progress = 75;
            const tokenPrefix = getTokenPrefix(currentTokenStep);
            const tokenLength = currentTokenStep === 1 ? 11 : 11;
            
            modalBody.innerHTML = `
                <div class="text-center py-4">
                    <div class="progress mb-4" style="height: 8px;">
                        <div class="progress-bar bg-info" style="width: ${progress}%"></div>
                    </div>
                    <i class="bi bi-shield-check fs-1 text-info mb-3"></i>
                    <h6>Saisir le Jeton d'Autorisation</h6>
                    <p class="text-muted">${getTokenStageInfo(currentTokenStep)}</p>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-envelope me-2"></i>Contactez votre chargé de compte pour les procédures d'accès aux jetons.
                    </div>
                    
                    <div class="mb-3">
                        <input type="text" class="form-control" id="admin-token" placeholder="Saisir le code d'autorisation" maxlength="${tokenLength}" style="font-family: monospace; font-size: 1.1rem;">
                    </div>
                    
                    <div class="d-flex gap-2 justify-content-center">
                        <button class="btn btn-primary" onclick="verifyToken()">Vérifier le Jeton</button>
                        <button class="btn btn-secondary" onclick="cancelTransfer()">Annuler le Virement</button>
                    </div>
                </div>
            `;
        }
        
        function getTokenExample(stage) {
            const examples = {
                1: 'AUTH' + Math.random().toString(36).substr(2, 8).toUpperCase(),
                2: 'AUTH' + Math.random().toString(36).substr(2, 8).toUpperCase(),
                3: 'AUTH' + Math.random().toString(36).substr(2, 8).toUpperCase(),
                4: 'AUTH' + Math.random().toString(36).substr(2, 8).toUpperCase()
            };
            return examples[stage] || 'AUTH' + Math.random().toString(36).substr(2, 8).toUpperCase();
        }
        
        window.verifyToken = function() {
            const token = document.getElementById('admin-token').value.toUpperCase().trim();
            
            if (!token) {
                alert('Veuillez saisir un jeton');
                return;
            }
            
            const modalBody = document.querySelector('#transferProgressModal .modal-body');
            modalBody.innerHTML = `
                <div class="text-center py-4">
                    <div class="progress mb-4" style="height: 8px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-info" style="width: 100%"></div>
                    </div>
                    <i class="bi bi-hourglass-split fs-1 text-info mb-3"></i>
                    <h6>Vérification du Jeton...</h6>
                    <div class="spinner-border text-info" role="status"></div>
                </div>
            `;
            
            fetch('../shared/verify_token.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `token=${encodeURIComponent(token)}&transaction_id=${transferId}&beneficiary_iban=${encodeURIComponent(document.getElementById('modal-iban').textContent)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    modalBody.innerHTML = `
                        <div class="text-center py-4">
                            <div class="progress mb-4" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: 100%"></div>
                            </div>
                            <i class="bi bi-check-circle fs-1 text-success mb-3"></i>
                            <h6>Autorisation Vérifiée</h6>
                            <p class="text-success">Jeton vérifié avec succès</p>
                        </div>
                    `;
                    
                    setTimeout(() => {
                        if (data.all_complete) {
                            showRandomProgress('Finalisation du Virement...', 'Finalisation de votre transaction', () => completeTransfer());
                        } else {
                            currentTokenStep++;
                            showRandomProgress('Traitement de l\'Autorisation...', 'Préparation de la vérification supplémentaire', () => showTokenInput());
                        }
                    }, 1500);
                } else {
                    modalBody.innerHTML = `
                        <div class="text-center py-4">
                            <div class="progress mb-4" style="height: 8px;">
                                <div class="progress-bar bg-danger" style="width: 100%"></div>
                            </div>
                            <i class="bi bi-x-circle fs-1 text-danger mb-3"></i>
                            <h6>Échec de la Vérification du Jeton</h6>
                            <p class="text-danger">${data.error}</p>
                            <button class="btn btn-primary" onclick="retryTokenInput()">Réessayer</button>
                        </div>
                    `;
                }
            })
            .catch(() => {
                modalBody.innerHTML = `
                    <div class="text-center py-4">
                        <i class="bi bi-x-circle fs-1 text-danger mb-3"></i>
                        <h6>Échec de la Vérification</h6>
                        <p class="text-danger">Erreur réseau. Veuillez réessayer.</p>
                        <button class="btn btn-primary" onclick="showTokenInput()">Réessayer</button>
                    </div>
                `;
            });
        };
        
        function completeTransfer() {
            const modalBody = document.querySelector('#transferProgressModal .modal-body');
            modalBody.innerHTML = `
                <div class="text-center py-4">
                    <div class="progress mb-4" style="height: 8px;">
                        <div class="progress-bar bg-success" style="width: 100%"></div>
                    </div>
                    <i class="bi bi-check-circle-fill fs-1 text-success mb-3"></i>
                    <h6>Virement Terminé avec Succès !</h6>
                    <p class="text-success">Toutes les vérifications de jeton terminées</p>
                    <div class="alert alert-success">
                        <strong>ID de Virement :</strong> ${transferId}<br>
                        <strong>Statut :</strong> Terminé
                    </div>
                    <button class="btn btn-primary" onclick="closeTransferModal()">Fermer</button>
                    <div class="mt-3"><small class="text-muted">Fermeture automatique dans <span id="countdown">12</span> secondes...</small></div>
                </div>
            `;
            
            let countdown = 12;
            const countdownEl = document.getElementById('countdown');
            const interval = setInterval(() => {
                countdown--;
                if (countdownEl) countdownEl.textContent = countdown;
                if (countdown <= 0) {
                    clearInterval(interval);
                    closeTransferModal();
                }
            }, 1000);
        }
        
        window.cancelTransfer = function() {
            bootstrap.Modal.getInstance(document.getElementById('transferProgressModal')).hide();
        };
        
        window.retryTokenInput = function() {
            showTokenInput();
        };
        
        function showRandomProgress(title, subtitle, callback) {
            const modalBody = document.querySelector('#transferProgressModal .modal-body');
            modalBody.innerHTML = `
                <div class="text-center py-4">
                    <div class="progress mb-4" style="height: 8px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="randomProgress" style="width: 0%"></div>
                    </div>
                    <i class="bi bi-hourglass-split fs-1 text-info mb-3"></i>
                    <h6>${title}</h6>
                    <p class="text-muted">${subtitle}</p>
                </div>
            `;
            
            let progress = 0;
            const interval = setInterval(() => {
                progress += Math.random() * 15 + 5;
                if (progress >= 100) {
                    progress = 100;
                    clearInterval(interval);
                    setTimeout(callback, 500);
                }
                document.getElementById('randomProgress').style.width = progress + '%';
            }, 200);
        }
        
        window.closeTransferModal = function() {
            const modal = bootstrap.Modal.getInstance(document.getElementById('transferProgressModal'));
            modal.hide();
            document.getElementById('transferProgressModal').addEventListener('hidden.bs.modal', function() {
                location.reload();
            }, { once: true });
        };
        

    });
    
    function changePassword() {
        const current = document.getElementById('currentPassword').value;
        const newPass = document.getElementById('newPassword').value;
        const confirm = document.getElementById('confirmPassword').value;
        
        if (!current || !newPass || !confirm) {
            showPasswordMessage('All fields are required', 'danger');
            return;
        }
        
        if (newPass !== confirm) {
            showPasswordMessage('New passwords do not match', 'danger');
            return;
        }
        
        if (newPass.length < 6) {
            showPasswordMessage('Password must be at least 6 characters', 'danger');
            return;
        }
        
        fetch('change_password.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'current_password=' + encodeURIComponent(current) + '&new_password=' + encodeURIComponent(newPass)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showPasswordMessage('Password changed successfully!', 'success');
                document.getElementById('passwordForm').reset();
                setTimeout(() => bootstrap.Modal.getInstance(document.getElementById('passwordModal')).hide(), 2000);
            } else {
                showPasswordMessage(data.error, 'danger');
            }
        })
        .catch(() => showPasswordMessage('Password change failed', 'danger'));
    }
    
    function requestCardReplacement() {
        const reason = document.getElementById('replacementReason').value;
        const address = document.getElementById('deliveryAddress').value;
        const urgent = document.getElementById('urgentDelivery').checked;
        
        if (!reason || !address) {
            showCardMessage('Please fill all required fields', 'danger');
            return;
        }
        
        fetch('card_replacement.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'reason=' + encodeURIComponent(reason) + '&address=' + encodeURIComponent(address) + '&urgent=' + urgent
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showCardMessage('Card replacement requested successfully!', 'success');
                document.getElementById('cardReplacementForm').reset();
                setTimeout(() => {
                    bootstrap.Modal.getInstance(document.getElementById('cardReplacementModal')).hide();
                    location.reload();
                }, 2000);
            } else {
                showCardMessage(data.error, 'danger');
            }
        })
        .catch(() => showCardMessage('Card replacement request failed', 'danger'));
    }
    
    function showPasswordMessage(message, type) {
        const messageDiv = document.getElementById('password-message');
        messageDiv.className = `alert alert-${type}`;
        messageDiv.textContent = message;
        messageDiv.classList.remove('d-none');
        setTimeout(() => messageDiv.classList.add('d-none'), 5000);
    }
    
    function showCardMessage(message, type) {
        const messageDiv = document.getElementById('card-message');
        messageDiv.className = `alert alert-${type}`;
        messageDiv.textContent = message;
        messageDiv.classList.remove('d-none');
        setTimeout(() => messageDiv.classList.add('d-none'), 5000);
    }
    
    window.showChangePinModalDirect = function() {
        // Reset modal to PIN entry view first
        document.getElementById('pin-entry-view').classList.remove('d-none');
        document.getElementById('pin-change-view').classList.add('d-none');
        document.getElementById('pin-modal-title').innerHTML = '<i class="bi bi-shield-lock me-2"></i>Enter PIN';
        document.getElementById('pin-confirm').classList.remove('d-none');
        document.getElementById('change-pin-confirm').classList.add('d-none');
        
        scrambleKeypad();
        new bootstrap.Modal(document.getElementById('pinEntryModal')).show();
        setTimeout(() => showChangePinModal(), 100);
    };
    
    function showCardPinModal() {
        document.getElementById('pin-entry-view').classList.remove('d-none');
        document.getElementById('pin-change-view').classList.add('d-none');
        document.getElementById('pin-modal-title').innerHTML = '<i class="bi bi-credit-card me-2"></i>Changer le PIN de la Carte';
        scrambleKeypad();
        scrambleChangePinKeypad();
        new bootstrap.Modal(document.getElementById('pinEntryModal')).show();
        setTimeout(() => showChangePinModal(), 200);
    }
    </script>
    <style>
    .pin-dot {
        width: 20px;
        height: 20px;
        border: 2px solid #dee2e6;
        border-radius: 50%;
        background: transparent;
        transition: all 0.2s;
    }
    .pin-dot.filled {
        background: #0d6efd;
        border-color: #0d6efd;
    }
    .keypad-btn {
        height: 50px;
        font-size: 1.2rem;
        font-weight: bold;
    }
    .rotating {
        animation: rotate 2s linear infinite;
    }
    @keyframes rotate {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    </style>
</body>
</html>
