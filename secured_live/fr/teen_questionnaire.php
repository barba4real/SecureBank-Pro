<?php
session_start();
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demande de Compte Adolescent - EurosBnks</title>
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
            <a class="navbar-brand d-flex align-items-center" href="../../fr/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/index.html">Accueil</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/index.html#accounts-personal">Particuliers</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/index.html#accounts-business">Entreprises</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/about.html">À propos</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/about.html#faqs">Aide</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Se connecter</a>
                    <a href="account_types.php" class="btn btn-primary">Postuler maintenant</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Retour
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-user-graduate fa-3x mb-3"></i>
                    <h3>Demande de Compte Adolescent</h3>
                    <p>Services bancaires pour adolescents avec supervision parentale</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_teen_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="fr">
                            
                            <!-- 1. Informations Personnelles -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. Informations Personnelles</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Prénom </label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Deuxième prénom</label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nom de famille </label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date de naissance </label>
                                        <input type="date" class="form-control" name="dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>" min="<?php echo date('Y-m-d', strtotime('-17 years')); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Lieu de naissance </label>
                                        <input type="text" class="form-control" name="pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Sexe </label>
                                        <select class="form-select" name="gender" required>
                                            <option value="">Sélectionner le sexe</option>
                                            <option value="male">Masculin</option>
                                            <option value="female">Féminin</option>
                                            <option value="other">Autre</option>
                                        <option value="residence_permit">Permis de Séjour</option></select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">État civil </label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value="">Sélectionner l'état</option>
                                            <option value="single">Célibataire</option>
                                            <option value="married">Marié(e)</option>
                                            <option value="divorced">Divorcé(e)</option>
                                            <option value="widowed">Veuf/Veuve</option>
                                        <option value="residence_permit">Permis de Séjour</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nationalité </label>
                                        <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numéro fiscal (NIF) </label>
                                        <input type="text" class="form-control" name="tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Adresse de résidence </label>
                                        <input type="text" class="form-control" name="address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Code postal </label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ville </label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Région </label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Pays </label>
                                        <select class="form-select" name="country" required><option value="">Select Country</option><option value="residence_permit">Permis de Séjour</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Indicatif</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Permis de Séjour</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Numéro de téléphone </label>
                                        <input type="tel" class="form-control" name="phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Adresse e-mail </label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Parent/Guardian Information -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👪 2. Informations du Parent/Tuteur </h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Prénom</label>
                                        <input type="text" class="form-control" name="guardian_first_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Deuxième prénom</label>
                                        <input type="text" class="form-control" name="guardian_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nom de famille</label>
                                        <input type="text" class="form-control" name="guardian_last_name">
                                    </div>
                                </div>
                                <!-- Row 2: Relationship, Nationality, ID Number -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Relation avec l'étudiant</label>
                                        <select class="form-select" name="guardian_relationship">
                                            <option value="">Sélectionner la relation</option>
                                            <option value="parent">Parent</option>
                                            <option value="legal_guardian">Tuteur légal</option>
                                            <option value="other">Autre</option>
                                        <option value="residence_permit">Permis de Séjour</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nationalité du tuteur</label>
                                        <select class="form-select" name="guardian_nationality"><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numéro d'identité du tuteur</label>
                                        <input type="text" class="form-control" name="guardian_id_number">
                                    </div>
                                </div>
                                <!-- Row 3: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Adresse de résidence du tuteur</label>
                                        <input type="text" class="form-control" name="guardian_address">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Code postal</label>
                                        <input type="text" class="form-control" name="guardian_postal_code">
                                    </div>
                                </div>
                                <!-- Row 4: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Indicatif</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Permis de Séjour</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Numéro de téléphone du tuteur</label>
                                        <input type="tel" class="form-control" name="guardian_phone">
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Adresse e-mail du tuteur</label>
                                        <input type="email" class="form-control" name="guardian_email">
                                    </div>
                                </div>
                                <!-- Row 5: Télécharger Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Télécharger une pièce d'identité valide du tuteur</label>
                                        <input type="file" class="form-control" name="guardian_id" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Télécharger un justificatif de domicile du tuteur</label>
                                        <input type="file" class="form-control" name="guardian_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                                <hr class="my-4">
                                <!-- Row 6: Consent Confirmation -->
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="guardian_consent" value="yes" id="consent" class="form-check-input">
                                            <label for="consent" class="form-check-label">Moi, parent/tuteur, consens à la création d'un compte bancaire adolescent pour le mineur susmentionné sous ma supervision.</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Identity & Document Verification -->
                            <div style="background: #fef9e7; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. Vérification d'Identité et de Documents</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Type de pièce d'identité fournie </label>
                                        <select class="form-select" name="id_type" required>
                                            <option value="">Sélectionner le type d'ID</option>
                                            <option value="passport">Passeport</option>
                                            <option value="national_id">Carte d'identité nationale</option>
                                            <option value="student_id">Carte d'étudiant</option>
                                            <option value="driving_license">Permis de conduire</option>
                                        <option value="residence_permit">Permis de Séjour</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numéro d'ID/Document </label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Pays d'émission </label>
                                        <select class="form-select" name="id_country" required><option value="">Select Country</option><option value="residence_permit">Permis de Séjour</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date d'émission </label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date d'expiration </label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Type de justificatif </label>
                                        <select class="form-select" name="proof_type">
                                            <option value="">Sélectionner le type de justificatif</option>
                                            <option value="utility_bill">Facture de services publics</option>
                                            <option value="bank_statement">Relevé bancaire</option>
                                            <option value="school_letter">Lettre de l'école</option>
                                            <option value="guardian_proof">Justificatif du tuteur</option>
                                        <option value="residence_permit">Permis de Séjour</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Télécharger la pièce d'identité </label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Justificatif de domicile (3 derniers mois) </label>
                                        <input type="file" class="form-control" name="address_proof">
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Academic Details -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🎓 4. Détails Académiques</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nom de l'établissement d'enseignement </label>
                                        <input type="text" class="form-control" name="institution_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numéro d'étudiant </label>
                                        <input type="text" class="form-control" name="enrollment_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Programme d'études actuel </label>
                                        <input type="text" class="form-control" name="program_study" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Niveau d'éducation </label>
                                        <select class="form-select" name="education_level" required>
                                            <option value="">Sélectionner le niveau</option>
                                            <option value="secondary">École secondaire</option>
                                            <option value="undergraduate">Premier cycle universitaire</option>
                                            <option value="postgraduate">Études supérieures</option>
                                            <option value="other">Autre</option>
                                        <option value="residence_permit">Permis de Séjour</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Date de diplôme </label>
                                        <input type="date" class="form-control" name="graduation_date" required onclick="this.showPicker()" min="<?php echo date('Y-m-d', strtotime('+12 weeks')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Télécharger une preuve d'inscription </label>
                                        <input type="file" class="form-control" name="enrollment_proof" accept=".pdf,.jpg,.png" required>
                                        <small class="text-muted">Lettre d'acceptation / Carte d'étudiant / Certificat d'inscription</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Financial Profile, Preferences & Usage -->
                            <div style="background: #f0fdfa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💰 5. Profil Financier, Préférences et Utilisation</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Objectif du compte </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Sélectionner l'objectif</option>
                                            <option value="salary_deposit">Dépôt de salaire</option>
                                            <option value="savings">Épargne</option>
                                            <option value="daily_expenses">Dépenses quotidiennes</option>
                                            <option value="investments">Investissements</option>
                                            <option value="other">Autre</option>
                                        <option value="residence_permit">Permis de Séjour</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Source des fonds </label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value="">Sélectionner la source</option>
                                            <option value="salary">Salaire</option>
                                            <option value="pension">Pension</option>
                                            <option value="investments">Investissements</option>
                                            <option value="business">Entreprise</option>
                                            <option value="family">Famille</option>
                                        <option value="residence_permit">Permis de Séjour</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Dépôts / mois</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Retraits / mois</label>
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
                                            <label for="card">Carte de débit requise ?</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="online_banking" value="yes" id="online">
                                            <label for="online">Banque en ligne</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="notifications" value="yes" id="notifications">
                                            <label for="notifications">Activer les notifications</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Politically Exposed Person (PEP) & AML Check -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Personne Politiquement Exposée (PPE) et Vérification LBC</h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Êtes-vous une Personne Politiquement Exposée (PPE) ?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes">Oui</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no">Non</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Avez-vous été condamné pour des crimes financiers ?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                                <label for="crimes_yes">Oui</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no">Non</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Êtes-vous une personne américaine sous FATCA ?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes">Oui</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no">Non</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                            </div>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Déclaration Anti-Blanchiment d'Argent</h6>
                                    <p>Je confirme que tous les fonds déposés sur ce compte proviendront de sources légitimes et respecteront les réglementations LBC.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Protection des Données et Confidentialité</h6>
                                    <p>Je consens au traitement de mes données personnelles pour l'ouverture, la maintenance du compte et la conformité réglementaire sous le RGPD.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Conditions Générales</h6>
                                    <p>J'accepte les Conditions Générales de la banque, la Politique de Confidentialité et toutes les réglementations bancaires et frais applicables.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Exactitude des Informations</h6>
                                    <p>Je confirme que toutes les informations fournies dans cette demande sont exactes, complètes et véridiques selon mes connaissances.</p>
                                </div>

                                <!-- Slide Toggle Consent -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Signature de Consentement Numérique</h5>
                                    <p class="mb-3">En faisant glisser le bouton ci-dessous, vous fournissez votre signature numérique et consentez à toutes les déclarations ci-dessus.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>JE N'ACCEPTE PAS</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>J'ACCEPTE ET CONSENS</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Date : <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Soumettre la Demande Adolescent <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Propulsé par EurosBnks - Banque Européenne Sécurisée</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../fr/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Conditions Générales</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../fr/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Politique de Confidentialité</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../fr/about.html#faqs" class="text-white-50 text-decoration-none">Aide</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Tous droits réservés.</p>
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