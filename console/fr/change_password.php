<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

$error = '';
$success = '';

if ($_POST) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'Tous les champs sont obligatoires';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Les mots de passe ne correspondent pas';
    } elseif (strlen($new_password) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères';
    } else {
        try {
            $stmt = $conn->prepare("SELECT password_hash FROM admin_users WHERE id = ?");
            $stmt->bind_param('i', $_SESSION['admin_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            
            if (password_verify($current_password, $user['password_hash'])) {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
                $stmt->bind_param('si', $new_hash, $_SESSION['admin_id']);
                $stmt->execute();
                
                // Log password change
                logSessionEvent('password_change', $_SESSION['admin_id'], $_SESSION['admin_username']);
                
                $success = 'Mot de passe modifié avec succès';
            } else {
                $error = 'Mot de passe actuel incorrect';
            }
        } catch (Exception $e) {
            $error = 'Échec de la modification du mot de passe';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modification du Mot de Passe - Console EurosBanks</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="modal fade" id="changePasswordModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modification du Mot de Passe</h5>
                    <button type="button" class="btn-close" onclick="window.location.href='dashboard.php'"></button>
                </div>
                <div class="modal-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Mot de Passe Actuel</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nouveau Mot de Passe</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirmer le Nouveau Mot de Passe</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-primary">Modifier le Mot de Passe</button>
                            <button type="button" class="btn btn-secondary" onclick="window.location.href='dashboard.php'">Annuler</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var modal = new bootstrap.Modal(document.getElementById('changePasswordModal'));
            modal.show();
        });
    </script>
    <script src="../../js/floating-language-widget.js"></script>
</body>
</html>