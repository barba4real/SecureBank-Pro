<?php
session_start();
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zakelijke Rekening Aanvraag - EurosBnks</title>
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
            <a class="navbar-brand d-flex align-items-center" href="../../nl/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../nl/index.html">Home</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../nl/index.html#accounts-personal">Particulieren</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../nl/index.html#accounts-business">Zakelijk</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../nl/about.html">Over Ons</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../nl/about.html#faqs">Hulp</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Inloggen</a>
                    <a href="account_types.php" class="btn btn-primary">Nu Aanvragen</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Terug
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-building fa-3x mb-3"></i>
                    <h3>Zakelijke Rekening Aanvraag</h3>
                    <p>Ondernemingsbankieren voor bedrijven</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_corporate_application.php" enctype="multipart/form-data" novalidate novalidate>
                            <input type="hidden" name="lang" value="nl">
                            
                            <!-- 1. Bedrijfsinformatie -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Bedrijfsinformatie</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Volledige Juridische Naam van Bedrijf </label>
                                        <input type="text" class="form-control" name="legal_name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Handelsnaam (indien anders)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Rechtsvorm </label>
                                        <select class="form-select" name="entity_type" required>
                                            <option value="">Selectereneer Rechtsvorm</option>
                                            <option value="private_limited">Besloten Vennootschap (B.V.)</option>
                                            <option value="public_limited">Naamloze Vennootschap (N.V.)</option>
                                            <option value="nonprofit">Stichting/Vereniging</option>
                                            <option value="cooperative">Coöperatie</option>
                                            <option value="other">Anders</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Land van Oprichting </label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Datum van Oprichting </label>
                                        <input type="date" class="form-control" name="incorporation_date" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">KvK Nummer</label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Code</label>
                                        <input type="text" class="form-control" name="business_area_code" placeholder="+31">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Bedrijfstelefoon </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Servicelijn (optioneel)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Geregistreerd Bedrijfsadres </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">Bedrijfs E-mail </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Operationeel Adres (indien anders)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">Website URL</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Branche Sector (SBI Code) </label>
                                        <input type="text" class="form-control" name="nace_code" required>
                                    </div>
                                    <div style="width: 50%;" class="mb-3">
                                        <label class="form-label">Bedrijfsvergunning (indien van toepassing)</label>
                                        <input type="file" class="form-control" name="business_license" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Vergunning Vereist?</label>
                                        <select class="form-select" name="license_required">
                                            <option value="">Selectereneer</option>
                                            <option value="yes">Ja</option>
                                            <option value="no">Nee</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Aard van het Bedrijf </label>
                                    <textarea class="form-control" name="business_nature" rows="4" required placeholder="Technologie consultancy diensten, software ontwikkeling, digitale oplossingen..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>
                            </div>
                            
                            <!-- 2. Contactpersoon & Rekeningbeheerder -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Contactpersoon & Rekeningbeheerder</h5>
                                <!-- Row 1: Full Name, Position in Zakelijk -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Volledige Naam </label>
                                        <input type="text" class="form-control" name="contact_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Functie in Bedrijf </label>
                                        <select class="form-select" name="contact_position" required>
                                            <option value="">Selectereneer Functie</option>
                                            <option value="director">Directeur</option>
                                            <option value="owner">Eigenaar</option>
                                            <option value="legal_rep">Wettelijk Vertegenwoordiger</option>
                                            <option value="cfo">CFO</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Nationality, Phone -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Geboortedatum </label>
                                        <input type="date" class="form-control" name="contact_dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Nationaliteit </label>
                                        <select class="form-select" name="contact_nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Code</label>
                                        <input type="text" class="form-control" name="contact_area_code" placeholder="+31">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Telefoonnummer (Mobiel) </label>
                                        <input type="tel" class="form-control" name="contact_phone" required>
                                    </div>
                                </div>
                                <!-- Row 3: Residential Address, Email -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Woonadres </label>
                                        <input type="text" class="form-control" name="contact_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">E-mailadres </label>
                                        <input type="email" class="form-control" name="contact_email" required>
                                    </div>
                                </div>
                                <!-- Row 4: Uploaden Documents -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Uploaden Geldig ID </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Adresbewijs </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Bestuursbesluit </label>
                                        <input type="file" class="form-control" name="board_resolution" accept=".pdf" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Directeuren, Aandeelhouders & UBO's -->
							<div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Directeuren, Aandeelhouders & UBO's</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Lijst alle Directeuren (Naam, Geboortedatum, Nationaliteit, % Eigendom) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Directeur 1: Jan Jansen, 01/01/1980, Nederlands, 50%&#10;Directeur 2: Marie Dupont, 15/03/1975, Frans, 30%&#10;Directeur 3: Hans Mueller, 22/07/1985, Duits, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Lijst alle Aandeelhouders (>25% eigendom) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Aandeelhouder 1: ABC Holdings B.V., 40%, Nederlandse Entiteit&#10;Aandeelhouder 2: Maria Rodriguez, 35%, Spaans&#10;Aandeelhouder 3: Tech Ventures GmbH, 25%, Duitse Entiteit" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">UBO Verklaring Formulier </label>
                                        <div class="upload-area">
                                            <input type="file" class="form-control" name="ubo_declaration" accept=".pdf" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">PEP Controle </label>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="yes" id="pep_yes" required class="form-check-input">
                                            <label for="pep_yes" class="form-check-label" style="margin-left: 8px;">Ja - Directeuren of aandeelhouders zijn politiek prominente personen</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="no" id="pep_no" required class="form-check-input">
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">Nee - Geen politiek prominente personen</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">Ik stem in met sanctielijst verificatie voor alle bedrijfsfunctionarissen </label>
                                </div>
                                </div>
                            
                            <!-- 4. Bedrijfs Financieel Profiel & Activiteit -->
							<div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Bedrijfs Financieel Profiel & Activiteit</h5>
                                <div class="mb-3">
                                    <label class="form-label">Beschrijf Bedrijfsactiviteit </label>
                                    <textarea class="form-control" name="corporate_description" rows="4" required placeholder="Bedrijfsinvesteringsbeheer, holdingmaatschappij operaties, dochteronderneming beheer..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Verwachte Jaarlijkse Omzet (€) </label>
                                        <input type="number" class="form-control" name="annual_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Verwachte Jaarlijkse Uitgaven (€) </label>
                                        <input type="number" class="form-control" name="annual_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Verwachte Maandelijkse Transacties </label>
                                        <input type="number" class="form-control" name="monthly_transactions" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Landen voor Inkomende Betalingen </label>
                                        <textarea class="form-control" name="incoming_countries" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Landen voor Uitgaande Betalingen </label>
                                        <textarea class="form-control" name="outgoing_countries" rows="2" required></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Bron(nen) van Bedrijfsmiddelen </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Selectereneer Bron</option>
                                            <option value="corporate_revenue">Bedrijfsomzet</option>
                                            <option value="investment_capital">Investeringskapitaal</option>
                                            <option value="corporate_loan">Bedrijfslening</option>
                                            <option value="subsidiary_income">Dochteronderneming Inkomsten</option>
                                            <option value="other">Anders</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">Bedrijfs Financiële Overzichten</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="financial_statements" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Hoog-Risico Bedrijfssectoren</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Ja - Bedrijf handelt in hoog-risico sectoren</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">Nee - Bedrijf handelt niet in hoog-risico sectoren</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Indien ja, leg uit..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Bedrijfsrekening Functies & Voorkeuren -->
							<div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Bedrijfsrekening Functies & Voorkeuren</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Bedrijfspassen Nodig?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="no" id="cards_no" class="form-check-input">
                                                <label for="cards_no" class="form-check-label" style="margin-left: 8px;">Nee</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">SEPA/SWIFT Internationale Overboekingen?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="yes" id="transfers_yes" class="form-check-input">
                                                <label for="transfers_yes" class="form-check-label" style="margin-left: 8px;">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="no" id="transfers_no" class="form-check-input">
                                                <label for="transfers_no" class="form-check-label" style="margin-left: 8px;">Nee</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Multi-Valuta Sub-rekeningen?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="yes" id="currency_yes" class="form-check-input">
                                                <label for="currency_yes" class="form-check-label" style="margin-left: 8px;">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="no" id="currency_no" class="form-check-input">
                                                <label for="currency_no" class="form-check-label" style="margin-left: 8px;">Nee</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Bedrijfs API/Treasury Integratie?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="yes" id="api_yes" class="form-check-input">
                                                <label for="api_yes" class="form-check-label" style="margin-left: 8px;">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="no" id="api_no" class="form-check-input">
                                                <label for="api_no" class="form-check-label" style="margin-left: 8px;">Nee</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 6. Bedrijfsbelasting en Compliance Verklaringen -->
							<div style="background: #ffebee; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Bedrijfsbelasting en Compliance Verklaringen</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Land van Bedrijfsbelasting Verblijf </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Selectereneer Land</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Bedrijfsbelasting ID / BTW Nummer </label>
                                        <input type="text" class="form-control" name="tax_id" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Bedrijfstransactie Meldingen?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="yes" id="notif_yes" class="form-check-input">
                                                <label for="notif_yes" class="form-check-label" style="margin-left: 8px;">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="no" id="notif_no" class="form-check-input">
                                                <label for="notif_no" class="form-check-label" style="margin-left: 8px;">Nee</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Bedrijfs Online Banking?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="no" id="banking_no" class="form-check-input">
                                                <label for="banking_no" class="form-check-label" style="margin-left: 8px;">Nee</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Uploaden Bedrijfs W-9 Formulier (indien van toepassing)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Verklaringen & Overeenkomsten -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📝 7. Verklaringen & Overeenkomsten</h5>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Anti-Witwas Verklaring</h6>
                                    <p>Wij bevestigen dat alle middelen gestort op deze rekening van legitieme bronnen zullen zijn en voldoen aan AML regelgeving.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Gegevensbescherming & Privacy</h6>
                                    <p>Wij stemmen in met de verwerking van onze bedrijfsgegevens voor rekening setup, onderhoud en regelgevingsnaleving onder AVG.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Algemene Voorwaarden</h6>
                                    <p>Wij gaan akkoord met de Algemene Voorwaarden van de bank, Privacybeleid en alle toepasselijke bankregels en tarieven.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Informatie Juistheid</h6>
                                    <p>Wij verklaren dat alle verstrekte informatie accuraat, volledig en waarheidsgetrouw is naar ons beste weten.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Digitale Toestemming Handtekening</h5>
                                    <p class="mb-3">Door de schakelaar hieronder te schuiven, geeft u uw digitale handtekening en toestemming voor alle bovenstaande verklaringen.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>IK GA NIET AKKOORD</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>IK GA AKKOORD & STEM TOE</span>
                                    </div>
                                    
                                    <div class="mt-3 row">
                                        <div class="col-md-6">
                                            
                                        </div>
                                        <div class="col-md-6">
                                            
                                        </div>
                                    </div>
                                    <small class="text-light mt-2 d-block">Datum: <?php echo date('d/m/Y'); ?></small>
                                    <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <!-- 8. Vereiste Documenten Checklist -->
                            <div style="background: #e8f5e8; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Vereiste Documenten Checklist</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Oprichtingsakte</div>
                                        <div class="checklist-item">✓ Statuten</div>
                                        <div class="checklist-item">✓ Bedrijfsvergunning (indien van toepassing)</div>
                                        <div class="checklist-item">✓ BTW Certificaat (indien van toepassing)</div>
                                        <div class="checklist-item">✓ Bewijs van Geregistreerd Adres</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Directeur ID & Adresbewijs</div>
                                        <div class="checklist-item">✓ Aandeelhouder/UBO ID & Adresbewijs</div>
                                        <div class="checklist-item">✓ Bestuursbesluit</div>
                                        <div class="checklist-item">✓ UBO Verklaring Formulier</div>
                                        <div class="checklist-item">✓ Laatste Gecontroleerde Rekeningen (optioneel)</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Bedrijfsaanvraag Indienen <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Powered by EurosBnks - Veilig Europees Bankieren</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../nl/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Algemene Voorwaarden</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../nl/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Privacybeleid</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../nl/about.html#faqs" class="text-white-50 text-decoration-none">Hulp</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Alle rechten voorbehouden.</p>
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