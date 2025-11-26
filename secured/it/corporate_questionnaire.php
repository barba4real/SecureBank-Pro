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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../it/index.html">Home</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../it/index.html#accounts-personal">Privati</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../it/index.html#accounts-business">Aziende</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../it/about.html">Chi Siamo</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../it/about.html#faqs">Aiuto</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Accedi</a>
                    <a href="account_types.php" class="btn btn-primary">Richiedi Ora</a>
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
                    <i class="fas fa-building fa-3x mb-3"></i>
                    <h3>Richiesta Conto Aziendale</h3>
                    <p>Servizi bancari per aziende</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_corporate_application.php" enctype="multipart/form-data" novalidate novalidate>
                            <input type="hidden" name="lang" value="it">
                            
                            <!-- 1. Informazioni Aziendali -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Informazioni Aziendali</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ragione Sociale Completa </label>
                                        <input type="text" class="form-control" name="legal_name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nome Commerciale (se diverso)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Forma Giuridica </label>
                                        <select class="form-select" name="entity_type" required>
                                            <option value="">Seleziona Forma Giuridica</option>
                                            <option value="private_limited">Società a Responsabilità Limitata (S.r.l.)</option>
                                            <option value="public_limited">Società per Azioni (S.p.A.)</option>
                                            <option value="nonprofit">Organizzazione Non Profit</option>
                                            <option value="cooperative">Cooperativa</option>
                                            <option value="other">Altro</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Paese di Costituzione </label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data di Costituzione </label>
                                        <input type="date" class="form-control" name="incorporation_date" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Numero REA</label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Prefisso</label>
                                        <input type="text" class="form-control" name="business_area_code" placeholder="+39">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Telefono Aziendale </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Numero Verde (opzionale)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Indirizzo Sede Legale </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">Email Aziendale </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Indirizzo Operativo (se diverso)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">Sito Web</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Settore Industriale (Codice ATECO) </label>
                                        <input type="text" class="form-control" name="nace_code" required>
                                    </div>
                                    <div style="width: 50%;" class="mb-3">
                                        <label class="form-label">Licenza Commerciale (se applicabile)</label>
                                        <input type="file" class="form-control" name="business_license" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Licenza Richiesta?</label>
                                        <select class="form-select" name="license_required">
                                            <option value="">Seleziona</option>
                                            <option value="yes">Sì</option>
                                            <option value="no">No</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Natura dell'Attività </label>
                                    <textarea class="form-control" name="business_nature" rows="4" required placeholder="Servizi di consulenza tecnologica, sviluppo software, soluzioni digitali..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>
                            </div>
                            
                            <!-- 2. Persona di Contatto & Operatore del Conto -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Persona di Contatto & Operatore del Conto</h5>
                                <!-- Row 1: Full Name, Position in Affari -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Nome Completo </label>
                                        <input type="text" class="form-control" name="contact_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Posizione nell'Azienda </label>
                                        <select class="form-select" name="contact_position" required>
                                            <option value="">Seleziona Posizione</option>
                                            <option value="director">Direttore</option>
                                            <option value="owner">Proprietario</option>
                                            <option value="legal_rep">Rappresentante Legale</option>
                                            <option value="cfo">CFO</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Nationality, Phone -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Data di Nascita </label>
                                        <input type="date" class="form-control" name="contact_dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Nazionalità </label>
                                        <select class="form-select" name="contact_nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Prefisso</label>
                                        <input type="text" class="form-control" name="contact_area_code" placeholder="+39">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Numero di Telefono (Cellulare) </label>
                                        <input type="tel" class="form-control" name="contact_phone" required>
                                    </div>
                                </div>
                                <!-- Row 3: Residential Address, Email -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Indirizzo di Residenza </label>
                                        <input type="text" class="form-control" name="contact_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Indirizzo Email </label>
                                        <input type="email" class="form-control" name="contact_email" required>
                                    </div>
                                </div>
                                <!-- Row 4: Carica Documents -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Carica Documento d'Identità Valido </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Prova di Residenza </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Delibera del Consiglio </label>
                                        <input type="file" class="form-control" name="board_resolution" accept=".pdf" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Amministratori, Azionisti & UBO -->
							<div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Amministratori, Azionisti & UBO</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Elenco tutti gli Amministratori (Nome, Data di Nascita, Nazionalità, % Proprietà) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Amministratore 1: Mario Rossi, 01/01/1980, Italiana, 50%&#10;Amministratore 2: Anna Bianchi, 15/03/1975, Italiana, 30%&#10;Amministratore 3: Luca Verdi, 22/07/1985, Italiana, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Elenco tutti gli Azionisti (>25% proprietà) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Azionista 1: ABC Holdings S.r.l., 40%, Entità Italiana&#10;Azionista 2: Maria Rodriguez, 35%, Spagnola&#10;Azionista 3: Tech Ventures GmbH, 25%, Entità Tedesca" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Modulo Dichiarazione UBO </label>
                                        <div class="upload-area">
                                            <input type="file" class="form-control" name="ubo_declaration" accept=".pdf" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Controllo PEP </label>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="yes" id="pep_yes" required class="form-check-input">
                                            <label for="pep_yes" class="form-check-label" style="margin-left: 8px;">Sì - Amministratori o azionisti sono persone politicamente esposte</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="no" id="pep_no" required class="form-check-input">
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">No - Nessuno è politicamente esposto</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">Acconsento alla verifica delle liste di sanzioni per tutti i funzionari aziendali </label>
                                </div>
                                </div>
                            
                            <!-- 4. Profilo Finanziario Aziendale & Attività -->
							<div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Profilo Finanziario Aziendale & Attività</h5>
                                <div class="mb-3">
                                    <label class="form-label">Descrivi l'Attività Aziendale </label>
                                    <textarea class="form-control" name="corporate_description" rows="4" required placeholder="Gestione investimenti aziendali, operazioni holding, gestione sussidiarie..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Fatturato Annuale Previsto (€) </label>
                                        <input type="number" class="form-control" name="annual_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Spese Annuali Previste (€) </label>
                                        <input type="number" class="form-control" name="annual_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Transazioni Mensili Previste </label>
                                        <input type="number" class="form-control" name="monthly_transactions" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Paesi per Pagamenti in Entrata </label>
                                        <textarea class="form-control" name="incoming_countries" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Paesi per Pagamenti in Uscita </label>
                                        <textarea class="form-control" name="outgoing_countries" rows="2" required></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Fonte(i) dei Fondi Aziendali </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Seleziona Fonte</option>
                                            <option value="corporate_revenue">Fatturato Aziendale</option>
                                            <option value="investment_capital">Capitale di Investimento</option>
                                            <option value="corporate_loan">Prestito Aziendale</option>
                                            <option value="subsidiary_income">Reddito da Sussidiarie</option>
                                            <option value="other">Altro</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">Bilanci Aziendali</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="financial_statements" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Settori Aziendali ad Alto Rischio</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Sì - L'azienda opera in settori ad alto rischio</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">No - L'azienda non opera in settori ad alto rischio</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Se sì, spiega..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Funzionalità e Preferenze del Conto Aziendale -->
							<div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Funzionalità e Preferenze del Conto Aziendale</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Carte Aziendali Necessarie?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Sì</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="no" id="cards_no" class="form-check-input">
                                                <label for="cards_no" class="form-check-label" style="margin-left: 8px;">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Bonifici Internazionali SEPA/SWIFT?</label>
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
                                        <label class="form-label">Sotto-conti Multi-Valuta?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="yes" id="currency_yes" class="form-check-input">
                                                <label for="currency_yes" class="form-check-label" style="margin-left: 8px;">Sì</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="no" id="currency_no" class="form-check-input">
                                                <label for="currency_no" class="form-check-label" style="margin-left: 8px;">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Integrazione API/Treasury Aziendale?</label>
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
                            
                            <!-- 6. Dichiarazioni Fiscali e di Conformità Aziendali -->
							<div style="background: #ffebee; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Dichiarazioni Fiscali e di Conformità Aziendali</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Paese di Residenza Fiscale Aziendale </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Seleziona Paese</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Codice Fiscale / Partita IVA </label>
                                        <input type="text" class="form-control" name="tax_id" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Notifiche Transazioni Aziendali?</label>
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
                                        <label class="form-label">Internet Banking Aziendale?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Sì</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="no" id="banking_no" class="form-check-input">
                                                <label for="banking_no" class="form-check-label" style="margin-left: 8px;">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Carica Modulo W-9 Aziendale (se applicabile)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Dichiarazioni e Accordi -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📝 7. Dichiarazioni e Accordi</h5>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Dichiarazione Anti-Riciclaggio</h6>
                                    <p>Confermiamo che tutti i fondi depositati in questo conto proverranno da fonti legittime e rispetteranno le normative AML.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Protezione Dati e Privacy</h6>
                                    <p>Consentiamo al trattamento dei nostri dati aziendali per l'apertura del conto, la manutenzione e la conformità normativa sotto GDPR.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Termini e Condizioni</h6>
                                    <p>Accettiamo i Termini e Condizioni della banca, l'Informativa sulla Privacy e tutte le normative bancarie e commissioni applicabili.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Accuratezza delle Informazioni</h6>
                                    <p>Dichiariamo che tutte le informazioni fornite sono accurate, complete e veritiere secondo la nostra migliore conoscenza.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Firma Digitale di Consenso</h5>
                                    <p class="mb-3">Spostando l'interruttore qui sotto, fornisci la tua firma digitale e il consenso a tutte le dichiarazioni sopra.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>NON ACCETTO</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>ACCETTO E CONSENTO</span>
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
                            
                            <!-- 8. Lista Documenti Richiesti -->
                            <div style="background: #e8f5e8; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Lista Documenti Richiesti</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Certificato di Costituzione</div>
                                        <div class="checklist-item">✓ Statuto Sociale</div>
                                        <div class="checklist-item">✓ Licenza Commerciale (se applicabile)</div>
                                        <div class="checklist-item">✓ Certificato IVA (se applicabile)</div>
                                        <div class="checklist-item">✓ Prova dell'Indirizzo Registrato</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ ID Amministratore e Prova di Residenza</div>
                                        <div class="checklist-item">✓ ID Azionista/UBO e Prova di Residenza</div>
                                        <div class="checklist-item">✓ Delibera del Consiglio</div>
                                        <div class="checklist-item">✓ Modulo Dichiarazione UBO</div>
                                        <div class="checklist-item">✓ Ultimi Bilanci Certificati (opzionale)</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Invia Richiesta Aziendale <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Powered by EurosBnks - Banca Europea Sicura</small>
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
    <script src="../js/multilingual-validation.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        populateCountryDropdowns();
    });
    </script>
</body>
</html>