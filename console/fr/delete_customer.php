<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

// Only super admin can delete customers
if (!isSuperAdmin()) {
    header('Location: customers.php');
    exit;
}

$user_id = $_GET['user_id'] ?? $_POST['user_id'] ?? '';
$confirm = $_POST['confirm'] ?? '';

if ($_POST && $confirm === 'SUPPRIMER' && !empty($user_id)) {
    // Perform cascade deletion
    $conn->begin_transaction();
    
    try {
        // Get customer info before deletion
        $stmt = $conn->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $customer = $stmt->get_result()->fetch_assoc();
        
        if (!$customer) {
            throw new Exception("Client non trouvé");
        }
        
        // Delete in proper order to avoid foreign key constraints
        $deletionOrder = [
            'active_sessions',
            'session_logs',
            'login_logs',
            'password_reset_tokens',
            'pin_access_log',
            'pin_change_requests',
            'customer_pins',
            'user_pins',
            'card_transactions',
            'card_security_events',
            'card_replacement_requests',
            'card_orders',
            'card_usage_stats',
            'card_status_log',
            'card_admin_actions',
            'card_settings',
            'card_info',
            'cards',
            'admin_card_controls',
            'travel_notifications',
            'transfer_tokens',
            'transfer_templates',
            'transfer_requests',
            'transfer_logs',
            'transactions',
            'token_usage_log',
            'token_generation_logs',
            'token_email_delivery_log',
            'sms_delivery_log',
            'profile_updates',
            'customer_activity_log',
            'activity_log',
            'audit_log',
            'user_consents',
            'user_documents',
            'beneficiary_verification',
            'beneficiary_stages',
            'business_representatives',
            'loan_applications',
            'kyc_profiles',
            'user_kyc_profiles',
            'user_account_details',
            'account_associations',
            'account_settings',
            'accounts',
            'user_profiles',
            'users'
        ];
        
        $deletedCounts = [];
        
        foreach ($deletionOrder as $table) {
            // Check if table exists
            $tableCheck = $conn->query("SHOW TABLES LIKE '$table'");
            if ($tableCheck && $tableCheck->num_rows > 0) {
                $stmt = $conn->prepare("DELETE FROM `$table` WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $affected = $conn->affected_rows;
                if ($affected > 0) {
                    $deletedCounts[$table] = $affected;
                }
            }
        }
        
        $conn->commit();
        
        // Log the deletion
        error_log("Client supprimé par admin: " . getAdminName() . " - Client: {$customer['full_name']} ({$customer['email']}) - User ID: $user_id");
        
        $success = "Le client '{$customer['full_name']}' a été complètement supprimé du système.";
        $deletionSummary = $deletedCounts;
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Échec de la suppression du client: " . $e->getMessage();
    }
}

// Get customer details if user_id provided
$customer = null;
if ($user_id && !isset($success)) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $customer = $stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supprimer Client - Console EurosBanks</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh; }
        .card { border: none; border-radius: 25px; box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37); }
        .danger-zone { background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%); color: white; }
        .warning-box { background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 15px; padding: 20px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="dashboard.php">
                <i class="fas fa-university me-2"></i>Console EurosBanks
            </a>
            <div class="navbar-nav ms-auto">
                <a href="customers.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>Retour aux Clients
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <?php if (isset($success)): ?>
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                            <h3 class="mt-3 text-success">Client Supprimé avec Succès</h3>
                            <p class="text-muted"><?= htmlspecialchars($success) ?></p>
                            
                            <?php if (!empty($deletionSummary)): ?>
                                <div class="mt-4">
                                    <h5>Résumé de la Suppression:</h5>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Table</th>
                                                    <th>Enregistrements Supprimés</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($deletionSummary as $table => $count): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($table) ?></td>
                                                        <td><?= $count ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <a href="customers.php" class="btn btn-primary mt-3">
                                <i class="fas fa-users me-1"></i>Retourner à la Liste des Clients
                            </a>
                        </div>
                    </div>
                <?php elseif ($customer): ?>
                    <div class="card">
                        <div class="card-header danger-zone text-center">
                            <h3><i class="fas fa-exclamation-triangle me-2"></i>Supprimer Client</h3>
                            <p class="mb-0">Cette action ne peut pas être annulée!</p>
                        </div>
                        <div class="card-body">
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="warning-box mb-4">
                                <h5><i class="fas fa-warning me-2"></i>⚠️ ZONE DE DANGER ⚠️</h5>
                                <p><strong>Vous êtes sur le point de supprimer définitivement ce client et TOUTES les données associées:</strong></p>
                                <ul>
                                    <li>Profil client et informations de compte</li>
                                    <li>Tout l'historique des transactions</li>
                                    <li>Informations et paramètres de carte</li>
                                    <li>Données PIN et de sécurité</li>
                                    <li>Documents et informations KYC</li>
                                    <li>Journaux d'activité et pistes d'audit</li>
                                    <li>Tous les enregistrements liés dans <?= count($deletionOrder ?? []) ?> tables de base de données</li>
                                </ul>
                                <p class="text-danger"><strong>Cette action est IRRÉVERSIBLE!</strong></p>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h5>Détails du Client:</h5>
                                    <table class="table table-borderless">
                                        <tr>
                                            <td><strong>Nom:</strong></td>
                                            <td><?= htmlspecialchars($customer['full_name']) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Email:</strong></td>
                                            <td><?= htmlspecialchars($customer['email']) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>ID Utilisateur:</strong></td>
                                            <td><?= htmlspecialchars($customer['user_id']) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Statut:</strong></td>
                                            <td>
                                                <span class="badge bg-<?= $customer['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                    <?= $customer['status'] === 'active' ? 'Actif' : ucfirst($customer['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Créé:</strong></td>
                                            <td><?= date('Y-m-d H:i:s', strtotime($customer['created_at'])) ?></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h5>Confirmation Requise:</h5>
                                    <form method="POST" onsubmit="return confirmDeletion()">
                                        <input type="hidden" name="user_id" value="<?= htmlspecialchars($user_id) ?>">
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Tapez <strong>SUPPRIMER</strong> pour confirmer:</label>
                                            <input type="text" name="confirm" class="form-control" required 
                                                   placeholder="Tapez SUPPRIMER ici" autocomplete="off">
                                        </div>
                                        
                                        <div class="d-grid gap-2">
                                            <button type="submit" class="btn btn-danger btn-lg">
                                                <i class="fas fa-trash me-2"></i>SUPPRIMER CLIENT DÉFINITIVEMENT
                                            </button>
                                            <a href="customers.php" class="btn btn-secondary">
                                                <i class="fas fa-times me-1"></i>Annuler
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-user-slash text-muted" style="font-size: 4rem;"></i>
                            <h3 class="mt-3">Client Non Trouvé</h3>
                            <p class="text-muted">Le client spécifié n'a pas pu être trouvé.</p>
                            <a href="customers.php" class="btn btn-primary">
                                <i class="fas fa-users me-1"></i>Retourner à la Liste des Clients
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function confirmDeletion() {
            return confirm('Êtes-vous absolument sûr de vouloir supprimer ce client? Cette action ne peut pas être annulée et supprimera TOUTES les données client du système.');
        }
    </script>
</body>
</html>