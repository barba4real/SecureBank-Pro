<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

// Ensure users table has required columns
try {
    $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS account_type VARCHAR(50) DEFAULT 'savings'");
    $conn->query("ALTER TABLE user_kyc_profiles ADD COLUMN IF NOT EXISTS preferred_name VARCHAR(100)");
    $conn->query("ALTER TABLE user_kyc_profiles ADD COLUMN IF NOT EXISTS risk_tolerance VARCHAR(20)");
    $conn->query("ALTER TABLE user_kyc_profiles ADD COLUMN IF NOT EXISTS net_worth DECIMAL(15,2)");
    $conn->query("ALTER TABLE user_kyc_profiles ADD COLUMN IF NOT EXISTS investment_experience VARCHAR(20)");
} catch (Exception $e) {
    // Columns may already exist
}

if ($_POST) {
    try {
        $user_id = 'USR' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
        $full_name = $_POST['full_name'];
        $email = $_POST['email'];
        $passcode = password_hash($_POST['passcode'], PASSWORD_DEFAULT);
        $email_verified = isset($_POST['email_verified']) ? 1 : 0;
        $status = 'pending'; // All accounts start as pending until KYC approval
        $account_type = $_POST['account_type'];
        
        // Insert user
        $conn->query("INSERT INTO users (user_id, full_name, email, password_hash, email_verified, status, account_type, created_at) 
                     VALUES ('$user_id', '$full_name', '$email', '$passcode', $email_verified, '$status', '$account_type', NOW())");
        
        // Insert profile
        $mobile_number = $_POST['mobile_number'];
        $date_of_birth = $_POST['date_of_birth'];
        $address = $_POST['address'];
        $city = $_POST['city'];
        $country = $_POST['country'];
        $employment_status = $_POST['employment_status'];
        $monthly_income = $_POST['monthly_income'];
        
        $conn->query("INSERT INTO user_profiles (user_id, mobile_number, date_of_birth, address, city, country, employment_status, monthly_income, created_at) 
                     VALUES ('$user_id', '$mobile_number', '$date_of_birth', '$address', '$city', '$country', '$employment_status', '$monthly_income', NOW())");
        
        // Insert KYC profile
        $kyc_status = $_POST['kyc_status'] ?? 'incomplete';
        $preferred_name = $_POST['preferred_name'];
        $risk_tolerance = $_POST['risk_tolerance'];
        $net_worth = $_POST['net_worth'];
        $investment_experience = $_POST['investment_experience'];
        $sanctions_check = isset($_POST['sanctions_check']) ? 1 : 0;
        $source_of_wealth = isset($_POST['source_of_wealth']) ? 1 : 0;
        $beneficial_ownership = isset($_POST['beneficial_ownership']) ? 1 : 0;
        
        $conn->query("INSERT INTO user_kyc_profiles (user_id, status, preferred_name, risk_tolerance, net_worth, investment_experience, sanctions_check, source_of_wealth, beneficial_ownership, created_at, updated_at) 
                     VALUES ('$user_id', '$kyc_status', '$preferred_name', '$risk_tolerance', '$net_worth', '$investment_experience', $sanctions_check, $source_of_wealth, $beneficial_ownership, NOW(), NOW())");
        
        $success = "Customer created successfully with ID: $user_id";
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Customer - EurosBanks Console</title>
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
                <a href="customers.php" class="btn btn-outline-light btn-sm rounded-pill me-2">
                    <i class="fas fa-arrow-left me-1"></i>Back to Customers
                </a>
                <span class="navbar-text me-3">
                    <i class="fas fa-user-shield me-1"></i>Welcome, <strong><?= htmlspecialchars(getAdminName(), ENT_QUOTES, 'UTF-8') ?></strong>
                </span>
                <button type="button" class="btn btn-outline-light btn-sm rounded-pill me-2" onclick="openChangePasswordModal()">
                    <i class="fas fa-key me-1"></i>Change Password
                </button>
                <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-2 d-md-block sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="customers.php">
                                <i class="fas fa-users me-2"></i>Customers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="transactions.php">
                                <i class="fas fa-exchange-alt me-2"></i>Transactions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="kyc_management.php">
                                <i class="fas fa-id-card me-2"></i>KYC Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="document_management.php">
                                <i class="fas fa-file-alt me-2"></i>Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="loans.php">
                                <i class="fas fa-hand-holding-usd me-2"></i>Loan Applications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="funds.php">
                                <i class="fas fa-money-bill-wave me-2"></i>Fund Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="token_logs.php">
                                <i class="fas fa-key me-2"></i>Token Logs
                            </a>
                        </li>
                        <?php if (isSuperAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="database_manager.php">
                                <i class="fas fa-database me-2"></i>Database Manager
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="staff.php">
                                <i class="fas fa-user-tie me-2"></i>Staff Management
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
                            <i class="fas fa-user-plus me-2 text-primary"></i>Add New Customer
                        </h1>
                        <p class="text-muted mb-0">Create a new customer account with profile information</p>
                    </div>
                </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?= $success ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <i class="fas fa-user me-2"></i>Basic Info
                            </div>
                            <div class="card-body">
                                <div class="mb-2">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" name="full_name" class="form-control form-control-sm" required>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="email" class="form-control form-control-sm" required>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Passcode (8 digits) *</label>
                                    <div class="input-group">
                                        <input type="text" name="passcode" class="form-control form-control-sm" pattern="[0-9]{8}" maxlength="8" required>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="generatePasscode()">Generate</button>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Account Type *</label>
                                    <select name="account_type" class="form-select form-select-sm" required>
                                        <option value="">Select Type</option>
                                        <option value="savings">Savings Account</option>
                                        <option value="checking">Checking Account</option>
                                        <option value="business">Business Account</option>
                                        <option value="premium">Premium Account</option>
                                        <option value="investment">Investment Account</option>
                                    </select>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-check">
                                            <input type="checkbox" name="email_verified" class="form-check-input">
                                            <label class="form-check-label">Email Verified</label>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <select name="status" class="form-select form-select-sm" disabled>
                                            <option value="pending" selected>Pending (KYC Required)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <i class="fas fa-address-card me-2"></i>Profile
                            </div>
                            <div class="card-body">
                                <div class="mb-2">
                                    <label class="form-label">Mobile Number</label>
                                    <input type="text" name="mobile_number" class="form-control form-control-sm">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Date of Birth</label>
                                    <div class="input-group">
                                        <input type="date" name="date_of_birth" class="form-control form-control-sm datepicker-field" id="dateOfBirth">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="openDatePicker()">
                                            <i class="fas fa-calendar-alt"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Address</label>
                                    <input type="text" name="address" class="form-control form-control-sm">
                                </div>
                                <div class="row">
                                    <div class="col-6 mb-2">
                                        <label class="form-label">City</label>
                                        <input type="text" name="city" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-6 mb-2">
                                        <label class="form-label">Country</label>
                                        <input type="text" name="country" class="form-control form-control-sm">
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Employment</label>
                                    <select name="employment_status" class="form-select form-select-sm">
                                        <option value="">Select</option>
                                        <option value="employed">Employed</option>
                                        <option value="self_employed">Self Employed</option>
                                        <option value="unemployed">Unemployed</option>
                                        <option value="student">Student</option>
                                        <option value="retired">Retired</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Monthly Income</label>
                                    <input type="number" name="monthly_income" class="form-control form-control-sm" step="0.01">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <i class="fas fa-id-card me-2"></i>KYC Profile
                            </div>
                            <div class="card-body">
                                <div class="mb-2">
                                    <label class="form-label">Preferred Name</label>
                                    <input type="text" name="preferred_name" class="form-control form-control-sm">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Risk Tolerance</label>
                                    <select name="risk_tolerance" class="form-select form-select-sm">
                                        <option value="">Select</option>
                                        <option value="low">Low</option>
                                        <option value="medium">Medium</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Net Worth</label>
                                    <input type="number" name="net_worth" class="form-control form-control-sm" step="0.01">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Investment Experience</label>
                                    <select name="investment_experience" class="form-select form-select-sm">
                                        <option value="">Select</option>
                                        <option value="beginner">Beginner</option>
                                        <option value="intermediate">Intermediate</option>
                                        <option value="advanced">Advanced</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">KYC Status</label>
                                    <select name="kyc_status" class="form-select form-select-sm">
                                        <option value="incomplete">Incomplete</option>
                                        <option value="pending_review">Pending Review</option>
                                        <option value="approved">Approved</option>
                                        <option value="rejected">Rejected</option>
                                    </select>
                                </div>
                                <div class="row">
                                    <div class="col-4">
                                        <div class="form-check form-check-sm">
                                            <input type="checkbox" name="sanctions_check" class="form-check-input">
                                            <label class="form-check-label small">Sanctions</label>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="form-check form-check-sm">
                                            <input type="checkbox" name="source_of_wealth" class="form-check-input">
                                            <label class="form-check-label small">Wealth</label>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="form-check form-check-sm">
                                            <input type="checkbox" name="beneficial_ownership" class="form-check-input">
                                            <label class="form-check-label small">Ownership</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-user-plus me-2"></i>Create Customer Account
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            </main>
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
            margin-bottom: 1.5rem;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(31, 38, 135, 0.5);
        }
        
        .card-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.18);
            font-weight: 600;
            color: #2d3748;
            border-radius: 25px 25px 0 0 !important;
            padding: 1rem 1.5rem;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .form-control, .form-select {
            border-radius: 15px;
            border: 2px solid rgba(102, 126, 234, 0.2);
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn {
            border-radius: 15px;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 0.5rem 1.5rem;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        
        .form-label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 0.5rem;
        }
        
        .form-check-label {
            font-weight: 500;
        }
        
        .datepicker-field {
            cursor: pointer;
        }
        
        .datepicker-field::-webkit-calendar-picker-indicator {
            cursor: pointer;
            opacity: 0;
            position: absolute;
            right: 0;
            top: 0;
            width: 100%;
            height: 100%;
        }
        
        .input-group .datepicker-field {
            position: relative;
        }
    </style>
    <script>
        function generatePasscode() {
            const passcode = Math.floor(10000000 + Math.random() * 90000000);
            document.querySelector('input[name="passcode"]').value = passcode;
        }
        
        function openDatePicker() {
            document.getElementById('dateOfBirth').showPicker();
        }
        
        // Make entire date field clickable
        document.addEventListener('DOMContentLoaded', function() {
            const dateField = document.getElementById('dateOfBirth');
            
            // Click anywhere on the field to open datepicker
            dateField.addEventListener('click', function() {
                this.showPicker();
            });
            
            // Focus on field to open datepicker
            dateField.addEventListener('focus', function() {
                this.showPicker();
            });
        });
    </script>
</body>
</html>
<?php
require_once __DIR__ . '/includes/change_password_modal.php';
if (function_exists('renderChangePasswordModal')) { renderChangePasswordModal(); }
?>
