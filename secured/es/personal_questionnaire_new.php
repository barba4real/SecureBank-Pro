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
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .form-container { background: rgba(255,255,255,0.95); border-radius: 20px; padding: 30px; margin: 100px auto 50px; max-width: 800px; }
        .section { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
        .toggle-switch { position: relative; display: inline-block; width: 60px; height: 34px; }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 34px; }
        .slider:before { position: absolute; content: ""; height: 26px; width: 26px; left: 4px; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: #2196F3; }
        input:checked + .slider:before { transform: translateX(26px); }
        .btn-submit:disabled { opacity: 0.5; cursor: not-allowed; }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-container">
            <div class="text-center mb-4">
                <h2><?= t('personal_application_title') ?></h2>
                <p><?= t('individual_banking_subtitle') ?></p>
            </div>

            <form method="POST" action="../process_personal_application_simple.php" enctype="multipart/form-data">
                <input type="hidden" name="lang" value="es">
                
                <!-- Personal Information -->
                <div class="section">
                    <h5 class="text-primary mb-3">👤 <?= t('personal_information') ?></h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('first_name') ?> *</label>
                            <input type="text" class="form-control" name="first_name" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('middle_name') ?></label>
                            <input type="text" class="form-control" name="middle_name">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('last_name') ?> *</label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= t('date_of_birth') ?> *</label>
                            <input type="date" class="form-control" name="date_of_birth" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= t('email_address') ?> *</label>
                            <input type="email" class="form-control" name="email_address" required>
                        </div>
                    </div>
                </div>

                <!-- Contact Details -->
                <div class="section">
                    <h5 class="text-primary mb-3">📞 <?= t('contact_details') ?></h5>
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label"><?= t('residential_address') ?> *</label>
                            <input type="text" class="form-control" name="residential_address" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?= t('phone_number_mobile') ?> *</label>
                            <input type="tel" class="form-control" name="phone_number" required>
                        </div>
                    </div>
                </div>

                <!-- Identity Verification -->
                <div class="section">
                    <h5 class="text-primary mb-3">🆔 <?= t('identity_verification') ?></h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= t('id_type_provided') ?> *</label>
                            <select class="form-select" name="id_type" required>
                                <option value=""><?= t('select_id_type') ?></option>
                                <option value="passport"><?= t('passport') ?></option>
                                <option value="national_id"><?= t('national_id') ?></option>
                                <option value="driving_license"><?= t('driving_license') ?></option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= t('id_document_number') ?> *</label>
                            <input type="text" class="form-control" name="id_number" required>
                        </div>
                    </div>
                </div>

                <!-- Employment Information -->
                <div class="section">
                    <h5 class="text-primary mb-3">💼 <?= t('employment_income_info') ?></h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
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
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><?= t('monthly_income') ?></label>
                            <div class="input-group">
                                <span class="input-group-text">€</span>
                                <input type="number" class="form-control" name="monthly_income">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Compliance Questions -->
                <div class="section">
                    <h5 class="text-primary mb-3">🛡️ <?= t('pep_aml_check') ?></h5>
                    <div class="mb-3">
                        <label class="form-label"><?= t('are_you_pep') ?> *</label>
                        <div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="pep_status" value="yes" required>
                                <label class="form-check-label"><?= t('yes') ?></label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="pep_status" value="no" required>
                                <label class="form-check-label"><?= t('no') ?></label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Agreement Section -->
                <div class="section text-center">
                    <h5 class="text-primary mb-3">📋 <?= t('digital_consent_signature') ?></h5>
                    <p><?= t('digital_signature_text') ?></p>
                    
                    <div class="d-flex align-items-center justify-content-center gap-3 mb-3">
                        <span><?= t('i_do_not_agree') ?></span>
                        <label class="toggle-switch">
                            <input type="checkbox" id="consent_toggle" name="consent_agreement" required>
                            <span class="slider"></span>
                        </label>
                        <span><?= t('i_agree_consent') ?></span>
                    </div>
                    
                    <button type="submit" id="submit_btn" class="btn btn-primary btn-lg btn-submit" disabled>
                        <?= t('submit_personal_application') ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Simple slider functionality
        const toggle = document.getElementById('consent_toggle');
        const submitBtn = document.getElementById('submit_btn');
        
        toggle.addEventListener('change', function() {
            submitBtn.disabled = !this.checked;
        });
        
        // Set max date for date of birth (18 years ago)
        const dobField = document.querySelector('input[name="date_of_birth"]');
        const maxDate = new Date();
        maxDate.setFullYear(maxDate.getFullYear() - 18);
        dobField.max = maxDate.toISOString().split('T')[0];
    </script>
</body>
</html>