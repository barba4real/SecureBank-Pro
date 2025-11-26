<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';
// require_once '../../backend/admin_customer_integration.php'; // File may not exist on live server


// Add missing columns if they don't exist
try {
    $conn->query("ALTER TABLE user_kyc_profiles ADD COLUMN IF NOT EXISTS status ENUM('incomplete', 'pending_review', 'approved', 'rejected') DEFAULT 'incomplete'");
    $conn->query("ALTER TABLE user_kyc_profiles ADD COLUMN IF NOT EXISTS tier_level INT DEFAULT 1");
    $conn->query("ALTER TABLE user_kyc_profiles ADD COLUMN IF NOT EXISTS loan_access BOOLEAN DEFAULT FALSE");
} catch (Exception $e) {
    // Columns may already exist, continue
}

$kyc_profiles = [];
$filter = $_GET['filter'] ?? 'all';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;
$stats = ['total' => 0, 'pending_review' => 0, 'approved' => 0, 'rejected' => 0, 'incomplete' => 0];

try {
    // Use user_kyc_profiles.status with proper joins
    $result = $conn->query("SELECT COUNT(*) as total FROM users");
    $stats['total'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    $result = $conn->query("SELECT COUNT(DISTINCT u.user_id) as approved FROM users u LEFT JOIN user_kyc_profiles ukp ON u.user_id COLLATE utf8mb4_general_ci = ukp.user_id COLLATE utf8mb4_general_ci WHERE ukp.status = 'approved'");
    $stats['approved'] = $result ? $result->fetch_assoc()['approved'] : 0;
    
    $result = $conn->query("SELECT COUNT(DISTINCT u.user_id) as rejected FROM users u LEFT JOIN user_kyc_profiles ukp ON u.user_id COLLATE utf8mb4_general_ci = ukp.user_id COLLATE utf8mb4_general_ci WHERE ukp.status = 'rejected'");
    $stats['rejected'] = $result ? $result->fetch_assoc()['rejected'] : 0;
    
    $result = $conn->query("SELECT COUNT(DISTINCT u.user_id) as pending FROM users u LEFT JOIN user_kyc_profiles ukp ON u.user_id COLLATE utf8mb4_general_ci = ukp.user_id COLLATE utf8mb4_general_ci WHERE ukp.status = 'pending_review'");
    $stats['pending_review'] = $result ? $result->fetch_assoc()['pending'] : 0;
    
    $result = $conn->query("SELECT COUNT(DISTINCT u.user_id) as incomplete FROM users u LEFT JOIN user_kyc_profiles ukp ON u.user_id COLLATE utf8mb4_general_ci = ukp.user_id COLLATE utf8mb4_general_ci WHERE ukp.status = 'incomplete' OR ukp.status IS NULL");
    $stats['incomplete'] = $result ? $result->fetch_assoc()['incomplete'] : 0;
    
    $sql = "SELECT DISTINCT u.user_id, u.full_name, u.email, u.status, u.created_at,
                   up.date_of_birth, up.mobile_number, up.address, up.city, up.country, 
                   up.employment_status, up.monthly_income, 
                   ukp.status as kyc_status, ukp.id as kyc_id,
                   ukp.sanctions_check, ukp.source_of_wealth, ukp.beneficial_ownership, ukp.tier_level, ukp.loan_access,
                   'Standard' as account_type,
                   CASE WHEN EXISTS(SELECT 1 FROM loan_applications WHERE user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci AND status IN ('active', 'approved', 'disbursed')) 
                        THEN 1 ELSE COALESCE(ukp.loan_access, 0) END as actual_loan_access
            FROM users u 
            LEFT JOIN user_profiles up ON u.user_id COLLATE utf8mb4_general_ci = up.user_id COLLATE utf8mb4_general_ci
            LEFT JOIN user_kyc_profiles ukp ON u.user_id COLLATE utf8mb4_general_ci = ukp.user_id COLLATE utf8mb4_general_ci
";
    
    if ($filter !== 'all' && !empty($filter)) {
        $sql .= " WHERE ukp.status = '" . $conn->real_escape_string($filter) . "'";
    }
    
    $sql .= " GROUP BY u.user_id ORDER BY u.created_at DESC";
    
    // Get total count for pagination
    $count_result = $conn->query($sql);
    $total_records = $count_result->num_rows;
    $total_pages = ceil($total_records / $per_page);
    
    // Add pagination to main query
    $sql .= " LIMIT $per_page OFFSET $offset";
    
    $result = $conn->query($sql);
    $kyc_profiles = $result->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $db_error = $e->getMessage();
}

if ($_POST && isset($_POST['update_kyc'])) {
    $kyc_id = intval($_POST['kyc_id']);
    $user_id = $conn->real_escape_string($_POST['user_id']);
    $new_status = $conn->real_escape_string($_POST['new_status']);
    $tier_level = intval($_POST['tier_level'] ?? 1);
    $loan_access = isset($_POST['loan_access']) ? 1 : 0;
    
    if (!empty($user_id) && !empty($new_status)) {
        try {
            // Map tier level to proper enum values
            $tier_map = [1 => 'Basic', 2 => 'Silver', 3 => 'Gold', 4 => 'Platinum'];
            $tier_enum = $tier_map[$tier_level] ?? 'Basic';
            
            // Check if KYC profile exists, create if not
            $check = $conn->query("SELECT id FROM user_kyc_profiles WHERE user_id = '$user_id'");
            if ($check->num_rows == 0) {
                $conn->query("INSERT INTO user_kyc_profiles (user_id, status, created_at) VALUES ('$user_id', '$new_status', NOW())");
            } else {
                $conn->query("UPDATE user_kyc_profiles SET status = '$new_status' WHERE user_id = '$user_id'");
            }
            

            
            // Update user account status
            if ($new_status === 'approved') {
                $conn->query("UPDATE users SET status = 'active' WHERE user_id = '$user_id'");
                $success = "KYC approved - Account activated with Tier $tier_level access" . ($loan_access ? " and loan privileges" : "");
            } elseif ($new_status === 'rejected') {
                $conn->query("UPDATE users SET status = 'suspended' WHERE user_id = '$user_id'");
                $success = "KYC rejected - Customer account suspended";
            } else {
                $conn->query("UPDATE users SET status = 'pending' WHERE user_id = '$user_id'");
                $success = "KYC status updated - Account remains pending";
            }
            
            header("Refresh:0");
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    } else {
        $error = "Invalid parameters: kyc_id=$kyc_id, user_id=$user_id, status=$new_status";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion KYC - Console EurosBanks</title>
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
                            <a class="nav-link" href="transactions.php">
                                <i class="fas fa-exchange-alt me-2"></i>Transactions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="applications.php">
                                <i class="fas fa-file-contract me-2"></i>Demandes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="kyc_management.php">
                                <i class="fas fa-id-card me-2"></i>Gestion KYC
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="document_management.php">
                                <i class="fas fa-file-alt me-2"></i>Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="loans.php">
                                <i class="fas fa-hand-holding-usd me-2"></i>Demandes de Prêt
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="funds.php">
                                <i class="fas fa-money-bill-wave me-2"></i>Gestion des Fonds
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="token_logs.php">
                                <i class="fas fa-key me-2"></i>Journaux de Jetons
                            </a>
                        </li>
                        <?php if (isSuperAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="database_manager.php">
                                <i class="fas fa-database me-2"></i>Gestion Base de Données
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="staff.php">
                                <i class="fas fa-user-tie me-2"></i>Gestion du Personnel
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
                            <i class="fas fa-id-card me-2 text-primary"></i>Gestion KYC
                        </h1>
                        <p class="text-muted mb-0">Examiner et gérer les demandes KYC des clients</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary d-md-none me-2" onclick="toggleSidebar()" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="sidebar">
                            <i class="fas fa-bars" aria-hidden="true"></i>
                        </button>
                        <button class="btn btn-success btn-sm me-2" aria-label="Export KYC data">
                            <i class="fas fa-download me-1" aria-hidden="true"></i>Exporter Données KYC
                        </button>
                    </div>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">Erreur : <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if (isset($db_error)): ?>
                    <div class="alert alert-danger">Erreur Base de Données : <?= htmlspecialchars($db_error) ?></div>
                <?php endif; ?>
                
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="card" role="region" aria-labelledby="total-label">
                            <div class="card-body text-center">
                                <h3 class="text-primary" aria-label="<?= $stats['total'] ?> total KYC applications"><?= $stats['total'] ?></h3>
                                <p class="text-muted mb-0" id="total-label">Total KYC</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card" role="region" aria-labelledby="pending-label">
                            <div class="card-body text-center">
                                <h3 class="text-warning" aria-label="<?= $stats['pending_review'] ?> pending applications"><?= $stats['pending_review'] ?></h3>
                                <p class="text-muted mb-0" id="pending-label">En Attente</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?= $stats['approved'] ?></h3>
                                <p class="text-muted mb-0">Approuvés</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-danger"><?= $stats['rejected'] ?></h3>
                                <p class="text-muted mb-0">Rejetés</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-secondary"><?= $stats['incomplete'] ?></h3>
                                <p class="text-muted mb-0">Incomplets</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="btn-group" role="group">
                            <a href="?filter=all" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">Tous</a>
                            <a href="?filter=pending_review" class="btn <?= $filter === 'pending_review' ? 'btn-warning' : 'btn-outline-warning' ?>">En Révision</a>
                            <a href="?filter=approved" class="btn <?= $filter === 'approved' ? 'btn-success' : 'btn-outline-success' ?>">Approuvés</a>
                            <a href="?filter=rejected" class="btn <?= $filter === 'rejected' ? 'btn-danger' : 'btn-outline-danger' ?>">Rejetés</a>
                            <a href="?filter=incomplete" class="btn <?= $filter === 'incomplete' ? 'btn-secondary' : 'btn-outline-secondary' ?>">Incomplets</a>
                        </div>
                    </div>
                </div>
                
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" role="table" aria-label="KYC applications list">
                        <thead>
                            <tr>
                                <th scope="col">Client</th>
                                <th scope="col">Contact</th>
                                <th scope="col">Contrôle Conformité</th>
                                <th scope="col">Statut & Niveau</th>
                                <th scope="col">Accès Prêt</th>
                                <th scope="col">Dernière Mise à Jour</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kyc_profiles as $index => $profile): ?>
                            <tr class="<?= $index % 2 === 0 ? 'table-light' : '' ?>">
                                <td>
                                    <button class="btn btn-link p-0 text-start" onclick="viewCustomerDetails('<?= $profile['user_id'] ?>')" aria-label="View details for <?= htmlspecialchars($profile['full_name'] ?? 'N/A') ?>">
                                        <strong><?= htmlspecialchars($profile['full_name'] ?? 'N/A') ?></strong>
                                    </button><br>
                                    <small>ID: <?= htmlspecialchars($profile['user_id']) ?></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($profile['email'] ?? 'N/A') ?><br>
                                    <small><?= htmlspecialchars($profile['mobile_number'] ?? 'N/A') ?></small>
                                </td>
                                <td>
                                    <?php 
                                    $compliance_score = 0;
                                    if ($profile['sanctions_check']) $compliance_score++;
                                    if ($profile['source_of_wealth']) $compliance_score++;
                                    if ($profile['beneficial_ownership']) $compliance_score++;
                                    $compliance_class = $compliance_score >= 2 ? 'bg-success' : ($compliance_score == 1 ? 'bg-warning' : 'bg-danger');
                                    ?>
                                    <span class="badge <?= $compliance_class ?>"><?= $compliance_score ?>/3 Vérifications</span>
                                </td>
                                <td id="status-tier-<?= $profile['user_id'] ?>">
                                    <?php 
                                    $kyc_status = $profile['kyc_status'] ?? 'incomplete';
                                    $badge_class = $kyc_status === 'approved' ? 'bg-success' : 
                                                  ($kyc_status === 'pending_review' ? 'bg-warning' : 
                                                  ($kyc_status === 'rejected' ? 'bg-danger' : 'bg-secondary'));
                                    $tier_level = $profile['tier_level'] ?? 1;
                                    ?>
                                    <?php $status_map_fr = [
                                        'approved' => 'Approuvé',
                                        'pending_review' => 'En Révision',
                                        'rejected' => 'Rejeté',
                                        'incomplete' => 'Incomplet'
                                    ]; ?>
                                    <span class="badge <?= $badge_class ?>"><?= $status_map_fr[$kyc_status] ?? ucfirst(str_replace('_', ' ', $kyc_status)) ?></span><br>
                                    <small>Niveau <?= $tier_level ?></small>
                                </td>
                                <td>
                                    <?php if ($profile['actual_loan_access']): ?>
                                        <span class="badge bg-success">Activé</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Désactivé</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d M Y', strtotime($profile['created_at'])) ?></td>
                                <td>
                                    <?php if ($kyc_status === 'pending_review' || $kyc_status === 'incomplete'): ?>
                                        <button class="btn btn-sm btn-success" onclick="showApprovalModal('<?= $profile['kyc_id'] ?>', '<?= $profile['user_id'] ?>', '<?= htmlspecialchars($profile['full_name']) ?>')" aria-label="Approuver KYC pour <?= htmlspecialchars($profile['full_name']) ?>">Approuver</button>
                                        <button class="btn btn-sm btn-danger" onclick="updateKYC(<?= $profile['kyc_id'] ?>, '<?= $profile['user_id'] ?>', 'rejected')" aria-label="Rejeter KYC pour <?= htmlspecialchars($profile['full_name']) ?>">Rejeter</button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewCustomerDetails('<?= $profile['user_id'] ?>')" aria-label="Voir les détails pour <?= htmlspecialchars($profile['full_name']) ?>">Voir</button>
                                    <?php endif; ?>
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
                <nav aria-label="KYC pagination">
                    <ul class="pagination justify-content-center mt-4">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?filter=<?= $filter ?>&page=<?= $page - 1 ?>">&laquo; Précédent</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?filter=<?= $filter ?>&page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?filter=<?= $filter ?>&page=<?= $page + 1 ?>">Suivant &raquo;</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                    <p class="text-center text-muted">Page <?= $page ?> sur <?= $total_pages ?> (<?= $total_records ?> enregistrements)</p>
                </nav>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <!-- KYC Approval Modal -->
    <div class="modal fade" id="approvalModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i>Approbation KYC</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="update_kyc" value="1">
                        <input type="hidden" name="kyc_id" id="approval_kyc_id">
                        <input type="hidden" name="user_id" id="approval_user_id">
                        <input type="hidden" name="new_status" value="approved">
                        
                        <p><strong>Client :</strong> <span id="approval_customer_name"></span></p>
                        
                        <div class="mb-3">
                            <label class="form-label">Niveau de Compte *</label>
                            <select name="tier_level" class="form-select" required>
                                <option value="1">Niveau 1 - Basique (limite quotidienne 1 000€)</option>
                                <option value="2">Niveau 2 - Argent (limite quotidienne 5 000€)</option>
                                <option value="3">Niveau 3 - Or (limite quotidienne 15 000€)</option>
                                <option value="4">Niveau 4 - Platine (limite quotidienne 50 000€)</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" name="loan_access" class="form-check-input" id="loan_access">
                                <label class="form-check-label" for="loan_access">
                                    Activer l'accès aux prêts
                                </label>
                            </div>
                            <small class="text-muted">Autoriser le client à demander des prêts et facilités de crédit</small>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Limites de Niveau :</strong><br>
                            • Niveau 1 : Services bancaires de base, limite de transaction 10 000€<br>
                            • Niveau 2 : Fonctionnalités améliorées, limite de transaction 50 000€<br>
                            • Niveau 3 : Services premium, transactions illimitées
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-success">Approuver KYC</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Customer Details Modal -->
    <div class="modal fade" id="customerDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user me-2"></i>Détails de Vérification Client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="customerDetailsContent">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Chargement…</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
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
        
        @media (max-width: 767px) {
            .card {
                margin-bottom: 1rem;
            }
            
            .btn-sm {
                font-size: 0.75rem;
                padding: 0.25rem 0.5rem;
            }
            
            .table {
                font-size: 0.875rem;
            }
            
            .btn-group {
                flex-wrap: wrap;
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
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%) !important;
        }
        
        .table-light {
            background-color: rgba(248, 249, 250, 0.5);
        }
        
        .badge {
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 25px;
        }
    </style>
    
    <script>
        function showApprovalModal(kycId, userId, customerName) {
            document.getElementById('approval_kyc_id').value = kycId;
            document.getElementById('approval_user_id').value = userId;
            document.getElementById('approval_customer_name').textContent = customerName;
            
            const modal = new bootstrap.Modal(document.getElementById('approvalModal'));
            modal.show();
        }
        
        function viewCustomerDetails(userId) {
            const modalElement = document.getElementById('customerDetailsModal');
            const modal = new bootstrap.Modal(modalElement);
            
            // Clean up any existing backdrops
            document.querySelectorAll('.modal-backdrop').forEach(backdrop => backdrop.remove());
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('padding-right');
            
            modal.show();
            
            // Load customer details via AJAX
            fetch('get_customer_details.php?user_id=' + encodeURIComponent(userId))
                .then(response => response.text())
                .then(data => {
                    document.getElementById('customerDetailsContent').innerHTML = data;
                })
                .catch(error => {
                    document.getElementById('customerDetailsContent').innerHTML = '<div class="alert alert-danger">Erreur lors du chargement des détails client</div>';
                });
                
            // Ensure proper cleanup on modal hide
            modalElement.addEventListener('hidden.bs.modal', function() {
                document.querySelectorAll('.modal-backdrop').forEach(backdrop => backdrop.remove());
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('padding-right');
            });
        }
        
        // Function to update tier from modal (called from get_customer_details.php)
        function updateTierFromModal(userId) {
            const tierSelect = document.getElementById('tierSelect');
            if (!tierSelect) {
                alert('Erreur : Sélection de niveau introuvable');
                return;
            }
            
            const newTier = tierSelect.value;
            if (confirm(`Mettre à jour le client au Niveau ${newTier} ?`)) {
                fetch('update_kyc_details.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `user_id=${encodeURIComponent(userId)}&action=tier&tier_level=${encodeURIComponent(newTier)}`
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        alert('Niveau mis à jour avec succès !');
                        // Reload the modal content without closing
                        fetch('get_customer_details.php?user_id=' + encodeURIComponent(userId))
                            .then(response => response.text())
                            .then(data => {
                                document.getElementById('customerDetailsContent').innerHTML = data;
                            });
                    } else {
                        alert('Erreur : ' + (data.message || data.error || 'Erreur inconnue'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Erreur lors de la mise à jour du niveau : ' + error.message);
                });
            }
        }
        
        function updateKYC(id, userId, status) {
            const message = status === 'approved' ? 
                'APPROUVER ce KYC ? Le compte client sera ACTIVÉ.' : 
                'REJETER ce KYC ? Le compte client sera SUSPENDU.';
                
            if (confirm(message)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="update_kyc" value="1">
                    <input type="hidden" name="kyc_id" value="${id}">
                    <input type="hidden" name="user_id" value="${userId}">
                    <input type="hidden" name="new_status" value="${status}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const isExpanded = sidebar.classList.contains('show');
            sidebar.classList.toggle('show');
            
            const toggleBtn = document.querySelector('[aria-controls="sidebar"]');
            if (toggleBtn) {
                toggleBtn.setAttribute('aria-expanded', !isExpanded);
            }
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth < 768 && !e.target.closest('.sidebar') && !e.target.closest('[onclick="toggleSidebar()"]')) {
                const sidebar = document.querySelector('.sidebar');
                sidebar.classList.remove('show');
                const toggleBtn = document.querySelector('[aria-controls="sidebar"]');
                if (toggleBtn) {
                    toggleBtn.setAttribute('aria-expanded', 'false');
                }
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
require_once __DIR__ . '/includes/change_password_modal.php';
if (function_exists('renderChangePasswordModal')) { renderChangePasswordModal(); }
?>
