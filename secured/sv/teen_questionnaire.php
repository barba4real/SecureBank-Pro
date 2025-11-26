<?php
session_start();
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ansökan om Tonårskonto - EurosBnks</title>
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
            <a class="navbar-brand d-flex align-items-center" href="../../sv/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../sv/index.html">Hem</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../sv/index.html#accounts-personal">Privatpersoner</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../sv/index.html#accounts-business">Företag</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../sv/about.html">Om oss</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../sv/about.html#faqs">Hjälp</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Logga in</a>
                    <a href="account_types.php" class="btn btn-primary">Ansök nu</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Tillbaka
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-user-graduate fa-3x mb-3"></i>
                    <h3>Ansökan om Tonårskonto</h3>
                    <p>Bankverksamhet för tonåringar med föräldraövervakning</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_teen_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="sv">
                            
                            <!-- 1. Personal Information -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. Personuppgifter</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Förnamn </label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Mellannamn</label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Efternamn </label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Födelsedatum </label>
                                        <input type="date" class="form-control" name="dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>" min="<?php echo date('Y-m-d', strtotime('-17 years')); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Födelseort </label>
                                        <input type="text" class="form-control" name="pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kön </label>
                                        <select class="form-select" name="gender" required>
                                            <option value="">Välj kön</option>
                                            <option value="male">Man</option>
                                            <option value="female">Kvinna</option>
                                            <option value="other">Annat</option>
                                        <option value="residence_permit">Uppehållstillstånd</option></select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Civilstånd </label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value="">Välj status</option>
                                            <option value="single">Singel</option>
                                            <option value="married">Gift</option>
                                            <option value="divorced">Skild</option>
                                            <option value="widowed">Änka/Änkling</option>
                                        <option value="residence_permit">Uppehållstillstånd</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nationalitet </label>
                                        <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Personnummer </label>
                                        <input type="text" class="form-control" name="tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Bostadsadress </label>
                                        <input type="text" class="form-control" name="address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Postnummer </label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Stad </label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Län </label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Land </label>
                                        <select class="form-select" name="country" required><option value="">Select Country</option><option value="residence_permit">Uppehållstillstånd</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Landskod</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Uppehållstillstånd</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Telefonnummer </label>
                                        <input type="tel" class="form-control" name="phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">E-postadress </label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Parent/Guardian Information -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👪 2. Förälder/Vårdnadshavare information </h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Förnamn</label>
                                        <input type="text" class="form-control" name="guardian_first_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Mellannamn</label>
                                        <input type="text" class="form-control" name="guardian_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Efternamn</label>
                                        <input type="text" class="form-control" name="guardian_last_name">
                                    </div>
                                </div>
                                <!-- Row 2: Relationship, Nationality, ID Number -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Relation till eleven</label>
                                        <select class="form-select" name="guardian_relationship">
                                            <option value="">Välj relation</option>
                                            <option value="parent">Förälder</option>
                                            <option value="legal_guardian">Vårdnadshavare</option>
                                            <option value="other">Annat</option>
                                        <option value="residence_permit">Uppehållstillstånd</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Vårdnadshavares nationalitet</label>
                                        <select class="form-select" name="guardian_nationality"><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Vårdnadshavares ID-nummer</label>
                                        <input type="text" class="form-control" name="guardian_id_number">
                                    </div>
                                </div>
                                <!-- Row 3: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Vårdnadshavares bostadsadress</label>
                                        <input type="text" class="form-control" name="guardian_address">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Postnummer</label>
                                        <input type="text" class="form-control" name="guardian_postal_code">
                                    </div>
                                </div>
                                <!-- Row 4: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Landskod</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Uppehållstillstånd</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Vårdnadshavares telefon</label>
                                        <input type="tel" class="form-control" name="guardian_phone">
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Vårdnadshavares e-post</label>
                                        <input type="email" class="form-control" name="guardian_email">
                                    </div>
                                </div>
                                <!-- Row 5: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ladda upp vårdnadshavares giltiga ID</label>
                                        <input type="file" class="form-control" name="guardian_id" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ladda upp vårdnadshavares adressbevis</label>
                                        <input type="file" class="form-control" name="guardian_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                                <hr class="my-4">
                                <!-- Row 6: Consent Confirmation -->
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="guardian_consent" value="yes" id="consent" class="form-check-input">
                                            <label for="consent" class="form-check-label">Jag, förälder/vårdnadshavare, samtycker till att skapa ett tonårsbankkonto för ovan nämnda minderåriga under min övervakning.</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Identity & Document Verification -->
                            <div style="background: #fef9e7; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. Identitets- och dokumentverifiering</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Typ av ID som tillhandahålls </label>
                                        <select class="form-select" name="id_type" required>
                                            <option value="">Välj ID-typ</option>
                                            <option value="passport">Pass</option>
                                            <option value="national_id">Nationellt ID</option>
                                            <option value="student_id">Student-ID</option>
                                            <option value="driving_license">Körkort</option>
                                        <option value="residence_permit">Uppehållstillstånd</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">ID/Dokumentnummer </label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Utfärdandeland </label>
                                        <select class="form-select" name="id_country" required><option value="">Select Country</option><option value="residence_permit">Uppehållstillstånd</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Utfärdandedatum </label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Utgångsdatum </label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Bevistyp </label>
                                        <select class="form-select" name="proof_type">
                                            <option value="">Välj bevistyp</option>
                                            <option value="utility_bill">Elräkning</option>
                                            <option value="bank_statement">Kontoutdrag</option>
                                            <option value="school_letter">Skolbrev</option>
                                            <option value="guardian_proof">Vårdnadshavares bevis</option>
                                        <option value="residence_permit">Uppehållstillstånd</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ladda upp ID </label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Adressbevis (senaste 3 månaderna) </label>
                                        <input type="file" class="form-control" name="address_proof">
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Academic Details -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🎓 4. Akademiska detaljer</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Utbildningsinstitutionens namn </label>
                                        <input type="text" class="form-control" name="institution_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Student-ID-nummer </label>
                                        <input type="text" class="form-control" name="enrollment_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nuvarande studieprogram </label>
                                        <input type="text" class="form-control" name="program_study" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Utbildningsnivå </label>
                                        <select class="form-select" name="education_level" required>
                                            <option value="">Välj nivå</option>
                                            <option value="secondary">Gymnasium</option>
                                            <option value="undergraduate">Kandidatexamen</option>
                                            <option value="postgraduate">Masterexamen</option>
                                            <option value="other">Annat</option>
                                        <option value="residence_permit">Uppehållstillstånd</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Examensdatum </label>
                                        <input type="date" class="form-control" name="graduation_date" required onclick="this.showPicker()" min="<?php echo date('Y-m-d', strtotime('+12 weeks')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ladda upp inskrivningsbevis </label>
                                        <input type="file" class="form-control" name="enrollment_proof" accept=".pdf,.jpg,.png" required>
                                        <small class="text-muted">Antagningsbrev / Studentkort / Inskrivningsintyg</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Financial Profile, Preferences & Usage -->
                            <div style="background: #f0fdfa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💰 5. Finansiell profil, preferenser och användning</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Kontosyfte </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Välj syfte</option>
                                            <option value="salary_deposit">Löneinsättning</option>
                                            <option value="savings">Sparande</option>
                                            <option value="daily_expenses">Dagliga utgifter</option>
                                            <option value="investments">Investeringar</option>
                                            <option value="other">Annat</option>
                                        <option value="residence_permit">Uppehållstillstånd</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Källa till medel </label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value="">Välj källa</option>
                                            <option value="salary">Lön</option>
                                            <option value="pension">Pension</option>
                                            <option value="investments">Investeringar</option>
                                            <option value="business">Företag</option>
                                            <option value="family">Familj</option>
                                        <option value="residence_permit">Uppehållstillstånd</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Insättningar / månad</label>
                                        <div class="input-group">
                                            <span class="input-group-text">kr</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Uttag / månad</label>
                                        <div class="input-group">
                                            <span class="input-group-text">kr</span>
                                            <input type="number" class="form-control" name="monthly_withdrawals">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="debit_card" value="yes" id="card">
                                            <label for="card">Betalkort krävs?</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="online_banking" value="yes" id="online">
                                            <label for="online">Internetbank</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="notifications" value="yes" id="notifications">
                                            <label for="notifications">Aktivera notifikationer</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Politically Exposed Person (PEP) & AML Check -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Politiskt exponerad person (PEP) och AML-kontroll</h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Är du en politiskt exponerad person (PEP)?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no">Nej</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Har du dömts för ekonomiska brott?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                                <label for="crimes_yes">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no">Nej</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Är du en amerikansk person enligt FATCA?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes">Ja</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no">Nej</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                            </div>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Deklaration mot penningtvätt</h6>
                                    <p>Jag bekräftar att alla medel som sätts in på detta konto kommer från legitima källor och följer AML-reglerna.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Dataskydd och integritet</h6>
                                    <p>Jag samtycker till behandling av mina personuppgifter för kontouppsättning, underhåll och regelefterlevnad enligt GDPR.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Villkor</h6>
                                    <p>Jag accepterar bankens villkor, integritetspolicy och alla tillämpliga bankregler och avgifter.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Informationsnoggrannhet</h6>
                                    <p>Jag bekräftar att all information som lämnas i denna ansökan är korrekt, fullständig och sanningsenlig enligt min bästa kunskap.</p>
                                </div>

                                <!-- Slide Toggle Consent -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Digital samtyckeunderskrift</h5>
                                    <p class="mb-3">Genom att dra reglaget nedan ger du din digitala underskrift och samtycke till alla deklarationer ovan.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>JAG SAMTYCKER INTE</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>JAG SAMTYCKER</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Datum: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Skicka tonårsansökan <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Powered by EurosBnks - Säker europeisk bankverksamhet</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../sv/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Villkor</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../sv/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Integritetspolicy</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../sv/about.html#faqs" class="text-white-50 text-decoration-none">Hjälp</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Alla rättigheter förbehållna.</p>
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