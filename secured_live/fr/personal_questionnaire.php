<?php
session_start();
// Permettre l'accès sans connexion pour l'ouverture de compte (intégration publique)
// Renforcer avec la protection CSRF pour la soumission même si non authentifié.
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } catch (Exception $e) {
        // Solution de secours (ne devrait pas arriver souvent)
        $_SESSION['csrf_token'] = sha1(uniqid('', true));
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demande de Compte Personnel - EurosBnks</title>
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
                <img src="../../assets/images/logo.png" alt="Logo SecureBank" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Basculer la navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/index.html">Accueil</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/index.html#accounts-personal">Personnel</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../fr/index.html#accounts-business">Entreprise</a></li>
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
    <!-- Bouton de retour flottant -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Retour
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-user fa-3x mb-3"></i>
                    <h3>Demande de Compte Personnel</h3>
                    <p>Services bancaires individuels pour besoins personnels</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_personal_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="fr">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            
                            <!-- 1. Informations personnelles -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. Informations personnelles</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Prénom <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Deuxième prénom</label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nom de famille <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date de naissance <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" name="date_of_birth" required onclick="this.showPicker()">
                                        <script>
                                        document.querySelector('input[name="date_of_birth"]').max = new Date(new Date().setFullYear(new Date().getFullYear() - 18)).toISOString().split('T')[0];
                                        </script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Lieu de naissance <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="place_of_birth" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Sexe <span class="text-danger">*</span></label>
                                        <select class="form-select" name="gender" required>
                                            <option value="">Sélectionner le sexe</option>
                                            <option value="male">Masculin</option>
                                            <option value="female">Féminin</option>
                                            <option value="other">Autre / Préfère ne pas dire</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">État civil <span class="text-danger">*</span></label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value="">Sélectionner l'état</option>
                                            <option value="single">Célibataire</option>
                                            <option value="married">Marié(e)</option>
                                            <option value="divorced">Divorcé(e)</option>
                                            <option value="widowed">Veuf/Veuve</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nationalité <span class="text-danger">*</span></label>
                                        <select class="form-select country-select" name="nationality" required><option value="">Sélectionner le pays</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numéro fiscal (NIF)</label>
                                        <input type="text" class="form-control" name="tax_id">
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Coordonnées -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📞 2. Coordonnées</h5>
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Adresse de résidence <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="residential_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Code postal <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ville <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Région/État <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Pays <span class="text-danger">*</span></label>
                                        <select class="form-select country-select" name="country" required><option value="">Sélectionner le pays</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Code</label>
                                        <select class="form-select" name="phone_code" id="phone_code_select">
                                            <option value="+33">+33 (FR)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numéro de téléphone (Mobile) <span class="text-danger">*</span></label>
                                        <input type="tel" class="form-control" name="phone_number" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Adresse e-mail <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" name="email_address" required>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info mt-3">
                                <i class="bi bi-info-circle"></i> 
                                <strong>Note :</strong> Des documents supplémentaires peuvent être demandés lors de notre processus de vérification KYC pour finaliser la configuration de votre compte.
                            </div>

                            <!-- 3. Vérification d'identité -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. Vérification d'identité</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Type de pièce d'identité fournie <span class="text-danger">*</span></label>
                                        <select class="form-select" name="id_type" required>
                                            <option value="">Sélectionner le type de pièce</option>
                                            <option value="passport">Passeport</option>
                                            <option value="national_id">Carte d'identité nationale</option>
                                            <option value="driving_license">Permis de conduire</option>
                                            <option value="residence_permit">Titre de séjour</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Numéro de pièce d'identité <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Pays d'émission <span class="text-danger">*</span></label>
                                        <select class="form-select country-select" name="id_country" required><option value="">Sélectionner le pays</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date d'émission</label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                                        <script>
                                        document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];
                                        </script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date d'expiration</label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                                        <script>
                                        document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];
                                        </script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Type de justificatif</label>
                                        <select class="form-select" name="proof_type">
                                            <option value="">Sélectionner le type de justificatif</option>
                                            <option value="utility_bill">Facture de services publics</option>
                                            <option value="bank_statement">Relevé bancaire</option>
                                            <option value="rental_agreement">Contrat de location</option>
                                            <option value="council_tax">Taxe d'habitation</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Télécharger la pièce d'identité <span class="text-danger">*</span></label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.jpeg,.png" required>
                                        <div class="form-text">Taille max : 5MB. Formats : PDF, JPG, PNG</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Justificatif de domicile (3 derniers mois)</label>
                                        <input type="file" class="form-control" name="address_proof" accept=".pdf,.jpg,.jpeg,.png">
                                        <div class="form-text">Taille max : 5MB. Formats : PDF, JPG, PNG</div>
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Informations sur l'emploi et les revenus -->
                            <div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💼 4. Informations sur l'emploi et les revenus</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Statut professionnel <span class="text-danger">*</span></label>
                                        <select class="form-select" name="employment_status" required>
                                            <option value="">Sélectionner le statut</option>
                                            <option value="employed">Salarié</option>
                                            <option value="self_employed">Travailleur indépendant</option>
                                            <option value="unemployed">Sans emploi</option>
                                            <option value="retired">Retraité</option>
                                            <option value="student">Étudiant</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Profession / Intitulé du poste</label>
                                        <input type="text" class="form-control" name="occupation">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nom de l'employeur</label>
                                        <input type="text" class="form-control" name="employer_name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Revenus mensuels</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_income">
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label">Source(s) des fonds</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="salary" id="salary">
                                                <label for="salary">Salaire</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="pension" id="pension">
                                                <label for="pension">Pension</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="investments" id="investments">
                                                <label for="investments">Investissements</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="business" id="business">
                                                <label for="business">Entreprise</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" name="funds_source[]" value="family" id="family">
                                                <label for="family">Famille</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 5. Profil financier, préférences et utilisation -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📊 5. Profil financier, préférences et utilisation</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Objectif du compte <span class="text-danger">*</span></label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Sélectionner l'objectif</option>
                                            <option value="salary_deposit">Dépôt de salaire</option>
                                            <option value="savings">Épargne</option>
                                            <option value="daily_expenses">Dépenses quotidiennes</option>
                                            <option value="investments">Investissements</option>
                                            <option value="other">Autre</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Source des fonds <span class="text-danger">*</span></label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value="">Sélectionner la source</option>
                                            <option value="salary">Salaire</option>
                                            <option value="pension">Pension</option>
                                            <option value="investments">Investissements</option>
                                            <option value="business">Entreprise</option>
                                            <option value="family">Famille</option>
                                        </select>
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

                            <!-- 6. Personne politiquement exposée (PPE) et vérification LBC -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Personne politiquement exposée (PPE) et vérification LBC</h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Êtes-vous une personne politiquement exposée (PPE) ?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes">Oui, je suis une PPE</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no">Non, je ne suis pas une PPE</label>
                                            </div>
                                        </div>
                                        <span class="text-danger small">* Obligatoire</span>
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
                                                <label for="crimes_yes">Oui, j'ai été condamné</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no">Non, je n'ai pas été condamné</label>
                                            </div>
                                        </div>
                                        <span class="text-danger small">* Obligatoire</span>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Êtes-vous une personne américaine selon FATCA ?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes">Oui, je suis une personne américaine</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no">Non, je ne suis pas une personne américaine</label>
                                            </div>
                                        </div>
                                        <span class="text-danger small">* Obligatoire</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Accords légaux et déclarations -->
                            <div style="background: #fff8f0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📋 7. Accords légaux et déclarations</h5>
                                <div class="consent-item">
                                    <h6><i class="bi bi-exclamation-triangle"></i> Déclaration anti-blanchiment</h6>
                                    <p>Je confirme que tous les fonds déposés sur ce compte proviendront de sources légitimes et respecteront les réglementations LBC.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-shield-lock"></i> Protection des données et confidentialité</h6>
                                    <p>Je consens au traitement de mes données personnelles pour la configuration, la maintenance du compte et la conformité réglementaire sous RGPD.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-file-text"></i> Conditions générales</h6>
                                    <p>J'accepte les conditions générales de la banque, la politique de confidentialité et toutes les réglementations bancaires et frais applicables.</p>
                                </div>

                                <div class="consent-item">
                                    <h6><i class="bi bi-check-circle"></i> Exactitude des informations</h6>
                                    <p>Je confirme que toutes les informations fournies dans cette demande sont exactes, complètes et véridiques au meilleur de ma connaissance.</p>
                                </div>

                                <!-- Consentement par curseur -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Signature de consentement numérique</h5>
                                    <p class="mb-3">En faisant glisser le curseur ci-dessous, vous fournissez votre signature numérique et consentez à toutes les déclarations ci-dessus.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>JE N'ACCEPTE PAS</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" value="yes" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>J'ACCEPTE ET CONSENS</span>
                                    </div>
                                    <div class="text-center mt-2">
                                        <span class="text-danger small">* Obligatoire - Veuillez faire glisser pour accepter</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <small class="text-light mt-2 d-block">Date : <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Soumettre la demande personnelle <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Section de marque -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Espace réservé au logo - remplacer par le logo réel -->
                                    <img src="../../assets/logo.png" alt="Logo EurosBnks" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                            </div>
                        </form>
            </div>
        </div>
    </div>
    
    <!-- Modal d'erreur -->
    <div class="modal fade" id="errorModal" tabindex="-1" aria-labelledby="errorModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content error-modal-content">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <h6><i class="fas fa-exclamation-circle me-2"></i>Nous vous demandons aimablement de fournir les informations suivantes :</h6>
                    </div>
                    <div class="error-field-info">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-play text-primary me-2"></i>
                            <span id="errorMessage"></span>
                        </div>
                    </div>
                    <div class="text-center">
                        <button type="button" class="btn btn-continue" id="takeMeThereBtn" data-bs-dismiss="modal">
                            M'y emmener <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../fr/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Conditions générales</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../fr/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Politique de confidentialité</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../fr/about.html#faqs" class="text-white-50 text-decoration-none">Aide</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Tous droits réservés.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/questionnaire.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // populateCountryDropdowns attendu pour remplir les sélections ayant la classe 'country-select'
        if (typeof populateCountryDropdowns === 'function') {
            populateCountryDropdowns('.country-select');
        }
        
        // Corriger la fonctionnalité du curseur de consentement
        const consentToggle = document.getElementById('consent_toggle');
        const submitBtn = document.querySelector('button[type="submit"]');
        
        function updateSubmitButton() {
            if (consentToggle.checked) {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
            } else {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
            }
        }
        
        // Initialiser l'état du bouton de soumission
        updateSubmitButton();
        
        // Écouter les changements du curseur de consentement
        consentToggle.addEventListener('change', updateSubmitButton);
        
        // Validation de formulaire améliorée avec retour visuel
        const form = document.querySelector('form');
        const inputs = form.querySelectorAll('input[required], select[required]');
        
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('is-invalid') || this.classList.contains('is-valid')) {
                    validateField(this);
                }
            });
        });
        
        function validateField(field) {
            const value = field.value.trim();
            let isValid = true;
            
            // Vérifier si le champ obligatoire est vide
            if (field.hasAttribute('required') && !value) {
                isValid = false;
            }
            
            // Validation d'e-mail
            if (field.type === 'email' && value) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                isValid = emailRegex.test(value);
            }
            
            // Validation de téléphone
            if (field.type === 'tel' && value) {
                const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
                isValid = phoneRegex.test(value.replace(/\s/g, ''));
            }
            
            // Validation de fichier
            if (field.type === 'file' && field.hasAttribute('required')) {
                isValid = field.files.length > 0;
            }
            
            // Validation de bouton radio
            if (field.type === 'radio' && field.hasAttribute('required')) {
                const radioGroup = document.querySelectorAll(`input[name="${field.name}"]`);
                isValid = Array.from(radioGroup).some(radio => radio.checked);
                
                // Appliquer la validation à tous les boutons radio du groupe
                radioGroup.forEach(radio => {
                    radio.classList.remove('is-valid', 'is-invalid');
                    radio.classList.add(isValid ? 'is-valid' : 'is-invalid');
                });
                return;
            }
            
            // Appliquer le retour visuel
            field.classList.remove('is-valid', 'is-invalid');
            if (value) {
                field.classList.add(isValid ? 'is-valid' : 'is-invalid');
            }
        }
        
        // Validation de soumission de formulaire
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            let isFormValid = true;
            
            // Valider tous les champs obligatoires
            inputs.forEach(input => {
                validateField(input);
                if (input.hasAttribute('required')) {
                    if (input.type === 'radio') {
                        const radioGroup = document.querySelectorAll(`input[name="${input.name}"]`);
                        const isChecked = Array.from(radioGroup).some(radio => radio.checked);
                        if (!isChecked) isFormValid = false;
                    } else if (input.type === 'file') {
                        if (input.files.length === 0) isFormValid = false;
                    } else if (!input.value.trim()) {
                        isFormValid = false;
                    }
                }
            });
            
            // Vérifier le consentement
            if (!consentToggle.checked) {
                isFormValid = false;
                consentToggle.focus();
            }
            
            if (isFormValid) {
                // Afficher l'état de chargement
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Soumission en cours...';
                submitBtn.disabled = true;
                
                // Soumettre le formulaire
                this.submit();
            } else {
                // Trouver le premier champ invalide
                const firstInvalid = form.querySelector('.is-invalid');
                let fieldName = 'Champ inconnu';
                
                if (firstInvalid) {
                    const label = firstInvalid.closest('.mb-3')?.querySelector('label');
                    if (label) {
                        fieldName = label.textContent.replace(' *', '').trim();
                    }
                }
                
                // Afficher le modal d'erreur avec le champ spécifique
                showErrorModal(`Veuillez saisir votre ${fieldName.toLowerCase()}`, firstInvalid);
            }
        });
        
        // Stocker le champ cible globalement
        let currentTargetField = null;
        
        // Fonction de modal d'erreur
        function showErrorModal(message, targetField = null) {
            document.getElementById('errorMessage').textContent = message;
            currentTargetField = targetField;
            const modal = new bootstrap.Modal(document.getElementById('errorModal'));
            modal.show();
        }
        
        // Gérer le clic du bouton "M'y emmener"
        document.getElementById('takeMeThereBtn').addEventListener('click', function() {
            if (currentTargetField) {
                setTimeout(() => {
                    currentTargetField.focus();
                    currentTargetField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 100);
            }
        });
        
        // Gérer la fermeture du modal pour se concentrer sur le champ
        document.getElementById('errorModal').addEventListener('hidden.bs.modal', function() {
            if (currentTargetField) {
                setTimeout(() => {
                    currentTargetField.focus();
                    currentTargetField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 100);
            }
        });
    });
    </script>
</body>
</html>