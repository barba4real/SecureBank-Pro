<?php
if (!defined('AUTH_CHECK')) {
    die('Access denied - include admin_header.php first');
}
?>
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                                <i class="bi bi-house-door me-2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'customers.php' ? 'active' : '' ?>" href="customers.php">
                                <i class="bi bi-people me-2"></i> Customer Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'transactions.php' ? 'active' : '' ?>" href="transactions.php">
                                <i class="bi bi-credit-card me-2"></i> Transactions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'card_management.php' ? 'active' : '' ?>" href="card_management.php">
                                <i class="bi bi-credit-card-2-front me-2"></i> Card Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos(basename($_SERVER['PHP_SELF']), 'transfer') !== false ? 'active' : '' ?>" href="get_pending_approvals.php">
                                <i class="bi bi-clock-history me-2"></i> Pending Approvals
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'applications.php' ? 'active' : '' ?>" href="applications.php">
                                <i class="bi bi-file-text me-2"></i> Applications
                            </a>
                        </li>
                    </ul>

                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                        <span>Financial Management</span>
                    </h6>
                    <ul class="nav flex-column mb-2">
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'funds.php' ? 'active' : '' ?>" href="funds.php">
                                <i class="bi bi-bank me-2"></i> Bank Funds
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'fund_reserves.php' ? 'active' : '' ?>" href="fund_reserves.php">
                                <i class="bi bi-safe me-2"></i> Fund Reserves
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'loans.php' ? 'active' : '' ?>" href="loans.php">
                                <i class="bi bi-cash-coin me-2"></i> Loans
                            </a>
                        </li>
                    </ul>

                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                        <span>Security & Monitoring</span>
                    </h6>
                    <ul class="nav flex-column mb-2">
                        <li class="nav-item">
                            <a class="nav-link <?= strpos(basename($_SERVER['PHP_SELF']), 'token') !== false ? 'active' : '' ?>" href="scan_all_tokens.php">
                                <i class="bi bi-shield-check me-2"></i> Token Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'audit_logs.php' ? 'active' : '' ?>" href="audit_logs.php">
                                <i class="bi bi-journal-text me-2"></i> Audit Logs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'activity_logs.php' ? 'active' : '' ?>" href="activity_logs.php">
                                <i class="bi bi-activity me-2"></i> Activity Logs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'system_alerts.php' ? 'active' : '' ?>" href="system_alerts.php">
                                <i class="bi bi-exclamation-triangle me-2"></i> System Alerts
                            </a>
                        </li>
                    </ul>

                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                        <span>System Configuration</span>
                    </h6>
                    <ul class="nav flex-column mb-2">
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'system_settings.php' ? 'active' : '' ?>" href="system_settings.php">
                                <i class="bi bi-sliders me-2"></i> System Settings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'sms_api_settings.php' ? 'active' : '' ?>" href="sms_api_settings.php">
                                <i class="bi bi-chat-dots me-2"></i> SMS Settings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'staff.php' ? 'active' : '' ?>" href="staff.php">
                                <i class="bi bi-person-badge me-2"></i> Staff Management
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content Area -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">