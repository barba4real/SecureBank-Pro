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
    <title>Richiesta Conto Aziendale - EurosBnks</title>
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
                    <i class="fas fa-briefcase fa-3x mb-3"></i>
                    <h3>Richiesta Conto Aziendale</h3>
                    <p>Servizi bancari commerciali per aziende</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_business_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="it">
                            
                            <!-- 1. Affari Information -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Informazioni aziendali</h5>
                                <!-- Row 1: Legal Affari Name, Trading Name -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Ragione sociale </label>
                                        <input type="text" class="form-control" name="legal_business_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Nome commerciale (se diverso)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>
                                <!-- Row 2: Legal Structure, Affari Reg. No., Incorporation Date -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Forma giuridica </label>
                                        <select class="form-select" name="legal_structure" required>
                                            <option value="">Seleziona forma</option>
                                            <option value="sole_proprietorship">Ditta individuale</option>
                                            <option value="partnership">Società di persone</option>
                                            <option value="limited_company">Società a responsabilità limitata</option>
                                            <option value="association">Associazione</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Partita IVA </label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data di costituzione </label>
                                        <input type="date" class="form-control" name="incorporation_date" required onclick="this.showPicker()" max="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                                <!-- Row 3: Country, Affari Phone, Hotline -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Paese di costituzione</label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Prefisso</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Telefono aziendale </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Numero verde (opzionale)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>
                                <!-- Row 4: Registered Address, Affari Email -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Sede legale </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Email aziendale </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>
                                <!-- Row 5: Operating Address, Website -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Sede operativa (se diversa)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">URL sito web</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>
                                <!-- Row 6: Industry Sector -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Settore di attività </label>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="technology" id="tech">
                                                <label class="form-check-label" for="tech">Tecnologia</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="consulting" id="consulting">
                                                <label class="form-check-label" for="consulting">Consulenza</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="retail" id="retail">
                                                <label class="form-check-label" for="retail">Vendita al dettaglio</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="ecommerce" id="ecommerce">
                                                <label class="form-check-label" for="ecommerce">E-commerce</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="manufacturing" id="manufacturing">
                                                <label class="form-check-label" for="manufacturing">Manifatturiero</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="financial" id="financial">
                                                <label class="form-check-label" for="financial">Servizi finanziari</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Contact Person / Account Operator -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Persona di contatto / Operatore del conto</h5>
                                <!-- Row 1: Full Name, Position in Affari -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Nome completo </label>
                                        <input type="text" class="form-control" name="contact_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Posizione nell'azienda </label>
                                        <select class="form-select" name="contact_position" required>
                                            <option value="">Seleziona posizione</option>
                                            <option value="director">Direttore</option>
                                            <option value="owner">Proprietario</option>
                                            <option value="legal_rep">Rappresentante legale</option>
                                            <option value="cfo">Direttore finanziario</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Nationality, Phone -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Data di nascita </label>
                                        <input type="date" class="form-control" name="contact_dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Nazionalità </label>
                                        <select class="form-select" name="contact_nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Prefisso</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Numero di telefono (Cellulare) </label>
                                        <input type="tel" class="form-control" name="contact_phone" required>
                                    </div>
                                </div>
                                <!-- Row 3: Residential Address, Email -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Indirizzo di residenza </label>
                                        <input type="text" class="form-control" name="contact_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Indirizzo email </label>
                                        <input type="email" class="form-control" name="contact_email" required>
                                    </div>
                                </div>
                                <!-- Row 4: Carica Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carica documento d'identità valido </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prova di residenza </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Directors, Shareholders & UBOs -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Amministratori, Azionisti e Titolari effettivi</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Elencare tutti gli amministratori (Nome, Data di nascita, Nazionalità, % Partecipazione) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Amministratore 1: John Smith, 01/01/1980, Britannica, 50%&#10;Amministratore 2: Jane Doe, 15/03/1975, Tedesca, 30%&#10;Amministratore 3: Mike Johnson, 22/07/1985, Francese, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Elencare tutti gli azionisti (>25% partecipazione) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Azionista 1: ABC Holdings Ltd, 40%, Entità UK&#10;Azionista 2: Maria Rodriguez, 35%, Spagnola&#10;Azionista 3: Tech Ventures GmbH, 25%, Entità Tedesca" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Modulo dichiarazione titolari effettivi </label>
                                        <div class="upload-area">
                                            <input type="file" class="form-control" name="ubo_declaration" accept=".pdf" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Controllo PEP </label>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="yes" id="pep_yes" required class="form-check-input">
                                            <label for="pep_yes" class="form-check-label" style="margin-left: 8px;">Sì - Alcuni amministratori o azionisti sono persone politicamente esposte</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="no" id="pep_no" required class="form-check-input">
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">No - Nessuno è una persona politicamente esposta</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">Acconsento alla verifica delle liste di sanzioni per tutti i dirigenti aziendali </label>
                                </div>
                                </div>
                            
                            <!-- 4. Affari Activity & Financial Profile -->
                            <div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Attività aziendale e profilo finanziario</h5>
                                <div class="mb-3">
                                    <label class="form-label">Descrivi l'attività aziendale </label>
                                    <textarea class="form-control" name="business_description" rows="4" required placeholder="Servizi di consulenza tecnologica, sviluppo software, soluzioni digitali..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Fatturato previsto (€) </label>
                                        <input type="number" class="form-control" name="monthly_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Spese previste (€) </label>
                                        <input type="number" class="form-control" name="monthly_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Transazioni previste </label>
                                        <input type="number" class="form-control" name="monthly_transactions" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Paesi per pagamenti in entrata </label>
                                        <textarea class="form-control" name="incoming_countries" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Paesi per pagamenti in uscita </label>
                                        <textarea class="form-control" name="outgoing_countries" rows="2" required></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Fonte(i) dei fondi </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Seleziona fonte</option>
                                            <option value="business_revenue">Ricavi aziendali</option>
                                            <option value="investment">Capitale di investimento</option>
                                            <option value="loan">Prestito bancario</option>
                                            <option value="personal_savings">Risparmi personali</option>
                                            <option value="other">Altro</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">Piano aziendale / Proiezioni finanziarie</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="business_plan" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Settori ad alto rischio</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Sì - L'azienda opera in settori ad alto rischio</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">No - L'azienda non opera in settori ad alto rischio</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Se sì, spiegare..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Account Features & Preferences -->
                            <div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Funzionalità del conto e preferenze</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Carte aziendali necessarie?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="business_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Sì</label>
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
                                        <label class="form-label">Bonifici SEPA/SWIFT?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="yes" id="transfers_yes" class="form-check-input">
                                                <label for="transfers_yes" class="form-check-label" style="margin-left: 8px;">Sì</label>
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
                                        <label class="form-label">IBAN di sotto-conti?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sub_ibans" value="yes" id="sub_ibans_yes" class="form-check-input">
                                                <label for="sub_ibans_yes" class="form-check-label" style="margin-left: 8px;">Sì</label>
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
                                        <label class="form-label">Integrazione API/Contabilità?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="yes" id="api_yes" class="form-check-input">
                                                <label for="api_yes" class="form-check-label" style="margin-left: 8px;">Sì</label>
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
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Dichiarazioni fiscali e di conformità</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Paese di residenza fiscale </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Seleziona paese</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Codice fiscale aziendale / TIN </label>
                                        <input type="text" class="form-control" name="tax_id">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Notifiche delle transazioni?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="yes" id="notif_yes" class="form-check-input">
                                                <label for="notif_yes" class="form-check-label" style="margin-left: 8px;">Sì</label>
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
                                        <label class="form-label">Internet Banking?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_both" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Sì</label>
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
                                        <label class="form-label">Carica modulo W-9 (se applicabile)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Compliance & Consent -->
                            <h5 class="text-primary mb-3 mt-4">📝 7. Conformità e consenso</h5>
                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6><i class="bi bi-check-circle"></i> Dichiarazione di accuratezza delle informazioni</h6>
                                    <p>Confermo che le informazioni fornite sono accurate e complete.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-person-check"></i> Autorizzazione alla verifica dell'identità</h6>
                                    <p>Autorizzo la banca a verificare l'identità di amministratori, azionisti e titolari effettivi.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-file-text"></i> Accordo sui termini e condizioni</h6>
                                    <p>Accetto i Termini e Condizioni, l'Informativa sulla Privacy e gli obblighi antiriciclaggio della banca.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-envelope-check"></i> Consenso alla comunicazione digitale</h6>
                                    <p>Acconsento alla comunicazione digitale e alla consegna di documenti.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Firma digitale di consenso</h5>
                                    <p class="mb-3">Spostando il pulsante sottostante, fornisci la tua firma digitale e il consenso a tutte le dichiarazioni sopra.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>NON ACCETTO</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>ACCETTO E CONSENTO</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Data: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <!-- Checklist for Submission -->
                            <h5 class="text-primary mb-3 mt-4">✅ 8. Lista di controllo per l'invio</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Documento d'identità valido del rappresentante</div>
                                        <div class="checklist-item">✓ Prova di residenza</div>
                                        <div class="checklist-item">✓ Certificato di registrazione aziendale</div>
                                        <div class="checklist-item">✓ Certificato IVA (se applicabile)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Dichiarazione titolari effettivi</div>
                                        <div class="checklist-item">✓ Elenco azionisti/amministratori</div>
                                        <div class="checklist-item">✓ Documenti aggiuntivi (licenza, prova di attività)</div>
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Invia richiesta aziendale <i class="fas fa-arrow-right ms-2"></i>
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
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        populateCountryDropdowns();
    });
    </script>
</body>
</html>