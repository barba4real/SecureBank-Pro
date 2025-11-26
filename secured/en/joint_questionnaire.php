<?php
session_start();
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Joint Account Application - EurosBnks</title>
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
                    <i class="fas fa-users fa-3x mb-3"></i>
                    <h3>Joint Account Application</h3>
                    <p>Shared banking for couples and families</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_joint_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="en">
                            
                            <!-- 1. Account Type and Purpose -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏦 1. Account Type and Purpose</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Type of Joint Account </label>
                                        <select class="form-select" name="joint_account_type" required>
                                            <option value="">Select Type</option>
                                            <option value="joint_tenants">Joint Tenants</option>
                                            <option value="tenants_common">Tenants in Common</option>
                                            <option value="either_or">Either or Survivor</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Primary Purpose of Account </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Select Purpose</option>
                                            <option value="household_expenses">Household Expenses</option>
                                            <option value="savings">Joint Savings</option>
                                            <option value="business">Business Operations</option>
                                            <option value="investments">Investments</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Primary Applicant (Holder 1) -->
                            <div style="background: #fff3cd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Primary Applicant (Holder 1)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">First Name </label>
                                        <input type="text" class="form-control" name="holder1_first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" class="form-control" name="holder1_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Last Name </label>
                                        <input type="text" class="form-control" name="holder1_last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date of Birth </label>
                                        <input type="date" class="form-control" name="holder1_dob" required onclick="this.showPicker()">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Place of Birth</label>
                                        <input type="text" class="form-control" name="holder1_pob">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Gender </label>
                                        <select class="form-select" name="holder1_gender" required>
                                            <option value="">Select Gender</option>
                                            <option value="male">Male</option>
                                            <option value="female">Female</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Marital Status</label>
                                        <select class="form-select" name="holder1_marital_status">
                                            <option value="">Select Status</option>
                                            <option value="single">Single</option>
                                            <option value="married">Married</option>
                                            <option value="divorced">Divorced</option>
                                            <option value="widowed">Widowed</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nationality </label>
                                        <select class="form-select" name="holder1_nationality" required>
                                            <option value="">Select Nationality</option>
                                            <option value="german">German</option>
                                            <option value="french">French</option>
                                            <option value="italian">Italian</option>
                                            <option value="spanish">Spanish</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tax ID (TIN)</label>
                                        <input type="text" class="form-control" name="holder1_tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Residential Address </label>
                                        <input type="text" class="form-control" name="holder1_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Postal Code </label>
                                        <input type="text" class="form-control" name="holder1_postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">City </label>
                                        <input type="text" class="form-control" name="holder1_city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Region</label>
                                        <input type="text" class="form-control" name="holder1_region">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Country </label>
                                        <select class="form-select" name="holder1_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Code</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Phone Number </label>
                                        <input type="tel" class="form-control" name="holder1_phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Email Address </label>
                                        <input type="email" class="form-control" name="holder1_email" required>
                                    </div>
                                </div>
                                <!-- Row 7: Employment Status, Occupation, Employer -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Employment Status </label>
                                        <select class="form-select" name="holder1_employment_status" required>
                                            <option value="">Select Status</option>
                                            <option value="employed">Employed</option>
                                            <option value="self_employed">Self-Employed</option>
                                            <option value="unemployed">Unemployed</option>
                                            <option value="retired">Retired</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Occupation / Job Title</label>
                                        <input type="text" class="form-control" name="holder1_occupation">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Employer Name</label>
                                        <input type="text" class="form-control" name="holder1_employer">
                                    </div>
                                </div>
                                <!-- Row 8: Monthly Income, Sources of Funds -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Monthly Income</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="holder1_income">
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label">Source(s) of Funds</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="salary" id="h1_salary">
                                                <label class="form-check-label" for="h1_salary">Salary</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="pension" id="h1_pension">
                                                <label class="form-check-label" for="h1_pension">Pension</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="investments" id="h1_investments">
                                                <label class="form-check-label" for="h1_investments">Investments</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="business" id="h1_business">
                                                <label class="form-check-label" for="h1_business">Business</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="family" id="h1_family">
                                                <label class="form-check-label" for="h1_family">Family</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 9: PEP Status -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Politically Exposed Person (PEP) </label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder1_pep" value="yes" id="h1_pep_yes" required>
                                                <label class="form-check-label" for="h1_pep_yes">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder1_pep" value="no" id="h1_pep_no" required>
                                                <label class="form-check-label" for="h1_pep_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 10: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Upload ID </label>
                                        <input type="file" class="form-control" name="holder1_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Proof of Address (last 3 months)</label>
                                        <input type="file" class="form-control" name="holder1_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Secondary Applicant (Holder 2) -->
                            <div style="background: #d1ecf1; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👥 3. Secondary Applicant (Holder 2)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">First Name </label>
                                        <input type="text" class="form-control" name="holder2_first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" class="form-control" name="holder2_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Last Name </label>
                                        <input type="text" class="form-control" name="holder2_last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date of Birth </label>
                                        <input type="date" class="form-control" name="holder2_dob" required onclick="this.showPicker()">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Place of Birth</label>
                                        <input type="text" class="form-control" name="holder2_pob">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Gender </label>
                                        <select class="form-select" name="holder2_gender" required>
                                            <option value="">Select Gender</option>
                                            <option value="male">Male</option>
                                            <option value="female">Female</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Marital Status</label>
                                        <select class="form-select" name="holder2_marital_status">
                                            <option value="">Select Status</option>
                                            <option value="single">Single</option>
                                            <option value="married">Married</option>
                                            <option value="divorced">Divorced</option>
                                            <option value="widowed">Widowed</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nationality </label>
                                        <select class="form-select" name="holder2_nationality" required>
                                            <option value="">Select Nationality</option>
                                            <option value="german">German</option>
                                            <option value="french">French</option>
                                            <option value="italian">Italian</option>
                                            <option value="spanish">Spanish</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tax ID (TIN)</label>
                                        <input type="text" class="form-control" name="holder2_tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Residential Address </label>
                                        <input type="text" class="form-control" name="holder2_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Postal Code </label>
                                        <input type="text" class="form-control" name="holder2_postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">City </label>
                                        <input type="text" class="form-control" name="holder2_city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Region</label>
                                        <input type="text" class="form-control" name="holder2_region">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Country </label>
                                        <select class="form-select" name="holder2_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Code</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Phone Number </label>
                                        <input type="tel" class="form-control" name="holder2_phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Email Address </label>
                                        <input type="email" class="form-control" name="holder2_email" required>
                                    </div>
                                </div>
                                <!-- Row 7: Employment Status, Occupation, Employer -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Employment Status </label>
                                        <select class="form-select" name="holder2_employment_status" required>
                                            <option value="">Select Status</option>
                                            <option value="employed">Employed</option>
                                            <option value="self_employed">Self-Employed</option>
                                            <option value="unemployed">Unemployed</option>
                                            <option value="retired">Retired</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Occupation / Job Title</label>
                                        <input type="text" class="form-control" name="holder2_occupation">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Employer Name</label>
                                        <input type="text" class="form-control" name="holder2_employer">
                                    </div>
                                </div>
                                <!-- Row 8: Monthly Income, Sources of Funds -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Monthly Income</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="holder2_income">
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label">Source(s) of Funds</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="salary" id="h2_salary">
                                                <label class="form-check-label" for="h2_salary">Salary</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="pension" id="h2_pension">
                                                <label class="form-check-label" for="h2_pension">Pension</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="investments" id="h2_investments">
                                                <label class="form-check-label" for="h2_investments">Investments</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="business" id="h2_business">
                                                <label class="form-check-label" for="h2_business">Business</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="family" id="h2_family">
                                                <label class="form-check-label" for="h2_family">Family</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 9: PEP Status -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Politically Exposed Person (PEP) </label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder2_pep" value="yes" id="h2_pep_yes" required>
                                                <label class="form-check-label" for="h2_pep_yes">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder2_pep" value="no" id="h2_pep_no" required>
                                                <label class="form-check-label" for="h2_pep_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 10: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Upload ID </label>
                                        <input type="file" class="form-control" name="holder2_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Proof of Address (last 3 months)</label>
                                        <input type="file" class="form-control" name="holder2_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 4. Joint Account Activity -->
                            <div style="background: #d4edda; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📈 4. Joint Account Activity</h5>
                                <!-- Row 1: Deposits, Withdrawals, Third-party -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Deposits / month </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Withdrawals / month </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_withdrawals">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Third-party Transactions?</label>
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="third_party" value="yes" id="third_yes">
                                                <label class="form-check-label" for="third_yes">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="third_party" value="no" id="third_no">
                                                <label class="form-check-label" for="third_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 2: Countries for Funds -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Countries for Incoming Funds</label>
                                        <select class="form-select" name="incoming_countries">
                                            <option value="">Select Country</option>
                                            <option value="DE">Germany</option>
                                            <option value="FR">France</option>
                                            <option value="IT">Italy</option>
                                            <option value="ES">Spain</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Countries for Outgoing Funds</label>
                                        <select class="form-select" name="outgoing_countries">
                                            <option value="">Select Country</option>
                                            <option value="DE">Germany</option>
                                            <option value="FR">France</option>
                                            <option value="IT">Italy</option>
                                            <option value="ES">Spain</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Sources of Funds -->
                                <div class="mb-3">
                                    <label class="form-label">Source(s) of Funds</label>
                                    <div class="d-flex flex-wrap gap-3">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="salary" id="funds_salary">
                                            <label class="form-check-label" for="funds_salary">Salary</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="pension" id="funds_pension">
                                            <label class="form-check-label" for="funds_pension">Pension</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="investments" id="funds_investments">
                                            <label class="form-check-label" for="funds_investments">Investments</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="business" id="funds_business">
                                            <label class="form-check-label" for="funds_business">Business</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="family" id="funds_family">
                                            <label class="form-check-label" for="funds_family">Family</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Account Access & Services -->
                            <div style="background: #f8d7da; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🔒 5. Account Access & Services</h5>
                                <!-- Row 1: Account Operation, Debit Cards, Spending Limits -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Account Operation </label>
                                        <select class="form-select" name="operation_type" required>
                                            <option value="">Select Operation Type</option>
                                            <option value="either">Either holder independently</option>
                                            <option value="both">Both must approve</option>
                                            <option value="conditions">Specify conditions</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Debit Cards Needed</label>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="debit_cards" value="yes" id="cards">
                                            <label class="form-check-label" for="cards">Yes</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Spending Limits</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="spending_limit" placeholder="Amount">
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 2: Transaction Notifications -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Transaction Notifications?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="notifications" value="yes" id="notif_yes">
                                                <label class="form-check-label" for="notif_yes">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="notifications" value="no" id="notif_no">
                                                <label class="form-check-label" for="notif_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 3: Online Banking -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Online Banking for Both?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="online_banking" value="yes" id="online_yes">
                                                <label class="form-check-label" for="online_yes">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="online_banking" value="no" id="online_no">
                                                <label class="form-check-label" for="online_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 6. Tax and Compliance Declarations -->
                            <div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Tax and Compliance Declarations</h5>
                                <!-- Row 1: U.S. Persons under FATCA -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">U.S. Persons under FATCA?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="us_persons" value="yes" id="us_yes">
                                                <label class="form-check-label" for="us_yes">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="us_persons" value="no" id="us_no">
                                                <label class="form-check-label" for="us_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 3: Upload Forms -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Upload W-9 Form (if applicable)</label>
                                        <input type="file" class="form-control" name="w9_forms" accept=".pdf">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 7. Legal Agreements & Declarations -->
                            <div style="background: #e2e3e5; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📜 7. Legal Agreements & Declarations</h5>
                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Anti-Money Laundering Declaration</h6>
                                    <p>We confirm that all funds deposited in this account will be from legitimate sources and comply with AML regulations.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Data Protection & Privacy</h6>
                                    <p>We consent to the processing of our personal data for account setup, maintenance, and regulatory compliance under GDPR.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Terms & Conditions</h6>
                                    <p>We agree to the bank's Terms & Conditions, Privacy Policy, and all applicable banking regulations and fees.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Information Accuracy</h6>
                                    <p>We confirm that all information provided in this application is accurate, complete, and truthful to the best of our knowledge.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Joint Liability Understanding</h6>
                                    <p>We understand that both account holders are equally liable for the account and its activities.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Digital Consent Signature</h5>
                                    <p class="mb-3">By sliding the toggle below, both applicants provide digital signature and consent to all declarations above.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>WE DO NOT AGREE</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>WE AGREE & CONSENT</span>
                                    </div>
                                    

                                    <small class="text-light mt-2 d-block">Date: <?php echo date('d/m/Y'); ?></small>
                                    <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <!-- 8. Required Documents Checklist -->
                            <div style="background: #e0f2f1; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Required Documents Checklist</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Valid ID for both applicants</div>
                                        <div class="checklist-item">✓ Proof of address for both</div>
                                        <div class="checklist-item">✓ Proof of income (optional)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ FATCA/CRS forms (if applicable)</div>
                                        <div class="checklist-item">✓ Joint account agreement</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Submit Joint Application <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Powered by EurosBnks - Secure European Banking</small>
                            </div>
                        </form>
                    </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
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
</body>
</html>
