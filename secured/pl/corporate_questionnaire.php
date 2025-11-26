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
    <title>Wniosek o rachunek korporacyjny - EurosBnks</title>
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
                    <i class="fas fa-building fa-3x mb-3"></i>
                    <h3>Wniosek o rachunek korporacyjny</h3>
                    <p>Bankowość korporacyjna dla przedsiębiorstw</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_corporate_application.php" enctype="multipart/form-data" novalidate novalidate>
                            <input type="hidden" name="lang" value="pl">
                            
                            <!-- 1. Company Information -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Informacje o firmie</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Pełna nazwa prawna firmy </label>
                                        <input type="text" class="form-control" name="legal_name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nazwa handlowa/marka (jeśli inna)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Typ podmiotu prawnego </label>
                                        <select class="form-select" name="entity_type" required>
                                            <option value="">Wybierz typ podmiotu</option>
                                            <option value="private_limited">Spółka z ograniczoną odpowiedzialnością (Sp. z o.o.)</option>
                                            <option value="public_limited">Spółka akcyjna (S.A.)</option>
                                            <option value="nonprofit">Organizacja non-profit/NGO</option>
                                            <option value="cooperative">Spółdzielnia</option>
                                            <option value="other">Inne</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kraj rejestracji </label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data rejestracji </label>
                                        <input type="date" class="form-control" name="incorporation_date" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Numer NIP</label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Kod</label>
                                        <input type="text" class="form-control" name="business_area_code" placeholder="+48">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Telefon korporacyjny </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Infolinia (opcjonalnie)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Zarejestrowany adres firmy </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">Korporacyjny e-mail </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Adres działalności (jeśli inny)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">URL strony internetowej</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Branża (kod PKD) </label>
                                        <input type="text" class="form-control" name="nace_code" required>
                                    </div>
                                    <div style="width: 50%;" class="mb-3">
                                        <label class="form-label">Licencja biznesowa (jeśli dotyczy)</label>
                                        <input type="file" class="form-control" name="business_license" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Wymagana licencja?</label>
                                        <select class="form-select" name="license_required">
                                            <option value="">Wybierz</option>
                                            <option value="yes">Tak</option>
                                            <option value="no">Nie</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Charakter działalności </label>
                                    <textarea class="form-control" name="business_nature" rows="4" required placeholder="Korporacyjne zarządzanie inwestycjami, działalność holdingowa, zarządzanie spółkami zależnymi..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>
                            </div>
                            
                            <!-- 2. Contact Person & Account Operator -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Osoba kontaktowa i operator rachunku</h5>
                                <!-- Row 1: Full Name, Position in Business -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Imię i nazwisko </label>
                                        <input type="text" class="form-control" name="contact_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Stanowisko w firmie </label>
                                        <select class="form-select" name="contact_position" required>
                                            <option value="">Wybierz stanowisko</option>
                                            <option value="director">Dyrektor</option>
                                            <option value="owner">Właściciel</option>
                                            <option value="legal_rep">Przedstawiciel prawny</option>
                                            <option value="cfo">Dyrektor finansowy</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Nationality, Phone -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Data urodzenia </label>
                                        <input type="date" class="form-control" name="contact_dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Obywatelstwo </label>
                                        <select class="form-select" name="contact_nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Kod</label>
                                        <input type="text" class="form-control" name="contact_area_code" placeholder="+48">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Numer telefonu (komórkowy) </label>
                                        <input type="tel" class="form-control" name="contact_phone" required>
                                    </div>
                                </div>
                                <!-- Row 3: Residential Address, Email -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Adres zamieszkania </label>
                                        <input type="text" class="form-control" name="contact_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Adres e-mail </label>
                                        <input type="email" class="form-control" name="contact_email" required>
                                    </div>
                                </div>
                                <!-- Row 4: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Prześlij ważny dokument tożsamości </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Potwierdzenie adresu </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Uchwała zarządu </label>
                                        <input type="file" class="form-control" name="board_resolution" accept=".pdf" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Directors, Shareholders & UBOs -->
							<div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Dyrektorzy, akcjonariusze i beneficjenci rzeczywiści</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Wymień wszystkich dyrektorów (Imię, data urodzenia, obywatelstwo, % udziałów) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Dyrektor 1: Jan Kowalski, 01/01/1980, Polskie, 50%&#10;Dyrektor 2: Anna Nowak, 15/03/1975, Polskie, 30%&#10;Dyrektor 3: Piotr Wiśniewski, 22/07/1985, Polskie, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Wymień wszystkich akcjonariuszy (>25% udziałów) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Akcjonariusz 1: ABC Holding Sp. z o.o., 40%, Polska spółka&#10;Akcjonariusz 2: Maria Kowalczyk, 35%, Polskie&#10;Akcjonariusz 3: Technologie Sp. z o.o., 25%, Polska spółka" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Deklaracja beneficjenta rzeczywistego </label>
                                        <div class="upload-area">
                                            <input type="file" class="form-control" name="ubo_declaration" accept=".pdf" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Sprawdzenie PEP </label>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="yes" id="pep_yes" required class="form-check-input">
                                            <label for="pep_yes" class="form-check-label" style="margin-left: 8px;">Tak - Którykolwiek z dyrektorów lub akcjonariuszy jest osobą zajmującą eksponowane stanowisko polityczne</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="no" id="pep_no" required class="form-check-input">
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">Nie - Nikt nie jest osobą zajmującą eksponowane stanowisko polityczne</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">Wyrażam zgodę na weryfikację wszystkich przedstawicieli firmy na listach sankcyjnych </label>
                                </div>
                                </div>
                            
                            <!-- 4. Corporate Financial Profile & Activity -->
							<div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Korporacyjny profil finansowy i działalność</h5>
                                <div class="mb-3">
                                    <label class="form-label">Opisz działalność korporacyjną </label>
                                    <textarea class="form-control" name="corporate_description" rows="4" required placeholder="Korporacyjne zarządzanie inwestycjami, działalność holdingowa, zarządzanie spółkami zależnymi..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Oczekiwane roczne przychody (zł) </label>
                                        <input type="number" class="form-control" name="annual_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Oczekiwane roczne wydatki (zł) </label>
                                        <input type="number" class="form-control" name="annual_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Oczekiwane miesięczne transakcje </label>
                                        <input type="number" class="form-control" name="monthly_transactions" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kraje dla płatności przychodzących </label>
                                        <textarea class="form-control" name="incoming_countries" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kraje dla płatności wychodzących </label>
                                        <textarea class="form-control" name="outgoing_countries" rows="2" required></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Źródło środków korporacyjnych </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Wybierz źródło</option>
                                            <option value="corporate_revenue">Przychody korporacyjne</option>
                                            <option value="investment_capital">Kapitał inwestycyjny</option>
                                            <option value="corporate_loan">Kredyt korporacyjny</option>
                                            <option value="subsidiary_income">Dochody ze spółek zależnych</option>
                                            <option value="other">Inne</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">Sprawozdania finansowe korporacji</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="financial_statements" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Wysokie ryzyko sektorów korporacyjnych</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Tak - Korporacja zajmuje się sektorami wysokiego ryzyka</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">Nie - Korporacja nie zajmuje się sektorami wysokiego ryzyka</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Jeśli tak, wyjaśnij..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Corporate Account Features & Preferences -->
							<div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Funkcje i preferencje rachunku korporacyjnego</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Potrzebne karty korporacyjne?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="no" id="cards_no" class="form-check-input">
                                                <label for="cards_no" class="form-check-label" style="margin-left: 8px;">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Przelewy międzynarodowe SEPA/SWIFT?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="yes" id="transfers_yes" class="form-check-input">
                                                <label for="transfers_yes" class="form-check-label" style="margin-left: 8px;">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="no" id="transfers_no" class="form-check-input">
                                                <label for="transfers_no" class="form-check-label" style="margin-left: 8px;">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Subkonta wielowalutowe?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="yes" id="currency_yes" class="form-check-input">
                                                <label for="currency_yes" class="form-check-label" style="margin-left: 8px;">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="no" id="currency_no" class="form-check-input">
                                                <label for="currency_no" class="form-check-label" style="margin-left: 8px;">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Integracja korporacyjna API/Skarbiec?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="yes" id="api_yes" class="form-check-input">
                                                <label for="api_yes" class="form-check-label" style="margin-left: 8px;">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="no" id="api_no" class="form-check-input">
                                                <label for="api_no" class="form-check-label" style="margin-left: 8px;">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 6. Corporate Tax and Compliance Declarations -->
							<div style="background: #ffebee; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Korporacyjne deklaracje podatkowe i zgodności</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Kraj rezydencji podatkowej korporacji </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Wybierz kraj</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Korporacyjny ID podatkowy / NIP </label>
                                        <input type="text" class="form-control" name="tax_id" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Powiadomienia o transakcjach korporacyjnych?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="yes" id="notif_yes" class="form-check-input">
                                                <label for="notif_yes" class="form-check-label" style="margin-left: 8px;">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="no" id="notif_no" class="form-check-input">
                                                <label for="notif_no" class="form-check-label" style="margin-left: 8px;">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Korporacyjna bankowość internetowa?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Tak</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="no" id="banking_no" class="form-check-input">
                                                <label for="banking_no" class="form-check-label" style="margin-left: 8px;">Nie</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Prześlij korporacyjny formularz W-9 (jeśli dotyczy)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Declarations & Agreements -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📝 7. Deklaracje i umowy</h5>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Deklaracja przeciwdziałania praniu pieniędzy</h6>
                                    <p>Potwierdzamy, że wszystkie środki zdeponowane na tym rachunku będą pochodzić z legalnych źródeł i będą zgodne z przepisami AML.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Ochrona danych i prywatność</h6>
                                    <p>Wyrażamy zgodę na przetwarzanie naszych danych korporacyjnych w celu założenia rachunku, obsługi i zgodności z przepisami zgodnie z RODO.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Warunki i postanowienia</h6>
                                    <p>Zgadzamy się na Warunki i postanowienia banku, Politykę prywatności oraz wszystkie obowiązujące przepisy bankowe i opłaty.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Dokładność informacji</h6>
                                    <p>Oświadczamy, że wszystkie podane informacje są dokładne, kompletne i prawdziwe według naszej najlepszej wiedzy.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Cyfrowy podpis zgody</h5>
                                    <p class="mb-3">Przesuwając przełącznik poniżej, składasz swój cyfrowy podpis i wyrażasz zgodę na wszystkie powyższe deklaracje.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>NIE ZGADZAM SIĘ</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>ZGADZAM SIĘ I WYRAŻAM ZGODĘ</span>
                                    </div>
                                    
                                    <div class="mt-3 row">
                                        <div class="col-md-6">
                                            
                                        </div>
                                        <div class="col-md-6">
                                            
                                        </div>
                                    </div>
                                    <small class="text-light mt-2 d-block">Data: <?php echo date('d/m/Y'); ?></small>
                                    <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <!-- 8. Required Documents Checklist -->
                            <div style="background: #e8f5e8; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Lista kontrolna wymaganych dokumentów</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Akt założycielski</div>
                                        <div class="checklist-item">✓ Statut i umowa spółki</div>
                                        <div class="checklist-item">✓ Licencja biznesowa (jeśli dotyczy)</div>
                                        <div class="checklist-item">✓ Certyfikat VAT (jeśli dotyczy)</div>
                                        <div class="checklist-item">✓ Potwierdzenie zarejestrowanego adresu</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Dowód tożsamości dyrektora i potwierdzenie adresu</div>
                                        <div class="checklist-item">✓ Dowód tożsamości akcjonariusza/beneficjenta rzeczywistego i potwierdzenie adresu</div>
                                        <div class="checklist-item">✓ Uchwała zarządu</div>
                                        <div class="checklist-item">✓ Deklaracja beneficjenta rzeczywistego</div>
                                        <div class="checklist-item">✓ Najnowsze zbadane rachunki (opcjonalnie)</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Złóż wniosek korporacyjny <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Wspierane przez EurosBnks - Bezpieczna bankowość europejska</small>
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
    <script src="../js/multilingual-validation.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        populateCountryDropdowns();
    });
    </script>
</body>
</html>