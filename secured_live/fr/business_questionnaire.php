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
    <title>Demande de Compte Professionnel - EurosBnks</title>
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
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/index.html#accounts-personal">Personnel</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/index.html#accounts-business">Entreprise</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/about.html">À Propos</a></li>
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
        <i class="bi bi-arrow-left"></i> Back
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-briefcase fa-3x mb-3"></i>
                    <h3>Demande de Compte Professionnel</h3>
                    <p>Services bancaires commerciaux pour entreprises</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_business_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="fr">
                            
                            <!-- 1. Entreprise Information -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Informations sur l'Entreprise</h5>
                                <!-- Row 1: Legal Entreprise Name, Trading Name -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Dénomination Sociale </label>
                                        <input type="text" class="form-control" name="legal_business_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Nom Commercial (si différent)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>
                                <!-- Row 2: Legal Structure, Entreprise Reg. No., Incorporation Date -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Forme Juridique </label>
                                        <select class="form-select" name="legal_structure" required>
                                            <option value="">Sélectionner la Forme</option>
                                            <option value="sole_proprietorship">Entreprise Individuelle</option>
                                            <option value="partnership">Société de Personnes</option>
                                            <option value="limited_company">Société à Responsabilité Limitée</option>
                                            <option value="association">Association</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">N° SIRET </label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date de Constitution </label>
                                        <input type="date" class="form-control" name="incorporation_date" required onclick="this.showPicker()" max="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                                <!-- Row 3: Country, Entreprise Phone, Hotline -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Pays de Constitution</label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Code</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Téléphone Professionnel </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Ligne Directe (optionnel)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>
                                <!-- Row 4: Registered Address, Entreprise Email -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Adresse du Siège Social </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Email Professionnel </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>
                                <!-- Row 5: Operating Address, Website -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Adresse d'Exploitation (si différente)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Site Web</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>
                                <!-- Row 6: Industry Sector -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Secteur d'Activité </label>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="technology" id="tech">
                                                <label class="form-check-label" for="tech">Technologie</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="consulting" id="consulting">
                                                <label class="form-check-label" for="consulting">Conseil</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="retail" id="retail">
                                                <label class="form-check-label" for="retail">Commerce de Détail</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="ecommerce" id="ecommerce">
                                                <label class="form-check-label" for="ecommerce">Commerce Électronique</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="manufacturing" id="manufacturing">
                                                <label class="form-check-label" for="manufacturing">Industrie</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="industry[]" value="financial" id="financial">
                                                <label class="form-check-label" for="financial">Services Financiers</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Contact Person / Account Operator -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Personne de Contact / Opérateur de Compte</h5>
                                <!-- Row 1: Full Name, Position in Entreprise -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Nom Complet </label>
                                        <input type="text" class="form-control" name="contact_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Fonction dans l'Entreprise </label>
                                        <select class="form-select" name="contact_position" required>
                                            <option value="">Sélectionner la Fonction</option>
                                            <option value="director">Directeur</option>
                                            <option value="owner">Propriétaire</option>
                                            <option value="legal_rep">Représentant Légal</option>
                                            <option value="cfo">Directeur Financier</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Nationality, Phone -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Date de Naissance </label>
                                        <input type="date" class="form-control" name="contact_dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Nationalité </label>
                                        <select class="form-select" name="contact_nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Code</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Numéro de Téléphone (Mobile) </label>
                                        <input type="tel" class="form-control" name="contact_phone" required>
                                    </div>
                                </div>
                                <!-- Row 3: Residential Address, Email -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Adresse de Résidence </label>
                                        <input type="text" class="form-control" name="contact_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Adresse Email </label>
                                        <input type="email" class="form-control" name="contact_email" required>
                                    </div>
                                </div>
                                <!-- Row 4: Télécharger Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Télécharger Pièce d'Identité </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Justificatif de Domicile </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Directors, Shareholders & UBOs -->
							<div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Dirigeants, Actionnaires et Bénéficiaires Effectifs</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Liste de tous les Dirigeants (Nom, Date de Naissance, Nationalité, % de Participation) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Dirigeant 1: Jean Dupont, 01/01/1980, Française, 50%&#10;Dirigeant 2: Marie Martin, 15/03/1975, Allemande, 30%&#10;Dirigeant 3: Pierre Durand, 22/07/1985, Française, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Liste de tous les Actionnaires (>25% de participation) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Actionnaire 1: ABC Holdings SARL, 40%, Entité Française&#10;Actionnaire 2: Marie Rodriguez, 35%, Espagnole&#10;Actionnaire 3: Tech Ventures SAS, 25%, Entité Française" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Déclaration des Bénéficiaires Effectifs </label>
                                        <div class="upload-area">
                                            <input type="file" class="form-control" name="ubo_declaration" accept=".pdf" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Vérification PPE </label>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="yes" id="pep_yes" required class="form-check-input">
                                            <label for="pep_yes" class="form-check-label" style="margin-left: 8px;">Oui - Des dirigeants ou actionnaires sont des personnes politiquement exposées</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="no" id="pep_no" required class="form-check-input">
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">Non - Aucun n'est une personne politiquement exposée</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">J'accepte la vérification des listes de sanctions pour tous les dirigeants </label>
                                </div>
                                </div>
                            
                            <!-- 4. Entreprise Activity & Financial Profile -->
							<div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Activité Commerciale et Profil Financier</h5>
                                <div class="mb-3">
                                    <label class="form-label">Description de l'Activité Commerciale </label>
                                    <textarea class="form-control" name="business_description" rows="4" required placeholder="Services de conseil en technologie, développement logiciel, solutions numériques..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Chiffre d'Affaires Prévu (€) </label>
                                        <input type="number" class="form-control" name="monthly_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Dépenses Prévues (€) </label>
                                        <input type="number" class="form-control" name="monthly_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Transactions Prévues </label>
                                        <input type="number" class="form-control" name="monthly_transactions" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Pays pour Paiements Entrants </label>
                                        <textarea class="form-control" name="incoming_countries" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Pays pour Paiements Sortants </label>
                                        <textarea class="form-control" name="outgoing_countries" rows="2" required></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Source(s) des Fonds </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Sélectionner la Source</option>
                                            <option value="business_revenue">Revenus d'Activité</option>
                                            <option value="investment">Capital d'Investissement</option>
                                            <option value="loan">Prêt Bancaire</option>
                                            <option value="personal_savings">Épargne Personnelle</option>
                                            <option value="other">Autre</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">Plan d'Affaires / Projections Financières</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="business_plan" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Secteurs à Haut Risque</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Oui - L'entreprise traite avec des secteurs à haut risque</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">Non - L'entreprise ne traite pas avec des secteurs à haut risque</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Si oui, expliquez..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Account Features & Preferences -->
							<div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Fonctionnalités de Compte et Préférences</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Cartes Professionnelles Nécessaires?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="business_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Yes</label>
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
                                        <label class="form-label">Virements SEPA/SWIFT?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="yes" id="transfers_yes" class="form-check-input">
                                                <label for="transfers_yes" class="form-check-label" style="margin-left: 8px;">Yes</label>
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
                                        <label class="form-label">IBAN de Sous-comptes?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sub_ibans" value="yes" id="sub_ibans_yes" class="form-check-input">
                                                <label for="sub_ibans_yes" class="form-check-label" style="margin-left: 8px;">Yes</label>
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
                                        <label class="form-label">Intégration API/Comptabilité?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="yes" id="api_yes" class="form-check-input">
                                                <label for="api_yes" class="form-check-label" style="margin-left: 8px;">Yes</label>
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
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Déclarations Fiscales et de Conformité</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Pays de Résidence Fiscale </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Sélectionner Country</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">N° d'Identification Fiscale / SIREN </label>
                                        <input type="text" class="form-control" name="tax_id">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Notifications de Transactions?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="yes" id="notif_yes" class="form-check-input">
                                                <label for="notif_yes" class="form-check-label" style="margin-left: 8px;">Yes</label>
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
                                        <label class="form-label">Banque en Ligne?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_both" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Yes</label>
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
                                        <label class="form-label">Télécharger Formulaire W-9 (si applicable)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Compliance & Consent -->
                            <h5 class="text-primary mb-3 mt-4">📝 7. Conformité et Consentement</h5>
                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6><i class="bi bi-check-circle"></i> Déclaration d'Exactitude des Informations</h6>
                                    <p>Je confirme que les informations fournies sont exactes et complètes.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-person-check"></i> Autorisation de Vérification d'Identité</h6>
                                    <p>J'autorise la banque à vérifier l'identité des dirigeants, actionnaires et bénéficiaires effectifs.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-file-text"></i> Accord sur les Conditions Générales</h6>
                                    <p>J'accepte les Conditions Générales, la Politique de Confidentialité et les obligations LCB-FT de la banque.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-envelope-check"></i> Consentement à la Communication Numérique</h6>
                                    <p>J'accepte la communication numérique et la livraison de documents.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Signature de Consentement Numérique</h5>
                                    <p class="mb-3">En activant le bouton ci-dessous, vous fournissez votre signature numérique et consentez à toutes les déclarations ci-dessus.</p>
                                    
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
                            
                            <!-- Checklist for Submission -->
                            <h5 class="text-primary mb-3 mt-4">✅ 8. Liste de Vérification pour Soumission</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Pièce d'identité valide du représentant</div>
                                        <div class="checklist-item">✓ Justificatif de domicile</div>
                                        <div class="checklist-item">✓ Certificat d'immatriculation</div>
                                        <div class="checklist-item">✓ Certificat de TVA (si applicable)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Déclaration des bénéficiaires effectifs</div>
                                        <div class="checklist-item">✓ Liste des actionnaires/dirigeants</div>
                                        <div class="checklist-item">✓ Documents supplémentaires (licence, preuve d'activité)</div>
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Soumettre la Demande Professionnelle <i class="fas fa-arrow-right ms-2"></i>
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
            <p class="small mb-0">&copy; 2025 SecureBank. All rights reserved.</p>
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
