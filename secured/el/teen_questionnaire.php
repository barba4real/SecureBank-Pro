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
    <title>Αίτηση Λογαριασμού Εφήβων - EurosBnks</title>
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
                    <i class="fas fa-user-graduate fa-3x mb-3"></i>
                    <h3>Αίτηση Λογαριασμού Εφήβων</h3>
                    <p>Τραπεζικές υπηρεσίες για εφήβους με γονική επίβλεψη</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_teen_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="el">
                            
                            <!-- 1. Personal Information -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. Προσωπικά Στοιχεία</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Όνομα </label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Μεσαίο Όνομα</label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Επώνυμο </label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ημερομηνία Γέννησης </label>
                                        <input type="date" class="form-control" name="dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>" min="<?php echo date('Y-m-d', strtotime('-17 years')); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Τόπος Γέννησης </label>
                                        <input type="text" class="form-control" name="pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Φύλο </label>
                                        <select class="form-select" name="gender" required>
                                            <option value="">Επιλέξτε Φύλο</option>
                                            <option value="male">Άνδρας</option>
                                            <option value="female">Γυναίκα</option>
                                            <option value="other">Άλλο</option>
                                        <option value="residence_permit">Άδεια Διαμονής</option></select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Οικογενειακή Κατάσταση </label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value="">Επιλέξτε Κατάσταση</option>
                                            <option value="single">Άγαμος/η</option>
                                            <option value="married">Έγγαμος/η</option>
                                            <option value="divorced">Διαζευγμένος/η</option>
                                            <option value="widowed">Χήρος/α</option>
                                        <option value="residence_permit">Άδεια Διαμονής</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Εθνικότητα </label>
                                        <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">ΑΦΜ/Φορολογικός Αριθμός </label>
                                        <input type="text" class="form-control" name="tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Διεύθυνση Κατοικίας </label>
                                        <input type="text" class="form-control" name="address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ταχυδρομικός Κώδικας </label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Πόλη </label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Περιφέρεια </label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Χώρα </label>
                                        <select class="form-select" name="country" required><option value="">Select Country</option><option value="residence_permit">Άδεια Διαμονής</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Κωδικός Χώρας</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Άδεια Διαμονής</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Αριθμός Τηλεφώνου </label>
                                        <input type="tel" class="form-control" name="phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Διεύθυνση Email </label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Parent/Guardian Information -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👪 2. Στοιχεία Γονέα/Κηδεμόνα (εάν κάτω των 18)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Όνομα</label>
                                        <input type="text" class="form-control" name="guardian_first_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Μεσαίο Όνομα</label>
                                        <input type="text" class="form-control" name="guardian_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Επώνυμο</label>
                                        <input type="text" class="form-control" name="guardian_last_name">
                                    </div>
                                </div>
                                <!-- Row 2: Relationship, Nationality, ID Number -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Σχέση με τον Έφηβο</label>
                                        <select class="form-select" name="guardian_relationship">
                                            <option value="">Επιλέξτε Σχέση</option>
                                            <option value="parent">Γονέας</option>
                                            <option value="legal_guardian">Νόμιμος Κηδεμόνας</option>
                                            <option value="other">Άλλο</option>
                                        <option value="residence_permit">Άδεια Διαμονής</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Εθνικότητα Κηδεμόνα</label>
                                        <select class="form-select" name="guardian_nationality"><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Αριθμός Ταυτότητας Κηδεμόνα</label>
                                        <input type="text" class="form-control" name="guardian_id_number">
                                    </div>
                                </div>
                                <!-- Row 3: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Διεύθυνση Κατοικίας Κηδεμόνα</label>
                                        <input type="text" class="form-control" name="guardian_address">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ταχυδρομικός Κώδικας</label>
                                        <input type="text" class="form-control" name="guardian_postal_code">
                                    </div>
                                </div>
                                <!-- Row 4: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Κωδικός Χώρας</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Άδεια Διαμονής</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Τηλέφωνο Κηδεμόνα</label>
                                        <input type="tel" class="form-control" name="guardian_phone">
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Email Κηδεμόνα</label>
                                        <input type="email" class="form-control" name="guardian_email">
                                    </div>
                                </div>
                                <!-- Row 5: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ανέβασμα Έγκυρης Ταυτότητας Κηδεμόνα</label>
                                        <input type="file" class="form-control" name="guardian_id" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ανέβασμα Αποδεικτικού Διεύθυνσης</label>
                                        <input type="file" class="form-control" name="guardian_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                                <hr class="my-4">
                                <!-- Row 6: Consent Confirmation -->
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="guardian_consent" value="yes" id="consent" class="form-check-input">
                                            <label for="consent" class="form-check-label">Εγώ, ο γονέας/κηδεμόνας, συναινώ στη δημιουργία τραπεζικού λογαριασμού εφήβων για τον παραπάνω ανήλικο υπό την επίβλεψή μου.</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Identity & Document Verification -->
                            <div style="background: #fef9e7; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. Επαλήθευση Ταυτότητας & Εγγράφων</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Τύπος Ταυτότητας </label>
                                        <select class="form-select" name="id_type" required>
                                            <option value="">Επιλέξτε Τύπο</option>
                                            <option value="passport">Διαβατήριο</option>
                                            <option value="national_id">Ταυτότητα</option>
                                            <option value="student_id">Φοιτητική Ταυτότητα</option>
                                            <option value="driving_license">Δίπλωμα Οδήγησης</option>
                                        <option value="residence_permit">Άδεια Διαμονής</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Αριθμός Εγγράφου </label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Χώρα Έκδοσης </label>
                                        <select class="form-select" name="id_country" required><option value="">Select Country</option><option value="residence_permit">Άδεια Διαμονής</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ημερομηνία Έκδοσης </label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ημερομηνία Λήξης </label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Τύπος Αποδεικτικού </label>
                                        <select class="form-select" name="proof_type">
                                            <option value="">Επιλέξτε Τύπο</option>
                                            <option value="utility_bill">Λογαριασμός Κοινής Ωφέλειας</option>
                                            <option value="bank_statement">Τραπεζικό Αντίγραφο</option>
                                            <option value="school_letter">Σχολική Βεβαίωση</option>
                                            <option value="guardian_proof">Αποδεικτικό Κηδεμόνα</option>
                                        <option value="residence_permit">Άδεια Διαμονής</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ανέβασμα Ταυτότητας </label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Αποδεικτικό Διεύθυνσης (τελευταίοι 3 μήνες) </label>
                                        <input type="file" class="form-control" name="address_proof">
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Academic Details -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🎓 4. Ακαδημαϊκά Στοιχεία</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Όνομα Εκπαιδευτικού Ιδρύματος </label>
                                        <input type="text" class="form-control" name="institution_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Αριθμός Μητρώου Φοιτητή </label>
                                        <input type="text" class="form-control" name="enrollment_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Τρέχον Πρόγραμμα Σπουδών </label>
                                        <input type="text" class="form-control" name="program_study" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Επίπεδο Εκπαίδευσης </label>
                                        <select class="form-select" name="education_level" required>
                                            <option value="">Επιλέξτε Επίπεδο</option>
                                            <option value="secondary">Δευτεροβάθμια Εκπαίδευση</option>
                                            <option value="undergraduate">Προπτυχιακό</option>
                                            <option value="postgraduate">Μεταπτυχιακό</option>
                                            <option value="other">Άλλο</option>
                                        <option value="residence_permit">Άδεια Διαμονής</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Ημερομηνία Αποφοίτησης </label>
                                        <input type="date" class="form-control" name="graduation_date" required onclick="this.showPicker()" min="<?php echo date('Y-m-d', strtotime('+12 weeks')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ανέβασμα Αποδεικτικού Εγγραφής </label>
                                        <input type="file" class="form-control" name="enrollment_proof" accept=".pdf,.jpg,.png" required>
                                        <small class="text-muted">Επιστολή Αποδοχής / Φοιτητική Ταυτότητα / Πιστοποιητικό Εγγραφής</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Financial Profile, Preferences & Usage -->
                            <div style="background: #f0fdfa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💰 5. Οικονομικό Προφίλ, Προτιμήσεις & Χρήση</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Σκοπός Λογαριασμού </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Επιλέξτε Σκοπό</option>
                                            <option value="salary_deposit">Κατάθεση Μισθού</option>
                                            <option value="savings">Αποταμίευση</option>
                                            <option value="daily_expenses">Καθημερινά Έξοδα</option>
                                            <option value="investments">Επενδύσεις</option>
                                            <option value="other">Άλλο</option>
                                        <option value="residence_permit">Άδεια Διαμονής</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Πηγή Κεφαλαίων </label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value="">Επιλέξτε Πηγή</option>
                                            <option value="salary">Μισθός</option>
                                            <option value="pension">Σύνταξη</option>
                                            <option value="investments">Επενδύσεις</option>
                                            <option value="business">Επιχείρηση</option>
                                            <option value="family">Οικογένεια</option>
                                        <option value="residence_permit">Άδεια Διαμονής</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Καταθέσεις / μήνα</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Αναλήψεις / μήνα</label>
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
                                            <label for="card">Χρειάζεστε Χρεωστική Κάρτα;</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="online_banking" value="yes" id="online">
                                            <label for="online">Ηλεκτρονική Τραπεζική</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="notifications" value="yes" id="notifications">
                                            <label for="notifications">Ενεργοποίηση Ειδοποιήσεων</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Politically Exposed Person (PEP) & AML Check -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Πολιτικά Εκτεθειμένο Πρόσωπο (PEP) & Έλεγχος AML</h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Είστε Πολιτικά Εκτεθειμένο Πρόσωπο (PEP);</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes">Ναι</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no">Όχι</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Έχετε καταδικαστεί για οικονομικά εγκλήματα;</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                                <label for="crimes_yes">Ναι</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no">Όχι</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Είστε Αμερικανός πολίτης υπό FATCA;</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes">Ναι</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no">Όχι</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Δήλωση Κατά του Ξεπλύματος Χρήματος</h6>
                                    <p>Επιβεβαιώνω ότι όλα τα κεφάλαια που κατατίθενται σε αυτόν τον λογαριασμό θα προέρχονται από νόμιμες πηγές και συμμορφώνονται με τους κανονισμούς AML.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Προστασία Δεδομένων & Ιδιωτικότητα</h6>
                                    <p>Συναινώ στην επεξεργασία των προσωπικών μου δεδομένων για άνοιγμα λογαριασμού, συντήρηση και συμμόρφωση με κανονισμούς υπό GDPR.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Όροι & Προϋποθέσεις</h6>
                                    <p>Συμφωνώ με τους Όρους & Προϋποθέσεις της τράπεζας, την Πολιτική Απορρήτου και όλους τους ισχύοντες τραπεζικούς κανονισμούς και χρεώσεις.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Ακρίβεια Πληροφοριών</h6>
                                    <p>Επιβεβαιώνω ότι όλες οι πληροφορίες που παρέχονται σε αυτήν την αίτηση είναι ακριβείς, πλήρεις και αληθείς κατά τη γνώμη μου.</p>
                                </div>

                                <!-- Slide Toggle Consent -->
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
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Υποβολή Αίτησης Εφήβων <i class="fas fa-arrow-right ms-2"></i>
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