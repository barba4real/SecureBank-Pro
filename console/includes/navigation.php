<?php
// Shared Navigation Component
?>
<nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); box-shadow: 0 2px 4px rgba(0,0,0,.1);">
    <div class="container-fluid">
        <span class="navbar-brand fw-bold">
            <i class="fas fa-university me-2"></i>EurosBanks Console
        </span>
        <div class="navbar-nav ms-auto">
            <span class="navbar-text me-3">
                <i class="fas fa-user-shield me-1"></i>Welcome, <strong><?= getAdminName() ?></strong>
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
        <nav class="col-md-2 d-md-block sidebar" role="navigation" aria-label="Main navigation">
            <div class="position-sticky pt-3">
                <?php include 'includes/language_widget.php'; ?>
                <ul class="nav flex-column" role="menubar">
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'customers.php' ? 'active' : '' ?>" href="customers.php">
                            <i class="fas fa-users me-2"></i>Customers
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'transactions.php' ? 'active' : '' ?>" href="transactions.php">
                            <i class="fas fa-exchange-alt me-2"></i>Transactions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'kyc_management.php' ? 'active' : '' ?>" href="kyc_management.php">
                            <i class="fas fa-id-card me-2"></i>KYC Management
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'document_management.php' ? 'active' : '' ?>" href="document_management.php">
                            <i class="fas fa-file-alt me-2"></i>Documents
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'loans.php' ? 'active' : '' ?>" href="loans.php">
                            <i class="fas fa-hand-holding-usd me-2"></i>Loans
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'funds.php' ? 'active' : '' ?>" href="funds.php">
                            <i class="fas fa-money-bill-wave me-2"></i>Fund Management
                        </a>
                    </li>
                    <?php if (isSuperAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'bank_liquidity.php' ? 'active' : '' ?>" href="bank_liquidity.php">
                            <i class="fas fa-vault me-2"></i>Bank Liquidity
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'fund_reserves.php' ? 'active' : '' ?>" href="fund_reserves.php">
                            <i class="fas fa-shield-alt me-2"></i>Fund Reserves
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'database_manager.php' ? 'active' : '' ?>" href="database_manager.php">
                            <i class="fas fa-database me-2"></i>Database Manager
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'staff.php' ? 'active' : '' ?>" href="staff.php">
                            <i class="fas fa-user-tie me-2"></i>Staff Management
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
