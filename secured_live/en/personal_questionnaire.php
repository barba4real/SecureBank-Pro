<?php
session_start();
// Allow access without login for account opening (public onboarding)
// Strengthen with CSRF protection for submission even if unauthenticated.
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } catch (Exception $e) {
        // Fallback (should not happen often)
        $_SESSION['csrf_token'] = sha1(uniqid('', true));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Account Application - EurosBnks</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="../js/floating-language-widget.js"></script>
    <script src="../js/country-phone-codes.js"></script>
    <link rel="stylesheet" href="../css/questionnaire.css">
    <link rel="stylesheet" href="../css/validation-styles.css">
    <link rel="stylesheet" href="../css/mobile-responsive.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll("form").forEach(f=>{f.setAttribute("novalidate","novalidate");f.noValidate=true;});});</script>
</head>
<body>
    <header class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3 fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../../en/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/index.html">Home</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/index.html#accounts-personal">Personal</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/index.html#accounts-business">Business</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/about.html">About</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/about.html#faqs">Help</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Log In</a>
                    <a href="account_types.php" class="btn btn-primary">Apply now</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Back
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-user fa-3x mb-3"></i>
                    <h3>Personal Account Application</h3>
                    <p>Individual banking for personal needs</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_personal_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="en">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            
                            <!-- 1. Personal Information -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. Personal Information</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">First Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" name="date_of_birth" required onclick="this.showPicker()">
                                        <script>
                                        document.querySelector('input[name="date_of_birth"]').max = new Date(new Date().setFullYear(new Date().getFullYear() - 18)).toISOString().split('T')[0];
                                        </script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Place of Birth <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="place_of_birth" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Gender <span class="text-danger">*</span></label>
                                        <select class="form-select" name="gender" required>
                                            <option value="">Select Gender</option>
                                            <option value="male">Male</option>
                                            <option value="female">Female</option>
                                            <option value="other">Other / Prefer not to say</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Marital Status <span class="text-danger">*</span></label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value="">Select Status</option>
                                            <option value="single">Single</option>
                                            <option value="married">Married</option>
                                            <option value="divorced">Divorced</option>
                                            <option value="widowed">Widowed</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nationality <span class="text-danger">*</span></label>
                                        <select class="form-select country-select" name="nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tax ID (TIN)</label>
                                        <input type="text" class="form-control" name="tax_id">
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Contact Details -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📞 2. Contact Details</h5>
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Residential Address <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="residential_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Postal Code <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">City <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Region/State <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Country <span class="text-danger">*</span></label>
                                        <select class="form-select country-select" name="country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Code</label>
                                        <select class="form-select" name="phone_code" id="phone_code_select">
                                            <option value="+49">+49 (DE)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Phone Number (Mobile) <span class="text-danger">*</span></label>
                                        <input type="tel" class="form-control" name="phone_number" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" name="email_address" required>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info mt-3">
                                <i class="bi bi-info-circle"></i> 
                                <strong>Note:</strong> Additional documentation may be requested during our KYC verification process to complete your account setup.
                            </div>

                            <!-- 3. Identity Verification -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. Identity Verification</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Type of ID Provided <span class="text-danger">*</span></label>
                                        <select class="form-select" name="id_type" required>
                                            <option value="">Select ID Type</option>
                                            <option value="passport">Passport</option>
                                            <option value="national_id">National ID</option>
                                            <option value="driving_license">Driving License</option>
                                            <option value="residence_permit">Residence Permit</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">ID/Document Number <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Country of Issue <span class="text-danger">*</span></label>
                                        <select class="form-select country-select" name="id_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date of Issue </label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                                        <script>
                                        document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];
                                        </script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Expiry Date </label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                                        <script>
                                        document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];
                                        </script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Proof Type </label>
                                        <select class="form-select" name="proof_type">
                                            <option value="">Select Proof Type</option>
                                            <option value="utility_bill">Utility Bill</option>
                                            <option value="bank_statement">Bank Statement</option>
                                            <option value="rental_agreement">Rental Agreement</option>
                                            <option value="council_tax">Council Tax Bill</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Upload ID <span class="text-danger">*</span></label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.jpeg,.png" required>
                                        <div class="form-text">Max size: 5MB. Formats: PDF, JPG, PNG</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Proof of Address (last 3 months) </label>
                                        <input type="file" class="form-control" name="address_proof" accept=".pdf,.jpg,.jpeg,.png">
                                        <div class="form-text">Max size: 5MB. Formats: PDF, JPG, PNG</div>
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Employment & Income Information -->
                            <div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💼 4. Employment & Income Information</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Employment Status <span class="text-danger">*</span></label>
                                        <select class="form-select" name="employment_status" required>
                                            <option value="">Select Status</option>
                                            <option value="employed">Employed</option>
                                            <option value="self_employed">Self-Employed</option>
                                            <option value="unemployed">Unemployed</option>
                                            <option value="retired">Retired</option>
                                            <option value="student">Student</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Occupation / Job Title </label>
                                        <input type="text" class="form-control" name="occupation">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Employer Name</label>
                                        <input type="text" class="form-control" name="employer_name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Monthly Income </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_income">
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label">Source(s) of Funds </label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="salary" id="salary">
                                                <label for="salary">Salary</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="pension" id="pension">
                                                <label for="pension">Pension</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="investments" id="investments">
                                                <label for="investments">Investments</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="business" id="business">
                                                <label for="business">Business</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="family" id="family">
                                                <label for="family">Family</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 5. Financial Profile, Preferences & Usage -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📊 5. Financial Profile, Preferences & Usage</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Account Purpose <span class="text-danger">*</span></label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Select Purpose</option>
                                            <option value="salary_deposit">Salary Deposit</option>
                                            <option value="savings">Savings</option>
                                            <option value="daily_expenses">Daily Expenses</option>
                                            <option value="investments">Investments</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Source of Funds <span class="text-danger">*</span></label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value="">Select Source</option>
                                            <option value="salary">Salary</option>
                                            <option value="pension">Pension</option>
                                            <option value="investments">Investments</option>
                                            <option value="business">Business</option>
                                            <option value="family">Family</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Deposits / month</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Withdrawals / month</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_withdrawals">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="debit_card" value="yes" id="card">
                                            <label for="card">Debit Card Required?</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="online_banking" value="yes" id="online">
                                            <label for="online">Online Banking</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="notifications" value="yes" id="notifications">
                                            <label for="notifications">Enable Notifications</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Politically Exposed Person (PEP) & AML Check -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Politically Exposed Person (PEP) & AML Check</h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Are you a Politically Exposed Person (PEP)?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes">Yes, I am a PEP</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no">No, I am not a PEP</label>
                                            </div>
                                        </div>
                                        <span class="text-danger small">* Required</span>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Have you been convicted of any financial crimes?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                                <label for="crimes_yes">Yes, I have been convicted</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no">No, I have not been convicted</label>
                                            </div>
                                        </div>
                                        <span class="text-danger small">* Required</span>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Are you a U.S. person under FATCA?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes">Yes, I am a U.S. person</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no">No, I am not a U.S. person</label>
                                            </div>
                                        </div>
                                        <span class="text-danger small">* Required</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Legal Agreements & Declarations -->
                            <div style="background: #fff8f0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📋 7. Legal Agreements & Declarations</h5>
                                <div class="consent-item">
                                    <h6><i class="bi bi-exclamation-triangle"></i> Anti-Money Laundering Declaration</h6>
                                    <p>I confirm that all funds deposited in this account will be from legitimate sources and comply with AML regulations.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-shield-lock"></i> Data Protection & Privacy</h6>
                                    <p>I consent to the processing of my personal data for account setup, maintenance, and regulatory compliance under GDPR.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-file-text"></i> Terms & Conditions</h6>
                                    <p>I agree to the bank's Terms & Conditions, Privacy Policy, and all applicable banking regulations and fees.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-check-circle"></i> Information Accuracy</h6>
                                    <p>I confirm that all information provided in this application is accurate, complete, and truthful to the best of my knowledge.</p>
                                </div>

                                <!-- Slide Toggle Consent -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Digital Consent Signature</h5>
                                    <p class="mb-3">By sliding the toggle below, you provide your digital signature and consent to all declarations above.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>I DO NOT AGREE</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" value="yes" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>I AGREE & CONSENT</span>
                                    </div>
                                    <div class="text-center mt-2">
                                        <span class="text-danger small">* Required - Please slide to agree</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Date: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Submit Personal Application <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                            </div>
                        </form>
            </div>
        </div>
    </div>
    
    <!-- Error Modal -->
    <div class="modal fade" id="errorModal" tabindex="-1" aria-labelledby="errorModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content error-modal-content">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <h6><i class="fas fa-exclamation-circle me-2"></i>We kindly ask you to provide the following information:</h6>
                    </div>
                    <div class="error-field-info">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-play text-primary me-2"></i>
                            <span id="errorMessage"></span>
                        </div>
                    </div>
                    <div class="text-center">
                        <button type="button" class="btn btn-continue" id="takeMeThereBtn" data-bs-dismiss="modal">
                            Take me there <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../en/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Terms & Conditions</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../en/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Privacy Policy</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../en/about.html#faqs" class="text-white-50 text-decoration-none">Help</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/questionnaire.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // populateCountryDropdowns expected to fill selects having class 'country-select'
        if (typeof populateCountryDropdowns === 'function') {
            populateCountryDropdowns('.country-select');
        }
        
        // Fix consent slider functionality
        const consentToggle = document.getElementById('consent_toggle');
        const submitBtn = document.querySelector('button[type="submit"]');
        
        function updateSubmitButton() {
            if (consentToggle.checked) {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
            } else {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
            }
        }
        
        // Initialize submit button state
        updateSubmitButton();
        
        // Listen for consent toggle changes
        consentToggle.addEventListener('change', updateSubmitButton);
        
        // Enhanced form validation with visual feedback
        const form = document.querySelector('form');
        const inputs = form.querySelectorAll('input[required], select[required]');
        
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('is-invalid') || this.classList.contains('is-valid')) {
                    validateField(this);
                }
            });
        });
        
        function validateField(field) {
            const value = field.value.trim();
            let isValid = true;
            
            // Check if required field is empty
            if (field.hasAttribute('required') && !value) {
                isValid = false;
            }
            
            // Email validation
            if (field.type === 'email' && value) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                isValid = emailRegex.test(value);
            }
            
            // Phone validation
            if (field.type === 'tel' && value) {
                const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
                isValid = phoneRegex.test(value.replace(/\s/g, ''));
            }
            
            // File validation
            if (field.type === 'file' && field.hasAttribute('required')) {
                isValid = field.files.length > 0;
            }
            
            // Radio button validation
            if (field.type === 'radio' && field.hasAttribute('required')) {
                const radioGroup = document.querySelectorAll(`input[name="${field.name}"]`);
                isValid = Array.from(radioGroup).some(radio => radio.checked);
                
                // Apply validation to all radio buttons in group
                radioGroup.forEach(radio => {
                    radio.classList.remove('is-valid', 'is-invalid');
                    radio.classList.add(isValid ? 'is-valid' : 'is-invalid');
                });
                return;
            }
            
            // Apply visual feedback
            field.classList.remove('is-valid', 'is-invalid');
            if (value) {
                field.classList.add(isValid ? 'is-valid' : 'is-invalid');
            }
        }
        
        // Form submission validation
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            let isFormValid = true;
            
            // Validate all required fields
            inputs.forEach(input => {
                validateField(input);
                if (input.hasAttribute('required')) {
                    if (input.type === 'radio') {
                        const radioGroup = document.querySelectorAll(`input[name="${input.name}"]`);
                        const isChecked = Array.from(radioGroup).some(radio => radio.checked);
                        if (!isChecked) isFormValid = false;
                    } else if (input.type === 'file') {
                        if (input.files.length === 0) isFormValid = false;
                    } else if (!input.value.trim()) {
                        isFormValid = false;
                    }
                }
            });
            
            // Check consent
            if (!consentToggle.checked) {
                isFormValid = false;
                consentToggle.focus();
            }
            
            if (isFormValid) {
                // Show loading state
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
                submitBtn.disabled = true;
                
                // Submit form
                this.submit();
            } else {
                // Find first invalid field
                const firstInvalid = form.querySelector('.is-invalid');
                let fieldName = 'Unknown field';
                
                if (firstInvalid) {
                    const label = firstInvalid.closest('.mb-3')?.querySelector('label');
                    if (label) {
                        fieldName = label.textContent.replace(' *', '').trim();
                    }
                }
                
                // Show error modal with specific field
                showErrorModal(`Please enter your ${fieldName.toLowerCase()}`, firstInvalid);
            }
        });
        
        // Store target field globally
        let currentTargetField = null;
        
        // Error modal function
        function showErrorModal(message, targetField = null) {
            document.getElementById('errorMessage').textContent = message;
            currentTargetField = targetField;
            const modal = new bootstrap.Modal(document.getElementById('errorModal'));
            modal.show();
        }
        
        // Handle "Take me there" button click
        document.getElementById('takeMeThereBtn').addEventListener('click', function() {
            if (currentTargetField) {
                setTimeout(() => {
                    currentTargetField.focus();
                    currentTargetField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 100);
            }
        });
        
        // Handle modal close to focus field
        document.getElementById('errorModal').addEventListener('hidden.bs.modal', function() {
            if (currentTargetField) {
                setTimeout(() => {
                    currentTargetField.focus();
                    currentTargetField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 100);
            }
        });
    });
    </script>
</body>
</html>
