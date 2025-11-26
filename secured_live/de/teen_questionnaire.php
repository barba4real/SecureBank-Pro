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
    <title>Jugendkonto Antrag - EurosBnks</title>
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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Navigation umschalten">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../de/index.html">Startseite</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../de/index.html#accounts-personal">Privatkunden</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../de/index.html#accounts-business">Geschäftskunden</a></li>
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
                    <i class="fas fa-user-graduate fa-3x mb-3"></i>
                    <h3>Jugendkonto Antrag</h3>
                    <p>Banking für Jugendliche mit elterlicher Aufsicht</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_teen_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="de">
                            
                            <!-- 1. Persönliche Informationen -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. Persönliche Informationen</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Vorname </label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Zweiter Vorname</label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nachname </label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Geburtsdatum </label>
                                        <input type="date" class="form-control" name="dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>" min="<?php echo date('Y-m-d', strtotime('-17 years')); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Geburtsort </label>
                                        <input type="text" class="form-control" name="pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Geschlecht </label>
                                        <select class="form-select" name="gender" required>
                                            <option value="">Geschlecht wählen</option>
                                            <option value="male">Männlich</option>
                                            <option value="female">Weiblich</option>
                                            <option value="other">Divers</option>
                                        <option value="residence_permit">Aufenthaltserlaubnis</option></select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Familienstand </label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value="">Status wählen</option>
                                            <option value="single">Ledig</option>
                                            <option value="married">Verheiratet</option>
                                            <option value="divorced">Geschieden</option>
                                            <option value="widowed">Verwitwet</option>
                                        <option value="residence_permit">Aufenthaltserlaubnis</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Staatsangehörigkeit </label>
                                        <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Steuer-ID </label>
                                        <input type="text" class="form-control" name="tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Wohnadresse </label>
                                        <input type="text" class="form-control" name="address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Postleitzahl </label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Stadt </label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Bundesland </label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Land </label>
                                        <select class="form-select" name="country" required><option value="">Select Country</option><option value="residence_permit">Aufenthaltserlaubnis</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Vorwahl</label>
                                        <select class="form-select" name="phone_code" id="phone_code_select"><option value="+49">+49</option><option value="residence_permit">Aufenthaltserlaubnis</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Telefonnummer </label>
                                        <input type="tel" class="form-control" name="phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">E-Mail-Adresse </label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Eltern-/Erziehungsberechtigten-Informationen -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👪 2. Eltern-/Erziehungsberechtigten-Informationen (falls unter 18)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Vorname</label>
                                        <input type="text" class="form-control" name="guardian_first_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Zweiter Vorname</label>
                                        <input type="text" class="form-control" name="guardian_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nachname</label>
                                        <input type="text" class="form-control" name="guardian_last_name">
                                    </div>
                                </div>
                                <!-- Row 2: Relationship, Nationality, ID Number -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Verwandtschaftsverhältnis zum Jugendlichen</label>
                                        <select class="form-select" name="guardian_relationship">
                                            <option value="">Verhältnis wählen</option>
                                            <option value="parent">Elternteil</option>
                                            <option value="legal_guardian">Gesetzlicher Vormund</option>
                                            <option value="other">Sonstiges</option>
                                        <option value="residence_permit">Aufenthaltserlaubnis</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Staatsangehörigkeit des Vormunds</label>
                                        <select class="form-select" name="guardian_nationality"><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ausweisnummer des Vormunds</label>
                                        <input type="text" class="form-control" name="guardian_id_number">
                                    </div>
                                </div>
                                <!-- Row 3: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Wohnadresse des Vormunds</label>
                                        <input type="text" class="form-control" name="guardian_address">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Postleitzahl</label>
                                        <input type="text" class="form-control" name="guardian_postal_code">
                                    </div>
                                </div>
                                <!-- Row 4: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Vorwahl</label>
                                        <select class="form-select" name="guardian_phone_code" id="guardian_phone_code_select"><option value="+49">+49</option><option value="residence_permit">Aufenthaltserlaubnis</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Telefonnummer des Vormunds</label>
                                        <input type="tel" class="form-control" name="guardian_phone">
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">E-Mail-Adresse des Vormunds</label>
                                        <input type="email" class="form-control" name="guardian_email">
                                    </div>
                                </div>
                                <!-- Row 5: Hochladen Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Gültigen Ausweis des Vormunds hochladen</label>
                                        <input type="file" class="form-control" name="guardian_id" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Adressnachweis des Vormunds hochladen</label>
                                        <input type="file" class="form-control" name="guardian_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                                <hr class="my-4">
                                <!-- Row 6: Consent Confirmation -->
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="guardian_consent" value="yes" id="consent" class="form-check-input">
                                            <label for="consent" class="form-check-label">Ich, als Elternteil/Vormund, stimme der Eröffnung eines Jugendkontos für den oben genannten Minderjährigen unter meiner Aufsicht zu.</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Identitäts- und Dokumentenverifizierung -->
                            <div style="background: #fef9e7; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. Identitäts- und Dokumentenverifizierung</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Art des vorgelegten Ausweises </label>
                                        <select class="form-select" name="id_type" required>
                                            <option value="">Ausweistyp wählen</option>
                                            <option value="passport">Reisepass</option>
                                            <option value="national_id">Persönlichausweis</option>
                                            <option value="student_id">Schülerausweis</option>
                                            <option value="driving_license">Führerschein</option>
                                        <option value="residence_permit">Aufenthaltserlaubnis</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ausweis-/Dokumentennummer </label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ausstellungsland </label>
                                        <select class="form-select" name="id_country" required><option value="">Select Country</option><option value="residence_permit">Aufenthaltserlaubnis</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ausstellungsdatum </label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ablaufdatum </label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nachweistyp </label>
                                        <select class="form-select" name="proof_type">
                                            <option value="">Nachweistyp wählen</option>
                                            <option value="utility_bill">Stromrechnung</option>
                                            <option value="bank_statement">Kontoauszug</option>
                                            <option value="school_letter">Schulbescheinigung</option>
                                            <option value="guardian_proof">Nachweis des Vormunds</option>
                                        <option value="residence_permit">Aufenthaltserlaubnis</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ausweis hochladen </label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Adressnachweis (letzte 3 Monate) </label>
                                        <input type="file" class="form-control" name="address_proof">
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Schulische Angaben -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🎓 4. Schulische Angaben</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Name der Bildungseinrichtung </label>
                                        <input type="text" class="form-control" name="institution_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Schüler-ID-Nummer </label>
                                        <input type="text" class="form-control" name="enrollment_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Aktueller Studiengang </label>
                                        <input type="text" class="form-control" name="program_study" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Bildungsstand </label>
                                        <select class="form-select" name="education_level" required>
                                            <option value="">Stufe wählen</option>
                                            <option value="secondary">Sekundarstufe</option>
                                            <option value="undergraduate">Bachelor</option>
                                            <option value="postgraduate">Master/Promotion</option>
                                            <option value="other">Sonstiges</option>
                                        <option value="residence_permit">Aufenthaltserlaubnis</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Abschlussdatum </label>
                                        <input type="date" class="form-control" name="graduation_date" required onclick="this.showPicker()" min="<?php echo date('Y-m-d', strtotime('+12 weeks')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Einschreibungsnachweis hochladen </label>
                                        <input type="file" class="form-control" name="enrollment_proof" accept=".pdf,.jpg,.png" required>
                                        <small class="text-muted">Zulassungsschreiben / Schülerausweis / Einschreibungsbescheinigung</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Finanzprofil, Präferenzen & Nutzung -->
                            <div style="background: #f0fdfa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💰 5. Finanzprofil, Präferenzen & Nutzung</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Kontozweck </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Zweck wählen</option>
                                            <option value="salary_deposit">Gehaltseingang</option>
                                            <option value="savings">Sparen</option>
                                            <option value="daily_expenses">Tägliche Ausgaben</option>
                                            <option value="investments">Investitionen</option>
                                            <option value="other">Sonstiges</option>
                                        <option value="residence_permit">Aufenthaltserlaubnis</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Herkunft der Mittel </label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value="">Quelle wählen</option>
                                            <option value="salary">Gehalt</option>
                                            <option value="pension">Rente</option>
                                            <option value="investments">Investitionen</option>
                                            <option value="business">Geschäft</option>
                                            <option value="family">Familie</option>
                                        <option value="residence_permit">Aufenthaltserlaubnis</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Einzahlungen / Monat</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Abhebungen / Monat</label>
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
                                            <label for="card">Debitkarte erforderlich?</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="online_banking" value="yes" id="online">
                                            <label for="online">Online-Banking</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="notifications" value="yes" id="notifications">
                                            <label for="notifications">Benachrichtigungen aktivieren</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Politisch exponierte Person (PEP) & Geldwäsche-Prüfung -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Politisch exponierte Person (PEP) & Geldwäsche-Prüfung</h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Sind Sie eine politisch exponierte Person (PEP)?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no">Nein</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Wurden Sie wegen Finanzverbrechen verurteilt?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                                <label for="crimes_yes">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no">Nein</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Sind Sie eine US-Person nach FATCA?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no">Nein</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                                <!-- Rechtliche Vereinbarungen & Erklärungen -->
                                <div class="consent-item">
                                    <h6>☑ Geldwäsche-Erklärung</h6>
                                    <p>Ich bestätige, dass alle auf diesem Konto eingezahlten Mittel aus legitimen Quellen stammen und den Geldwäsche-Bestimmungen entsprechen.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Datenschutz & Privatsphäre</h6>
                                    <p>Ich stimme der Verarbeitung meiner personenbezogenen Daten für Kontoeinrichtung, -führung und regulatorische Compliance nach DSGVO zu.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Allgemeine Geschäftsbedingungen</h6>
                                    <p>Ich stimme den Allgemeinen Geschäftsbedingungen, der Datenschutzerklärung und allen geltenden Bankvorschriften und Gebühren zu.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Richtigkeit der Angaben</h6>
                                    <p>Ich bestätige, dass alle in diesem Antrag gemachten Angaben nach bestem Wissen und Gewissen richtig, vollständig und wahrheitsgemäß sind.</p>
                                </div>

                                <!-- Slide Toggle Consent -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Digitale Einverständniserklärung</h5>
                                    <p class="mb-3">Durch Verschieben des Schalters unten geben Sie Ihre digitale Unterschrift und Zustimmung zu allen oben genannten Erklärungen ab.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>ICH STIMME NICHT ZU</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>ICH STIMME ZU</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Datum: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Jugendkonto-Antrag einreichen <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Powered by EurosBnks - Sicheres Europäisches Banking</small>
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
                <li class="list-inline-item"><a href="../../de/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Datenschutzerklärung</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../de/about.html#faqs" class="text-white-50 text-decoration-none">Hilfe</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Alle Rechte vorbehalten.</p>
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