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
    <title>Richiesta Conto Giovani - EurosBnks</title>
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
                    <i class="fas fa-user-graduate fa-3x mb-3"></i>
                    <h3>Richiesta Conto Giovani</h3>
                    <p>Banking per adolescenti con supervisione genitoriale</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_teen_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="it">
                            
                            <!-- 1. Informazioni Personalei -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. Informazioni Personalei</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome </label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Secondo Nome</label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Cognome </label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data di Nascita </label>
                                        <input type="date" class="form-control" name="dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>" min="<?php echo date('Y-m-d', strtotime('-17 years')); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Luogo di Nascita </label>
                                        <input type="text" class="form-control" name="pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Sesso </label>
                                        <select class="form-select" name="gender" required>
                                            <option value="">Seleziona Sesso</option>
                                            <option value="male">Maschio</option>
                                            <option value="female">Femmina</option>
                                            <option value="other">Altro</option>
                                        <option value="residence_permit">Permesso di Soggiorno</option></select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Stato Civile </label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value="">Seleziona Stato</option>
                                            <option value="single">Celibe/Nubile</option>
                                            <option value="married">Sposato/a</option>
                                            <option value="divorced">Divorziato/a</option>
                                            <option value="widowed">Vedovo/a</option>
                                        <option value="residence_permit">Permesso di Soggiorno</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nazionalità </label>
                                        <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Codice Fiscale </label>
                                        <input type="text" class="form-control" name="tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Indirizzo di Residenza </label>
                                        <input type="text" class="form-control" name="address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Codice Postale </label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Città </label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Regione </label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Paese </label>
                                        <select class="form-select" name="country" required><option value="">Select Country</option><option value="residence_permit">Permesso di Soggiorno</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Prefisso</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Permesso di Soggiorno</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Numero di Telefono </label>
                                        <input type="tel" class="form-control" name="phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Indirizzo Email </label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Informazioni Genitore/Tutore -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👪 2. Informazioni Genitore/Tutore (se minorenne)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome</label>
                                        <input type="text" class="form-control" name="guardian_first_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Secondo Nome</label>
                                        <input type="text" class="form-control" name="guardian_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Cognome</label>
                                        <input type="text" class="form-control" name="guardian_last_name">
                                    </div>
                                </div>
                                <!-- Row 2: Relationship, Nationality, ID Number -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Rapporto con il Giovane</label>
                                        <select class="form-select" name="guardian_relationship">
                                            <option value="">Seleziona Rapporto</option>
                                            <option value="parent">Genitore</option>
                                            <option value="legal_guardian">Tutore Legale</option>
                                            <option value="other">Altro</option>
                                        <option value="residence_permit">Permesso di Soggiorno</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nazionalità del Tutore</label>
                                        <select class="form-select" name="guardian_nationality"><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numero Documento del Tutore</label>
                                        <input type="text" class="form-control" name="guardian_id_number">
                                    </div>
                                </div>
                                <!-- Row 3: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Indirizzo di Residenza del Tutore</label>
                                        <input type="text" class="form-control" name="guardian_address">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Codice Postale</label>
                                        <input type="text" class="form-control" name="guardian_postal_code">
                                    </div>
                                </div>
                                <!-- Row 4: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Prefisso</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Permesso di Soggiorno</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Numero di Telefono del Tutore</label>
                                        <input type="tel" class="form-control" name="guardian_phone">
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Indirizzo Email del Tutore</label>
                                        <input type="email" class="form-control" name="guardian_email">
                                    </div>
                                </div>
                                <!-- Row 5: Carica Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carica Documento Valido del Tutore</label>
                                        <input type="file" class="form-control" name="guardian_id" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carica Prova di Residenza del Tutore</label>
                                        <input type="file" class="form-control" name="guardian_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                                <hr class="my-4">
                                <!-- Row 6: Consent Confirmation -->
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="guardian_consent" value="yes" id="consent" class="form-check-input">
                                            <label for="consent" class="form-check-label">Io, genitore/tutore, acconsento alla creazione di un conto bancario per giovani per il suddetto minore sotto la mia supervisione.</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Verifica Identità e Documenti -->
                            <div style="background: #fef9e7; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. Verifica Identità e Documenti</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tipo di Documento Fornito </label>
                                        <select class="form-select" name="id_type" required>
                                            <option value="">Seleziona Tipo Documento</option>
                                            <option value="passport">Passaporto</option>
                                            <option value="national_id">Carta d'Identità</option>
                                            <option value="student_id">Tessera Studente</option>
                                            <option value="driving_license">Patente di Guida</option>
                                        <option value="residence_permit">Permesso di Soggiorno</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numero Documento </label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Paese di Rilascio </label>
                                        <select class="form-select" name="id_country" required><option value="">Select Country</option><option value="residence_permit">Permesso di Soggiorno</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data di Rilascio </label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data di Scadenza </label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tipo di Prova </label>
                                        <select class="form-select" name="proof_type">
                                            <option value="">Seleziona Tipo Prova</option>
                                            <option value="utility_bill">Bolletta Utenze</option>
                                            <option value="bank_statement">Estratto Conto</option>
                                            <option value="school_letter">Lettera Scuola</option>
                                            <option value="guardian_proof">Prova del Tutore</option>
                                        <option value="residence_permit">Permesso di Soggiorno</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carica Documento </label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Prova di Residenza (ultimi 3 mesi) </label>
                                        <input type="file" class="form-control" name="address_proof">
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Dettagli Accademici -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🎓 4. Dettagli Accademici</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome Istituzione Educativa </label>
                                        <input type="text" class="form-control" name="institution_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numero ID Studente </label>
                                        <input type="text" class="form-control" name="enrollment_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Programma di Studio Attuale </label>
                                        <input type="text" class="form-control" name="program_study" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Livello di Istruzione </label>
                                        <select class="form-select" name="education_level" required>
                                            <option value="">Seleziona Livello</option>
                                            <option value="secondary">Scuola Secondaria</option>
                                            <option value="undergraduate">Laurea Triennale</option>
                                            <option value="postgraduate">Laurea Magistrale</option>
                                            <option value="other">Altro</option>
                                        <option value="residence_permit">Permesso di Soggiorno</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Data di Laurea </label>
                                        <input type="date" class="form-control" name="graduation_date" required onclick="this.showPicker()" min="<?php echo date('Y-m-d', strtotime('+12 weeks')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carica Prova di Iscrizione </label>
                                        <input type="file" class="form-control" name="enrollment_proof" accept=".pdf,.jpg,.png" required>
                                        <small class="text-muted">Lettera di Accettazione / Tessera Studente / Certificato di Iscrizione</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Profilo Finanziario, Preferenze e Utilizzo -->
                            <div style="background: #f0fdfa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💰 5. Profilo Finanziario, Preferenze e Utilizzo</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Scopo del Conto </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Seleziona Scopo</option>
                                            <option value="salary_deposit">Deposito Stipendio</option>
                                            <option value="savings">Risparmi</option>
                                            <option value="daily_expenses">Spese Quotidiane</option>
                                            <option value="investments">Investimenti</option>
                                            <option value="other">Altro</option>
                                        <option value="residence_permit">Permesso di Soggiorno</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Fonte dei Fondi </label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value="">Seleziona Fonte</option>
                                            <option value="salary">Stipendio</option>
                                            <option value="pension">Pensione</option>
                                            <option value="investments">Investimenti</option>
                                            <option value="business">Attività</option>
                                            <option value="family">Famiglia</option>
                                        <option value="residence_permit">Permesso di Soggiorno</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Depositi / mese</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Prelievi / mese</label>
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
                                            <label for="card">Carta di Debito Richiesta?</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="online_banking" value="yes" id="online">
                                            <label for="online">Banking Online</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="notifications" value="yes" id="notifications">
                                            <label for="notifications">Abilita Notifiche</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Persona Politicamente Esposta (PEP) e Controllo Antiriciclaggio -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Persona Politicamente Esposta (PEP) e Controllo Antiriciclaggio</h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Sei una Persona Politicamente Esposta (PEP)?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes">Sì</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Sei stato condannato per crimini finanziari?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                                <label for="crimes_yes">Sì</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Sei una persona statunitense secondo FATCA?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes">Sì</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no">No</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                                <!-- Accordi Legali e Dichiarazioni -->
                                <div class="consent-item">
                                    <h6>☑ Dichiarazione Antiriciclaggio</h6>
                                    <p>Confermo che tutti i fondi depositati in questo conto provengono da fonti legittime e rispettano le normative antiriciclaggio.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Protezione Dati e Privacy</h6>
                                    <p>Acconsento al trattamento dei miei dati personali per l'apertura, gestione del conto e conformità normativa secondo il GDPR.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Termini e Condizioni</h6>
                                    <p>Accetto i Termini e Condizioni della banca, l'Informativa sulla Privacy e tutte le normative bancarie e commissioni applicabili.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Accuratezza delle Informazioni</h6>
                                    <p>Confermo che tutte le informazioni fornite in questa domanda sono accurate, complete e veritiere secondo la mia migliore conoscenza.</p>
                                </div>

                                <!-- Slide Toggle Consent -->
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
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Data: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Invia Richiesta Conto Giovani <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Powered by EurosBnks - Banking Europeo Sicuro</small>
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