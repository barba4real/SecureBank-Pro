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
    <title>Wniosek o Rachunek Firmowy - EurosBnks</title>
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
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/index.html">Home</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/index.html#accounts-personal">Personal</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/index.html#accounts-business">Business</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/about.html">About</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pl/about.html#faqs">Help</a></li>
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
                    <i class="fas fa-briefcase fa-3x mb-3"></i>
                    <h3>Wniosek o Rachunek Firmowy</h3>
                    <p>Bankowość komercyjna dla firm</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_business_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="pl">
                            
                            <!-- 1. Business Information -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Informacje o Firmie</h5>
                                <!-- Row 1: Legal Business Name, Trading Name -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Nazwa Firmy </label>
                                        <input type="text" class="form-control" name="legal_business_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Nazwa Handlowa (jeśli inna)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>
                                <!-- Row 2: Legal Structure, Business Reg. No., Incorporation Date -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Forma Prawna </label>
                                        <select class="form-select" name="legal_structure" required>
                                            <option value="">Wybierz Formę</option>
                                            <option value="sole_proprietorship">Działalność Gospodarcza</option>
                                            <option value="partnership">Spółka</option>
                                            <option value="limited_company">Spółka z o.o.</option>
                                            <option value="association">Stowarzyszenie</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numer REGON </label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data Założenia </label>
                                        <input type="date" class="form-control" name="incorporation_date" required onclick="this.showPicker()" max="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                                <!-- Row 3: Country, Business Phone, Hotline -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Kraj Założenia</label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Code</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Telefon Firmowy </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Infolinia (opcjonalnie)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>
                                <!-- Row 4: Registered Address, Business Email -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Adres Siedziby Firmy </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Email Firmowy </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>
                                <!-- Row 5: Operating Address, Website -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Adres Działalności (jeśli inny)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Strona Internetowa</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>
                                <!-- Row 6: Industry Sector -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Sektor Działalności </label>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="technology" id="tech">
                                                <label class="form-check-label" for="tech">Technologia</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="consulting" id="consulting">
                                                <label class="form-check-label" for="consulting">Doradztwo</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="retail" id="retail">
                                                <label class="form-check-label" for="retail">Handel Detaliczny</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="ecommerce" id="ecommerce">
                                                <label class="form-check-label" for="ecommerce">E-commerce</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="manufacturing" id="manufacturing">
                                                <label class="form-check-label" for="manufacturing">Produkcja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="financial" id="financial">
                                                <label class="form-check-label" for="financial">Usługi Finansowe</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Contact Person / Account Operator -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Osoba Kontaktowa / Operator Rachunku</h5>
                                <!-- Row 1: Full Name, Position in Business -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Imię i Nazwisko </label>
                                        <input type="text" class="form-control" name="contact_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Stanowisko w Firmie </label>
                                        <select class="form-select" name="contact_position" required>
                                            <option value="">Wybierz Stanowisko</option>
                                            <option value="director">Dyrektor</option>
                                            <option value="owner">Właściciel</option>
                                            <option value="legal_rep">Przedstawiciel Prawny</option>
                                            <option value="cfo">Dyrektor Finansowy</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Nationality, Phone -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Data Urodzenia </label>
                                        <input type="date" class="form-control" name="contact_dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Narodowość </label>
                                        <select class="form-select" name="contact_nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Code</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Numer Telefonu (Komórkowy) </label>
                                        <input type="tel" class="form-control" name="contact_phone" required>
                                    </div>
                                </div>
                                <!-- Row 3: Residential Address, Email -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Adres Zamieszkania </label>
                                        <input type="text" class="form-control" name="contact_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Adres Email </label>
                                        <input type="email" class="form-control" name="contact_email" required>
                                    </div>
                                </div>
                                <!-- Row 4: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prześlij Ważny Dokument Tożsamości </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Potwierdzenie Adresu </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Directors, Shareholders & UBOs -->
							<div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Dyrektorzy, Udziałowcy i Beneficjenci Rzeczywiści</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Wymień wszystkich Dyrektorów (Imię i Nazwisko, Data Ur., Narodowość, % Udziału) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Dyrektor 1: Jan Kowalski, 01/01/1980, Polska, 50%&#10;Dyrektor 2: Anna Nowak, 15/03/1975, Polska, 30%&#10;Dyrektor 3: Piotr Wiśniewski, 22/07/1985, Niemiecka, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Wymień wszystkich Udziałowców (>25% udziału) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Udziałowiec 1: ABC Holdings Sp. z o.o., 40%, Podmiot Polski&#10;Udziałowiec 2: Maria Rodriguez, 35%, Hiszpańska&#10;Udziałowiec 3: Tech Ventures Sp. z o.o., 25%, Podmiot Polski" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Formularz Deklaracji Beneficjenta Rzeczywistego </label>
                                        <div class="upload-area">
                                            <input type="file" class="form-control" name="ubo_declaration" accept=".pdf" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Sprawdzenie PEP </label>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="yes" id="pep_yes" required class="form-check-input">
                                            <label for="pep_yes" class="form-check-label" style="margin-left: 8px;">Tak - Któryś z dyrektorów lub udziałowców to osoba narażona politycznie</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="no" id="pep_no" required class="form-check-input">
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">Nie - Żaden nie jest osobą narażoną politycznie</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">Wyrażam zgodę na weryfikację list sankcyjnych dla wszystkich przedstawicieli firmy </label>
                                </div>
                                </div>
                            
                            <!-- 4. Business Activity & Financial Profile -->
							<div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Działalność Gospodarcza i Profil Finansowy</h5>
                                <div class="mb-3">
                                    <label class="form-label">Opisz Działalność Gospodarczą </label>
                                    <textarea class="form-control" name="business_description" rows="4" required placeholder="Usługi doradztwa technologicznego, tworzenie oprogramowania, rozwiązania cyfrowe..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Oczekiwane Przychody (€) </label>
                                        <input type="number" class="form-control" name="monthly_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Oczekiwane Wydatki (€) </label>
                                        <input type="number" class="form-control" name="monthly_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Oczekiwane Transakcje </label>
                                        <input type="number" class="form-control" name="monthly_transactions" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kraje dla Płatności Przychodzących </label>
                                        <textarea class="form-control" name="incoming_countries" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kraje dla Płatności Wychodzących </label>
                                        <textarea class="form-control" name="outgoing_countries" rows="2" required></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Źródło Środków </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Wybierz Źródło</option>
                                            <option value="business_revenue">Przychody z Działalności</option>
                                            <option value="investment">Kapitał Inwestycyjny</option>
                                            <option value="loan">Kredyt Bankowy</option>
                                            <option value="personal_savings">Oszczędności Osobiste</option>
                                            <option value="other">Inne</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">Biznesplan / Prognozy Finansowe</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="business_plan" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Sektory Wysokiego Ryzyka</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Tak - Firma działa w sektorach wysokiego ryzyka</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">Nie - Firma nie działa w sektorach wysokiego ryzyka</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Jeśli tak, wyjaśnij..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Account Features & Preferences -->
							<div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Funkcje Rachunku i Preferencje</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Karty Firmowe Potrzebne?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="business_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="business_cards" value="no" id="cards_no" class="form-check-input">
                                                <label for="cards_no" class="form-check-label" style="margin-left: 8px;">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Przelewy SEPA/SWIFT?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="yes" id="transfers_yes" class="form-check-input">
                                                <label for="transfers_yes" class="form-check-label" style="margin-left: 8px;">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="no" id="transfers_no" class="form-check-input">
                                                <label for="transfers_no" class="form-check-label" style="margin-left: 8px;">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">IBAN-y Podrachunków?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sub_ibans" value="yes" id="sub_ibans_yes" class="form-check-input">
                                                <label for="sub_ibans_yes" class="form-check-label" style="margin-left: 8px;">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sub_ibans" value="no" id="sub_ibans_no" class="form-check-input">
                                                <label for="sub_ibans_no" class="form-check-label" style="margin-left: 8px;">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Integracja API/Księgowość?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="yes" id="api_yes" class="form-check-input">
                                                <label for="api_yes" class="form-check-label" style="margin-left: 8px;">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="no" id="api_no" class="form-check-input">
                                                <label for="api_no" class="form-check-label" style="margin-left: 8px;">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 6. Tax and Compliance Declarations -->
							<div style="background: #ffebee; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Deklaracje Podatkowe i Zgodne z Przepisami</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Kraj Rezydencji Podatkowej </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Wybierz Country</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">NIP / Numer Identyfikacji Podatkowej </label>
                                        <input type="text" class="form-control" name="tax_id">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Powiadomienia o Transakcjach?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="yes" id="notif_yes" class="form-check-input">
                                                <label for="notif_yes" class="form-check-label" style="margin-left: 8px;">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="no" id="notif_no" class="form-check-input">
                                                <label for="notif_no" class="form-check-label" style="margin-left: 8px;">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Bankowość Internetowa?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_both" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Yes</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_both" value="no" id="banking_no" class="form-check-input">
                                                <label for="banking_no" class="form-check-label" style="margin-left: 8px;">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Prześlij Formularz W-9 (jeśli dotyczy)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Compliance & Consent -->
                            <h5 class="text-primary mb-3 mt-4">📝 7. Zgodność z Przepisami i Zgoda</h5>
                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6><i class="bi bi-check-circle"></i> Deklaracja Prawdziwości Informacji</h6>
                                    <p>Potwierdzam, że podane informacje są dokładne i kompletne.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-person-check"></i> Autoryzacja Weryfikacji Tożsamości</h6>
                                    <p>Autoryzuję bank do weryfikacji tożsamości dyrektorów, udziałowców i beneficjentów rzeczywistych.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-file-text"></i> Zgoda na Regulamin</h6>
                                    <p>Zgadzam się na Regulamin, Politykę Prywatności i zobowiązania AML banku.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-envelope-check"></i> Zgoda na Komunikację Cyfrową</h6>
                                    <p>Wyrażam zgodę na komunikację cyfrową i dostarczanie dokumentów.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Cyfrowy Podpis Zgody</h5>
                                    <p class="mb-3">Przesuwając przełącznik poniżej, składasz swój podpis cyfrowy i wyrażasz zgodę na wszystkie powyższe deklaracje.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>NIE ZGADZAM SIĘ</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>ZGADZAM SIĘ</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Data: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <!-- Checklist for Submission -->
                            <h5 class="text-primary mb-3 mt-4">✅ 8. Lista Kontrolna do Złożenia</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Ważny dokument tożsamości przedstawiciela</div>
                                        <div class="checklist-item">✓ Potwierdzenie adresu</div>
                                        <div class="checklist-item">✓ Zaswiadczenie o rejestracji firmy</div>
                                        <div class="checklist-item">✓ Zaswiadczenie VAT (jeśli dotyczy)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Deklaracja beneficjenta rzeczywistego</div>
                                        <div class="checklist-item">✓ Lista udziałowców/dyrektorów</div>
                                        <div class="checklist-item">✓ Dodatkowe dokumenty (licencja, dowód działalności)</div>
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Złóż Wniosek Firmowy <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Powered by EurosBnks - Bezpieczna Bankowość Europejska</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../pl/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Terms & Conditions</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../pl/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Privacy Policy</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../pl/about.html#faqs" class="text-white-50 text-decoration-none">Help</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. All rights reserved.</p>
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
