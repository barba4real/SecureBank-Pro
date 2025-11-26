<?php
require_once '../backend/check_customer_session.php';

$customer_name = $_SESSION['customer_name'] ?? 'Customer';
$account_number = $_SESSION['account_number'] ?? '';
$account_type = $_SESSION['account_type'] ?? '';
$balance = $_SESSION['balance'] ?? '0.00';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SecureBank - Customer Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/customer-dashboard.css">
</head>
<body>
    <!-- Language Selector -->
    <div class="language-selector">
        <div class="dropdown">
            <button class="btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <img src="https://flagcdn.com/w20/gb.png" alt="English" class="me-2"> English
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="../fr/customer-dashboard.php"><img src="https://flagcdn.com/w20/fr.png" alt="Français" class="me-2"> Français</a></li>
                <li><a class="dropdown-item" href="../de/customer-dashboard.php"><img src="https://flagcdn.com/w20/de.png" alt="Deutsch" class="me-2"> Deutsch</a></li>
                <li><a class="dropdown-item" href="../es/customer-dashboard.php"><img src="https://flagcdn.com/w20/es.png" alt="Español" class="me-2"> Español</a></li>
                <li><a class="dropdown-item" href="../it/customer-dashboard.php"><img src="https://flagcdn.com/w20/it.png" alt="Italiano" class="me-2"> Italiano</a></li>
                <li><a class="dropdown-item" href="../pt/customer-dashboard.php"><img src="https://flagcdn.com/w20/pt.png" alt="Português" class="me-2"> Português</a></li>
                <li><a class="dropdown-item" href="../nl/customer-dashboard.php"><img src="https://flagcdn.com/w20/nl.png" alt="Nederlands" class="me-2"> Nederlands</a></li>
                <li><a class="dropdown-item" href="../pl/customer-dashboard.php"><img src="https://flagcdn.com/w20/pl.png" alt="Polski" class="me-2"> Polski</a></li>
                <li><a class="dropdown-item" href="../ru/customer-dashboard.php"><img src="https://flagcdn.com/w20/ru.png" alt="Русский" class="me-2"> Русский</a></li>
                <li><a class="dropdown-item" href="../sv/customer-dashboard.php"><img src="https://flagcdn.com/w20/se.png" alt="Svenska" class="me-2"> Svenska</a></li>
                <li><a class="dropdown-item" href="../el/customer-dashboard.php"><img src="https://flagcdn.com/w20/gr.png" alt="Ελληνικά" class="me-2"> Ελληνικά</a></li>
                <li><a class="dropdown-item" href="../tr/customer-dashboard.php"><img src="https://flagcdn.com/w20/tr.png" alt="Türkçe" class="me-2"> Türkçe</a></li>
                <li><a class="dropdown-item" href="../hr/customer-dashboard.php"><img src="https://flagcdn.com/w20/hr.png" alt="Hrvatski" class="me-2"> Hrvatski</a></li>
            </ul>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block dashboard-sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <img src="../assets/images/logo.png" alt="SecureBank" class="img-fluid mb-2" style="max-height: 40px;">
                        <h6 class="text-white">Customer Portal</h6>
                        <small class="text-white-50"><?= htmlspecialchars($customer_name) ?></small>
                        <br><span class="badge bg-success mt-1"><?= strtoupper($account_type) ?></span>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="#dashboard" data-section="dashboard">
                                <i class="bi bi-house me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#transactions" data-section="transactions">
                                <i class="bi bi-arrow-left-right me-2"></i>Transactions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#transfer" data-section="transfer">
                                <i class="bi bi-send me-2"></i>Transfer Money
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#profile" data-section="profile">
                                <i class="bi bi-person me-2"></i>Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#security" data-section="security">
                                <i class="bi bi-shield-lock me-2"></i>Bezpieczeństwo
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link text-danger" href="../backend/customer_logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <!-- Header -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2" id="page-title">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <span class="badge bg-primary fs-6">Account: <?= htmlspecialchars($account_number) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Dashboard Section -->
                <div id="dashboard" class="dashboard-section">
                    <div class="row g-4 mb-4">
                        <div class="col-md-8">
                            <div class="card balance-card">
                                <div class="card-body">
                                    <h5 class="card-title">Account Balance</h5>
                                    <h2 class="mb-0">€<?= number_format($balance, 2) ?></h2>
                                    <small class="opacity-75">Available Balance</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card account-card">
                                <div class="card-body text-center">
                                    <i class="bi bi-credit-card text-primary" style="font-size: 2rem;"></i>
                                    <h6 class="mt-2"><?= ucfirst($account_type) ?> Account</h6>
                                    <small class="text-muted">Active</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Recent Transactions</h5>
                                    <button class="btn btn-sm btn-outline-primary" onclick="showSection('transactions')">View All</button>
                                </div>
                                <div class="card-body">
                                    <div id="recentTransactions">
                                        <div class="text-center py-4">
                                            <div class="spinner-border text-primary" role="status">
                                                <span class="visually-hidden">Loading...</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Quick Actions</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-primary" onclick="showSection('transfer')">
                                            <i class="bi bi-send me-2"></i>Transfer Money
                                        </button>
                                        <button class="btn btn-success" onclick="showSection('transactions')">
                                            <i class="bi bi-list me-2"></i>View Transactions
                                        </button>
                                        <button class="btn btn-info" onclick="showSection('profile')">
                                            <i class="bi bi-person me-2"></i>Update Profile
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Transactions Section -->
                <div id="transactions" class="dashboard-section d-none">
                    <h3 class="mb-4">Transaction History</h3>
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Description</th>
                                            <th>Type</th>
                                            <th>Amount</th>
                                            <th>Balance</th>
                                        </tr>
                                    </thead>
                                    <tbody id="transactionTableBody">
                                        <tr>
                                            <td colspan="5" class="text-center">Loading transactions...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Transfer Section -->
                <div id="transfer" class="dashboard-section d-none">
                    <h3 class="mb-4">Transfer Money</h3>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-body">
                                    <form id="transferForm">
                                        <div class="mb-3">
                                            <label class="form-label">Transfer Type</label>
                                            <select class="form-select" name="transfer_type" required>
                                                <option value="">Select Transfer Type</option>
                                                <option value="internal">Internal Transfer</option>
                                                <option value="external">External Transfer</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Recipient Account</label>
                                            <input type="text" class="form-control" name="recipient_account" placeholder="Enter account number" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Amount (€)</label>
                                            <input type="number" class="form-control" name="amount" step="0.01" min="0.01" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Description</label>
                                            <input type="text" class="form-control" name="description" placeholder="Transfer description">
                                        </div>
                                        <button type="submit" class="btn btn-primary">Transfer Money</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Profile Section -->
                <div id="profile" class="dashboard-section d-none">
                    <h3 class="mb-4">Profile Management</h3>
                    <div class="row g-4">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Osobiste Information</h5>
                                </div>
                                <div class="card-body">
                                    <div id="profileData">
                                        <div class="text-center py-4">
                                            <div class="spinner-border text-primary" role="status"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Document Upload</h5>
                                </div>
                                <div class="card-body">
                                    <form id="documentUploadForm" enctype="multipart/form-data">
                                        <div class="mb-3">
                                            <select class="form-select" name="document_type" required>
                                                <option value="">Select Document Type</option>
                                                <option value="id">ID Document</option>
                                                <option value="proof_address">Proof of Address</option>
                                                <option value="income">Income Statement</option>
                                                <option value="other">Other</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <input type="file" class="form-control" name="document" accept=".jpg,.jpeg,.png,.pdf" required>
                                            <small class="text-muted">Max 5MB. JPG, PNG, PDF only.</small>
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100">Upload Document</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bezpieczeństwo Section -->
                <div id="security" class="dashboard-section d-none">
                    <h3 class="mb-4">Bezpieczeństwo Settings</h3>
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Two-Factor Authentication</h5>
                                </div>
                                <div class="card-body">
                                    <div id="twoFactorStatus">
                                        <div class="text-center py-3">
                                            <div class="spinner-border text-primary" role="status"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Change Password</h5>
                                </div>
                                <div class="card-body">
                                    <form id="changePasswordForm">
                                        <div class="mb-3">
                                            <input type="password" class="form-control" name="current_password" placeholder="Current Password" required>
                                        </div>
                                        <div class="mb-3">
                                            <input type="password" class="form-control" name="new_password" placeholder="New Password" required>
                                        </div>
                                        <div class="mb-3">
                                            <input type="password" class="form-control" name="confirm_password" placeholder="Confirm Password" required>
                                        </div>
                                        <button type="submit" class="btn btn-warning w-100">Change Password</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Change PIN</h5>
                                </div>
                                <div class="card-body">
                                    <form id="changePinForm">
                                        <div class="mb-3">
                                            <input type="password" class="form-control" name="current_pin" placeholder="Current PIN" maxlength="8" required>
                                        </div>
                                        <div class="mb-3">
                                            <input type="password" class="form-control" name="new_pin" placeholder="New PIN" maxlength="8" required>
                                        </div>
                                        <div class="mb-3">
                                            <input type="password" class="form-control" name="confirm_pin" placeholder="Confirm PIN" maxlength="8" required>
                                        </div>
                                        <button type="submit" class="btn btn-warning w-100">Change PIN</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/customer-dashboard.js"></script>
    <script src="../secured/js/floating-language-widget.js"></script>
</body>
</html>