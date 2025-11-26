<?php
session_start();
require_once 'translations.php';
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('personal_account_application'); ?> - EurosBnks</title>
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
            <a class="navbar-brand d-flex align-items-center" href="../../pt/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/index.html"><?php echo t('home'); ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/index.html#accounts-personal"><?php echo t('personal'); ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/index.html#accounts-business"><?php echo t('business'); ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/about.html"><?php echo t('about'); ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/about.html#faqs"><?php echo t('help'); ?></a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2"><?php echo t('log_in'); ?></a>
                    <a href="account_types.php" class="btn btn-primary"><?php echo t('apply_now'); ?></a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> <?php echo t('back'); ?>
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-user fa-3x mb-3"></i>
                    <h3><?php echo t('personal_account_application'); ?></h3>
                    <p><?php echo t('individual_banking_personal_needs'); ?></p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_personal_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="pt">
                            
                            <!-- 1. Informações Pessoais -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. <?php echo t('personal_information'); ?></h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('first_name'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('middle_name'); ?></label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('last_name'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('date_of_birth'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="date" class="form-control" name="date_of_birth" required onclick="this.showPicker()">
                                        <script>
                                        document.querySelecionaror('input[name="date_of_birth"]').max = new Date(new Date().setFullYear(new Date().getFullYear() - 18)).toISOString().split('T')[0];
                                        </script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('place_of_birth'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="text" class="form-control" name="place_of_birth" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('gender'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <select class="form-select" name="gender" required>
                                            <option value=""><?php echo t('select_gender'); ?></option>
                                            <option value="male"><?php echo t('male'); ?></option>
                                            <option value="female"><?php echo t('female'); ?></option>
                                            <option value="other"><?php echo t('other'); ?></option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('marital_status'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value=""><?php echo t('select_status'); ?></option>
                                            <option value="single"><?php echo t('single'); ?></option>
                                            <option value="married"><?php echo t('married'); ?></option>
                                            <option value="divorced"><?php echo t('divorced'); ?></option>
                                            <option value="widowed"><?php echo t('widowed'); ?></option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('nationality'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('tax_id_tin'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="text" class="form-control" name="tax_id">
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Contact Details -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📞 2. <?php echo t('contact_details'); ?></h5>
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label"><?php echo t('residential_address'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="text" class="form-control" name="residential_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('postal_code'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('city'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('region_state'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('country'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <select class="form-select" name="country" required><option value="">Select Country</option><option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label"><?php echo t('code'); ?></label>
                                        <select class="form-select" name="phone_code" id="phone_code_select"><option value="+49">+49</option><option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('phone_number_mobile'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="tel" class="form-control" name="phone_number" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('email_address'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="email" class="form-control" name="email_address" required>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info mt-3">
                <i class="bi bi-info-circle"></i> 
                <strong>Note:</strong> Additional documentation may be requested during our KYC verification process to complete your account setup.
            </div><!-- 3. Identity Verification -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. <?php echo t('identity_verification'); ?></h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('type_of_id_provided'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <select class="form-select" name="id_type" required>
                                            <option value=""><?php echo t('select_id_type'); ?></option>
                                            <option value="passport"><?php echo t('passport'); ?></option>
                                            <option value="national_id"><?php echo t('national_id'); ?></option>
                                            <option value="driving_license"><?php echo t('driving_license'); ?></option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('id_document_number'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('country_of_issue'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <select class="form-select" name="id_country" required><option value="">Select Country</option><option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('date_of_issue'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];</script>
                                        <script>
                                        document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];
                                        </script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('expiry_date'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];</script>
                                        <script>
                                        document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];
                                        </script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('proof_type'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <select class="form-select" name="proof_type">
                                            <option value=""><?php echo t('select_proof_type'); ?></option>
                                            <option value="utility_bill"><?php echo t('utility_bill'); ?></option>
                                            <option value="bank_statement"><?php echo t('bank_statement'); ?></option>
                                            <option value="rental_agreement"><?php echo t('rental_agreement'); ?></option>
                                            <option value="council_tax"><?php echo t('council_tax'); ?></option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('upload_id'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('proof_of_address_3months'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="file" class="form-control" name="address_proof">
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Employment & Income Information -->
                            <div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💼 4. <?php echo t('employment_income_information'); ?></h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('employment_status'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <select class="form-select" name="employment_status" required>
                                            <option value=""><?php echo t('select_employment_status'); ?></option>
                                            <option value="employed"><?php echo t('employed'); ?></option>
                                            <option value="self_employed"><?php echo t('self_employed'); ?></option>
                                            <option value="unemployed"><?php echo t('unemployed'); ?></option>
                                            <option value="retired"><?php echo t('retired'); ?></option>
                                            <option value="student"><?php echo t('student'); ?></option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('occupation_job_title'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <input type="text" class="form-control" name="occupation">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('employer_name'); ?></label>
                                        <input type="text" class="form-control" name="employer_name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label"><?php echo t('monthly_income'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_income">
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label"><?php echo t('sources_of_funds'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="salary" id="salary">
                                                <label for="salary"><?php echo t('salary'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="pension" id="pension">
                                                <label for="pension"><?php echo t('pension'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="investments" id="investments">
                                                <label for="investments"><?php echo t('investments'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="business" id="business">
                                                <label for="business"><?php echo t('business'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="family" id="family">
                                                <label for="family"><?php echo t('family'); ?></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 5. Financial Profile, Preferences & Usage -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📊 5. <?php echo t('financial_profile_preferences_usage'); ?></h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label"><?php echo t('account_purpose'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value=""><?php echo t('select_purpose'); ?></option>
                                            <option value="salary_deposit"><?php echo t('salary_deposit'); ?></option>
                                            <option value="savings"><?php echo t('savings'); ?></option>
                                            <option value="daily_expenses"><?php echo t('daily_expenses'); ?></option>
                                            <option value="investments"><?php echo t('investments'); ?></option>
                                            <option value="other"><?php echo t('other'); ?></option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label"><?php echo t('source_of_funds'); ?> <span class="required"><?php echo t('required'); ?></span></label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value=""><?php echo t('select_source'); ?></option>
                                            <option value="salary"><?php echo t('salary'); ?></option>
                                            <option value="pension"><?php echo t('pension'); ?></option>
                                            <option value="investments"><?php echo t('investments'); ?></option>
                                            <option value="business"><?php echo t('business'); ?></option>
                                            <option value="family"><?php echo t('family'); ?></option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label"><?php echo t('deposits_month'); ?></label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label"><?php echo t('withdrawals_month'); ?></label>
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
                                            <label for="card"><?php echo t('debit_card_required'); ?></label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="online_banking" value="yes" id="online">
                                            <label for="online"><?php echo t('online_banking'); ?></label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="notifications" value="yes" id="notifications">
                                            <label for="notifications"><?php echo t('enable_notifications'); ?></label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Politically Exposed Person (PEP) & AML Check -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. <?php echo t('pep_aml_check'); ?></h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label"><?php echo t('are_you_pep'); ?></label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes"><?php echo t('yes'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no"><?php echo t('no'); ?></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label"><?php echo t('convicted_financial_crimes'); ?></label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                                <label for="crimes_yes"><?php echo t('yes'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no"><?php echo t('no'); ?></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label"><?php echo t('us_person_fatca'); ?></label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes"><?php echo t('yes'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no"><?php echo t('no'); ?></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6><i class="bi bi-exclamation-triangle"></i> <?php echo t('aml_declaration'); ?></h6>
                                    <p><?php echo t('aml_declaration_text'); ?></p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-shield-lock"></i> <?php echo t('data_protection_privacy'); ?></h6>
                                    <p><?php echo t('data_protection_text'); ?></p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-file-text"></i> <?php echo t('terms_conditions'); ?></h6>
                                    <p><?php echo t('terms_conditions_text'); ?></p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-check-circle"></i> <?php echo t('information_accuracy'); ?></h6>
                                    <p><?php echo t('information_accuracy_text'); ?></p>
                                </div>

                                <!-- Slide Toggle Consent -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> <?php echo t('digital_consent_signature'); ?></h5>
                                    <p class="mb-3"><?php echo t('digital_signature_text'); ?></p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span><?php echo t('i_do_not_agree'); ?></span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span><?php echo t('i_agree_consent'); ?></span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <small class="text-light mt-2 d-block"><?php echo t('date'); ?>: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    <?php echo t('submit_personal_application'); ?> <i class="fas fa-arrow-right ms-2"></i>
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
    
    <footer class="bg-dark text-white-50 py-4">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../pt/legal.html#terms-conditions" class="text-white-50 text-decoration-none"><?php echo t('terms_conditions'); ?></a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../pt/legal.html#privacy-policy" class="text-white-50 text-decoration-none"><?php echo t('privacy_policy'); ?></a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../pt/about.html#faqs" class="text-white-50 text-decoration-none"><?php echo t('help'); ?></a></li>
            </ul>
            <p class="small mb-0"><?php echo t('copyright'); ?></p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/questionnaire.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        populateCountryDropdowns();
    });
    </script>
</body>
</html>