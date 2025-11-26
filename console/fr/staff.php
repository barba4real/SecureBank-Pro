<?php
require_once 'auth.php';
checkAuth();

// Super Admin has full access, Admin can only create staff
if (!isSuperAdmin() && !isAdmin()) {
    header('Location: dashboard.php');
    exit;
}

require_once '../../backend/db_connect.php';

// Handle staff operations
if ($_POST && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    try {
        if ($action === 'toggle_status') {
            $staff_id = (int)$_POST['staff_id'];
            $result = $conn->query("SELECT status FROM admin_users WHERE id = $staff_id");
            if ($result && $row = $result->fetch_assoc()) {
                $new_status = $row['status'] === 'active' ? 'inactive' : 'active';
                $stmt = $conn->prepare("UPDATE admin_users SET status = ? WHERE id = ?");
                $stmt->bind_param("si", $new_status, $staff_id);
                $stmt->execute();
                $success = "Staff status updated successfully";
            }
        } elseif ($action === 'edit_staff') {
            $staff_id = (int)$_POST['staff_id'];
            $username = $conn->real_escape_string($_POST['username']);
            $email = $conn->real_escape_string($_POST['email']);
            $role = $_POST['role'];
            
            $stmt = $conn->prepare("UPDATE admin_users SET username = ?, email = ?, role = ? WHERE id = ?");
            $stmt->bind_param("sssi", $username, $email, $role, $staff_id);
            $stmt->execute();
            $success = "Staff member updated successfully";
        } elseif ($action === 'reset_password') {
            $staff_id = (int)$_POST['staff_id'];
            $new_password = $_POST['new_password'];
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $staff_id);
            $stmt->execute();
            $success = "Password reset successfully. User will be notified.";
        } elseif ($action === 'delete_staff') {
            $staff_id = (int)$_POST['staff_id'];
            $stmt = $conn->prepare("DELETE FROM admin_users WHERE id = ?");
            $stmt->bind_param("i", $staff_id);
            $stmt->execute();
            $success = "Staff member deleted successfully";
        } elseif ($action === 'add_staff') {
            $full_name = $conn->real_escape_string($_POST['full_name']);
            $email = $conn->real_escape_string($_POST['email']);
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $role = $_POST['role'];
            $department = $_POST['department'] ?? '';
            $status = isset($_POST['status']) ? 'active' : 'inactive';
            
            // Role-based permission check
            $current_role = getCurrentAdminRole();
            
            if ($current_role === 'admin' && ($role === 'super_admin' || $role === 'admin')) {
                $error = "Admin users cannot create Admin or Super Admin accounts";
            } else {
                // Check if email already exists
                $check = $conn->query("SELECT id FROM admin_users WHERE email = '$email'");
                if ($check->num_rows > 0) {
                    $error = "Email address already exists";
                } else {
                    $conn->query("INSERT INTO admin_users (username, email, password_hash, role, status, created_at) 
                                 VALUES ('$full_name', '$email', '$password', '$role', '$status', NOW())");
                    $success = "Staff member added successfully";
                }
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get staff statistics - exclude super admin from admin view
$stats = ['total_staff' => 0, 'active_staff' => 0, 'admin_staff' => 0];
try {
    $current_role = getCurrentAdminRole();
    
    if ($current_role === 'admin') {
        // Admin users don't see super admin in counts
        $result = $conn->query("SELECT COUNT(*) as total FROM admin_users WHERE role != 'super_admin'");
        $stats['total_staff'] = $result ? $result->fetch_assoc()['total'] : 0;
        
        $result = $conn->query("SELECT COUNT(*) as active FROM admin_users WHERE status = 'active' AND role != 'super_admin'");
        $stats['active_staff'] = $result ? $result->fetch_assoc()['active'] : 0;
        
        $result = $conn->query("SELECT COUNT(*) as admins FROM admin_users WHERE role = 'admin'");
        $stats['admin_staff'] = $result ? $result->fetch_assoc()['admins'] : 0;
    } else {
        // Super admin sees all staff
        $result = $conn->query("SELECT COUNT(*) as total FROM admin_users");
        $stats['total_staff'] = $result ? $result->fetch_assoc()['total'] : 0;
        
        $result = $conn->query("SELECT COUNT(*) as active FROM admin_users WHERE status = 'active'");
        $stats['active_staff'] = $result ? $result->fetch_assoc()['active'] : 0;
        
        $result = $conn->query("SELECT COUNT(*) as admins FROM admin_users WHERE role = 'admin'");
        $stats['admin_staff'] = $result ? $result->fetch_assoc()['admins'] : 0;
    }
} catch (Exception $e) {
    $db_error = $e->getMessage();
}

// Get staff list
$staff_list = [];
try {
    // Hide super admin from regular admin view
    if (getCurrentAdminRole() === 'admin') {
        $result = $conn->query("SELECT * FROM admin_users WHERE role != 'super_admin' ORDER BY created_at DESC");
    } else {
        $result = $conn->query("SELECT * FROM admin_users ORDER BY created_at DESC");
    }
    $staff_list = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    $staff_error = $e->getMessage();
}
// Simple runtime translation of operation feedback messages
if (isset($success)) {
    $success_map = [
        'Staff status updated successfully' => 'Statut du membre mis à jour avec succès',
        'Staff member updated successfully' => 'Membre du personnel mis à jour avec succès',
        'Password reset successfully. User will be notified.' => 'Mot de passe réinitialisé. L’utilisateur sera notifié.',
        'Staff member deleted successfully' => 'Membre du personnel supprimé avec succès',
        'Staff member added successfully' => 'Membre du personnel ajouté avec succès'
    ];
    $success = $success_map[$success] ?? $success;
}
if (isset($error)) {
    $error_map = [
        'Admin users cannot create Admin or Super Admin accounts' => 'Les administrateurs ne peuvent pas créer de comptes Admin ou Super Admin',
        'Email address already exists' => 'Adresse e-mail déjà enregistrée'
    ];
    $error = $error_map[$error] ?? $error;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion du Personnel - Console EurosBanks</title>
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
                    <i class="fas fa-user-shield me-1"></i>Bienvenue, <strong><?= getAdminName() ?></strong>
                </span>
                <a href="change_password.php" class="btn btn-outline-light btn-sm rounded-pill me-2">
                    <i class="fas fa-key me-1"></i>Modifier Mot de Passe
                </a>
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
                                <i class="fas fa-hand-holding-usd me-2"></i>Gestion des Crédits
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="funds.php">
                                <i class="fas fa-money-bill-wave me-2"></i>Gestion des Fonds
                            </a>
                        </li>
                        <?php if (isSuperAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="database_manager.php">
                                <i class="fas fa-database me-2"></i>Base de Données
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link active" href="staff.php">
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
                            <i class="fas fa-user-tie me-2 text-primary"></i>Gestion du Personnel
                        </h1>
                        <p class="text-muted mb-0">Gérer le personnel administratif et les autorisations</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary d-md-none me-2" onclick="toggleSidebar()" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="sidebar">
                            <i class="fas fa-bars" aria-hidden="true"></i>
                        </button>
                        <button class="btn btn-success btn-sm me-2" data-bs-toggle="modal" data-bs-target="#addStaffModal" aria-label="Ajouter un membre du personnel">
                            <i class="fas fa-plus me-1" aria-hidden="true"></i>Ajouter
                        </button>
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
                        <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($db_error)): ?>
                    <div class="alert alert-danger">Erreur Base de Données : <?= htmlspecialchars($db_error) ?></div>
                <?php endif; ?>
                
                <?php if (isset($staff_error)): ?>
                    <div class="alert alert-warning">Erreur Données Personnel : <?= htmlspecialchars($staff_error) ?></div>
                <?php endif; ?>
                
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card" role="region" aria-labelledby="total-staff-label">
                            <div class="card-body text-center">
                                <h3 class="text-primary" aria-label="<?= $stats['total_staff'] ?> total staff members"><?= $stats['total_staff'] ?></h3>
                                <p class="text-muted mb-0" id="total-staff-label">Personnel Total</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?= $stats['active_staff'] ?></h3>
                                <p class="text-muted mb-0">Personnel Actif</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-info"><?= $stats['admin_staff'] ?></h3>
                                <p class="text-muted mb-0">Administrateurs</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" role="table" aria-label="Staff members list">
                                <thead>
                                    <tr>
                                        <th scope="col">Membre</th>
                                        <th scope="col">Rôle</th>
                                        <th scope="col">Statut</th>
                                        <th scope="col">Dernière Connexion</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($staff_list)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            <i class="fas fa-users fa-2x mb-2"></i><br>
                                            Aucun membre trouvé
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($staff_list as $staff): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($staff['username'] ?? 'N/A') ?></strong><br>
                                            <small><?= htmlspecialchars($staff['email'] ?? 'N/A') ?></small>
                                        </td>
                                        <td>
                                            <?php 
                                            $role = $staff['role'] ?? 'staff';
                                            $role_class = $role === 'super_admin' ? 'bg-danger' : ($role === 'admin' ? 'bg-warning' : 'bg-info');
                                            $role_display = $role === 'super_admin' ? 'Super Admin' : ($role === 'admin' ? 'Admin' : 'Personnel');
                                            ?>
                                            <span class="badge <?= $role_class ?>"><?= $role_display ?></span>
                                        </td>
                                        <td>
                                            <?php 
                                            $status = $staff['status'] ?? 'inactive';
                                            $status_class = $status === 'active' ? 'bg-success' : 'bg-secondary';
                                            ?>
                                            <?php $status_fr = ['active'=>'Actif','inactive'=>'Inactif'][$status] ?? ucfirst($status); ?>
                                            <span class="badge <?= $status_class ?>"><?= $status_fr ?></span>
                                        </td>
                                        <td><?= isset($staff['last_login']) ? date('M j, Y', strtotime($staff['last_login'])) : 'Never' ?></td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                <button class="btn btn-sm btn-primary" onclick="editStaff(<?= $staff['id'] ?>, '<?= htmlspecialchars($staff['username']) ?>', '<?= htmlspecialchars($staff['email']) ?>', '<?= $staff['role'] ?>')" aria-label="Edit <?= htmlspecialchars($staff['username']) ?>">
                                                    <i class="fas fa-edit" aria-hidden="true"></i> <span class="d-none d-md-inline">Modifier</span>
                                                </button>
                                                <button class="btn btn-sm <?= $staff['status'] === 'active' ? 'btn-warning' : 'btn-success' ?>" onclick="toggleStatus(<?= $staff['id'] ?>, '<?= $staff['status'] ?>')" aria-label="<?= $staff['status'] === 'active' ? 'Disable' : 'Enable' ?> <?= htmlspecialchars($staff['username']) ?>">
                                                    <i class="fas fa-<?= $staff['status'] === 'active' ? 'user-slash' : 'user-check' ?>" aria-hidden="true"></i> <span class="d-none d-md-inline"><?= $staff['status'] === 'active' ? 'Désactiver' : 'Activer' ?></span>
                                                </button>
                                                <button class="btn btn-sm btn-danger" onclick="resetPassword(<?= $staff['id'] ?>, '<?= htmlspecialchars($staff['username']) ?>')" aria-label="Reset password for <?= htmlspecialchars($staff['username']) ?>">
                                                    <i class="fas fa-key" aria-hidden="true"></i> <span class="d-none d-md-inline">Réinit.</span>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger" onclick="deleteStaff(<?= $staff['id'] ?>, '<?= htmlspecialchars($staff['username']) ?>')" aria-label="Delete <?= htmlspecialchars($staff['username']) ?>">
                                                    <i class="fas fa-trash" aria-hidden="true"></i> <span class="d-none d-md-inline">Supprimer</span>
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
    
    <!-- Add Staff Modal -->
    <div class="modal fade" id="addStaffModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Ajouter un Membre</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_staff">
                        
                        <div class="mb-3">
                            <label for="staff-full-name" class="form-label">Nom Complet *</label>
                            <input type="text" id="staff-full-name" name="full_name" class="form-control" required aria-describedby="name-help">
                            <div id="name-help" class="form-text">Saisir le nom complet du membre</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Adresse Email *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Mot de Passe *</label>
                            <input type="password" name="password" class="form-control" minlength="6" required>
                            <small class="text-muted">Minimum 6 caractères</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Rôle *</label>
                            <select name="role" class="form-select" required>
                                <option value="">Sélectionner rôle...</option>
                                <?php 
                                $current_role = getCurrentAdminRole();
                                if ($current_role === 'super_admin'): ?>
                                    <option value="super_admin">Super Admin</option>
                                    <option value="admin">Admin</option>
                                <?php elseif ($current_role === 'admin'): ?>
                                    <!-- Admin can only create staff -->
                                <?php endif; ?>
                                <option value="staff">Personnel</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Département</label>
                            <select name="department" class="form-select">
                                <option value="">Sélectionner département...</option>
                                <option value="Customer Service">Service Client</option>
                                <option value="Operations">Opérations</option>
                                <option value="Compliance">Conformité</option>
                                <option value="IT">IT</option>
                                <option value="Management">Direction</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" name="status" class="form-check-input" id="activeStatus" value="active" checked>
                                <label class="form-check-label" for="activeStatus">
                                    Statut Actif
                                </label>
                            </div>
                            <small class="text-muted">Le membre pourra se connecter immédiatement</small>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Le nouveau membre recevra ses identifiants par e-mail.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-success">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Staff Modal -->
    <div class="modal fade" id="deleteStaffModal" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Supprimer Membre</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body text-center">
                        <input type="hidden" name="action" value="delete_staff">
                        <input type="hidden" name="staff_id" id="delete_staff_id">
                        
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle fa-2x mb-2"></i><br>
                            <strong>Avertissement !</strong> Cette action est irréversible.
                        </div>
                        
                        <p>Confirmez la suppression définitive de :</p>
                        <p><strong id="delete_username"></strong></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-danger">Supprimer Définitivement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Reset Password Modal -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-key me-2"></i>Réinitialiser Mot de Passe</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="reset_password">
                        <input type="hidden" name="staff_id" id="reset_staff_id">
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Vous êtes sur le point de réinitialiser le mot de passe de : <strong id="reset_username"></strong>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nouveau Mot de Passe *</label>
                            <input type="password" name="new_password" class="form-control" minlength="6" required>
                            <small class="text-muted">Minimum 6 caractères</small>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            L'utilisateur devra se reconnecter avec ce nouveau mot de passe.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-danger">Réinitialiser</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Staff Modal -->
    <div class="modal fade" id="editStaffModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Modifier Membre</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit_staff">
                        <input type="hidden" name="staff_id" id="edit_staff_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Nom d'utilisateur *</label>
                            <input type="text" name="username" id="edit_username" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Adresse Email *</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Rôle *</label>
                            <select name="role" id="edit_role" class="form-select" required>
                                <?php if (isSuperAdmin()): ?>
                                <option value="super_admin">Super Admin</option>
                                <option value="admin">Admin</option>
                                <?php endif; ?>
                                <option value="staff">Personnel</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Mettre à Jour</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Toggle Status Modal -->
    <div class="modal fade" id="toggleStatusModal" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-cog me-2"></i>Confirmer Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body text-center">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="staff_id" id="toggle_staff_id">
                        <p id="toggle_message"></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-warning" id="toggle_confirm_btn">Confirmer</button>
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
            
            .d-flex.gap-1 {
                gap: 0.25rem !important;
            }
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-close modal on successful form submission
        <?php if (isset($success)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const modals = ['addStaffModal', 'editStaffModal', 'toggleStatusModal', 'resetPasswordModal', 'deleteStaffModal'];
            modals.forEach(modalId => {
                const modal = bootstrap.Modal.getInstance(document.getElementById(modalId));
                if (modal) {
                    modal.hide();
                }
            });
        });
        <?php endif; ?>
        
        // Edit staff function
        function editStaff(id, username, email, role) {
            document.getElementById('edit_staff_id').value = id;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_role').value = role;
            new bootstrap.Modal(document.getElementById('editStaffModal')).show();
        }
        
        // Toggle status function
        function toggleStatus(id, currentStatus) {
            const action = currentStatus === 'active' ? 'désactiver' : 'activer';
            const actionText = currentStatus === 'active' ? 'Désactiver' : 'Activer';
            
            document.getElementById('toggle_staff_id').value = id;
            document.getElementById('toggle_message').textContent = `Voulez-vous vraiment ${action} ce membre ?`;
            document.getElementById('toggle_confirm_btn').textContent = actionText;
            document.getElementById('toggle_confirm_btn').className = `btn ${currentStatus === 'active' ? 'btn-warning' : 'btn-success'}`;
            
            new bootstrap.Modal(document.getElementById('toggleStatusModal')).show();
        }
        
        // Reset password function
        function resetPassword(id, username) {
            document.getElementById('reset_staff_id').value = id;
            document.getElementById('reset_username').textContent = username;
            new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
        }
        
        // Delete staff function
        function deleteStaff(id, username) {
            document.getElementById('delete_staff_id').value = id;
            document.getElementById('delete_username').textContent = username;
            new bootstrap.Modal(document.getElementById('deleteStaffModal')).show();
        }
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.querySelector('input[name="password"]').value;
            const email = document.querySelector('input[name="email"]').value;
            const role = document.querySelector('select[name="role"]').value;
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 6 caractères');
                return;
            }
            
            if (!email.includes('@')) {
                e.preventDefault();
                alert('Veuillez entrer une adresse email valide');
                return;
            }
            
            if (!role) {
                e.preventDefault();
                alert('Veuillez sélectionner un rôle');
                return;
            }
        });
        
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
</body>
</html>
