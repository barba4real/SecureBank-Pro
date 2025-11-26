<?php
session_start();
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wniosek o Konto dla Nastolatków - EurosBnks</title>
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
            <a class="navbar-brand d-flex align-items-center" href="../../pl/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/index.html">Strona główna</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/index.html#accounts-personal">Klienci indywidualni</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/index.html#accounts-business">Firmy</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/about.html">O nas</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/about.html#faqs">Pomoc</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Zaloguj się</a>
                    <a href="account_types.php" class="btn btn-primary">Złóż wniosek</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Wstecz
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-user-graduate fa-3x mb-3"></i>
                    <h3>Wniosek o Konto dla Nastolatków</h3>
                    <p>Bankowość dla nastolatków pod nadzorem rodziców</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_teen_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="pl">
                            
                            <!-- 1. Personal Information -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. Dane osobowe</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Imię </label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Drugie imię</label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nazwisko </label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data urodzenia </label>
                                        <input type="date" class="form-control" name="dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>" min="<?php echo date('Y-m-d', strtotime('-17 years')); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Miejsce urodzenia </label>
                                        <input type="text" class="form-control" name="pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Płeć </label>
                                        <select class="form-select" name="gender" required>
                                            <option value="">Wybierz płeć</option>
                                            <option value="male">Mężczyzna</option>
                                            <option value="female">Kobieta</option>
                                            <option value="other">Inna</option>
                                        <option value="residence_permit">Zezwolenie na Pobyt</option></select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Stan cywilny </label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value="">Wybierz stan</option>
                                            <option value="single">Kawaler/Panna</option>
                                            <option value="married">Żonaty/Zamężna</option>
                                            <option value="divorced">Rozwiedziony/a</option>
                                            <option value="widowed">Wdowiec/Wdowa</option>
                                        <option value="residence_permit">Zezwolenie na Pobyt</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Obywatelstwo </label>
                                        <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">PESEL/NIP </label>
                                        <input type="text" class="form-control" name="tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Adres zamieszkania </label>
                                        <input type="text" class="form-control" name="address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kod pocztowy </label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Miasto </label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Województwo </label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kraj </label>
                                        <select class="form-select" name="country" required><option value="">Select Country</option><option value="residence_permit">Zezwolenie na Pobyt</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Kod kraju</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Zezwolenie na Pobyt</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Numer telefonu </label>
                                        <input type="tel" class="form-control" name="phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Adres e-mail </label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Parent/Guardian Information -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👪 2. Dane rodzica/opiekuna </h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Imię</label>
                                        <input type="text" class="form-control" name="guardian_first_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Drugie imię</label>
                                        <input type="text" class="form-control" name="guardian_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nazwisko</label>
                                        <input type="text" class="form-control" name="guardian_last_name">
                                    </div>
                                </div>
                                <!-- Row 2: Relationship, Nationality, ID Number -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Pokrewieństwo z uczniem</label>
                                        <select class="form-select" name="guardian_relationship">
                                            <option value="">Wybierz pokrewieństwo</option>
                                            <option value="parent">Rodzic</option>
                                            <option value="legal_guardian">Opiekun prawny</option>
                                            <option value="other">Inne</option>
                                        <option value="residence_permit">Zezwolenie na Pobyt</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Obywatelstwo opiekuna</label>
                                        <select class="form-select" name="guardian_nationality"><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numer dowodu opiekuna</label>
                                        <input type="text" class="form-control" name="guardian_id_number">
                                    </div>
                                </div>
                                <!-- Row 3: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Adres zamieszkania opiekuna</label>
                                        <input type="text" class="form-control" name="guardian_address">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kod pocztowy</label>
                                        <input type="text" class="form-control" name="guardian_postal_code">
                                    </div>
                                </div>
                                <!-- Row 4: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Kod kraju</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Zezwolenie na Pobyt</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Telefon opiekuna</label>
                                        <input type="tel" class="form-control" name="guardian_phone">
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">E-mail opiekuna</label>
                                        <input type="email" class="form-control" name="guardian_email">
                                    </div>
                                </div>
                                <!-- Row 5: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prześlij ważny dowód opiekuna</label>
                                        <input type="file" class="form-control" name="guardian_id" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prześlij potwierdzenie adresu opiekuna</label>
                                        <input type="file" class="form-control" name="guardian_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                                <hr class="my-4">
                                <!-- Row 6: Consent Confirmation -->
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="guardian_consent" value="yes" id="consent" class="form-check-input">
                                            <label for="consent" class="form-check-label">Ja, rodzic/opiekun, wyrażam zgodę na utworzenie konta bankowego dla nastolatków dla wyżej wymienionego nieletniego pod moim nadzorem.</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Identity & Document Verification -->
                            <div style="background: #fef9e7; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. Weryfikacja tożsamości i dokumentów</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Rodzaj przedstawionego dokumentu </label>
                                        <select class="form-select" name="id_type" required>
                                            <option value="">Wybierz rodzaj dokumentu</option>
                                            <option value="passport">Paszport</option>
                                            <option value="national_id">Dowód osobisty</option>
                                            <option value="student_id">Legitymacja studencka</option>
                                            <option value="driving_license">Prawo jazdy</option>
                                        <option value="residence_permit">Zezwolenie na Pobyt</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numer dokumentu </label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kraj wydania </label>
                                        <select class="form-select" name="id_country" required><option value="">Select Country</option><option value="residence_permit">Zezwolenie na Pobyt</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data wydania </label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data ważności </label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Rodzaj potwierdzenia </label>
                                        <select class="form-select" name="proof_type">
                                            <option value="">Wybierz rodzaj</option>
                                            <option value="utility_bill">Rachunek za media</option>
                                            <option value="bank_statement">Wyciąg bankowy</option>
                                            <option value="school_letter">Zaświadczenie ze szkoły</option>
                                            <option value="guardian_proof">Potwierdzenie opiekuna</option>
                                        <option value="residence_permit">Zezwolenie na Pobyt</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prześlij dokument tożsamości </label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Potwierdzenie adresu (ostatnie 3 miesiące) </label>
                                        <input type="file" class="form-control" name="address_proof">
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Academic Details -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🎓 4. Dane edukacyjne</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nazwa placówki edukacyjnej </label>
                                        <input type="text" class="form-control" name="institution_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numer legitymacji ucznia </label>
                                        <input type="text" class="form-control" name="enrollment_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Aktualny program nauki </label>
                                        <input type="text" class="form-control" name="program_study" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Poziom edukacji </label>
                                        <select class="form-select" name="education_level" required>
                                            <option value="">Wybierz poziom</option>
                                            <option value="secondary">Szkoła średnia</option>
                                            <option value="undergraduate">Studia licencjackie</option>
                                            <option value="postgraduate">Studia magisterskie</option>
                                            <option value="other">Inne</option>
                                        <option value="residence_permit">Zezwolenie na Pobyt</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Data ukończenia </label>
                                        <input type="date" class="form-control" name="graduation_date" required onclick="this.showPicker()" min="<?php echo date('Y-m-d', strtotime('+12 weeks')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prześlij potwierdzenie uczęszczania </label>
                                        <input type="file" class="form-control" name="enrollment_proof" accept=".pdf,.jpg,.png" required>
                                        <small class="text-muted">List przyjęcia / Legitymacja / Zaświadczenie o uczęszczaniu</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Financial Profile, Preferences & Usage -->
                            <div style="background: #f0fdfa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💰 5. Profil finansowy, preferencje i użytkowanie</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Cel konta </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Wybierz cel</option>
                                            <option value="salary_deposit">Wpłaty wynagrodzenia</option>
                                            <option value="savings">Oszczędności</option>
                                            <option value="daily_expenses">Wydatki codzienne</option>
                                            <option value="investments">Inwestycje</option>
                                            <option value="other">Inne</option>
                                        <option value="residence_permit">Zezwolenie na Pobyt</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Źródło środków </label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value="">Wybierz źródło</option>
                                            <option value="salary">Wynagrodzenie</option>
                                            <option value="pension">Emerytura</option>
                                            <option value="investments">Inwestycje</option>
                                            <option value="business">Działalność</option>
                                            <option value="family">Rodzina</option>
                                        <option value="residence_permit">Zezwolenie na Pobyt</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Wpłaty / miesiąc</label>
                                        <div class="input-group">
                                            <span class="input-group-text">zł</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Wypłaty / miesiąc</label>
                                        <div class="input-group">
                                            <span class="input-group-text">zł</span>
                                            <input type="number" class="form-control" name="monthly_withdrawals">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="debit_card" value="yes" id="card">
                                            <label for="card">Karta debetowa wymagana?</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="online_banking" value="yes" id="online">
                                            <label for="online">Bankowość internetowa</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="notifications" value="yes" id="notifications">
                                            <label for="notifications">Włącz powiadomienia</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Politically Exposed Person (PEP) & AML Check -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Osoba narażona politycznie (PEP) i kontrola AML</h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Czy jesteś osobą narażoną politycznie (PEP)?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Czy zostałeś skazany za przestępstwa finansowe?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                                <label for="crimes_yes">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Czy jesteś osobą amerykańską w rozumieniu FATCA?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                            </div>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Oświadczenie przeciwko praniu pieniędzy</h6>
                                    <p>Potwierdzam, że wszystkie środki zdeponowane na tym koncie będą pochodzić z legalnych źródeł i będą zgodne z przepisami AML.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Ochrona danych i prywatność</h6>
                                    <p>Wyrażam zgodę na przetwarzanie moich danych osobowych w celu założenia konta, jego prowadzenia i zgodności z przepisami zgodnie z RODO.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Regulamin</h6>
                                    <p>Akceptuję Regulamin banku, Politykę prywatności oraz wszystkie obowiązujące przepisy bankowe i opłaty.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Dokładność informacji</h6>
                                    <p>Potwierdzam, że wszystkie informacje podane w tym wniosku są dokładne, kompletne i prawdziwe według mojej najlepszej wiedzy.</p>
                                </div>

                                <!-- Slide Toggle Consent -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Podpis cyfrowy zgody</h5>
                                    <p class="mb-3">Przesuwając przełącznik poniżej, składasz swój podpis cyfrowy i wyrażasz zgodę na wszystkie powyższe oświadczenia.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>NIE WYRAŻAM ZGODY</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>WYRAŻAM ZGODĘ</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Data: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Złóż wniosek dla nastolatka <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Powered by EurosBnks - Bezpieczna bankowość europejska</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../pl/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Regulamin</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../pl/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Polityka prywatności</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../pl/about.html#faqs" class="text-white-50 text-decoration-none">Pomoc</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Wszelkie prawa zastrzeżone.</p>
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