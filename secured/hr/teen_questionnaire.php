<?php
session_start();
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zahtjev za Tinejdžerski Račun - EurosBnks</title>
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
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/index.html">Početna</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/index.html#accounts-personal">Privatni</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/index.html#accounts-business">Poslovni</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/about.html">O nama</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/about.html#faqs">Pomoć</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Prijava</a>
                    <a href="account_types.php" class="btn btn-primary">Prijavite se sada</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Natrag
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-user-graduate fa-3x mb-3"></i>
                    <h3>Zahtjev za Tinejdžerski Račun</h3>
                    <p>Bankarstvo za tinejdžere s roditeljskim nadzorom</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_teen_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="hr">
                            
                            <!-- 1. Personal Information -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. Osobni Podaci</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ime </label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Srednje ime</label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Prezime </label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Datum rođenja </label>
                                        <input type="date" class="form-control" name="dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>" min="<?php echo date('Y-m-d', strtotime('-17 years')); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Mjesto rođenja </label>
                                        <input type="text" class="form-control" name="pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Spol </label>
                                        <select class="form-select" name="gender" required>
                                            <option value="">Odaberite spol</option>
                                            <option value="male">Muški</option>
                                            <option value="female">Ženski</option>
                                            <option value="other">Ostalo</option>
                                        <option value="residence_permit">Boravišna Dozvola</option></select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Bračno stanje </label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value="">Odaberite stanje</option>
                                            <option value="single">Neoženjen/Neudana</option>
                                            <option value="married">Oženjen/Udana</option>
                                            <option value="divorced">Razveden/a</option>
                                            <option value="widowed">Udovac/Udovica</option>
                                        <option value="residence_permit">Boravišna Dozvola</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Državljanstvo </label>
                                        <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Porezni broj (OIB) </label>
                                        <input type="text" class="form-control" name="tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Adresa stanovanja </label>
                                        <input type="text" class="form-control" name="address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Poštanski broj </label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Grad </label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Regija </label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Zemlja </label>
                                        <select class="form-select" name="country" required><option value="">Select Country</option><option value="residence_permit">Boravišna Dozvola</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Pozivni broj</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Boravišna Dozvola</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Broj telefona </label>
                                        <input type="tel" class="form-control" name="phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">E-mail adresa </label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Parent/Guardian Information -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👪 2. Podaci o Roditelju/Skrbniku </h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ime</label>
                                        <input type="text" class="form-control" name="guardian_first_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Srednje ime</label>
                                        <input type="text" class="form-control" name="guardian_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Prezime</label>
                                        <input type="text" class="form-control" name="guardian_last_name">
                                    </div>
                                </div>
                                <!-- Row 2: Relationship, Nationality, ID Number -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Odnos sa studentom</label>
                                        <select class="form-select" name="guardian_relationship">
                                            <option value="">Odaberite odnos</option>
                                            <option value="parent">Roditelj</option>
                                            <option value="legal_guardian">Zakonski skrbnik</option>
                                            <option value="other">Ostalo</option>
                                        <option value="residence_permit">Boravišna Dozvola</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Državljanstvo skrbnika</label>
                                        <select class="form-select" name="guardian_nationality"><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Broj osobne iskaznice skrbnika</label>
                                        <input type="text" class="form-control" name="guardian_id_number">
                                    </div>
                                </div>
                                <!-- Row 3: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Adresa stanovanja skrbnika</label>
                                        <input type="text" class="form-control" name="guardian_address">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Poštanski broj</label>
                                        <input type="text" class="form-control" name="guardian_postal_code">
                                    </div>
                                </div>
                                <!-- Row 4: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Pozivni broj</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Boravišna Dozvola</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Broj telefona skrbnika</label>
                                        <input type="tel" class="form-control" name="guardian_phone">
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">E-mail adresa skrbnika</label>
                                        <input type="email" class="form-control" name="guardian_email">
                                    </div>
                                </div>
                                <!-- Row 5: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Učitajte važeću osobnu iskaznicu skrbnika</label>
                                        <input type="file" class="form-control" name="guardian_id" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Učitajte dokaz o adresi skrbnika</label>
                                        <input type="file" class="form-control" name="guardian_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                                <hr class="my-4">
                                <!-- Row 6: Consent Confirmation -->
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="guardian_consent" value="yes" id="consent" class="form-check-input">
                                            <label for="consent" class="form-check-label">Ja, roditelj/skrbnik, pristajem na stvaranje tinejdžerskog bankovnog računa za gore navedenog maloljetnika pod mojim nadzorom.</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Identity & Document Verification -->
                            <div style="background: #fef9e7; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. Provjera Identiteta i Dokumenata</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Vrsta priložene osobne iskaznice </label>
                                        <select class="form-select" name="id_type" required>
                                            <option value="">Odaberite vrstu ID-a</option>
                                            <option value="passport">Putovnica</option>
                                            <option value="national_id">Osobna iskaznica</option>
                                            <option value="student_id">Studentska iskaznica</option>
                                            <option value="driving_license">Vozačka dozvola</option>
                                        <option value="residence_permit">Boravišna Dozvola</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Broj ID/Dokumenta </label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Zemlja izdavanja </label>
                                        <select class="form-select" name="id_country" required><option value="">Select Country</option><option value="residence_permit">Boravišna Dozvola</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Datum izdavanja </label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Datum isteka </label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Vrsta dokaza </label>
                                        <select class="form-select" name="proof_type">
                                            <option value="">Odaberite vrstu dokaza</option>
                                            <option value="utility_bill">Račun za komunalije</option>
                                            <option value="bank_statement">Bankovni izvještaj</option>
                                            <option value="school_letter">Pismo škole</option>
                                            <option value="guardian_proof">Dokaz skrbnika</option>
                                        <option value="residence_permit">Boravišna Dozvola</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Učitajte osobnu iskaznicu </label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Dokaz o adresi (zadnja 3 mjeseca) </label>
                                        <input type="file" class="form-control" name="address_proof">
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Academic Details -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🎓 4. Akademski Podaci</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Naziv obrazovne ustanove </label>
                                        <input type="text" class="form-control" name="institution_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Broj studenta </label>
                                        <input type="text" class="form-control" name="enrollment_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Trenutni program studija </label>
                                        <input type="text" class="form-control" name="program_study" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Razina obrazovanja </label>
                                        <select class="form-select" name="education_level" required>
                                            <option value="">Odaberite razinu</option>
                                            <option value="secondary">Srednja škola</option>
                                            <option value="undergraduate">Preddiplomski studij</option>
                                            <option value="postgraduate">Poslijediplomski studij</option>
                                            <option value="other">Ostalo</option>
                                        <option value="residence_permit">Boravišna Dozvola</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Datum diplomiranja </label>
                                        <input type="date" class="form-control" name="graduation_date" required onclick="this.showPicker()" min="<?php echo date('Y-m-d', strtotime('+12 weeks')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Učitajte dokaz o upisu </label>
                                        <input type="file" class="form-control" name="enrollment_proof" accept=".pdf,.jpg,.png" required>
                                        <small class="text-muted">Pismo o prihvaćanju / Studentska iskaznica / Potvrda o upisu</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Financial Profile, Preferences & Usage -->
                            <div style="background: #f0fdfa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💰 5. Financijski Profil, Preferencije i Korištenje</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Svrha računa </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Odaberite svrhu</option>
                                            <option value="salary_deposit">Depozit plaće</option>
                                            <option value="savings">Štednja</option>
                                            <option value="daily_expenses">Dnevni troškovi</option>
                                            <option value="investments">Investicije</option>
                                            <option value="other">Ostalo</option>
                                        <option value="residence_permit">Boravišna Dozvola</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Izvor sredstava </label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value="">Odaberite izvor</option>
                                            <option value="salary">Plaća</option>
                                            <option value="pension">Mirovina</option>
                                            <option value="investments">Investicije</option>
                                            <option value="business">Posao</option>
                                            <option value="family">Obitelj</option>
                                        <option value="residence_permit">Boravišna Dozvola</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Depoziti / mjesec</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Povlačenja / mjesec</label>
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
                                            <label for="card">Potrebna debitna kartica?</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="online_banking" value="yes" id="online">
                                            <label for="online">Internetsko bankarstvo</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="notifications" value="yes" id="notifications">
                                            <label for="notifications">Omogući obavještenja</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Politically Exposed Person (PEP) & AML Check -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Politički Izložena Osoba (PIO) i AML Provjera</h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Jeste li Politički Izložena Osoba (PIO)?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes">Da</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no">Ne</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Jeste li osuđeni za financijske zločine?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                                <label for="crimes_yes">Da</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no">Ne</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Jeste li američka osoba pod FATCA?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes">Da</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no">Ne</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                            </div>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Izjava o Sprječavanju Pranja Novca</h6>
                                    <p>Potvrđujem da će sva sredstva deponirana na ovaj račun biti iz legitimnih izvora i u skladu s AML propisima.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Zaštita Podataka i Privatnost</h6>
                                    <p>Pristajem na obradu mojih osobnih podataka za otvaranje računa, održavanje i regulatornu usklađenost pod GDPR-om.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Uvjeti i Odredbe</h6>
                                    <p>Slažem se s Uvjetima i Odredbama banke, Pravilima o Privatnosti i svim primjenjivim bankovnim propisima i naknadama.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Točnost Informacija</h6>
                                    <p>Potvrđujem da su sve informacije navedene u ovoj prijavi točne, potpune i istinite prema mom najboljem znanju.</p>
                                </div>

                                <!-- Slide Toggle Consent -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Digitalni Potpis Pristanka</h5>
                                    <p class="mb-3">Klizanjem prekidača ispod, dajete svoj digitalni potpis i pristajete na sve gore navedene izjave.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>NE SLAŽEM SE</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>SLAŽEM SE I PRISTAJEM</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Datum: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Pošaljite Tinejdžerski Zahtjev <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Pokreće EurosBnks - Sigurno Europsko Bankarstvo</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../hr/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Uvjeti i Odredbe</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../hr/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Pravila o Privatnosti</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../hr/about.html#faqs" class="text-white-50 text-decoration-none">Pomoć</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Sva prava pridržana.</p>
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