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
    <title>Zahtjev za poslovni račun - EurosBnks</title>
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
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/index.html#accounts-personal">Privatno</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/index.html#accounts-business">Poslovno</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/about.html">O nama</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../hr/about.html#faqs">Pomoć</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Prijava</a>
                    <a href="account_types.php" class="btn btn-primary">Prijavite se</a>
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
                    <i class="fas fa-briefcase fa-3x mb-3"></i>
                    <h3>Zahtjev za poslovni račun</h3>
                    <p>Komercijalno bankarstvo za poduzeća</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_business_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="hr">
                            
                            <!-- 1. Business Information -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Informacije o poduzeću</h5>
                                <!-- Row 1: Legal Business Name, Trading Name -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Pravni naziv poduzeća </label>
                                        <input type="text" class="form-control" name="legal_business_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Trgovački naziv (ako je drugačiji)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>
                                <!-- Row 2: Legal Structure, Business Reg. No., Incorporation Date -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Pravni oblik </label>
                                        <select class="form-select" name="legal_structure" required>
                                            <option value="">Odaberite oblik</option>
                                            <option value="sole_proprietorship">Obrt</option>
                                            <option value="partnership">Ortakluk</option>
                                            <option value="limited_company">d.o.o.</option>
                                            <option value="association">Udruga</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">MBS </label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Datum osnivanja </label>
                                        <input type="date" class="form-control" name="incorporation_date" required onclick="this.showPicker()" max="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                                <!-- Row 3: Country, Business Phone, Hotline -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Zemlja registracije</label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Kod</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Poslovni telefon </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Telefonska linija (neobavezno)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>
                                <!-- Row 4: Registered Address, Business Email -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Registrirana adresa poduzeća </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Poslovni e-mail </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>
                                <!-- Row 5: Operating Address, Website -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Adresa poslovanja (ako je drugačija)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">URL web stranice</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>
                                <!-- Row 6: Industry Sector -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Industrijski sektor </label>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="technology" id="tech">
                                                <label class="form-check-label" for="tech">Tehnologija</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="consulting" id="consulting">
                                                <label class="form-check-label" for="consulting">Savjetovanje</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="retail" id="retail">
                                                <label class="form-check-label" for="retail">Maloprodaja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="ecommerce" id="ecommerce">
                                                <label class="form-check-label" for="ecommerce">E-trgovina</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="manufacturing" id="manufacturing">
                                                <label class="form-check-label" for="manufacturing">Proizvodnja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="financial" id="financial">
                                                <label class="form-check-label" for="financial">Financijske usluge</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Contact Person / Account Operator -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Kontakt osoba / Operater računa</h5>
                                <!-- Row 1: Full Name, Position in Business -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Puno ime </label>
                                        <input type="text" class="form-control" name="contact_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Pozicija u poduzeću </label>
                                        <select class="form-select" name="contact_position" required>
                                            <option value="">Odaberite poziciju</option>
                                            <option value="director">Direktor</option>
                                            <option value="owner">Vlasnik</option>
                                            <option value="legal_rep">Zakonski predstavnik</option>
                                            <option value="cfo">Financijski direktor</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Nationality, Phone -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Datum rođenja </label>
                                        <input type="date" class="form-control" name="contact_dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Državljanstvo </label>
                                        <select class="form-select" name="contact_nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Kod</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Broj telefona (mobitel) </label>
                                        <input type="tel" class="form-control" name="contact_phone" required>
                                    </div>
                                </div>
                                <!-- Row 3: Residential Address, Email -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Adresa stanovanja </label>
                                        <input type="text" class="form-control" name="contact_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">E-mail adresa </label>
                                        <input type="email" class="form-control" name="contact_email" required>
                                    </div>
                                </div>
                                <!-- Row 4: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Učitajte važeću osobnu iskaznicu </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Dokaz o adresi </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Directors, Shareholders & UBOs -->
							<div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Direktori, dioničari i stvarni vlasnici</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Navedite sve direktore (Ime, datum rođenja, državljanstvo, % vlasništva) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Direktor 1: Ivo Ivić, 01/01/1980, Hrvatsko, 50%&#10;Direktor 2: Ana Anić, 15/03/1975, Hrvatsko, 30%&#10;Direktor 3: Marko Marković, 22/07/1985, Hrvatsko, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Navedite sve dioničare (>25% vlasništva) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Dioničar 1: ABC Holdings d.o.o., 40%, Hrvatska tvrtka&#10;Dioničar 2: Marija Marić, 35%, Hrvatsko&#10;Dioničar 3: Tech Ventures d.o.o., 25%, Hrvatska tvrtka" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Izjava o stvarnim vlasnicima </label>
                                        <div class="upload-area">
                                            <input type="file" class="form-control" name="ubo_declaration" accept=".pdf" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">PEP provjera </label>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="yes" id="pep_yes" required class="form-check-input">
                                            <label for="pep_yes" class="form-check-label" style="margin-left: 8px;">Da - Neki direktori ili dioničari su politički izložene osobe</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="no" id="pep_no" required class="form-check-input">
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">Ne - Nitko nije politički izložena osoba</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">Pristajem na provjeru sankcijskih lista za sve dužnosnike tvrtke </label>
                                </div>
                                </div>
                            
                            <!-- 4. Business Activity & Financial Profile -->
							<div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Poslovna aktivnost i financijski profil</h5>
                                <div class="mb-3">
                                    <label class="form-label">Opišite poslovnu aktivnost </label>
                                    <textarea class="form-control" name="business_description" rows="4" required placeholder="Tehnološko savjetovanje, razvoj softvera, digitalna rješenja..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Očekivani prihod (€) </label>
                                        <input type="number" class="form-control" name="monthly_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Očekivani troškovi (€) </label>
                                        <input type="number" class="form-control" name="monthly_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Očekivane transakcije </label>
                                        <input type="number" class="form-control" name="monthly_transactions" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Zemlje za dolazne uplate </label>
                                        <textarea class="form-control" name="incoming_countries" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Zemlje za odlazne uplate </label>
                                        <textarea class="form-control" name="outgoing_countries" rows="2" required></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Izvor(i) sredstava </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Odaberite izvor</option>
                                            <option value="business_revenue">Poslovni prihodi</option>
                                            <option value="investment">Investicijski kapital</option>
                                            <option value="loan">Bankovni kredit</option>
                                            <option value="personal_savings">Osobne ušteđevine</option>
                                            <option value="other">Ostalo</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">Poslovni plan / Financijske projekcije</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="business_plan" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Visokorizični sektori</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Da - Poslovanje se bavi visokorizičnim sektorima</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">Ne - Poslovanje se ne bavi visokorizičnim sektorima</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Ako da, objasnite..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Account Features & Preferences -->
							<div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Značajke računa i preferencije</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Potrebne poslovne kartice?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="business_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Da</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="business_cards" value="no" id="cards_no" class="form-check-input">
                                                <label for="cards_no" class="form-check-label" style="margin-left: 8px;">Ne</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">SEPA/SWIFT prijenosi?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="yes" id="transfers_yes" class="form-check-input">
                                                <label for="transfers_yes" class="form-check-label" style="margin-left: 8px;">Da</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="no" id="transfers_no" class="form-check-input">
                                                <label for="transfers_no" class="form-check-label" style="margin-left: 8px;">Ne</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Pod-računi IBAN?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sub_ibans" value="yes" id="sub_ibans_yes" class="form-check-input">
                                                <label for="sub_ibans_yes" class="form-check-label" style="margin-left: 8px;">Da</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sub_ibans" value="no" id="sub_ibans_no" class="form-check-input">
                                                <label for="sub_ibans_no" class="form-check-label" style="margin-left: 8px;">Ne</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">API/Računovodstvena integracija?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="yes" id="api_yes" class="form-check-input">
                                                <label for="api_yes" class="form-check-label" style="margin-left: 8px;">Da</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="no" id="api_no" class="form-check-input">
                                                <label for="api_no" class="form-check-label" style="margin-left: 8px;">Ne</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 6. Tax and Compliance Declarations -->
							<div style="background: #ffebee; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Porezne i usklađenosti izjave</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Zemlja poreznog rezidentstva </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Odaberite zemlju</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">OIB / Porezni broj </label>
                                        <input type="text" class="form-control" name="tax_id">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Obavijesti o transakcijama?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="yes" id="notif_yes" class="form-check-input">
                                                <label for="notif_yes" class="form-check-label" style="margin-left: 8px;">Da</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="no" id="notif_no" class="form-check-input">
                                                <label for="notif_no" class="form-check-label" style="margin-left: 8px;">Ne</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Internetsko bankarstvo?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_both" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Da</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_both" value="no" id="banking_no" class="form-check-input">
                                                <label for="banking_no" class="form-check-label" style="margin-left: 8px;">Ne</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Učitajte W-9 obrazac (ako je primjenjivo)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Compliance & Consent -->
                            <h5 class="text-primary mb-3 mt-4">📝 7. Usklađenost i pristanak</h5>
                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6><i class="bi bi-check-circle"></i> Izjava o točnosti informacija</h6>
                                    <p>Potvrđujem da su pružene informacije točne i potpune.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-person-check"></i> Ovlaštenje za provjeru identiteta</h6>
                                    <p>Ovlašćujem banku da provjeri identitet direktora, dioničara i stvarnih vlasnika.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-file-text"></i> Sporazum o uvjetima i odredbama</h6>
                                    <p>Slažem se s Uvjetima i odredbama, Pravilima privatnosti i AML obvezama banke.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-envelope-check"></i> Pristanak na digitalnu komunikaciju</h6>
                                    <p>Pristajem na digitalnu komunikaciju i dostavu dokumenata.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Digitalni potpis pristanka</h5>
                                    <p class="mb-3">Pomicanjem prekidača u nastavku dajete svoj digitalni potpis i pristanak na sve gore navedene izjave.</p>
                                    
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
                            
                            <!-- Checklist for Submission -->
                            <h5 class="text-primary mb-3 mt-4">✅ 8. Kontrolni popis za podnošenje</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Važeća osobna iskaznica predstavnika</div>
                                        <div class="checklist-item">✓ Dokaz o adresi</div>
                                        <div class="checklist-item">✓ Potvrda o registraciji poduzeća</div>
                                        <div class="checklist-item">✓ PDV potvrda (ako je primjenjivo)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Izjava o stvarnim vlasnicima</div>
                                        <div class="checklist-item">✓ Popis dioničara/direktora</div>
                                        <div class="checklist-item">✓ Dodatni dokumenti (licenca, dokaz o aktivnosti)</div>
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Pošaljite zahtjev za poslovni račun <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Pokreće EurosBnks - Sigurno europsko bankarstvo</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../hr/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Uvjeti i odredbe</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../hr/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Pravila privatnosti</a></li>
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