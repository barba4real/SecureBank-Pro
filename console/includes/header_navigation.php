<?php
// Header Navigation Component with Language Support
$current_lang = basename(dirname($_SERVER['PHP_SELF']));
$is_french = ($current_lang === 'fr');
?>

<nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); box-shadow: 0 2px 4px rgba(0,0,0,.1);">
    <div class="container-fluid">
        <span class="navbar-brand fw-bold">
            <i class="fas fa-university me-2"></i>EurosBanks Console
        </span>
        <div class="navbar-nav ms-auto d-flex align-items-center">
            <span class="navbar-text me-3">
                <i class="fas fa-user-shield me-1"></i><?= $is_french ? 'Bienvenue' : 'Welcome' ?>, <strong><?= getAdminName() ?></strong>
            </span>
            
            <!-- Change Password Button (modal trigger) -->
            <button type="button" onclick="openChangePasswordModal()" class="btn btn-outline-light btn-sm rounded-pill me-2" title="<?= $is_french ? 'Changer le mot de passe' : 'Change Password' ?>">
                <i class="fas fa-key me-1"></i><?= $is_french ? 'Changer le mot de passe' : 'Change Password' ?>
            </button>
            
            <!-- Logout Button -->
            <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill ms-2" title="<?= $is_french ? 'Déconnexion' : 'Logout' ?>">
                <i class="fas fa-sign-out-alt me-1"></i><?= $is_french ? 'Déconnexion' : 'Logout' ?>
            </a>
        </div>
    </div>
</nav>
