<?php
session_start();
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Richiesta Conto Cointestato - EurosBnks</title>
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
            <a class="navbar-brand d-flex align-items-center" href="../../it/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Attiva/disattiva navigazione">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../it/index.html">Home</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../it/index.html#accounts-personal">Privati</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../it/index.html#accounts-business">Aziende</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../it/about.html">Chi siamo</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../it/about.html#faqs">Aiuto</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Accedi</a>
                    <a href="account_types.php" class="btn btn-primary">Richiedi ora</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Indietro
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-users fa-3x mb-3"></i>
                    <h3>Richiesta Conto Cointestato</h3>
                    <p>Servizi bancari condivisi per coppie e famiglie</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_joint_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="it">
                            
                            <!-- 1. Account Type and Purpose -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏦 1. Tipo di conto e finalità</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Tipo di conto cointestato </label>
                                        <select class="form-select" name="joint_account_type" required>
                                            <option value="">Seleziona tipo</option>
                                            <option value="joint_tenants">Cointestatari solidali</option>
                                            <option value="tenants_common">Comproprietari</option>
                                            <option value="either_or">Uno o superstite</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Finalità principale del conto </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Seleziona finalità</option>
                                            <option value="household_expenses">Spese domestiche</option>
                                            <option value="savings">Risparmi congiunti</option>
                                            <option value="business">Operazioni commerciali</option>
                                            <option value="investments">Investimenti</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Primary Applicant (Holder 1) -->
                            <div style="background: #fff3cd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Richiedente principale (Intestatario 1)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome </label>
                                        <input type="text" class="form-control" name="holder1_first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Secondo nome</label>
                                        <input type="text" class="form-control" name="holder1_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Cognome </label>
                                        <input type="text" class="form-control" name="holder1_last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data di nascita </label>
                                        <input type="date" class="form-control" name="holder1_dob" required onclick="this.showPicker()">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Luogo di nascita </label>
                                        <input type="text" class="form-control" name="holder1_pob">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Sesso </label>
                                        <select class="form-select" name="holder1_gender" required>
                                            <option value="">Seleziona sesso</option>
                                            <option value="male">Maschio</option>
                                            <option value="female">Femmina</option>
                                            <option value="other">Altro</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Stato civile </label>
                                        <select class="form-select" name="holder1_marital_status">
                                            <option value="">Seleziona stato</option>
                                            <option value="single">Celibe/Nubile</option>
                                            <option value="married">Coniugato/a</option>
                                            <option value="divorced">Divorziato/a</option>
                                            <option value="widowed">Vedovo/a</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nazionalità </label>
                                        <select class="form-select" name="holder1_nationality" required>
                                            <option value="">Seleziona nazionalità</option>
                                            <option value="italian">Italiana</option>
                                            <option value="german">Tedesca</option>
                                            <option value="french">Francese</option>
                                            <option value="spanish">Spagnola</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Codice Fiscale </label>
                                        <input type="text" class="form-control" name="holder1_tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Indirizzo di residenza </label>
                                        <input type="text" class="form-control" name="holder1_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Codice postale </label>
                                        <input type="text" class="form-control" name="holder1_postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Città </label>
                                        <input type="text" class="form-control" name="holder1_city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Provincia </label>
                                        <input type="text" class="form-control" name="holder1_region">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Paese </label>
                                        <select class="form-select" name="holder1_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Prefisso</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Numero di telefono </label>
                                        <input type="tel" class="form-control" name="holder1_phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Indirizzo email </label>
                                        <input type="email" class="form-control" name="holder1_email" required>
                                    </div>
                                </div>
                                <!-- Row 7: Employment Status, Occupation, Employer -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Stato occupazionale </label>
                                        <select class="form-select" name="holder1_employment_status" required>
                                            <option value="">Seleziona stato</option>
                                            <option value="employed">Dipendente</option>
                                            <option value="self_employed">Lavoratore autonomo</option>
                                            <option value="unemployed">Disoccupato</option>
                                            <option value="retired">Pensionato</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Professione / Posizione </label>
                                        <input type="text" class="form-control" name="holder1_occupation">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome del datore di lavoro</label>
                                        <input type="text" class="form-control" name="holder1_employer">
                                    </div>
                                </div>
                                <!-- Row 8: Monthly Income, Sources of Funds -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Reddito mensile </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="holder1_income">
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label">Fonte(i) dei fondi</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="salary" id="h1_salary">
                                                <label class="form-check-label" for="h1_salary">Stipendio</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="pension" id="h1_pension">
                                                <label class="form-check-label" for="h1_pension">Pensione</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="investments" id="h1_investments">
                                                <label class="form-check-label" for="h1_investments">Investimenti</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="business" id="h1_business">
                                                <label class="form-check-label" for="h1_business">Attività commerciale</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="family" id="h1_family">
                                                <label class="form-check-label" for="h1_family">Famiglia</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 9: PEP Status -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Persona Politicamente Esposta (PEP) </label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder1_pep" value="yes" id="h1_pep_yes" required>
                                                <label class="form-check-label" for="h1_pep_yes">Sì</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder1_pep" value="no" id="h1_pep_no" required>
                                                <label class="form-check-label" for="h1_pep_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 10: Carica Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carica documento d'identità </label>
                                        <input type="file" class="form-control" name="holder1_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prova di residenza (ultimi 3 mesi) </label>
                                        <input type="file" class="form-control" name="holder1_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Secondary Applicant (Holder 2) -->
                            <div style="background: #d1ecf1; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👥 3. Secondo richiedente (Intestatario 2)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome </label>
                                        <input type="text" class="form-control" name="holder2_first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Secondo nome</label>
                                        <input type="text" class="form-control" name="holder2_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Cognome </label>
                                        <input type="text" class="form-control" name="holder2_last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data di nascita </label>
                                        <input type="date" class="form-control" name="holder2_dob" required onclick="this.showPicker()">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Luogo di nascita </label>
                                        <input type="text" class="form-control" name="holder2_pob">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Sesso </label>
                                        <select class="form-select" name="holder2_gender" required>
                                            <option value="">Seleziona sesso</option>
                                            <option value="male">Maschio</option>
                                            <option value="female">Femmina</option>
                                            <option value="other">Altro</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Stato civile </label>
                                        <select class="form-select" name="holder2_marital_status">
                                            <option value="">Seleziona stato</option>
                                            <option value="single">Celibe/Nubile</option>
                                            <option value="married">Coniugato/a</option>
                                            <option value="divorced">Divorziato/a</option>
                                            <option value="widowed">Vedovo/a</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nazionalità </label>
                                        <select class="form-select" name="holder2_nationality" required>
                                            <option value="">Seleziona nazionalità</option>
                                            <option value="italian">Italiana</option>
                                            <option value="german">Tedesca</option>
                                            <option value="french">Francese</option>
                                            <option value="spanish">Spagnola</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Codice Fiscale </label>
                                        <input type="text" class="form-control" name="holder2_tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Indirizzo di residenza </label>
                                        <input type="text" class="form-control" name="holder2_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Codice postale </label>
                                        <input type="text" class="form-control" name="holder2_postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Città </label>
                                        <input type="text" class="form-control" name="holder2_city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Provincia </label>
                                        <input type="text" class="form-control" name="holder2_region">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Paese </label>
                                        <select class="form-select" name="holder2_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Prefisso</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Numero di telefono </label>
                                        <input type="tel" class="form-control" name="holder2_phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Indirizzo email </label>
                                        <input type="email" class="form-control" name="holder2_email" required>
                                    </div>
                                </div>
                                <!-- Row 7: Employment Status, Occupation, Employer -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Stato occupazionale </label>
                                        <select class="form-select" name="holder2_employment_status" required>
                                            <option value="">Seleziona stato</option>
                                            <option value="employed">Dipendente</option>
                                            <option value="self_employed">Lavoratore autonomo</option>
                                            <option value="unemployed">Disoccupato</option>
                                            <option value="retired">Pensionato</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Professione / Posizione </label>
                                        <input type="text" class="form-control" name="holder2_occupation">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome del datore di lavoro</label>
                                        <input type="text" class="form-control" name="holder2_employer">
                                    </div>
                                </div>
                                <!-- Row 8: Monthly Income, Sources of Funds -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Reddito mensile </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="holder2_income">
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label">Fonte(i) dei fondi</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="salary" id="h2_salary">
                                                <label class="form-check-label" for="h2_salary">Stipendio</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="pension" id="h2_pension">
                                                <label class="form-check-label" for="h2_pension">Pensione</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="investments" id="h2_investments">
                                                <label class="form-check-label" for="h2_investments">Investimenti</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="business" id="h2_business">
                                                <label class="form-check-label" for="h2_business">Attività commerciale</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="family" id="h2_family">
                                                <label class="form-check-label" for="h2_family">Famiglia</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 9: PEP Status -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Persona Politicamente Esposta (PEP) </label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder2_pep" value="yes" id="h2_pep_yes" required>
                                                <label class="form-check-label" for="h2_pep_yes">Sì</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder2_pep" value="no" id="h2_pep_no" required>
                                                <label class="form-check-label" for="h2_pep_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 10: Carica Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carica documento d'identità </label>
                                        <input type="file" class="form-control" name="holder2_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prova di residenza (ultimi 3 mesi) </label>
                                        <input type="file" class="form-control" name="holder2_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 4. Joint Account Activity -->
                            <div style="background: #d4edda; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📈 4. Attività del conto cointestato</h5>
                                <!-- Row 1: Deposits, Withdrawals, Third-party -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Depositi / mese </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Prelievi / mese </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_withdrawals">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Transazioni con terzi? </label>
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="third_party" value="yes" id="third_yes">
                                                <label class="form-check-label" for="third_yes">Sì</label>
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
                                        <label class="form-label">Paesi per fondi in entrata</label>
                                        <select class="form-select" name="incoming_countries">
                                            <option value="">Seleziona paese</option>
                                            <option value="IT">Italia</option>
                                            <option value="DE">Germania</option>
                                            <option value="FR">Francia</option>
                                            <option value="ES">Spagna</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Paesi per fondi in uscita</label>
                                        <select class="form-select" name="outgoing_countries">
                                            <option value="">Seleziona paese</option>
                                            <option value="IT">Italia</option>
                                            <option value="DE">Germania</option>
                                            <option value="FR">Francia</option>
                                            <option value="ES">Spagna</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Sources of Funds -->
                                <div class="mb-3">
                                    <label class="form-label">Fonte(i) dei fondi</label>
                                    <div class="d-flex flex-wrap gap-3">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="salary" id="funds_salary">
                                            <label class="form-check-label" for="funds_salary">Stipendio</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="pension" id="funds_pension">
                                            <label class="form-check-label" for="funds_pension">Pensione</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="investments" id="funds_investments">
                                            <label class="form-check-label" for="funds_investments">Investimenti</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="business" id="funds_business">
                                            <label class="form-check-label" for="funds_business">Attività commerciale</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="family" id="funds_family">
                                            <label class="form-check-label" for="funds_family">Famiglia</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Account Access & Services -->
                            <div style="background: #f8d7da; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🔒 5. Accesso al conto e servizi</h5>
                                <!-- Row 1: Account Operation, Debit Cards, Spending Limits -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Gestione del conto </label>
                                        <select class="form-select" name="operation_type" required>
                                            <option value="">Seleziona tipo di gestione</option>
                                            <option value="either">Qualsiasi intestatario indipendentemente</option>
                                            <option value="both">Entrambi devono approvare</option>
                                            <option value="conditions">Specificare condizioni</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Carte di debito necessarie</label>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="debit_cards" value="yes" id="cards">
                                            <label class="form-check-label" for="cards">Sì</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Limiti di spesa</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="spending_limit" placeholder="Importo">
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 2: Transaction Notifications -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Notifiche delle transazioni?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="notifications" value="yes" id="notif_yes">
                                                <label class="form-check-label" for="notif_yes">Sì</label>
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
                                        <label class="form-label">Internet Banking per entrambi?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="online_banking" value="yes" id="online_yes">
                                                <label class="form-check-label" for="online_yes">Sì</label>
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
                                <h5 class="text-primary mb-3">🛡️ 6. Dichiarazioni fiscali e di conformità</h5>
                                <!-- Row 1: U.S. Persons under FATCA -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Persone statunitensi sotto FATCA?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="us_persons" value="yes" id="us_yes">
                                                <label class="form-check-label" for="us_yes">Sì</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="us_persons" value="no" id="us_no">
                                                <label class="form-check-label" for="us_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 3: Carica Forms -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carica modulo W-9 (se applicabile)</label>
                                        <input type="file" class="form-control" name="w9_forms" accept=".pdf">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 7. Legal Agreements & Declarations -->
                            <div style="background: #e2e3e5; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📜 7. Accordi legali e dichiarazioni</h5>
                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Dichiarazione antiriciclaggio</h6>
                                    <p>Confermiamo che tutti i fondi depositati in questo conto proverranno da fonti legittime e rispetteranno le normative antiriciclaggio.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Protezione dei dati e privacy</h6>
                                    <p>Consentiamo al trattamento dei nostri dati personali per l'apertura del conto, la manutenzione e la conformità normativa sotto il GDPR.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Termini e condizioni</h6>
                                    <p>Accettiamo i Termini e Condizioni della banca, l'Informativa sulla Privacy e tutti i regolamenti bancari e le commissioni applicabili.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Accuratezza delle informazioni</h6>
                                    <p>Confermiamo che tutte le informazioni fornite in questa richiesta sono accurate, complete e veritiere secondo la nostra migliore conoscenza.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Comprensione della responsabilità congiunta</h6>
                                    <p>Comprendiamo che entrambi i titolari del conto sono ugualmente responsabili per il conto e le sue attività.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Firma digitale di consenso</h5>
                                    <p class="mb-3">Spostando il pulsante sottostante, entrambi i richiedenti forniscono la firma digitale e il consenso a tutte le dichiarazioni sopra.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>NON ACCETTIAMO</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>ACCETTIAMO E CONSENTIAMO</span>
                                    </div>
                                    

                                    <small class="text-light mt-2 d-block">Data: <?php echo date('d/m/Y'); ?></small>
                                    <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <!-- 8. Richiesto Documents Checklist -->
                            <div style="background: #e0f2f1; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Lista di controllo documenti richiesti</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Documento d'identità valido per entrambi i richiedenti</div>
                                        <div class="checklist-item">✓ Prova di residenza per entrambi</div>
                                        <div class="checklist-item">✓ Prova di reddito (opzionale)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Moduli FATCA/CRS (se applicabile)</div>
                                        <div class="checklist-item">✓ Accordo di conto cointestato</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Invia richiesta conto cointestato <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Powered by EurosBnks - Banca europea sicura</small>
                            </div>
                        </form>
                    </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../it/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Termini e Condizioni</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../it/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Informativa sulla Privacy</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../it/about.html#faqs" class="text-white-50 text-decoration-none">Aiuto</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Tutti i diritti riservati.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/questionnaire.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script src="../js/beautiful-validation.js"></script>
</body>
</html>