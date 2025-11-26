<?php
session_start();
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Αίτηση Επιχειρηματικού Λογαριασμού - EurosBnks</title>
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
            <a class="navbar-brand d-flex align-items-center" href="../../el/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../el/index.html">Αρχική</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../el/index.html#accounts-personal">Προσωπικά</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../el/index.html#accounts-business">Επιχειρήσεις</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../el/about.html">Σχετικά</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../el/about.html#faqs">Βοήθεια</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Σύνδεση</a>
                    <a href="account_types.php" class="btn btn-primary">Αίτηση Τώρα</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Πίσω
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-briefcase fa-3x mb-3"></i>
                    <h3>Αίτηση Επιχειρηματικού Λογαριασμού</h3>
                    <p>Εμπορική τραπεζική για επιχειρήσεις</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_business_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="el">
                            
                            <!-- 1. Business Information -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Στοιχεία Επιχείρησης</h5>
                                <!-- Row 1: Legal Business Name, Trading Name -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Νομική Επωνυμία Επιχείρησης </label>
                                        <input type="text" class="form-control" name="legal_business_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Εμπορική Επωνυμία (εάν διαφέρει)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>
                                <!-- Row 2: Legal Structure, Business Reg. No., Incorporation Date -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Νομική Δομή </label>
                                        <select class="form-select" name="legal_structure" required>
                                            <option value="">Επιλέξτε Δομή</option>
                                            <option value="sole_proprietorship">Ατομική Επιχείρηση</option>
                                            <option value="partnership">Εταιρεία</option>
                                            <option value="limited_company">Εταιρεία Περιορισμένης Ευθύνης</option>
                                            <option value="association">Σύλλογος</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Αρ. Μητρώου Επιχείρησης </label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ημερομηνία Σύστασης </label>
                                        <input type="date" class="form-control" name="incorporation_date" required onclick="this.showPicker()" max="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                                <!-- Row 3: Country, Business Phone, Hotline -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Χώρα Σύστασης</label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Κωδικός</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Τηλέφωνο Επιχείρησης </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Γραμμή Εξυπηρέτησης (προαιρετικό)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>
                                <!-- Row 4: Registered Address, Business Email -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Καταχωρημένη Διεύθυνση Επιχείρησης </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Email Επιχείρησης </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>
                                <!-- Row 5: Operating Address, Website -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Διεύθυνση Λειτουργίας (εάν διαφέρει)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Ιστοσελίδα URL</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>
                                <!-- Row 6: Industry Sector -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Κλάδος Δραστηριότητας </label>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="technology" id="tech">
                                                <label class="form-check-label" for="tech">Τεχνολογία</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="consulting" id="consulting">
                                                <label class="form-check-label" for="consulting">Συμβουλευτικές Υπηρεσίες</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="retail" id="retail">
                                                <label class="form-check-label" for="retail">Λιανικό Εμπόριο</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="ecommerce" id="ecommerce">
                                                <label class="form-check-label" for="ecommerce">Ηλεκτρονικό Εμπόριο</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="manufacturing" id="manufacturing">
                                                <label class="form-check-label" for="manufacturing">Μεταποίηση</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="financial" id="financial">
                                                <label class="form-check-label" for="financial">Χρηματοοικονομικές Υπηρεσίες</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Contact Person / Account Operator -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Άτομο Επικοινωνίας / Υπεύθυνος Λογαριασμού</h5>
                                <!-- Row 1: Full Name, Position in Business -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Πλήρες Όνομα </label>
                                        <input type="text" class="form-control" name="contact_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Θέση στην Επιχείρηση </label>
                                        <select class="form-select" name="contact_position" required>
                                            <option value="">Επιλέξτε Θέση</option>
                                            <option value="director">Διευθυντής</option>
                                            <option value="owner">Ιδιοκτήτης</option>
                                            <option value="legal_rep">Νόμιμος Εκπρόσωπος</option>
                                            <option value="cfo">Οικονομικός Διευθυντής</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Nationality, Phone -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Ημερομηνία Γέννησης </label>
                                        <input type="date" class="form-control" name="contact_dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Εθνικότητα </label>
                                        <select class="form-select" name="contact_nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Κωδικός</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Αριθμός Τηλεφώνου (Κινητό) </label>
                                        <input type="tel" class="form-control" name="contact_phone" required>
                                    </div>
                                </div>
                                <!-- Row 3: Residential Address, Email -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Διεύθυνση Κατοικίας </label>
                                        <input type="text" class="form-control" name="contact_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Διεύθυνση Email </label>
                                        <input type="email" class="form-control" name="contact_email" required>
                                    </div>
                                </div>
                                <!-- Row 4: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ανέβασμα Έγκυρης Ταυτότητας </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Αποδεικτικό Διεύθυνσης </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Directors, Shareholders & UBOs -->
							<div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Διευθυντές, Μέτοχοι & Πραγματικοί Δικαιούχοι</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Κατάλογος όλων των Διευθυντών (Όνομα, Ημ. Γένν., Εθνικότητα, % Ιδιοκτησία) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Διευθυντής 1: Γιάννης Παπαδόπουλος, 01/01/1980, Ελληνική, 50%&#10;Διευθυντής 2: Μαρία Κωνσταντίνου, 15/03/1975, Γερμανική, 30%&#10;Διευθυντής 3: Νίκος Αντωνίου, 22/07/1985, Γαλλική, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Κατάλογος όλων των Μετόχων (>25% ιδιοκτησία) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Μέτοχος 1: ABC Holdings Ltd, 40%, Βρετανική Εταιρεία&#10;Μέτοχος 2: Μαρία Ροδρίγκεζ, 35%, Ισπανική&#10;Μέτοχος 3: Tech Ventures GmbH, 25%, Γερμανική Εταιρεία" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Φόρμα Δήλωσης Πραγματικών Δικαιούχων </label>
                                        <div class="upload-area">
                                            <input type="file" class="form-control" name="ubo_declaration" accept=".pdf" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Έλεγχος PEP </label>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="yes" id="pep_yes" required class="form-check-input">
                                            <label for="pep_yes" class="form-check-label" style="margin-left: 8px;">Ναι - Κάποιοι διευθυντές ή μέτοχοι είναι πολιτικά εκτεθειμένα πρόσωπα</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="no" id="pep_no" required class="form-check-input">
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">Όχι - Κανένας δεν είναι πολιτικά εκτεθειμένο πρόσωπο</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">Συναινώ στον έλεγχο κυρώσεων για όλους τους αξιωματούχους της εταιρείας </label>
                                </div>
                                </div>
                            
                            <!-- 4. Business Activity & Financial Profile -->
							<div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Επιχειρηματική Δραστηριότητα & Οικονομικό Προφίλ</h5>
                                <div class="mb-3">
                                    <label class="form-label">Περιγραφή Επιχειρηματικής Δραστηριότητας </label>
                                    <textarea class="form-control" name="business_description" rows="4" required placeholder="Συμβουλευτικές υπηρεσίες τεχνολογίας, ανάπτυξη λογισμικού, ψηφιακές λύσεις..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Αναμενόμενα Έσοδα (€) </label>
                                        <input type="number" class="form-control" name="monthly_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Αναμενόμενα Έξοδα (€) </label>
                                        <input type="number" class="form-control" name="monthly_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Αναμενόμενες Συναλλαγές </label>
                                        <input type="number" class="form-control" name="monthly_transactions" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Χώρες Εισερχόμενων Πληρωμών </label>
                                        <textarea class="form-control" name="incoming_countries" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Χώρες Εξερχόμενων Πληρωμών </label>
                                        <textarea class="form-control" name="outgoing_countries" rows="2" required></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Πηγή(ες) Κεφαλαίων </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Επιλέξτε Πηγή</option>
                                            <option value="business_revenue">Επιχειρηματικά Έσοδα</option>
                                            <option value="investment">Επενδυτικό Κεφάλαιο</option>
                                            <option value="loan">Τραπεζικό Δάνειο</option>
                                            <option value="personal_savings">Προσωπικές Οικονομίες</option>
                                            <option value="other">Άλλο</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">Επιχειρηματικό Σχέδιο / Οικονομικές Προβλέψεις</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="business_plan" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Τομείς Υψηλού Κινδύνου</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Ναι - Η επιχείρηση ασχολείται με τομείς υψηλού κινδύνου</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">Όχι - Η επιχείρηση δεν ασχολείται με τομείς υψηλού κινδύνου</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Εάν ναι, εξηγήστε..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Account Features & Preferences -->
							<div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Χαρακτηριστικά Λογαριασμού & Προτιμήσεις</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Χρειάζεστε Επιχειρηματικές Κάρτες;</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="business_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Ναι</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="business_cards" value="no" id="cards_no" class="form-check-input">
                                                <label for="cards_no" class="form-check-label" style="margin-left: 8px;">Όχι</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Μεταφορές SEPA/SWIFT;</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="yes" id="transfers_yes" class="form-check-input">
                                                <label for="transfers_yes" class="form-check-label" style="margin-left: 8px;">Ναι</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="no" id="transfers_no" class="form-check-input">
                                                <label for="transfers_no" class="form-check-label" style="margin-left: 8px;">Όχι</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Υπο-λογαριασμοί IBANs;</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sub_ibans" value="yes" id="sub_ibans_yes" class="form-check-input">
                                                <label for="sub_ibans_yes" class="form-check-label" style="margin-left: 8px;">Ναι</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sub_ibans" value="no" id="sub_ibans_no" class="form-check-input">
                                                <label for="sub_ibans_no" class="form-check-label" style="margin-left: 8px;">Όχι</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Ενσωμάτωση API/Λογιστικής;</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="yes" id="api_yes" class="form-check-input">
                                                <label for="api_yes" class="form-check-label" style="margin-left: 8px;">Ναι</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="no" id="api_no" class="form-check-input">
                                                <label for="api_no" class="form-check-label" style="margin-left: 8px;">Όχι</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 6. Tax and Compliance Declarations -->
							<div style="background: #ffebee; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Φορολογικές & Δηλώσεις Συμμόρφωσης</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Χώρα Φορολογικής Κατοικίας </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Επιλέξτε Country</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Εταιρικό ΑΦΜ / TIN </label>
                                        <input type="text" class="form-control" name="tax_id">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Ειδοποιήσεις Συναλλαγών;</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="yes" id="notif_yes" class="form-check-input">
                                                <label for="notif_yes" class="form-check-label" style="margin-left: 8px;">Ναι</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="no" id="notif_no" class="form-check-input">
                                                <label for="notif_no" class="form-check-label" style="margin-left: 8px;">Όχι</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Ηλεκτρονική Τραπεζική;</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_both" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Ναι</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_both" value="no" id="banking_no" class="form-check-input">
                                                <label for="banking_no" class="form-check-label" style="margin-left: 8px;">Όχι</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Ανέβασμα Φόρμας W-9 (εάν εφαρμόζεται)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Compliance & Consent -->
                            <h5 class="text-primary mb-3 mt-4">📝 7. Συμμόρφωση & Συναίνεση</h5>
                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6><i class="bi bi-check-circle"></i> Δήλωση Ακρίβειας Πληροφοριών</h6>
                                    <p>Επιβεβαιώνω ότι οι πληροφορίες που παρέχονται είναι ακριβείς και πλήρεις.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-person-check"></i> Εξουσιοδότηση Επαλήθευσης Ταυτότητας</h6>
                                    <p>Εξουσιοδοτώ την τράπεζα να επαληθεύσει την ταυτότητα των διευθυντών, μετόχων και πραγματικών δικαιούχων.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-file-text"></i> Συμφωνία Όρων & Προϋποθέσεων</h6>
                                    <p>Συμφωνώ με τους Όρους & Προϋποθέσεις, την Πολιτική Απορρήτου και τις υποχρεώσεις AML της τράπεζας.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-envelope-check"></i> Συναίνεση Ψηφιακής Επικοινωνίας</h6>
                                    <p>Συναινώ στην ψηφιακή επικοινωνία και παράδοση εγγράφων.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Ψηφιακή Υπογραφή Συναίνεσης</h5>
                                    <p class="mb-3">Σύροντας το κουμπί παρακάτω, παρέχετε την ψηφιακή σας υπογραφή και συναίνεση για όλες τις παραπάνω δηλώσεις.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>ΔΕΝ ΣΥΜΦΩΝΩ</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>ΣΥΜΦΩΝΩ & ΣΥΝΑΙΝΩ</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Ημερομηνία: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <!-- Checklist for Submission -->
                            <h5 class="text-primary mb-3 mt-4">✅ 8. Λίστα Ελέγχου για Υποβολή</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Έγκυρη ταυτότητα εκπροσώπου</div>
                                        <div class="checklist-item">✓ Αποδεικτικό διεύθυνσης</div>
                                        <div class="checklist-item">✓ Πιστοποιητικό εγγραφής επιχείρησης</div>
                                        <div class="checklist-item">✓ Πιστοποιητικό ΦΠΑ (εάν εφαρμόζεται)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Δήλωση πραγματικών δικαιούχων</div>
                                        <div class="checklist-item">✓ Κατάλογος μετόχων/διευθυντών</div>
                                        <div class="checklist-item">✓ Πρόσθετα έγγραφα (άδεια, απόδειξη δραστηριότητας)</div>
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Υποβολή Επιχειρηματικής Αίτησης <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Υποστηρίζεται από EurosBnks - Ασφαλής Ευρωπαϊκή Τραπεζική</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../el/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Όροι & Προϋποθέσεις</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../el/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Πολιτική Απορρήτου</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../el/about.html#faqs" class="text-white-50 text-decoration-none">Βοήθεια</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Όλα τα δικαιώματα διατηρούνται.</p>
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
