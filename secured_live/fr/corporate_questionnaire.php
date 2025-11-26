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
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/index.html#accounts-personal">Particuliers</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/index.html#accounts-business">Entreprises</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/about.html">À Propos</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/about.html#faqs">Aide</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Se Connecter</a>
                    <a href="account_types.php" class="btn btn-primary">Demander Maintenant</a>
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
                    <i class="fas fa-building fa-3x mb-3"></i>
                    <h3>Demande de Compte Professionnel</h3>
                    <p>Services bancaires pour entreprises</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_corporate_application.php" enctype="multipart/form-data" novalidate novalidate>
                            <input type="hidden" name="lang" value="fr">
                            
                            <!-- 1. Informations sur l'Entreprise -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Informations sur l'Entreprise</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Dénomination Sociale Complète </label>
                                        <input type="text" class="form-control" name="legal_name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nom Commercial (si différent)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Forme Juridique </label>
                                        <select class="form-select" name="entity_type" required>
                                            <option value="">Sélectionner la Forme Juridique</option>
                                            <option value="private_limited">Société à Responsabilité Limitée (SARL)</option>
                                            <option value="public_limited">Société Anonyme (S.A.)</option>
                                            <option value="nonprofit">Association/Fondation</option>
                                            <option value="cooperative">Coopérative</option>
                                            <option value="other">Autre</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Pays de Constitution </label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date de Constitution </label>
                                        <input type="date" class="form-control" name="incorporation_date" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">N° SIRET</label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Indicatif</label>
                                        <input type="text" class="form-control" name="business_area_code" placeholder="+33">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Téléphone Professionnel </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Ligne d'Assistance (optionnel)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Adresse du Siège Social </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">Email Professionnel </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Adresse d'Exploitation (si différente)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">Site Web</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Secteur d'Activité (Code NAF) </label>
                                        <input type="text" class="form-control" name="nace_code" required>
                                    </div>
                                    <div style="width: 50%;" class="mb-3">
                                        <label class="form-label">Licence Commerciale (si applicable)</label>
                                        <input type="file" class="form-control" name="business_license" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Licence Requise?</label>
                                        <select class="form-select" name="license_required">
                                            <option value="">Sélectionner</option>
                                            <option value="yes">Oui</option>
                                            <option value="no">Non</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Nature de l'Activité </label>
                                    <textarea class="form-control" name="business_nature" rows="4" required placeholder="Services de conseil technologique, développement logiciel, solutions numériques..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>
                            </div>
                            
                            <!-- 2. Personne de Contact & Gestionnaire de Compte -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Personne de Contact & Gestionnaire de Compte</h5>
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
                                        <label class="form-label">Indicatif</label>
                                        <input type="text" class="form-control" name="contact_area_code" placeholder="+33">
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
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Télécharger Pièce d'Identité Valide </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Justificatif de Domicile </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Résolution du Conseil </label>
                                        <input type="file" class="form-control" name="board_resolution" accept=".pdf" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Dirigeants, Actionnaires & Bénéficiaires Effectifs -->
							<div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Dirigeants, Actionnaires & Bénéficiaires Effectifs</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Liste de tous les Dirigeants (Nom, Date de Naissance, Nationalité, % Propriété) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Dirigeant 1: Jean Dupont, 01/01/1980, Française, 50%&#10;Dirigeant 2: Marie Martin, 15/03/1975, Française, 30%&#10;Dirigeant 3: Pierre Durand, 22/07/1985, Française, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Liste de tous les Actionnaires (>25% propriété) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Actionnaire 1: ABC Holdings SARL, 40%, Entité Française&#10;Actionnaire 2: Maria Rodriguez, 35%, Espagnole&#10;Actionnaire 3: Tech Ventures GmbH, 25%, Entité Allemande" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Formulaire de Déclaration des Bénéficiaires Effectifs </label>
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
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">Non - Aucune personne politiquement exposée</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">Je consens à la vérification des listes de sanctions pour tous les dirigeants de l'entreprise </label>
                                </div>
                                </div>
                            
                            <!-- 4. Profil Financier & Activité de l'Entreprise -->
							<div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Profil Financier & Activité de l'Entreprise</h5>
                                <div class="mb-3">
                                    <label class="form-label">Décrivez l'Activité de l'Entreprise </label>
                                    <textarea class="form-control" name="corporate_description" rows="4" required placeholder="Gestion d'investissements d'entreprise, opérations de holding, gestion de filiales..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Chiffre d'Affaires Annuel Prévu (€) </label>
                                        <input type="number" class="form-control" name="annual_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Dépenses Annuelles Prévues (€) </label>
                                        <input type="number" class="form-control" name="annual_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Transactions Mensuelles Prévues </label>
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
                                        <label class="form-label">Source(s) des Fonds de l'Entreprise </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Sélectionner la Source</option>
                                            <option value="corporate_revenue">Chiffre d'Affaires</option>
                                            <option value="investment_capital">Capital d'Investissement</option>
                                            <option value="corporate_loan">Prêt d'Entreprise</option>
                                            <option value="subsidiary_income">Revenus de Filiales</option>
                                            <option value="other">Autre</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">États Financiers de l'Entreprise</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="financial_statements" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Secteurs d'Entreprise à Haut Risque</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Oui - L'entreprise opère dans des secteurs à haut risque</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">Non - L'entreprise n'opère pas dans des secteurs à haut risque</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Si oui, expliquez..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Fonctionnalités et Préférences du Compte Professionnel -->
							<div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Fonctionnalités et Préférences du Compte Professionnel</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Cartes d'Entreprise Nécessaires?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Oui</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="no" id="cards_no" class="form-check-input">
                                                <label for="cards_no" class="form-check-label" style="margin-left: 8px;">Non</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Virements Internationaux SEPA/SWIFT?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="yes" id="transfers_yes" class="form-check-input">
                                                <label for="transfers_yes" class="form-check-label" style="margin-left: 8px;">Oui</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="no" id="transfers_no" class="form-check-input">
                                                <label for="transfers_no" class="form-check-label" style="margin-left: 8px;">Non</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Sous-comptes Multi-Devises?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="yes" id="currency_yes" class="form-check-input">
                                                <label for="currency_yes" class="form-check-label" style="margin-left: 8px;">Oui</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="no" id="currency_no" class="form-check-input">
                                                <label for="currency_no" class="form-check-label" style="margin-left: 8px;">Non</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Intégration API/Trésorerie d'Entreprise?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="yes" id="api_yes" class="form-check-input">
                                                <label for="api_yes" class="form-check-label" style="margin-left: 8px;">Oui</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="no" id="api_no" class="form-check-input">
                                                <label for="api_no" class="form-check-label" style="margin-left: 8px;">Non</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 6. Déclarations Fiscales et de Conformité de l'Entreprise -->
							<div style="background: #ffebee; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Déclarations Fiscales et de Conformité de l'Entreprise</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Pays de Résidence Fiscale de l'Entreprise </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Sélectionner le Pays</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Numéro de TVA / SIRET </label>
                                        <input type="text" class="form-control" name="tax_id" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Notifications de Transactions d'Entreprise?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="yes" id="notif_yes" class="form-check-input">
                                                <label for="notif_yes" class="form-check-label" style="margin-left: 8px;">Oui</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="no" id="notif_no" class="form-check-input">
                                                <label for="notif_no" class="form-check-label" style="margin-left: 8px;">Non</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Banque en Ligne d'Entreprise?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Oui</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="no" id="banking_no" class="form-check-input">
                                                <label for="banking_no" class="form-check-label" style="margin-left: 8px;">Non</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Télécharger Formulaire W-9 d'Entreprise (si applicable)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Déclarations et Accords -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📝 7. Déclarations et Accords</h5>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Déclaration Anti-Blanchiment</h6>
                                    <p>Nous confirmons que tous les fonds déposés sur ce compte proviendront de sources légitimes et respecteront les réglementations LBC-FT.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Protection des Données et Confidentialité</h6>
                                    <p>Nous consentons au traitement de nos données d'entreprise pour l'ouverture de compte, la maintenance et la conformité réglementaire sous RGPD.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Conditions Générales</h6>
                                    <p>Nous acceptons les Conditions Générales de la banque, la Politique de Confidentialité et toutes les réglementations bancaires et frais applicables.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Exactitude des Informations</h6>
                                    <p>Nous déclarons que toutes les informations fournies sont exactes, complètes et véridiques selon nos meilleures connaissances.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Signature Numérique de Consentement</h5>
                                    <p class="mb-3">En faisant glisser le commutateur ci-dessous, vous fournissez votre signature numérique et votre consentement à toutes les déclarations ci-dessus.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>JE N'ACCEPTE PAS</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>J'ACCEPTE ET CONSENS</span>
                                    </div>
                                    
                                    <div class="mt-3 row">
                                        <div class="col-md-6">
                                            
                                        </div>
                                        <div class="col-md-6">
                                            
                                        </div>
                                    </div>
                                    <small class="text-light mt-2 d-block">Date: <?php echo date('d/m/Y'); ?></small>
                                    <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <!-- 8. Liste des Documents Requis -->
                            <div style="background: #e8f5e8; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Liste des Documents Requis</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Certificat de Constitution</div>
                                        <div class="checklist-item">✓ Statuts de la Société</div>
                                        <div class="checklist-item">✓ Licence Commerciale (si applicable)</div>
                                        <div class="checklist-item">✓ Certificat de TVA (si applicable)</div>
                                        <div class="checklist-item">✓ Justificatif d'Adresse du Siège</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Pièce d'Identité du Dirigeant et Justificatif de Domicile</div>
                                        <div class="checklist-item">✓ Pièce d'Identité de l'Actionnaire/Bénéficiaire Effectif et Justificatif de Domicile</div>
                                        <div class="checklist-item">✓ Résolution du Conseil</div>
                                        <div class="checklist-item">✓ Formulaire de Déclaration des Bénéficiaires Effectifs</div>
                                        <div class="checklist-item">✓ Derniers Comptes Audités (optionnel)</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Soumettre la Demande d'Entreprise <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Powered by EurosBnks - Banque Européenne Sécurisée</small>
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
    <script src="../js/multilingual-validation.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        populateCountryDropdowns();
    });
    </script>
</body>
</html>