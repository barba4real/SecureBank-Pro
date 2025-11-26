<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';

$step = intval($_GET['step'] ?? 1);
$account_type = $_GET['type'] ?? '';
$error = '';
$success = '';

// Account type configurations
$account_types = [
    'personal' => [
        'name' => 'Personnel Account',
        'description' => 'For individual banking needs',
        'min_age' => 18,
        'requirements' => ['ID Document', 'Proof of Address', 'Income Verification']
    ],
    'joint' => [
        'name' => 'Joint Account',
        'description' => 'Shared account for couples or family',
        'min_age' => 18,
        'requirements' => ['Both ID Documents', 'Proof of Address', 'Relationship Proof']
    ],
    'business' => [
        'name' => 'Entreprise Account',
        'description' => 'For small to medium businesses',
        'min_age' => 18,
        'requirements' => ['Entreprise Registration', 'Tax ID', 'Entreprise Address']
    ],
    'corporate' => [
        'name' => 'Corporate Account',
        'description' => 'For large corporations and enterprises',
        'min_age' => 18,
        'requirements' => ['Corporate Documents', 'Board Resolution', 'Financial Statements']
    ],
    'teen' => [
        'name' => 'Teen Account',
        'description' => 'For teenagers with parental supervision',
        'min_age' => 13,
        'requirements' => ['Teen ID', 'Parent/Guardian ID', 'Parental Consent']
    ],
    'student' => [
        'name' => 'Student Account',
        'description' => 'Special account for students',
        'min_age' => 16,
        'requirements' => ['Student ID', 'School Enrollment', 'ID Document']
    ]
];

// Handle form submission
if ($_POST && $step == 2) {
    $responses = $_POST;
    $account_type = $responses['account_type'];
    
    // Validate responses based on account type
    $valid = true;
    $validation_errors = [];
    
    // Age validation (calculate from date of birth)
    if (isset($responses['date_of_birth'])) {
        $dob = new DateTime($responses['date_of_birth']);
        $today = new DateTime();
        $age = $today->diff($dob)->y;
        if ($age < $account_types[$account_type]['min_age']) {
            $validation_errors[] = "Minimum age for {$account_types[$account_type]['name']} is {$account_types[$account_type]['min_age']}";
            $valid = false;
        }
    }
    
    // Entreprise-specific validations
    if ($account_type === 'business' || $account_type === 'corporate') {
        if (empty($responses['business_name']) || empty($responses['business_type'])) {
            $validation_errors[] = "Entreprise information is required";
            $valid = false;
        }
    }
    
    // Teen-specific validations
    if ($account_type === 'teen') {
        if (empty($responses['parent_name']) || empty($responses['parent_consent'])) {
            $validation_errors[] = "Parental information and consent required";
            $valid = false;
        }
    }
    
    if ($valid) {
        try {
            // Store questionnaire data in database
            $stmt = $conn->prepare("INSERT INTO account_applications (account_type, application_data, ip_address, created_at) VALUES (?, ?, ?, NOW())");
            $application_data = json_encode($responses);
            $stmt->bind_param('sss', $account_type, $application_data, $_SERVER['REMOTE_ADDR']);
            $stmt->execute();
            $application_id = $conn->insert_id;
            
            // Store in session for registration
            $_SESSION['questionnaire_data'] = $responses;
            $_SESSION['application_id'] = $application_id;
            
            header('Location: register.php?questionnaire=completed&type=' . urlencode($account_type) . '&app_id=' . $application_id);
            exit;
        } catch (Exception $e) {
            $error = 'Failed to save application. Please try again.';
            error_log('Questionnaire save error: ' . $e->getMessage());
        }
    } else {
        $error = implode(', ', $validation_errors);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Questionnaire - SecureBank</title>
    <link rel="apple-touch-icon" sizes="180x180" href="../../assets/favicon_io/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../../assets/favicon_io/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../../assets/favicon_io/favicon-16x16.png">
    <link rel="manifest" href="../../assets/favicon_io/site.webmanifest">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .questionnaire-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .questionnaire-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 800px;
            width: 100%;
        }
        .questionnaire-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .account-type-card {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        .account-type-card:hover {
            border-color: #667eea;
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.2);
        }
        .account-type-card.selected {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.1);
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
        }
        .btn-continue {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 15px 30px;
            font-weight: 600;
            border-radius: 15px;
            color: white;
        }
        .progress-bar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll("form").forEach(f=>{f.setAttribute("novalidate","novalidate");f.noValidate=true;});});</script>
</head>
<body>
    <div class="questionnaire-container">
        <div class="questionnaire-card">
            <div class="questionnaire-header">
                <i class="fas fa-clipboard-list fa-3x mb-3"></i>
                <h3>Account Opening Questionnaire</h3>
                <p>Aide us find the perfect account for you</p>
                <div class="progress mt-3">
                    <div class="progress-bar" style="width: <?= ($step / 2) * 100 ?>%"></div>
                </div>
            </div>
            
            <div class="p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($step == 1): ?>
                    <!-- Redirect to account types page -->
                    <script>
                        window.location.href = 'account_types.php';
                    </script>
                    <div class="text-center">
                        <p>Redirecting to account selection...</p>
                        <a href="account_types.php" class="btn btn-primary">Continue</a>
                    </div>
                    
                <?php elseif ($step == 2 && isset($account_types[$account_type])): ?>
                    <!-- Step 2: Personnel Account Questionnaire -->
                    <h4 class="mb-4">Personnel Demande de Compte</h4>
                    
                    <form method="POST" novalidate>
                        <input type="hidden" name="account_type" value="<?= Security::sanitizeOutput($account_type) ?>">
                        <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                        
                        <!-- 1. Informations Personnelles -->
                        <h5 class="text-primary mb-3">1. Informations Personnelles</h5>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Prénom *</label>
                                    <input type="text" name="first_name" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Middle Name</label>
                                    <input type="text" name="middle_name" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Nom *</label>
                                    <input type="text" name="last_name" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Gender *</label>
                                    <select name="gender" class="form-select" required>
                                        <option value="">Sélectionner gender</option>
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                        <option value="other">Other</option>
                                        <option value="prefer_not_to_say">Prefer not to say</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Date de Naissance *</label>
                                    <input type="date" name="date_of_birth" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Place of Birth *</label>
                                    <input type="text" name="place_of_birth" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nationality *</label>
                                    <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Country of Tax Residence *</label>
                                    <input type="text" name="tax_residence" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Tax Identification Number (TIN) *</label>
                                    <input type="text" name="tin" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Marital Status *</label>
                            <select name="marital_status" class="form-select" required>
                                <option value="">Sélectionner status</option>
                                <option value="single">Single</option>
                                <option value="married">Married</option>
                                <option value="divorced">Divorced</option>
                                <option value="widowed">Widowed</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <!-- 2. Contact Details -->
                        <h5 class="text-primary mb-3 mt-4">2. Contact Details</h5>
                        <div class="mb-3">
                            <label class="form-label">Residential Address *</label>
                            <textarea name="residential_address" class="form-control" rows="2" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Postal Code *</label>
                                    <input type="text" name="postal_code" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">City *</label>
                                    <input type="text" name="city" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Country *</label>
                                    <input type="text" name="country" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Numéro de Téléphone (Mobile) *</label>
                                    <input type="tel" name="phone_number" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Adresse E-mail *</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <!-- 3. Employment & Income -->
                        <h5 class="text-primary mb-3 mt-4">3. Employment & Income Information</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Employment Status *</label>
                                    <select name="employment_status" class="form-select" required>
                                        <option value="">Sélectionner status</option>
                                        <option value="employed">Employed</option>
                                        <option value="self_employed">Self-Employed</option>
                                        <option value="unemployed">Unemployed</option>
                                        <option value="retired">Retired</option>
                                        <option value="student">Student</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Monthly Net Income (€) *</label>
                                    <input type="number" name="monthly_income" class="form-control" required min="0" step="0.01">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Source(s) of Funds *</label>
                            <select name="source_of_funds" class="form-select" required>
                                <option value="">Sélectionner source</option>
                                <option value="salary">Salary</option>
                                <option value="pension">Pension</option>
                                <option value="investments">Investments</option>
                                <option value="business">Entreprise</option>
                                <option value="family">Family</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <!-- 4. Financial Profile -->
                        <h5 class="text-primary mb-3 mt-4">4. Financial Profile & Account Usage</h5>
                        <div class="mb-3">
                            <label class="form-label">Purpose of the Account *</label>
                            <select name="account_purpose" class="form-select" required>
                                <option value="">Sélectionner purpose</option>
                                <option value="salary_deposit">Salary deposit</option>
                                <option value="savings">Savings</option>
                                <option value="daily_expenses">Daily expenses</option>
                                <option value="international_transfers">International transfers</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Expected Monthly Deposits (€)</label>
                                    <input type="number" name="expected_deposits" class="form-control" min="0" step="0.01">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Expected Monthly Withdrawals (€)</label>
                                    <input type="number" name="expected_withdrawals" class="form-control" min="0" step="0.01">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Do you intend to send funds outside the EU/EEA? *</label>
                            <select name="send_outside_eu" class="form-select" required>
                                <option value="">Sélectionner option</option>
                                <option value="yes">Yes</option>
                                <option value="no">No</option>
                            </select>
                        </div>
                        
                        <!-- 5. PEP & AML Check -->
                        <h5 class="text-primary mb-3 mt-4">5. Politically Exposed Person (PEP) & AML Check</h5>
                        <div class="mb-3">
                            <label class="form-label">Are you or any immediate family member a Politically Exposed Person (PEP)? *</label>
                            <select name="is_pep" class="form-select" required>
                                <option value="">Sélectionner option</option>
                                <option value="yes">Yes</option>
                                <option value="no">No</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Have you ever been convicted of a financial crime? *</label>
                            <select name="financial_crime" class="form-select" required>
                                <option value="">Sélectionner option</option>
                                <option value="yes">Yes</option>
                                <option value="no">No</option>
                            </select>
                        </div>
                        
                        <!-- 6. Banking Preferences -->
                        <h5 class="text-primary mb-3 mt-4">6. Online Banking Preferences</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Preferred Account Currency *</label>
                                    <select name="currency" class="form-select" required>
                                        <option value="">Sélectionner currency</option>
                                        <option value="EUR">EUR</option>
                                        <option value="GBP">GBP</option>
                                        <option value="USD">USD</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Would you like a Debit Card? *</label>
                                    <select name="debit_card" class="form-select" required>
                                        <option value="">Sélectionner option</option>
                                        <option value="yes">Yes</option>
                                        <option value="no">No</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- 7. Legal Declarations -->
                        <h5 class="text-primary mb-3 mt-4">7. Regulatory & Legal Declarations</h5>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="declaration_accuracy" required>
                                <label class="form-check-label">
                                    I declare that all information provided is true and accurate to the best of my knowledge. *
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="terms_conditions" required>
                                <label class="form-check-label">
                                    I understand and accept the bank's Terms and Conditions, Data Protection Notice, and AML policy. *
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="personal_use" required>
                                <label class="form-check-label">
                                    I confirm this account is for personal use only. *
                                </label>
                            </div>
                        </div>
                        
                        <!-- 8. Document Télécharger -->
                        <h5 class="text-primary mb-3 mt-4">8. Document Télécharger</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Télécharger Government-issued ID *</label>
                                    <input type="file" name="id_document" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Télécharger Proof of Address *</label>
                                    <input type="file" name="proof_address" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Submission Checklist -->
                        <div class="card bg-light mt-4">
                            <div class="card-header">
                                <h5 class="mb-0">Submission Checklist</h5>
                            </div>
                            <div class="card-body">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="check_identity" required>
                                    <label class="form-check-label" for="check_identity">
                                        ✓ Proof of Identity Téléchargered
                                    </label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="check_address" required>
                                    <label class="form-check-label" for="check_address">
                                        ✓ Proof of Address Téléchargered
                                    </label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="check_income" required>
                                    <label class="form-check-label" for="check_income">
                                        ✓ Income Source Declared
                                    </label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="check_declaration" required>
                                    <label class="form-check-label" for="check_declaration">
                                        ✓ Signed Declaration
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="check_mandatory" required>
                                    <label class="form-check-label" for="check_mandatory">
                                        ✓ All Mandatory Fields Completed
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="account_types.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Account Types
                            </a>
                            <button type="submit" class="btn btn-continue">
                                Soumettre Application <i class="fas fa-arrow-right ms-2"></i>
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="../js/floating-language-widget.js"></script>
    <script src="../js/secure-badge.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        populateCountryDropdowns();
    });
    </script>
</body>
</html>
