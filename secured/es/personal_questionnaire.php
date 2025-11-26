<?php
session_start();
require_once 'translations.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('personal_application_title') ?> - SecureBank</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="../js/floating-language-widget.js"></script>
    <link rel="stylesheet" href="../css/questionnaire.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .toggle-switch { position: relative; display: inline-block; width: 60px; height: 34px; }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 34px; }
        .slider:before { position: absolute; content: ""; height: 26px; width: 26px; left: 4px; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: #2196F3; }
        input:checked + .slider:before { transform: translateX(26px); }
        .btn-submit:disabled { opacity: 0.5; cursor: not-allowed; }
        .consent-item { background: rgba(255,255,255,0.1); padding: 15px; margin: 10px 0; border-radius: 8px; border-left: 4px solid #ffc107; }
        .field-error { border: 1px solid #dc3545 !important; box-shadow: 0 0 0 0.1rem rgba(220, 53, 69, 0.15) !important; }
        .field-valid { border: 1px solid #28a745 !important; box-shadow: 0 0 0 0.1rem rgba(40, 167, 69, 0.15) !important; }
        .radio-error { outline: 1px solid #dc3545 !important; outline-offset: 1px !important; }
        .radio-valid { outline: 1px solid #28a745 !important; outline-offset: 1px !important; }
        .field-container { position: relative; min-height: 60px; }
        .error-space { position: absolute; top: 100%; left: 0; width: 100%; height: 20px; z-index: 10; }
        .inline-error { position: absolute; top: 2px; left: 0; color: #dc3545; font-size: 12px; font-weight: 600; background: rgba(255,255,255,0.9); padding: 2px 4px; border-radius: 3px; }
        input[type="date"] { cursor: pointer; width: 100%; }
        input[type="date"]::-webkit-calendar-picker-indicator { cursor: pointer; opacity: 1; }
        .mb-3:has(input[type="date"]) { cursor: pointer; }
        .mb-3:has(input[type="date"]) label { cursor: pointer; }
    </style>
</head>
<body>
    <header class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3 fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../../es/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../es/index.html"><?= t('home') ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../es/index.html#accounts-personal"><?= t('personal') ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../es/index.html#accounts-business"><?= t('business') ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../es/about.html"><?= t('about') ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../es/about.html#faqs"><?= t('help') ?></a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2"><?= t('login') ?></a>
                    <a href="account_types.php" class="btn btn-primary"><?= t('register') ?></a>
                </div>
            </div>
        </div>
    </header>
    
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> <?= t('back') ?>
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-user fa-3x mb-3"></i>
                    <h3><?= t('personal_application_title') ?></h3>
                    <p><?= t('individual_banking_subtitle') ?></p>
                </div>
                
                <div class="p-4">
                    <form method="POST" action="../process_personal_application.php" enctype="multipart/form-data">
                        <?php
                        // Generate CSRF token if not exists
                        if (!isset($_SESSION['csrf_token'])) {
                            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                        }
                        ?>
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="lang" value="es">
                        <input type="hidden" name="address" id="address_hidden">
                        <input type="hidden" name="phone_code" value="+34">
                        <input type="hidden" name="primary_funds_source" id="primary_funds_hidden">
                        <input type="hidden" name="monthly_deposits" value="">
                        <input type="hidden" name="monthly_withdrawals" value="">
                        <input type="hidden" name="uploaded_files" value="[]">
                        
                        <!-- 1. Personal Information -->
                        <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3">👤 1. <?= t('personal_information') ?></h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('first_name') ?> *</label>
                                <input type="text" class="form-control" name="first_name" required>
                                <div class="error-space"></div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('middle_name') ?></label>
                                <input type="text" class="form-control" name="middle_name">
                                <div class="error-space"></div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('last_name') ?> *</label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('date_of_birth') ?> *</label>
                            <input type="date" class="form-control" name="date_of_birth" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('place_of_birth') ?> *</label>
                                <input type="text" class="form-control" name="place_of_birth" required>
                                <div class="error-space"></div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('gender') ?> *</label>
                            <select class="form-select" name="gender" required>
                                <option value=""><?= t('select_gender') ?></option>
                                <option value="male"><?= t('male') ?></option>
                                <option value="female"><?= t('female') ?></option>
                                <option value="other"><?= t('other') ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('marital_status') ?> *</label>
                                <select class="form-select" name="marital_status" required>
                                    <option value=""><?= t('select_status') ?></option>
                                    <option value="single"><?= t('single') ?></option>
                                    <option value="married"><?= t('married') ?></option>
                                    <option value="divorced"><?= t('divorced') ?></option>
                                    <option value="widowed"><?= t('widowed') ?></option>
                                </select>
                                <div class="error-space"></div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('nationality') ?> *</label>
                                <select class="form-select" name="nationality" required>
                                    <option value="">Seleccionar Nacionalidad</option>
                                    <option value="AD">Andorrana</option>
                                    <option value="AL">Albanesa</option>
                                    <option value="AT">Austriaca</option>
                                    <option value="BA">Bosnia y Herzegovina</option>
                                    <option value="BE">Belga</option>
                                    <option value="BG">Búlgara</option>
                                    <option value="BY">Bielorrusa</option>
                                    <option value="CH">Suiza</option>
                                    <option value="CY">Chipriota</option>
                                    <option value="CZ">Checa</option>
                                    <option value="DE">Alemana</option>
                                    <option value="DK">Danesa</option>
                                    <option value="EE">Estonia</option>
                                    <option value="ES">Española</option>
                                    <option value="FI">Finlandesa</option>
                                    <option value="FR">Francesa</option>
                                    <option value="GB">Británica</option>
                                    <option value="GR">Griega</option>
                                    <option value="HR">Croata</option>
                                    <option value="HU">Húngara</option>
                                    <option value="IE">Irlandesa</option>
                                    <option value="IS">Islandesa</option>
                                    <option value="IT">Italiana</option>
                                    <option value="LI">Liechtenstein</option>
                                    <option value="LT">Lituana</option>
                                    <option value="LU">Luxemburguesa</option>
                                    <option value="LV">Letona</option>
                                    <option value="MC">Monegasca</option>
                                    <option value="MD">Moldava</option>
                                    <option value="ME">Montenegrina</option>
                                    <option value="MK">Macedonia del Norte</option>
                                    <option value="MT">Maltesa</option>
                                    <option value="NL">Holandesa</option>
                                    <option value="NO">Noruega</option>
                                    <option value="PL">Polaca</option>
                                    <option value="PT">Portuguesa</option>
                                    <option value="RO">Rumana</option>
                                    <option value="RS">Serbia</option>
                                    <option value="RU">Rusa</option>
                                    <option value="SE">Sueca</option>
                                    <option value="SI">Eslovena</option>
                                    <option value="SK">Eslovaca</option>
                                    <option value="SM">San Marino</option>
                                    <option value="UA">Ucraniana</option>
                                    <option value="VA">Vaticana</option>
                                </select>
                                <div class="error-space"></div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('tax_id') ?></label>
                            <input type="text" class="form-control" name="tax_id" placeholder="NIE/DNI/NIF">
                        </div>
                    </div>
                        </div>

                        <!-- 2. Contact Details -->
                        <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3">📞 2. <?= t('contact_details') ?></h5>
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('residential_address') ?> *</label>
                                <input type="text" class="form-control" name="residential_address" required>
                                <div class="error-space"></div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('postal_code') ?> *</label>
                                <input type="text" class="form-control" name="postal_code" required>
                                <div class="error-space"></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('city') ?> *</label>
                                <input type="text" class="form-control" name="city" required>
                                <div class="error-space"></div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('region_state') ?> *</label>
                                <input type="text" class="form-control" name="region" required>
                                <div class="error-space"></div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('country') ?> *</label>
                                <select class="form-select" name="country" required>
                                    <option value="">Seleccionar País</option>
                                    <option value="AD">Andorra</option>
                                    <option value="AL">Albania</option>
                                    <option value="AT">Austria</option>
                                    <option value="BA">Bosnia y Herzegovina</option>
                                    <option value="BE">Bélgica</option>
                                    <option value="BG">Bulgaria</option>
                                    <option value="BY">Bielorrusia</option>
                                    <option value="CH">Suiza</option>
                                    <option value="CY">Chipre</option>
                                    <option value="CZ">República Checa</option>
                                    <option value="DE">Alemania</option>
                                    <option value="DK">Dinamarca</option>
                                    <option value="EE">Estonia</option>
                                    <option value="ES">España</option>
                                    <option value="FI">Finlandia</option>
                                    <option value="FR">Francia</option>
                                    <option value="GB">Reino Unido</option>
                                    <option value="GR">Grecia</option>
                                    <option value="HR">Croacia</option>
                                    <option value="HU">Hungría</option>
                                    <option value="IE">Irlanda</option>
                                    <option value="IS">Islandia</option>
                                    <option value="IT">Italia</option>
                                    <option value="LI">Liechtenstein</option>
                                    <option value="LT">Lituania</option>
                                    <option value="LU">Luxemburgo</option>
                                    <option value="LV">Letonia</option>
                                    <option value="MC">Mónaco</option>
                                    <option value="MD">Moldavia</option>
                                    <option value="ME">Montenegro</option>
                                    <option value="MK">Macedonia del Norte</option>
                                    <option value="MT">Malta</option>
                                    <option value="NL">Países Bajos</option>
                                    <option value="NO">Noruega</option>
                                    <option value="PL">Polonia</option>
                                    <option value="PT">Portugal</option>
                                    <option value="RO">Rumanía</option>
                                    <option value="RS">Serbia</option>
                                    <option value="RU">Rusia</option>
                                    <option value="SE">Suecia</option>
                                    <option value="SI">Eslovenia</option>
                                    <option value="SK">Eslovaquia</option>
                                    <option value="SM">San Marino</option>
                                    <option value="UA">Ucrania</option>
                                    <option value="VA">Vaticano</option>
                                </select>
                                <div class="error-space"></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('phone_number_mobile') ?> *</label>
                                <input type="tel" class="form-control" name="phone_number" required>
                                <div class="error-space"></div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('email_address') ?> *</label>
                                <input type="email" class="form-control" name="email_address" required>
                                <div class="error-space"></div>
                            </div>
                        </div>
                    </div>
                        </div>

                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle"></i> 
                            <strong>Nota:</strong> Documentación adicional puede ser solicitada durante nuestro proceso de verificación KYC para completar la configuración de su cuenta.
                        </div>
                        
                        <!-- 3. Identity Verification -->
                        <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3">🆔 3. <?= t('identity_verification') ?></h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('id_type_provided') ?> *</label>
                            <select class="form-select" name="id_type" required>
                                <option value=""><?= t('select_id_type') ?></option>
                                <option value="passport"><?= t('passport') ?></option>
                                <option value="national_id"><?= t('national_id') ?></option>
                                <option value="driving_license"><?= t('driving_license') ?></option>
                                <option value="residence_permit">Permiso de Residencia</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('id_document_number') ?> *</label>
                            <input type="text" class="form-control" name="id_number" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('country_of_issue') ?> *</label>
                            <select class="form-select" name="id_country" required>
                                <option value="">Seleccionar País</option>
                                <option value="AD">Andorra</option>
                                <option value="AL">Albania</option>
                                <option value="AT">Austria</option>
                                <option value="BA">Bosnia y Herzegovina</option>
                                <option value="BE">Bélgica</option>
                                <option value="BG">Bulgaria</option>
                                <option value="BY">Bielorrusia</option>
                                <option value="CH">Suiza</option>
                                <option value="CY">Chipre</option>
                                <option value="CZ">República Checa</option>
                                <option value="DE">Alemania</option>
                                <option value="DK">Dinamarca</option>
                                <option value="EE">Estonia</option>
                                <option value="ES">España</option>
                                <option value="FI">Finlandia</option>
                                <option value="FR">Francia</option>
                                <option value="GB">Reino Unido</option>
                                <option value="GR">Grecia</option>
                                <option value="HR">Croacia</option>
                                <option value="HU">Hungría</option>
                                <option value="IE">Irlanda</option>
                                <option value="IS">Islandia</option>
                                <option value="IT">Italia</option>
                                <option value="LI">Liechtenstein</option>
                                <option value="LT">Lituania</option>
                                <option value="LU">Luxemburgo</option>
                                <option value="LV">Letonia</option>
                                <option value="MC">Mónaco</option>
                                <option value="MD">Moldavia</option>
                                <option value="ME">Montenegro</option>
                                <option value="MK">Macedonia del Norte</option>
                                <option value="MT">Malta</option>
                                <option value="NL">Países Bajos</option>
                                <option value="NO">Noruega</option>
                                <option value="PL">Polonia</option>
                                <option value="PT">Portugal</option>
                                <option value="RO">Rumanía</option>
                                <option value="RS">Serbia</option>
                                <option value="RU">Rusia</option>
                                <option value="SE">Suecia</option>
                                <option value="SI">Eslovenia</option>
                                <option value="SK">Eslovaquia</option>
                                <option value="SM">San Marino</option>
                                <option value="UA">Ucrania</option>
                                <option value="VA">Vaticano</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('date_of_issue') ?></label>
                            <input type="date" class="form-control" name="id_issue_date">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('expiry_date') ?></label>
                            <input type="date" class="form-control" name="id_expiry_date">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('proof_type') ?></label>
                            <select class="form-select" name="proof_type">
                                <option value=""><?= t('select_proof_type') ?></option>
                                <option value="utility_bill"><?= t('utility_bill') ?></option>
                                <option value="bank_statement"><?= t('bank_statement') ?></option>
                                <option value="rental_agreement"><?= t('rental_agreement') ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= t('upload_id') ?></label>
                            <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= t('proof_of_address_3months') ?></label>
                            <input type="file" class="form-control" name="address_proof" accept=".pdf,.jpg,.png">
                        </div>
                    </div>
                        </div>

                        <!-- 4. Employment & Income Information -->
                        <div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3">💼 4. <?= t('employment_income_info') ?></h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('employment_status') ?> *</label>
                            <select class="form-select" name="employment_status" required>
                                <option value=""><?= t('select_status') ?></option>
                                <option value="employed"><?= t('employed') ?></option>
                                <option value="self_employed"><?= t('self_employed') ?></option>
                                <option value="unemployed"><?= t('unemployed') ?></option>
                                <option value="retired"><?= t('retired') ?></option>
                                <option value="student"><?= t('student') ?></option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('occupation_job_title') ?></label>
                            <input type="text" class="form-control" name="occupation">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('employer_name') ?></label>
                            <input type="text" class="form-control" name="employer_name">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= t('monthly_income') ?></label>
                            <div class="input-group">
                                <span class="input-group-text">€</span>
                                <input type="number" class="form-control" name="monthly_income">
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= t('sources_of_funds') ?></label>
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check">
                                    <input type="checkbox" name="funds_source[]" value="salary" id="salary">
                                    <label for="salary"><?= t('salary') ?></label>
                                </div>
                                <div class="form-check">
                                    <input type="checkbox" name="funds_source[]" value="pension" id="pension">
                                    <label for="pension"><?= t('pension') ?></label>
                                </div>
                                <div class="form-check">
                                    <input type="checkbox" name="funds_source[]" value="investments" id="investments">
                                    <label for="investments"><?= t('investments') ?></label>
                                </div>
                            </div>
                        </div>
                    </div>
                        </div>

                        <!-- 5. Financial Profile, Preferences & Usage -->
                        <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3">📊 5. <?= t('financial_profile_preferences') ?></h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="field-container">
                                <label class="form-label"><?= t('account_purpose') ?> *</label>
                                <select class="form-select" name="account_purpose" required>
                                    <option value=""><?= t('select_purpose') ?></option>
                                    <option value="salary_deposit"><?= t('salary_deposit') ?></option>
                                    <option value="savings"><?= t('savings') ?></option>
                                    <option value="daily_expenses"><?= t('daily_expenses') ?></option>
                                    <option value="investments"><?= t('investments') ?></option>
                                </select>
                                <div class="error-space"></div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= t('deposits_per_month') ?></label>
                            <div class="input-group">
                                <span class="input-group-text">€</span>
                                <input type="number" class="form-control" name="monthly_deposits">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="form-check">
                                <input type="checkbox" name="debit_card" value="yes" id="card">
                                <label for="card"><?= t('debit_card_required') ?></label>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="form-check">
                                <input type="checkbox" name="online_banking" value="yes" id="online">
                                <label for="online"><?= t('online_banking') ?></label>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="form-check">
                                <input type="checkbox" name="notifications" value="yes" id="notifications">
                                <label for="notifications"><?= t('enable_notifications') ?></label>
                            </div>
                        </div>
                    </div>
                        </div>

                        <!-- 6. Politically Exposed Person (PEP) & AML Check -->
                        <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3">🛡️ 6. <?= t('pep_aml_check') ?></h5>
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label class="form-label"><?= t('are_you_pep') ?></label>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex gap-2">
                                        <div class="form-check">
                                            <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                            <label for="pep_yes"><?= t('yes') ?></label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                            <label for="pep_no"><?= t('no') ?></label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label class="form-label"><?= t('convicted_financial_crimes') ?></label>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex gap-2">
                                        <div class="form-check">
                                            <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                            <label for="crimes_yes"><?= t('yes') ?></label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                            <label for="crimes_no"><?= t('no') ?></label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label class="form-label"><?= t('us_person_fatca') ?></label>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex gap-2">
                                        <div class="form-check">
                                            <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                            <label for="us_yes"><?= t('yes') ?></label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="us_person" value="no" id="us_no" required>
                                            <label for="us_no"><?= t('no') ?></label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Legal Agreements & Declarations -->
                        <div class="consent-item">
                            <h6><i class="bi bi-exclamation-triangle"></i> <?= t('aml_declaration') ?></h6>
                            <p><?= t('aml_declaration_text') ?></p>
                        </div>
                        <div class="consent-item">
                            <h6><i class="bi bi-shield-lock"></i> <?= t('data_protection_privacy') ?></h6>
                            <p><?= t('data_protection_text') ?></p>
                        </div>
                        <div class="consent-item">
                            <h6><i class="bi bi-file-text"></i> <?= t('terms_conditions') ?></h6>
                            <p><?= t('terms_conditions_text') ?></p>
                        </div>
                        <div class="consent-item">
                            <h6><i class="bi bi-check-circle"></i> <?= t('information_accuracy') ?></h6>
                            <p><?= t('information_accuracy_text') ?></p>
                        </div>

                        <!-- Agreement Section -->
                        <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                            <h5><?= t('digital_consent_signature') ?></h5>
                            <p><?= t('digital_signature_text') ?></p>
                            
                            <div class="d-flex align-items-center justify-content-center gap-3 mb-3">
                                <span><?= t('i_do_not_agree') ?></span>
                                <label class="toggle-switch">
                                    <input type="checkbox" id="consent_toggle" name="consent_agreement" required>
                                    <span class="slider"></span>
                                </label>
                                <span><?= t('i_agree_consent') ?></span>
                            </div>
                            
                            <div class="mt-3">
                                <small class="text-light mt-2 d-block"><?= t('date') ?>: <?php echo date('d/m/Y'); ?></small>
                                <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        
                        <div class="text-center mt-4">
                            <button type="submit" id="submit_btn" class="btn btn-primary btn-lg btn-submit" disabled>
                                <?= t('submit_personal_application') ?> <i class="fas fa-arrow-right ms-2"></i>
                            </button>
                        </div>
                        
                        <!-- Branding Section -->
                        <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                            <div class="brand-logo mb-2">
                                <img src="../../assets/images/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../es/legal.html#terms-conditions" class="text-white-50 text-decoration-none"><?= t('terms_conditions') ?></a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../es/legal.html#privacy-policy" class="text-white-50 text-decoration-none"><?= t('privacy_policy') ?></a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../es/about.html#faqs" class="text-white-50 text-decoration-none"><?= t('help') ?></a></li>
            </ul>
            <p class="small mb-0"><?= t('copyright') ?></p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        console.log('JavaScript is loading...');
    </script>
    <script>
        // Simple consent toggle functionality + validation
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded, looking for elements...');
            
            const toggle = document.getElementById('consent_toggle');
            const submitBtn = document.getElementById('submit_btn');
            const form = document.querySelector('form');
            
            console.log('Toggle found:', !!toggle);
            console.log('Submit button found:', !!submitBtn);
            console.log('Form found:', !!form);
            
            if (toggle && submitBtn) {
                toggle.addEventListener('change', function() {
                    submitBtn.disabled = !this.checked;
                });
                console.log('Consent toggle setup complete');
                console.log('Submit button disabled:', submitBtn.disabled);
            }
            
            // Required fields validation with border colors
            const requiredFields = [
                'first_name', 'last_name', 'date_of_birth', 'gender', 'nationality', 'marital_status',
                'residential_address', 'email_address', 'phone_number',
                'account_purpose', 'pep_status', 'financial_crimes', 'us_person'
            ];
            
            function validateField(fieldName) {
                let field = document.querySelector(`[name="${fieldName}"]`);
                if (!field) return true;
                
                let isValid = false;
                if (field.type === 'radio') {
                    const radioGroup = document.querySelectorAll(`[name="${fieldName}"]`);
                    isValid = Array.from(radioGroup).some(radio => radio.checked);
                    radioGroup.forEach(radio => {
                        radio.style.outline = isValid ? '2px solid #28a745' : '2px solid #dc3545';
                    });
                } else {
                    isValid = field.value.trim() !== '';
                    field.style.border = isValid ? '3px solid #28a745' : '3px solid #dc3545';
                    field.style.boxShadow = isValid ? '0 0 0 0.2rem rgba(40, 167, 69, 0.25)' : '0 0 0 0.2rem rgba(220, 53, 69, 0.25)';
                }
                
                // Error message
                const container = field.closest('.mb-3') || field.parentNode;
                let errorMsg = container.querySelector('.inline-error');
                if (!isValid) {
                    if (!errorMsg) {
                        errorMsg = document.createElement('div');
                        errorMsg.className = 'inline-error';
                        errorMsg.style.cssText = 'color: #dc3545; font-size: 14px; margin-top: 5px; font-weight: 600;';
                        container.appendChild(errorMsg);
                    }
                    errorMsg.textContent = 'Este campo es obligatorio';
                } else if (errorMsg) {
                    errorMsg.remove();
                }
                
                return isValid;
            }
            
            // Real-time validation function
            function validateFieldRealTime(fieldName) {
                let field = document.querySelector(`[name="${fieldName}"]`);
                if (!field) return;
                
                let isValid = false;
                if (field.type === 'radio') {
                    const radioGroup = document.querySelectorAll(`[name="${fieldName}"]`);
                    isValid = Array.from(radioGroup).some(radio => radio.checked);
                    radioGroup.forEach(radio => {
                        radio.classList.remove('radio-error', 'radio-valid');
                        radio.classList.add(isValid ? 'radio-valid' : 'radio-error');
                    });
                } else {
                    isValid = field.value.trim() !== '';
                    field.classList.remove('field-error', 'field-valid');
                    field.classList.add(isValid ? 'field-valid' : 'field-error');
                }
                
                // Handle error messages
                const container = field.closest('.field-container');
                if (container) {
                    const errorSpace = container.querySelector('.error-space');
                    let errorMsg = errorSpace.querySelector('.inline-error');
                    if (!isValid) {
                        if (!errorMsg) {
                            errorMsg = document.createElement('div');
                            errorMsg.className = 'inline-error';
                            errorSpace.appendChild(errorMsg);
                        }
                        errorMsg.textContent = 'Este campo es obligatorio';
                    } else if (errorMsg) {
                        errorMsg.remove();
                    }
                }
            }
            
            // Add real-time validation listeners
            requiredFields.forEach(fieldName => {
                const field = document.querySelector(`[name="${fieldName}"]`);
                if (field) {
                    if (field.type === 'radio') {
                        const radioGroup = document.querySelectorAll(`[name="${fieldName}"]`);
                        radioGroup.forEach(radio => {
                            radio.addEventListener('change', () => validateFieldRealTime(fieldName));
                        });
                    } else {
                        field.addEventListener('blur', () => validateFieldRealTime(fieldName));
                        field.addEventListener('input', () => validateFieldRealTime(fieldName));
                    }
                }
            });
            
            // Add click handler to submit button
            if (submitBtn) {
                submitBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    let firstError = null;
                    
                    // Force red borders on ALL empty required fields
                    requiredFields.forEach(fieldName => {
                        let field = document.querySelector(`[name="${fieldName}"]`);
                        if (field && field.value.trim() === '') {
                            field.classList.add('field-error');
                            if (!firstError) firstError = field;
                            
                            // Show error in reserved space
                            const container = field.closest('.field-container');
                            if (container) {
                                const errorSpace = container.querySelector('.error-space');
                                let errorMsg = errorSpace.querySelector('.inline-error');
                                if (!errorMsg) {
                                    errorMsg = document.createElement('div');
                                    errorMsg.className = 'inline-error';
                                    errorSpace.appendChild(errorMsg);
                                }
                                errorMsg.textContent = 'Este campo es obligatorio';
                            }
                        }
                    });
                    
                    // Check radio buttons
                    ['pep_status', 'financial_crimes', 'us_person'].forEach(fieldName => {
                        const radioGroup = document.querySelectorAll(`[name="${fieldName}"]`);
                        const isChecked = Array.from(radioGroup).some(radio => radio.checked);
                        if (!isChecked) {
                            radioGroup.forEach(radio => radio.classList.add('radio-error'));
                            if (!firstError) firstError = radioGroup[0];
                        }
                    });
                    
                    // Check consent
                    if (!toggle.checked) {
                        if (!firstError) firstError = toggle;
                    }
                    
                    // Submit form if valid or focus on first error
                    if (firstError) {
                        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        firstError.focus();
                    } else {
                        // Copy fields for approval system compatibility
                        const addressField = document.getElementById('address_hidden');
                        const residentialAddress = document.querySelector('[name="residential_address"]');
                        if (addressField && residentialAddress) {
                            addressField.value = residentialAddress.value;
                        }
                        
                        // Set primary_funds_source from account_purpose
                        const primaryFundsField = document.getElementById('primary_funds_hidden');
                        const accountPurpose = document.querySelector('[name="account_purpose"]');
                        if (primaryFundsField && accountPurpose) {
                            primaryFundsField.value = accountPurpose.value;
                        }
                        
                        // All validation passed - submit the form
                        form.submit();
                    }
                });
            }
            
            // Set date constraints
            const dobField = document.querySelector('input[name="date_of_birth"]');
            if (dobField) {
                const maxDate = new Date();
                maxDate.setFullYear(maxDate.getFullYear() - 18);
                dobField.max = maxDate.toISOString().split('T')[0];
            }
            
            const issueDate = document.querySelector('input[name="id_issue_date"]');
            const expiryDate = document.querySelector('input[name="id_expiry_date"]');
            if (issueDate) issueDate.max = new Date().toISOString().split('T')[0];
            if (expiryDate) expiryDate.min = new Date().toISOString().split('T')[0];
            
            // Make entire date field area clickable
            const dateFields = document.querySelectorAll('input[type="date"]');
            dateFields.forEach(field => {
                const container = field.closest('.mb-3');
                const label = container ? container.querySelector('label') : null;
                
                // Add click handler to field itself
                field.addEventListener('click', function() {
                    try {
                        this.showPicker();
                    } catch(e) {
                        this.focus();
                    }
                });
                
                // Make label clickable
                if (label) {
                    label.style.cursor = 'pointer';
                    label.addEventListener('click', function(e) {
                        e.preventDefault();
                        field.focus();
                        try {
                            field.showPicker();
                        } catch(e) {
                            // Fallback for browsers that don't support showPicker
                        }
                    });
                }
                
                // Make entire container clickable
                if (container) {
                    container.style.cursor = 'pointer';
                    container.addEventListener('click', function(e) {
                        if (e.target === field || e.target === label) return;
                        field.focus();
                        try {
                            field.showPicker();
                        } catch(e) {
                            // Fallback for browsers that don't support showPicker
                        }
                    });
                }
            });
        });
    </script>
</body>
</html>