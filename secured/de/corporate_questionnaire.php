<?php
session_start();
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Antrag für Firmenkonto - EurosBnks</title>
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
            <a class="navbar-brand d-flex align-items-center" href="../../de/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../de/index.html">Startseite</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../de/index.html#accounts-personal">Privatkunden</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../de/index.html#accounts-business">Unternehmen</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../de/about.html">Über uns</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../de/about.html#faqs">Hilfe</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Anmelden</a>
                    <a href="account_types.php" class="btn btn-primary">Jetzt beantragen</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Zurück
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-building fa-3x mb-3"></i>
                    <h3>Antrag für Firmenkonto</h3>
                    <p>Firmenbanking für Unternehmen</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_corporate_application.php" enctype="multipart/form-data" novalidate novalidate>
                            <input type="hidden" name="lang" value="de">
                            
                            <!-- 1. Company Information -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Unternehmensinformationen</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Vollständiger Firmenname </label>
                                        <input type="text" class="form-control" name="legal_name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Handelsname/Marke (falls abweichend)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Rechtsform </label>
                                        <select class="form-select" name="entity_type" required>
                                            <option value="">Rechtsform wählen</option>
                                            <option value="private_limited">Gesellschaft mit beschränkter Haftung (GmbH)</option>
                                            <option value="public_limited">Aktiengesellschaft (AG)</option>
                                            <option value="nonprofit">Gemeinnützige Organisation/NGO</option>
                                            <option value="cooperative">Genossenschaft</option>
                                            <option value="other">Andere</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Land der Gründung </label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Gründungsdatum </label>
                                        <input type="date" class="form-control" name="incorporation_date" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Steuernummer</label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Code</label>
                                        <input type="text" class="form-control" name="business_area_code" placeholder="+49">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Firmentelefon </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Hotline (optional)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Eingetragene Firmenadresse </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">Firmen-E-Mail </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Betriebsadresse (falls abweichend)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">Website-URL</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Branche (WZ-Code) </label>
                                        <input type="text" class="form-control" name="nace_code" required>
                                    </div>
                                    <div style="width: 50%;" class="mb-3">
                                        <label class="form-label">Gewerbelizenz (falls zutreffend)</label>
                                        <input type="file" class="form-control" name="business_license" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Lizenz erforderlich?</label>
                                        <select class="form-select" name="license_required">
                                            <option value="">Auswählen</option>
                                            <option value="yes">Ja</option>
                                            <option value="no">Nein</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Art der Geschäftstätigkeit </label>
                                    <textarea class="form-control" name="business_nature" rows="4" required placeholder="Unternehmens-Investmentmanagement, Holdinggesellschaft-Aktivitäten, Tochtergesellschaftsmanagement..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>
                            </div>
                            
                            <!-- 2. Contact Person & Account Operator -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Ansprechpartner und Kontobetreiber</h5>
                                <!-- Row 1: Full Name, Position in Geschäft -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Vollständiger Name </label>
                                        <input type="text" class="form-control" name="contact_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Position im Unternehmen </label>
                                        <select class="form-select" name="contact_position" required>
                                            <option value="">Position wählen</option>
                                            <option value="director">Direktor</option>
                                            <option value="owner">Eigentümer</option>
                                            <option value="legal_rep">Gesetzlicher Vertreter</option>
                                            <option value="cfo">Finanzvorstand</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Nationality, Phone -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Geburtsdatum </label>
                                        <input type="date" class="form-control" name="contact_dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Staatsangehörigkeit </label>
                                        <select class="form-select" name="contact_nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Code</label>
                                        <input type="text" class="form-control" name="contact_area_code" placeholder="+49">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Telefonnummer (Mobil) </label>
                                        <input type="tel" class="form-control" name="contact_phone" required>
                                    </div>
                                </div>
                                <!-- Row 3: Residential Address, Email -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Wohnadresse </label>
                                        <input type="text" class="form-control" name="contact_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">E-Mail-Adresse </label>
                                        <input type="email" class="form-control" name="contact_email" required>
                                    </div>
                                </div>
                                <!-- Row 4: Hochladen Documents -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Gültigen Ausweis hochladen </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Adressnachweis </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Vorstandsbeschluss </label>
                                        <input type="file" class="form-control" name="board_resolution" accept=".pdf" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Directors, Shareholders & UBOs -->
							<div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Direktoren, Aktionäre und wirtschaftlich Berechtigte</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Alle Direktoren auflisten (Name, Geburtsdatum, Staatsangehörigkeit, % Anteil) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Direktor 1: Hans Müller, 01/01/1980, Deutsch, 50%&#10;Direktor 2: Anna Schmidt, 15/03/1975, Deutsch, 30%&#10;Direktor 3: Peter Weber, 22/07/1985, Deutsch, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Alle Aktionäre auflisten (>25% Anteil) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Aktionär 1: ABC Holding GmbH, 40%, Deutsche Gesellschaft&#10;Aktionär 2: Maria Fischer, 35%, Deutsch&#10;Aktionär 3: Technologie GmbH, 25%, Deutsche Gesellschaft" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Erklärung wirtschaftlich Berechtigter </label>
                                        <div class="upload-area">
                                            <input type="file" class="form-control" name="ubo_declaration" accept=".pdf" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">PEP-Prüfung </label>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="yes" id="pep_yes" required class="form-check-input">
                                            <label for="pep_yes" class="form-check-label" style="margin-left: 8px;">Ja - Direktoren oder Aktionäre sind politisch exponierte Personen</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="no" id="pep_no" required class="form-check-input">
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">Nein - Keine sind politisch exponierte Personen</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">Ich stimme der Überprüfung aller Firmenvertreter auf Sanktionslisten zu </label>
                                </div>
                                </div>
                            
                            <!-- 4. Corporate Financial Profile & Activity -->
							<div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Unternehmensfinanzprofil und Aktivitäten</h5>
                                <div class="mb-3">
                                    <label class="form-label">Unternehmensaktivitäten beschreiben </label>
                                    <textarea class="form-control" name="corporate_description" rows="4" required placeholder="Unternehmens-Investmentmanagement, Holdinggesellschaft-Aktivitäten, Tochtergesellschaftsmanagement..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Erwartete Jahreseinnahmen (€) </label>
                                        <input type="number" class="form-control" name="annual_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Erwartete Jahresausgaben (€) </label>
                                        <input type="number" class="form-control" name="annual_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Erwartete monatliche Transaktionen </label>
                                        <input type="number" class="form-control" name="monthly_transactions" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Länder für eingehende Zahlungen </label>
                                        <textarea class="form-control" name="incoming_countries" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Länder für ausgehende Zahlungen </label>
                                        <textarea class="form-control" name="outgoing_countries" rows="2" required></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Quelle der Unternehmensmittel </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Quelle wählen</option>
                                            <option value="corporate_revenue">Unternehmenseinnahmen</option>
                                            <option value="investment_capital">Investitionskapital</option>
                                            <option value="corporate_loan">Unternehmenskredit</option>
                                            <option value="subsidiary_income">Einkommen aus Tochtergesellschaften</option>
                                            <option value="other">Andere</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">Unternehmensabschlüsse</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="financial_statements" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Hochrisiko-Unternehmenssektoren</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Ja - Unternehmen befasst sich mit Hochrisikosektoren</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">Nein - Unternehmen befasst sich nicht mit Hochrisikosektoren</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Falls ja, erklären Sie..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Corporate Account Features & Preferences -->
							<div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Firmenkonto-Funktionen und Präferenzen</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Firmenkarten benötigt?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="no" id="cards_no" class="form-check-input">
                                                <label for="cards_no" class="form-check-label" style="margin-left: 8px;">Nein</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">SEPA/SWIFT internationale Überweisungen?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="yes" id="transfers_yes" class="form-check-input">
                                                <label for="transfers_yes" class="form-check-label" style="margin-left: 8px;">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="no" id="transfers_no" class="form-check-input">
                                                <label for="transfers_no" class="form-check-label" style="margin-left: 8px;">Nein</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Multi-Währungs-Unterkonten?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="yes" id="currency_yes" class="form-check-input">
                                                <label for="currency_yes" class="form-check-label" style="margin-left: 8px;">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="no" id="currency_no" class="form-check-input">
                                                <label for="currency_no" class="form-check-label" style="margin-left: 8px;">Nein</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Unternehmens-API/Treasury-Integration?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="yes" id="api_yes" class="form-check-input">
                                                <label for="api_yes" class="form-check-label" style="margin-left: 8px;">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="no" id="api_no" class="form-check-input">
                                                <label for="api_no" class="form-check-label" style="margin-left: 8px;">Nein</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 6. Corporate Tax and Compliance Declarations -->
							<div style="background: #ffebee; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Unternehmenssteuer- und Compliance-Erklärungen</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Land der Unternehmenssteuerresidenz </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Land wählen</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Unternehmenssteuer-ID / Steuernummer </label>
                                        <input type="text" class="form-control" name="tax_id" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Unternehmenstransaktions-Benachrichtigungen?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="yes" id="notif_yes" class="form-check-input">
                                                <label for="notif_yes" class="form-check-label" style="margin-left: 8px;">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="no" id="notif_no" class="form-check-input">
                                                <label for="notif_no" class="form-check-label" style="margin-left: 8px;">Nein</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Unternehmens-Online-Banking?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="no" id="banking_no" class="form-check-input">
                                                <label for="banking_no" class="form-check-label" style="margin-left: 8px;">Nein</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Unternehmens-W-9-Formular hochladen (falls zutreffend)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Declarations & Agreements -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📝 7. Erklärungen und Vereinbarungen</h5>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Geldwäsche-Bekämpfungserklärung</h6>
                                    <p>Wir bestätigen, dass alle auf diesem Konto eingezahlten Mittel aus legitimen Quellen stammen und den AML-Vorschriften entsprechen.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Datenschutz und Privatsphäre</h6>
                                    <p>Wir stimmen der Verarbeitung unserer Unternehmensdaten für Kontoeröffnung, Wartung und regulatorische Compliance unter der DSGVO zu.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Allgemeine Geschäftsbedingungen</h6>
                                    <p>Wir stimmen den Allgemeinen Geschäftsbedingungen der Bank, der Datenschutzrichtlinie und allen geltenden Bankvorschriften und Gebühren zu.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Informationsgenauigkeit</h6>
                                    <p>Wir erklären, dass alle bereitgestellten Informationen nach bestem Wissen und Gewissen genau, vollständig und wahrheitsgemäß sind.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Digitale Einverständniserklärung</h5>
                                    <p class="mb-3">Durch Verschieben des Schalters unten geben Sie Ihre digitale Unterschrift und Zustimmung zu allen oben genannten Erklärungen ab.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>ICH STIMME NICHT ZU</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>ICH STIMME ZU UND WILLIGE EIN</span>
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
                            
                            <!-- 8. Erforderlich Documents Checklist -->
                            <div style="background: #e8f5e8; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Checkliste erforderlicher Dokumente</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Gründungsurkunde</div>
                                        <div class="checklist-item">✓ Satzung und Gesellschaftsvertrag</div>
                                        <div class="checklist-item">✓ Gewerbelizenz (falls zutreffend)</div>
                                        <div class="checklist-item">✓ Umsatzsteuer-Bescheinigung (falls zutreffend)</div>
                                        <div class="checklist-item">✓ Nachweis der eingetragenen Adresse</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Direktor-Ausweis und Adressnachweis</div>
                                        <div class="checklist-item">✓ Aktionär/wirtschaftlich Berechtigter Ausweis und Adressnachweis</div>
                                        <div class="checklist-item">✓ Vorstandsbeschluss</div>
                                        <div class="checklist-item">✓ Erklärung wirtschaftlich Berechtigter</div>
                                        <div class="checklist-item">✓ Neueste geprüfte Abschlüsse (optional)</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Firmenantrag einreichen <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Unterstützt von EurosBnks - Sicheres europäisches Banking</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../de/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Allgemeine Geschäftsbedingungen</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../de/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Datenschutzrichtlinie</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../de/about.html#faqs" class="text-white-50 text-decoration-none">Hilfe</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Alle Rechte vorbehalten.</p>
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