<?php
session_start();
require_once 'translations.php';
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('joint_account_application'); ?> - EurosBnks</title>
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
            <a class="navbar-brand d-flex align-items-center" href="../../hr/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/index.html"><?php echo t('home'); ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/index.html#accounts-personal"><?php echo t('personal'); ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/index.html#accounts-business"><?php echo t('business'); ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/about.html"><?php echo t('about'); ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/about.html#faqs"><?php echo t('help'); ?></a></li>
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
                    <i class="fas fa-users fa-3x mb-3"></i>
                    <h3><?php echo t('joint_account_application'); ?></h3>
                    <p><?php echo t('shared_banking_couples_families'); ?></p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_joint_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="hr">
                            
                            <!-- 1. Account Type and Purpose -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏦 1. <?php echo t('account_type_purpose'); ?></h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('type_of_joint_account'); ?> </label>
                                        <select class="form-select" name="joint_account_type" required>
                                            <option value=""><?php echo t('select_type'); ?></option>
                                            <option value="joint_tenants"><?php echo t('joint_tenants'); ?></option>
                                            <option value="tenants_common"><?php echo t('tenants_common'); ?></option>
                                            <option value="either_or"><?php echo t('either_or_survivor'); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('primary_purpose_account'); ?> </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value=""><?php echo t('select_purpose'); ?></option>
                                            <option value="household_expenses"><?php echo t('household_expenses'); ?></option>
                                            <option value="savings"><?php echo t('joint_savings'); ?></option>
                                            <option value="business"><?php echo t('business_operations'); ?></option>
                                            <option value="investments"><?php echo t('investments'); ?></option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Primary Applicant (Holder 1) -->
                            <div style="background: #fff3cd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. <?php echo t('primary_applicant_holder1'); ?></h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('first_name'); ?> </label>
                                        <input type="text" class="form-control" name="holder1_first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('middle_name'); ?></label>
                                        <input type="text" class="form-control" name="holder1_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('last_name'); ?> </label>
                                        <input type="text" class="form-control" name="holder1_last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('date_of_birth'); ?> </label>
                                        <input type="date" class="form-control" name="holder1_dob" required onclick="this.showPicker()">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('place_of_birth'); ?> </label>
                                        <input type="text" class="form-control" name="holder1_pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('gender'); ?> </label>
                                        <select class="form-select" name="holder1_gender" required>
                                            <option value=""><?php echo t('select_gender'); ?></option>
                                            <option value="male"><?php echo t('male'); ?></option>
                                            <option value="female"><?php echo t('female'); ?></option>
                                            <option value="other"><?php echo t('other'); ?></option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('marital_status'); ?> </label>
                                        <select class="form-select" name="holder1_marital_status" required>
                                            <option value=""><?php echo t('select_status'); ?></option>
                                            <option value="single"><?php echo t('single'); ?></option>
                                            <option value="married"><?php echo t('married'); ?></option>
                                            <option value="divorced"><?php echo t('divorced'); ?></option>
                                            <option value="widowed"><?php echo t('widowed'); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('nationality'); ?> </label>
                                        <select class="form-select" name="holder1_nationality" required>
                                            <option value=""><?php echo t('select_nationality'); ?></option>
                                            <option value="german"><?php echo t('german'); ?></option>
                                            <option value="french"><?php echo t('french'); ?></option>
                                            <option value="italian"><?php echo t('italian'); ?></option>
                                            <option value="spanish"><?php echo t('spanish'); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('tax_id_tin'); ?> </label>
                                        <input type="text" class="form-control" name="holder1_tin" required>
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label"><?php echo t('residential_address'); ?> </label>
                                        <input type="text" class="form-control" name="holder1_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('postal_code'); ?> </label>
                                        <input type="text" class="form-control" name="holder1_postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('city'); ?> </label>
                                        <input type="text" class="form-control" name="holder1_city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('region_state'); ?> </label>
                                        <input type="text" class="form-control" name="holder1_region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('country'); ?> </label>
                                        <select class="form-select" name="holder1_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label"><?php echo t('code'); ?></label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label"><?php echo t('phone_number_mobile'); ?> </label>
                                        <input type="tel" class="form-control" name="holder1_phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label"><?php echo t('email_address'); ?> </label>
                                        <input type="email" class="form-control" name="holder1_email" required>
                                    </div>
                                </div>
                                <!-- Row 7: Employment Status, Occupation, Employer -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('employment_status'); ?> </label>
                                        <select class="form-select" name="holder1_employment_status" required>
                                            <option value=""><?php echo t('select_employment_status'); ?></option>
                                            <option value="employed"><?php echo t('employed'); ?></option>
                                            <option value="self_employed"><?php echo t('self_employed'); ?></option>
                                            <option value="unemployed"><?php echo t('unemployed'); ?></option>
                                            <option value="retired"><?php echo t('retired'); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('occupation_job_title'); ?> </label>
                                        <input type="text" class="form-control" name="holder1_occupation" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('employer_name'); ?></label>
                                        <input type="text" class="form-control" name="holder1_employer">
                                    </div>
                                </div>
                                <!-- Row 8: Monthly Income, Sources of Funds -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label"><?php echo t('monthly_income'); ?> </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="holder1_income" required>
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label"><?php echo t('sources_of_funds'); ?></label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="salary" id="h1_salary">
                                                <label class="form-check-label" for="h1_salary"><?php echo t('salary'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="pension" id="h1_pension">
                                                <label class="form-check-label" for="h1_pension"><?php echo t('pension'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="investments" id="h1_investments">
                                                <label class="form-check-label" for="h1_investments"><?php echo t('investments'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="business" id="h1_business">
                                                <label class="form-check-label" for="h1_business"><?php echo t('business'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="family" id="h1_family">
                                                <label class="form-check-label" for="h1_family"><?php echo t('family'); ?></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 9: PEP Status -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label"><?php echo t('are_you_pep'); ?> </label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder1_pep" value="yes" id="h1_pep_yes" required>
                                                <label class="form-check-label" for="h1_pep_yes"><?php echo t('yes'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder1_pep" value="no" id="h1_pep_no" required>
                                                <label class="form-check-label" for="h1_pep_no"><?php echo t('no'); ?></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 10: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('upload_id'); ?> </label>
                                        <input type="file" class="form-control" name="holder1_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('proof_of_address_3months'); ?> </label>
                                        <input type="file" class="form-control" name="holder1_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Secondary Applicant (Holder 2) -->
                            <div style="background: #d1ecf1; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👥 3. <?php echo t('secondary_applicant_holder2'); ?></h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('first_name'); ?> </label>
                                        <input type="text" class="form-control" name="holder2_first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('middle_name'); ?></label>
                                        <input type="text" class="form-control" name="holder2_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('last_name'); ?> </label>
                                        <input type="text" class="form-control" name="holder2_last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('date_of_birth'); ?> </label>
                                        <input type="date" class="form-control" name="holder2_dob" required onclick="this.showPicker()">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('place_of_birth'); ?> </label>
                                        <input type="text" class="form-control" name="holder2_pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('gender'); ?> </label>
                                        <select class="form-select" name="holder2_gender" required>
                                            <option value=""><?php echo t('select_gender'); ?></option>
                                            <option value="male"><?php echo t('male'); ?></option>
                                            <option value="female"><?php echo t('female'); ?></option>
                                            <option value="other"><?php echo t('other'); ?></option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('marital_status'); ?> </label>
                                        <select class="form-select" name="holder2_marital_status" required>
                                            <option value=""><?php echo t('select_status'); ?></option>
                                            <option value="single"><?php echo t('single'); ?></option>
                                            <option value="married"><?php echo t('married'); ?></option>
                                            <option value="divorced"><?php echo t('divorced'); ?></option>
                                            <option value="widowed"><?php echo t('widowed'); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('nationality'); ?> </label>
                                        <select class="form-select" name="holder2_nationality" required>
                                            <option value=""><?php echo t('select_nationality'); ?></option>
                                            <option value="german"><?php echo t('german'); ?></option>
                                            <option value="french"><?php echo t('french'); ?></option>
                                            <option value="italian"><?php echo t('italian'); ?></option>
                                            <option value="spanish"><?php echo t('spanish'); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('tax_id_tin'); ?> </label>
                                        <input type="text" class="form-control" name="holder2_tin" required>
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label"><?php echo t('residential_address'); ?> </label>
                                        <input type="text" class="form-control" name="holder2_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('postal_code'); ?> </label>
                                        <input type="text" class="form-control" name="holder2_postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('city'); ?> </label>
                                        <input type="text" class="form-control" name="holder2_city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('region_state'); ?> </label>
                                        <input type="text" class="form-control" name="holder2_region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('country'); ?> </label>
                                        <select class="form-select" name="holder2_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label"><?php echo t('code'); ?></label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label"><?php echo t('phone_number_mobile'); ?> </label>
                                        <input type="tel" class="form-control" name="holder2_phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label"><?php echo t('email_address'); ?> </label>
                                        <input type="email" class="form-control" name="holder2_email" required>
                                    </div>
                                </div>
                                <!-- Row 7: Employment Status, Occupation, Employer -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('employment_status'); ?> </label>
                                        <select class="form-select" name="holder2_employment_status" required>
                                            <option value=""><?php echo t('select_employment_status'); ?></option>
                                            <option value="employed"><?php echo t('employed'); ?></option>
                                            <option value="self_employed"><?php echo t('self_employed'); ?></option>
                                            <option value="unemployed"><?php echo t('unemployed'); ?></option>
                                            <option value="retired"><?php echo t('retired'); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('occupation_job_title'); ?> </label>
                                        <input type="text" class="form-control" name="holder2_occupation" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('employer_name'); ?></label>
                                        <input type="text" class="form-control" name="holder2_employer">
                                    </div>
                                </div>
                                <!-- Row 8: Monthly Income, Sources of Funds -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label"><?php echo t('monthly_income'); ?> </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="holder2_income" required>
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label"><?php echo t('sources_of_funds'); ?></label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="salary" id="h2_salary">
                                                <label class="form-check-label" for="h2_salary"><?php echo t('salary'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="pension" id="h2_pension">
                                                <label class="form-check-label" for="h2_pension"><?php echo t('pension'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="investments" id="h2_investments">
                                                <label class="form-check-label" for="h2_investments"><?php echo t('investments'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="business" id="h2_business">
                                                <label class="form-check-label" for="h2_business"><?php echo t('business'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="family" id="h2_family">
                                                <label class="form-check-label" for="h2_family"><?php echo t('family'); ?></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 9: PEP Status -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label"><?php echo t('are_you_pep'); ?> </label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder2_pep" value="yes" id="h2_pep_yes" required>
                                                <label class="form-check-label" for="h2_pep_yes"><?php echo t('yes'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder2_pep" value="no" id="h2_pep_no" required>
                                                <label class="form-check-label" for="h2_pep_no"><?php echo t('no'); ?></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 10: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('upload_id'); ?> </label>
                                        <input type="file" class="form-control" name="holder2_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('proof_of_address_3months'); ?> </label>
                                        <input type="file" class="form-control" name="holder2_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 4. Joint Account Activity -->
                            <div style="background: #d4edda; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📈 4. <?php echo t('joint_account_activity'); ?></h5>
                                <!-- Row 1: Deposits, Withdrawals, Third-party -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('deposits_month'); ?> </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('withdrawals_month'); ?> </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_withdrawals">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label"><?php echo t('third_party_transactions'); ?> </label>
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="third_party" value="yes" id="third_yes" required>
                                                <label class="form-check-label" for="third_yes"><?php echo t('yes'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="third_party" value="no" id="third_no" required>
                                                <label class="form-check-label" for="third_no"><?php echo t('no'); ?></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 2: Countries for Funds -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('countries_incoming_funds'); ?></label>
                                        <select class="form-select" name="incoming_countries">
                                            <option value=""><?php echo t('select_country'); ?></option>
                                            <option value="DE"><?php echo t('germany'); ?></option>
                                            <option value="FR"><?php echo t('france'); ?></option>
                                            <option value="IT"><?php echo t('italy'); ?></option>
                                            <option value="ES"><?php echo t('spain'); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('countries_outgoing_funds'); ?></label>
                                        <select class="form-select" name="outgoing_countries">
                                            <option value=""><?php echo t('select_country'); ?></option>
                                            <option value="DE"><?php echo t('germany'); ?></option>
                                            <option value="FR"><?php echo t('france'); ?></option>
                                            <option value="IT"><?php echo t('italy'); ?></option>
                                            <option value="ES"><?php echo t('spain'); ?></option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Sources of Funds -->
                                <div class="mb-3">
                                    <label class="form-label"><?php echo t('sources_of_funds'); ?></label>
                                    <div class="d-flex flex-wrap gap-3">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="salary" id="funds_salary">
                                            <label class="form-check-label" for="funds_salary"><?php echo t('salary'); ?></label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="pension" id="funds_pension">
                                            <label class="form-check-label" for="funds_pension"><?php echo t('pension'); ?></label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="investments" id="funds_investments">
                                            <label class="form-check-label" for="funds_investments"><?php echo t('investments'); ?></label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="business" id="funds_business">
                                            <label class="form-check-label" for="funds_business"><?php echo t('business'); ?></label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="family" id="funds_family">
                                            <label class="form-check-label" for="funds_family"><?php echo t('family'); ?></label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Account Access & Services -->
                            <div style="background: #f8d7da; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🔒 5. <?php echo t('account_access_services'); ?></h5>
                                <!-- Row 1: Account Operation, Debit Cards, Spending Limits -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('account_operation'); ?> </label>
                                        <select class="form-select" name="operation_type" required>
                                            <option value=""><?php echo t('select_operation_type'); ?></option>
                                            <option value="either"><?php echo t('either_holder_independently'); ?></option>
                                            <option value="both"><?php echo t('both_must_approve'); ?></option>
                                            <option value="conditions"><?php echo t('specify_conditions'); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label"><?php echo t('debit_cards_needed'); ?></label>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="debit_cards" value="yes" id="cards">
                                            <label class="form-check-label" for="cards"><?php echo t('yes'); ?></label>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label"><?php echo t('spending_limits'); ?></label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="spending_limit" placeholder="Amount">
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 2: Transaction Notifications -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label"><?php echo t('transaction_notifications'); ?></label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="notifications" value="yes" id="notif_yes">
                                                <label class="form-check-label" for="notif_yes"><?php echo t('yes'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="notifications" value="no" id="notif_no">
                                                <label class="form-check-label" for="notif_no"><?php echo t('no'); ?></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 3: Online Banking -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label"><?php echo t('online_banking_both'); ?></label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="online_banking" value="yes" id="online_yes">
                                                <label class="form-check-label" for="online_yes"><?php echo t('yes'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="online_banking" value="no" id="online_no">
                                                <label class="form-check-label" for="online_no"><?php echo t('no'); ?></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 6. Tax and Compliance Declarations -->
                            <div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. <?php echo t('tax_compliance_declarations'); ?></h5>
                                <!-- Row 1: U.S. Persons under FATCA -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label"><?php echo t('us_persons_fatca'); ?></label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="us_persons" value="yes" id="us_yes">
                                                <label class="form-check-label" for="us_yes"><?php echo t('yes'); ?></label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="us_persons" value="no" id="us_no">
                                                <label class="form-check-label" for="us_no"><?php echo t('no'); ?></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 3: Upload Forms -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label"><?php echo t('upload_w9_form'); ?></label>
                                        <input type="file" class="form-control" name="w9_forms" accept=".pdf">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 7. Legal Agreements & Declarations -->
                            <div style="background: #e2e3e5; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📜 7. <?php echo t('legal_agreements_declarations'); ?></h5>
                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ <?php echo t('aml_declaration'); ?></h6>
                                    <p><?php echo t('aml_declaration_text'); ?></p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ <?php echo t('data_protection_privacy'); ?></h6>
                                    <p><?php echo t('data_protection_text'); ?></p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ <?php echo t('terms_conditions'); ?></h6>
                                    <p><?php echo t('terms_conditions_text'); ?></p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ <?php echo t('information_accuracy'); ?></h6>
                                    <p><?php echo t('information_accuracy_text'); ?></p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ <?php echo t('joint_liability_understanding'); ?></h6>
                                    <p><?php echo t('joint_liability_text'); ?></p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> <?php echo t('digital_consent_signature'); ?></h5>
                                    <p class="mb-3"><?php echo t('digital_signature_text'); ?></p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span><?php echo t('we_do_not_agree'); ?></span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span><?php echo t('we_agree_consent'); ?></span>
                                    </div>
                                    
                                    <div class="mt-3 row">
                                        <div class="col-md-6">
                                            <input type="text" class="form-control" name="signature1" placeholder="<?php echo t('applicant_1_type_name'); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" class="form-control" name="signature2" placeholder="<?php echo t('applicant_2_type_name'); ?>" required>
                                        </div>
                                    </div>
                                    <small class="text-light mt-2 d-block"><?php echo t('date'); ?>: <?php echo date('d/m/Y'); ?></small>
                                    <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <!-- 8. Required Documents Checklist -->
                            <div style="background: #e0f2f1; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. <?php echo t('required_documents_checklist'); ?></h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item"><?php echo t('valid_id_both_applicants'); ?></div>
                                        <div class="checklist-item"><?php echo t('proof_address_both'); ?></div>
                                        <div class="checklist-item"><?php echo t('proof_income_optional'); ?></div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item"><?php echo t('fatca_crs_forms'); ?></div>
                                        <div class="checklist-item"><?php echo t('joint_account_agreement'); ?></div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    <?php echo t('submit_joint_application'); ?> <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted"><?php echo t('powered_by_eurosbnks'); ?></small>
                            </div>
                        </form>
                    </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../hr/legal.html#terms-conditions" class="text-white-50 text-decoration-none"><?php echo t('terms_conditions'); ?></a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../hr/legal.html#privacy-policy" class="text-white-50 text-decoration-none"><?php echo t('privacy_policy'); ?></a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../hr/about.html#faqs" class="text-white-50 text-decoration-none"><?php echo t('help'); ?></a></li>
            </ul>
            <p class="small mb-0"><?php echo t('copyright'); ?></p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/questionnaire.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script src="../js/beautiful-validation.js"></script>
</body>
</html>