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
    <title>Wniosek o Rachunek Wspólny - EurosBnks</title>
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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Przełącz nawigację">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/index.html">Strona główna</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/index.html#accounts-personal">Osobiste</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/index.html#accounts-business">Biznes</a></li>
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
                    <i class="fas fa-users fa-3x mb-3"></i>
                    <h3>Wniosek o Rachunek Wspólny</h3>
                    <p>Wspólne bankowość dla par i rodzin</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_joint_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="pl">
                            
                            <!-- 1. Account Type and Purpose -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏦 1. Typ rachunku i cel</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Typ rachunku wspólnego </label>
                                        <select class="form-select" name="joint_account_type" required>
                                            <option value="">Wybierz typ</option>
                                            <option value="joint_tenants">Współwłaściciele</option>
                                            <option value="tenants_common">Wspólnicy</option>
                                            <option value="either_or">Jeden lub spadkobierca</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Główny cel rachunku </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Wybierz cel</option>
                                            <option value="household_expenses">Wydatki domowe</option>
                                            <option value="savings">Wspólne oszczędności</option>
                                            <option value="business">Działalność gospodarcza</option>
                                            <option value="investments">Inwestycje</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Primary Applicant (Holder 1) -->
                            <div style="background: #fff3cd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Główny wnioskodawca (Posiadacz 1)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Imię </label>
                                        <input type="text" class="form-control" name="holder1_first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Drugie imię</label>
                                        <input type="text" class="form-control" name="holder1_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nazwisko </label>
                                        <input type="text" class="form-control" name="holder1_last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data urodzenia </label>
                                        <input type="date" class="form-control" name="holder1_dob" required onclick="this.showPicker()">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Miejsce urodzenia </label>
                                        <input type="text" class="form-control" name="holder1_pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Płeć </label>
                                        <select class="form-select" name="holder1_gender" required>
                                            <option value="">Wybierz płeć</option>
                                            <option value="male">Mężczyzna</option>
                                            <option value="female">Kobieta</option>
                                            <option value="other">Inna</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Stan cywilny </label>
                                        <select class="form-select" name="holder1_marital_status" required>
                                            <option value="">Wybierz stan</option>
                                            <option value="single">Kawaler/Panna</option>
                                            <option value="married">Żonaty/Zamężna</option>
                                            <option value="divorced">Rozwiedziony/a</option>
                                            <option value="widowed">Wdowiec/Wdowa</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Obywatelstwo </label>
                                        <select class="form-select" name="holder1_nationality" required>
                                            <option value="">Wybierz obywatelstwo</option>
                                            <option value="polish">Polskie</option>
                                            <option value="german">Niemieckie</option>
                                            <option value="french">Francuskie</option>
                                            <option value="italian">Włoskie</option>
                                            <option value="spanish">Hiszpańskie</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">NIP </label>
                                        <input type="text" class="form-control" name="holder1_tin" required>
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Adres zamieszkania </label>
                                        <input type="text" class="form-control" name="holder1_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kod pocztowy </label>
                                        <input type="text" class="form-control" name="holder1_postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Miasto </label>
                                        <input type="text" class="form-control" name="holder1_city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Województwo </label>
                                        <input type="text" class="form-control" name="holder1_region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kraj </label>
                                        <select class="form-select" name="holder1_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Kod kraju</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Numer telefonu </label>
                                        <input type="tel" class="form-control" name="holder1_phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Adres e-mail </label>
                                        <input type="email" class="form-control" name="holder1_email" required>
                                    </div>
                                </div>
                                <!-- Row 7: Employment Status, Occupation, Employer -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Status zatrudnienia </label>
                                        <select class="form-select" name="holder1_employment_status" required>
                                            <option value="">Wybierz status</option>
                                            <option value="employed">Zatrudniony</option>
                                            <option value="self_employed">Samozatrudniony</option>
                                            <option value="unemployed">Bezrobotny</option>
                                            <option value="retired">Emeryt</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Zawód / Stanowisko </label>
                                        <input type="text" class="form-control" name="holder1_occupation" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nazwa pracodawcy</label>
                                        <input type="text" class="form-control" name="holder1_employer">
                                    </div>
                                </div>
                                <!-- Row 8: Monthly Income, Sources of Funds -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Miesięczny dochód </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="holder1_income" required>
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label">Źródła środków</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="salary" id="h1_salary">
                                                <label class="form-check-label" for="h1_salary">Wynagrodzenie</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="pension" id="h1_pension">
                                                <label class="form-check-label" for="h1_pension">Emerytura</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="investments" id="h1_investments">
                                                <label class="form-check-label" for="h1_investments">Inwestycje</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="business" id="h1_business">
                                                <label class="form-check-label" for="h1_business">Biznes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="family" id="h1_family">
                                                <label class="form-check-label" for="h1_family">Rodzina</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 9: PEP Status -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Osoba zajmująca eksponowane stanowisko polityczne (PEP) </label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder1_pep" value="yes" id="h1_pep_yes" required>
                                                <label class="form-check-label" for="h1_pep_yes">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder1_pep" value="no" id="h1_pep_no" required>
                                                <label class="form-check-label" for="h1_pep_no">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 10: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prześlij dokument tożsamości </label>
                                        <input type="file" class="form-control" name="holder1_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Potwierdzenie adresu (ostatnie 3 miesiące) </label>
                                        <input type="file" class="form-control" name="holder1_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Secondary Applicant (Holder 2) -->
                            <div style="background: #d1ecf1; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👥 3. Drugi wnioskodawca (Posiadacz 2)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Imię </label>
                                        <input type="text" class="form-control" name="holder2_first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Drugie imię</label>
                                        <input type="text" class="form-control" name="holder2_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nazwisko </label>
                                        <input type="text" class="form-control" name="holder2_last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data urodzenia </label>
                                        <input type="date" class="form-control" name="holder2_dob" required onclick="this.showPicker()">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Miejsce urodzenia </label>
                                        <input type="text" class="form-control" name="holder2_pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Płeć </label>
                                        <select class="form-select" name="holder2_gender" required>
                                            <option value="">Wybierz płeć</option>
                                            <option value="male">Mężczyzna</option>
                                            <option value="female">Kobieta</option>
                                            <option value="other">Inna</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Stan cywilny </label>
                                        <select class="form-select" name="holder2_marital_status" required>
                                            <option value="">Wybierz stan</option>
                                            <option value="single">Kawaler/Panna</option>
                                            <option value="married">Żonaty/Zamężna</option>
                                            <option value="divorced">Rozwiedziony/a</option>
                                            <option value="widowed">Wdowiec/Wdowa</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Obywatelstwo </label>
                                        <select class="form-select" name="holder2_nationality" required>
                                            <option value="">Wybierz obywatelstwo</option>
                                            <option value="polish">Polskie</option>
                                            <option value="german">Niemieckie</option>
                                            <option value="french">Francuskie</option>
                                            <option value="italian">Włoskie</option>
                                            <option value="spanish">Hiszpańskie</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">NIP </label>
                                        <input type="text" class="form-control" name="holder2_tin" required>
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Adres zamieszkania </label>
                                        <input type="text" class="form-control" name="holder2_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kod pocztowy </label>
                                        <input type="text" class="form-control" name="holder2_postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Miasto </label>
                                        <input type="text" class="form-control" name="holder2_city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Województwo </label>
                                        <input type="text" class="form-control" name="holder2_region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kraj </label>
                                        <select class="form-select" name="holder2_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Kod kraju</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Numer telefonu </label>
                                        <input type="tel" class="form-control" name="holder2_phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Adres e-mail </label>
                                        <input type="email" class="form-control" name="holder2_email" required>
                                    </div>
                                </div>
                                <!-- Row 7: Employment Status, Occupation, Employer -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Status zatrudnienia </label>
                                        <select class="form-select" name="holder2_employment_status" required>
                                            <option value="">Wybierz status</option>
                                            <option value="employed">Zatrudniony</option>
                                            <option value="self_employed">Samozatrudniony</option>
                                            <option value="unemployed">Bezrobotny</option>
                                            <option value="retired">Emeryt</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Zawód / Stanowisko </label>
                                        <input type="text" class="form-control" name="holder2_occupation" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nazwa pracodawcy</label>
                                        <input type="text" class="form-control" name="holder2_employer">
                                    </div>
                                </div>
                                <!-- Row 8: Monthly Income, Sources of Funds -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Miesięczny dochód </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="holder2_income" required>
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label">Źródła środków</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="salary" id="h2_salary">
                                                <label class="form-check-label" for="h2_salary">Wynagrodzenie</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="pension" id="h2_pension">
                                                <label class="form-check-label" for="h2_pension">Emerytura</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="investments" id="h2_investments">
                                                <label class="form-check-label" for="h2_investments">Inwestycje</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="business" id="h2_business">
                                                <label class="form-check-label" for="h2_business">Biznes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="family" id="h2_family">
                                                <label class="form-check-label" for="h2_family">Rodzina</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 9: PEP Status -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Osoba zajmująca eksponowane stanowisko polityczne (PEP) </label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder2_pep" value="yes" id="h2_pep_yes" required>
                                                <label class="form-check-label" for="h2_pep_yes">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder2_pep" value="no" id="h2_pep_no" required>
                                                <label class="form-check-label" for="h2_pep_no">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 10: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prześlij dokument tożsamości </label>
                                        <input type="file" class="form-control" name="holder2_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Potwierdzenie adresu (ostatnie 3 miesiące) </label>
                                        <input type="file" class="form-control" name="holder2_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 4. Joint Account Activity -->
                            <div style="background: #d4edda; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📈 4. Aktywność rachunku wspólnego</h5>
                                <!-- Row 1: Deposits, Withdrawals, Third-party -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Wpłaty / miesiąc </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Wypłaty / miesiąc </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_withdrawals">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Transakcje z osobami trzecimi? </label>
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="third_party" value="yes" id="third_yes" required>
                                                <label class="form-check-label" for="third_yes">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="third_party" value="no" id="third_no" required>
                                                <label class="form-check-label" for="third_no">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 2: Countries for Funds -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kraje dla środków przychodzących</label>
                                        <select class="form-select" name="incoming_countries">
                                            <option value="">Wybierz kraj</option>
                                            <option value="PL">Polska</option>
                                            <option value="DE">Niemcy</option>
                                            <option value="FR">Francja</option>
                                            <option value="IT">Włochy</option>
                                            <option value="ES">Hiszpania</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kraje dla środków wychodzących</label>
                                        <select class="form-select" name="outgoing_countries">
                                            <option value="">Wybierz kraj</option>
                                            <option value="PL">Polska</option>
                                            <option value="DE">Niemcy</option>
                                            <option value="FR">Francja</option>
                                            <option value="IT">Włochy</option>
                                            <option value="ES">Hiszpania</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Sources of Funds -->
                                <div class="mb-3">
                                    <label class="form-label">Źródła środków</label>
                                    <div class="d-flex flex-wrap gap-3">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="salary" id="funds_salary">
                                            <label class="form-check-label" for="funds_salary">Wynagrodzenie</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="pension" id="funds_pension">
                                            <label class="form-check-label" for="funds_pension">Emerytura</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="investments" id="funds_investments">
                                            <label class="form-check-label" for="funds_investments">Inwestycje</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="business" id="funds_business">
                                            <label class="form-check-label" for="funds_business">Biznes</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="family" id="funds_family">
                                            <label class="form-check-label" for="funds_family">Rodzina</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Account Access & Services -->
                            <div style="background: #f8d7da; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🔒 5. Dostęp do rachunku i usługi</h5>
                                <!-- Row 1: Account Operation, Debit Cards, Spending Limits -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Obsługa rachunku </label>
                                        <select class="form-select" name="operation_type" required>
                                            <option value="">Wybierz typ obsługi</option>
                                            <option value="either">Każdy posiadacz niezależnie</option>
                                            <option value="both">Obaj muszą zatwierdzić</option>
                                            <option value="conditions">Określ warunki</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Potrzebne karty debetowe</label>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="debit_cards" value="yes" id="cards">
                                            <label class="form-check-label" for="cards">Tak</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Limity wydatków</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="spending_limit" placeholder="Kwota">
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 2: Transaction Notifications -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Powiadomienia o transakcjach?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="notifications" value="yes" id="notif_yes">
                                                <label class="form-check-label" for="notif_yes">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="notifications" value="no" id="notif_no">
                                                <label class="form-check-label" for="notif_no">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 3: Online Banking -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Bankowość internetowa dla obu?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="online_banking" value="yes" id="online_yes">
                                                <label class="form-check-label" for="online_yes">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="online_banking" value="no" id="online_no">
                                                <label class="form-check-label" for="online_no">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 6. Tax and Compliance Declarations -->
                            <div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Deklaracje podatkowe i zgodności</h5>
                                <!-- Row 1: U.S. Persons under FATCA -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Osoby amerykańskie zgodnie z FATCA?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="us_persons" value="yes" id="us_yes">
                                                <label class="form-check-label" for="us_yes">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="us_persons" value="no" id="us_no">
                                                <label class="form-check-label" for="us_no">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 3: Upload Forms -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prześlij formularz W-9 (jeśli dotyczy)</label>
                                        <input type="file" class="form-control" name="w9_forms" accept=".pdf">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 7. Legal Agreements & Declarations -->
                            <div style="background: #e2e3e5; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📜 7. Umowy prawne i deklaracje</h5>
                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Deklaracja przeciwdziałania praniu pieniędzy</h6>
                                    <p>Potwierdzamy, że wszystkie środki zdeponowane na tym rachunku będą pochodzić z legalnych źródeł i będą zgodne z przepisami AML.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Ochrona danych i prywatność</h6>
                                    <p>Wyrażamy zgodę na przetwarzanie naszych danych osobowych w celu założenia rachunku, jego prowadzenia i zgodności z przepisami zgodnie z RODO.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Warunki i postanowienia</h6>
                                    <p>Zgadzamy się na Warunki i postanowienia banku, Politykę prywatności oraz wszystkie obowiązujące przepisy bankowe i opłaty.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Dokładność informacji</h6>
                                    <p>Potwierdzamy, że wszystkie informacje podane w tym wniosku są dokładne, kompletne i prawdziwe według naszej najlepszej wiedzy.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Zrozumienie wspólnej odpowiedzialności</h6>
                                    <p>Rozumiemy, że obaj posiadacze rachunku ponoszą równą odpowiedzialność za rachunek i jego działalność.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Cyfrowy podpis zgody</h5>
                                    <p class="mb-3">Przesuwając przełącznik poniżej, obaj wnioskodawcy składają podpis cyfrowy i wyrażają zgodę na wszystkie powyższe deklaracje.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>NIE ZGADZAMY SIĘ</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>ZGADZAMY SIĘ I WYRAŻAMY ZGODĘ</span>
                                    </div>
                                    

                                    <small class="text-light mt-2 d-block">Data: <?php echo date('d/m/Y'); ?></small>
                                    <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <!-- 8. Required Documents Checklist -->
                            <div style="background: #e0f2f1; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Lista kontrolna wymaganych dokumentów</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Ważny dokument tożsamości dla obu wnioskodawców</div>
                                        <div class="checklist-item">✓ Potwierdzenie adresu dla obu</div>
                                        <div class="checklist-item">✓ Potwierdzenie dochodów (opcjonalne)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Formularze FATCA/CRS (jeśli dotyczy)</div>
                                        <div class="checklist-item">✓ Umowa rachunku wspólnego</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Złóż wniosek o rachunek wspólny <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Obsługiwane przez EurosBnks - Bezpieczna bankowość europejska</small>
                            </div>
                        </form>
                    </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../pl/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Warunki i postanowienia</a></li>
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
</body>
</html>