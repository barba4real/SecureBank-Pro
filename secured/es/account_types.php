<?php
session_start();
require_once '../../backend/db_connect.php';
require_once 'translations.php';



// Account type configurations with Bootstrap icons
$account_types = [
    'personal' => [
        'name' => 'Personal',
        'icon' => 'bi-person-fill',
        'color' => 'primary',
        'description' => 'Cuenta de Ahorros',
        'min_deposit' => '€100',
        'monthly_fee' => 'Free',
        'features' => [
            t('online_mobile_banking'),
            t('debit_card_included'),
            t('unlimited_transactions'),
            t('atm_access_worldwide'),
            t('overdraft_protection'),
            t('direct_deposit')
        ],
        'requirements' => [
            ['text' => t('valid_government_id'), 'icon' => 'bi-card-text'],
            ['text' => t('proof_of_address'), 'icon' => 'bi-house-door'],
            ['text' => t('minimum_age_18'), 'icon' => 'bi-calendar-check'],
            ['text' => t('initial_deposit_100'), 'icon' => 'bi-cash-coin']
        ]
    ],
    'joint' => [
        'name' => 'Mancomunada',
        'icon' => 'bi-people-fill',
        'color' => 'success',
        'description' => 'Cuentas Compartidas',
        'min_deposit' => '€200',
        'monthly_fee' => 'Free',
        'features' => [
            t('dual_account_access'),
            t('two_debit_cards'),
            t('shared_online_banking'),
            t('joint_statements'),
            t('family_savings_goals'),
            t('emergency_access')
        ],
        'requirements' => [
            ['text' => t('both_parties_valid_id'), 'icon' => 'bi-people'],
            ['text' => t('joint_proof_address'), 'icon' => 'bi-house-heart'],
            ['text' => t('relationship_documentation'), 'icon' => 'bi-heart'],
            ['text' => t('initial_deposit_200'), 'icon' => 'bi-cash-coin']
        ]
    ],
    'business' => [
        'name' => 'Empresarial',
        'icon' => 'bi-briefcase-fill',
        'color' => 'info',
        'description' => 'Comercial',
        'min_deposit' => '€500',
        'monthly_fee' => '€15',
        'features' => [
            t('business_banking_portal'),
            t('multiple_user_access'),
            t('expense_management'),
            t('business_debit_cards'),
            t('merchant_services'),
            t('business_loans_access')
        ],
        'requirements' => [
            ['text' => t('business_registration'), 'icon' => 'bi-building'],
            ['text' => t('tax_identification_number'), 'icon' => 'bi-receipt'],
            ['text' => t('business_license'), 'icon' => 'bi-award'],
            ['text' => t('initial_deposit_500'), 'icon' => 'bi-cash-coin']
        ]
    ],
    'corporate' => [
        'name' => 'Corporativa',
        'icon' => 'bi-building-fill',
        'color' => 'warning',
        'description' => 'Empresarial',
        'min_deposit' => '€5,000',
        'monthly_fee' => '€50',
        'features' => [
            t('corporate_banking_suite'),
            t('treasury_management'),
            t('multi_currency_support'),
            t('corporate_cards'),
            t('credit_facilities'),
            t('dedicated_relationship_manager')
        ],
        'requirements' => [
            ['text' => t('articles_of_incorporation'), 'icon' => 'bi-file-earmark-text'],
            ['text' => t('board_resolution'), 'icon' => 'bi-clipboard-check'],
            ['text' => t('financial_statements'), 'icon' => 'bi-graph-up'],
            ['text' => t('initial_deposit_5000'), 'icon' => 'bi-cash-coin']
        ]
    ],
    'teen' => [
        'name' => 'Joven',
        'icon' => 'bi-emoji-smile-fill',
        'color' => 'danger',
        'description' => 'Ahorros (13-17)',
        'min_deposit' => '€25',
        'monthly_fee' => 'Free',
        'features' => [
            t('parental_controls'),
            t('spending_limits'),
            t('educational_resources'),
            t('mobile_app_access'),
            t('savings_goals'),
            t('realtime_notifications')
        ],
        'requirements' => [
            ['text' => t('teen_valid_id_13_17'), 'icon' => 'bi-person-badge'],
            ['text' => t('parent_guardian_consent'), 'icon' => 'bi-hand-thumbs-up'],
            ['text' => t('parent_valid_id'), 'icon' => 'bi-person-check'],
            ['text' => t('initial_deposit_25'), 'icon' => 'bi-cash-coin']
        ]
    ],
    'student' => [
        'name' => 'Estudiantil',
        'icon' => 'bi-mortarboard-fill',
        'color' => 'secondary',
        'description' => 'Beneficios Especiales',
        'min_deposit' => '€50',
        'monthly_fee' => 'Free',
        'features' => [
            t('student_discounts'),
            t('no_monthly_fees'),
            t('study_abroad_support'),
            t('student_loan_integration'),
            t('campus_atm_access'),
            t('graduation_benefits')
        ],
        'requirements' => [
            ['text' => t('valid_student_id'), 'icon' => 'bi-mortarboard'],
            ['text' => t('school_enrollment_proof'), 'icon' => 'bi-book'],
            ['text' => t('government_id'), 'icon' => 'bi-card-text'],
            ['text' => t('initial_deposit_50'), 'icon' => 'bi-cash-coin']
        ]
    ]
];

$selected_type = $_GET['type'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('site_title') ?></title>
    <link rel="apple-touch-icon" sizes="180x180" href="../../assets/favicon_io/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../../assets/favicon_io/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../../assets/favicon_io/favicon-16x16.png">
    <link rel="manifest" href="../../assets/favicon_io/site.webmanifest">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../css/account-types.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/mobile-responsive.css">
</head>
<body>
    <header class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3 fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../../en/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/index.html"><?= t('home') ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/index.html#accounts-personal"><?= t('personal') ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/index.html#accounts-business"><?= t('business') ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/about.html"><?= t('about') ?></a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../en/about.html#faqs"><?= t('help') ?></a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2"><?= t('login') ?></a>
                    <a href="account_types.php" class="btn btn-primary"><?= t('register') ?></a>
                </div>
            </div>
        </div>
    </header>
    <div class="account-container">
        <div class="container" style="max-width: 750px;">
            <div class="account-card">
                <div class="account-header">
                    <i class="bi bi-bank2 display-4 mb-3"></i>
                    <h2><?= t('choose_account_type') ?></h2>
                    <p><?= t('select_account_message') ?></p>
                </div>
                
                <div class="p-3">
                    <div class="row justify-content-center">
                        <?php foreach ($account_types as $type => $info): ?>
                            <div class="col-4 mb-3">
                                <div class="type-card text-center" onclick="selectAccountType('<?= $type ?>')" 
                                     id="card-<?= $type ?>" data-type="<?= $type ?>">
                                    <i class="bi <?= $info['icon'] ?> type-icon text-<?= $info['color'] ?> d-block mb-1"></i>
                                    <div class="fw-bold"><?= $info['name'] ?></div>
                                    <div class="text-muted small"><?= $info['description'] ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Details Panel -->
                    <div id="detailsPanel" class="details-panel">
                        <div class="row">
                            <div class="col-md-6">
                                <h5><i class="bi bi-star-fill text-warning me-2"></i><?= t('account_features') ?></h5>
                                <ul id="featuresList" class="feature-list"></ul>
                            </div>
                            <div class="col-md-6">
                                <h5><i class="bi bi-clipboard-check-fill text-success me-2"></i><?= t('requirements') ?></h5>
                                <ul id="requirementsList" class="feature-list"></ul>
                            </div>
                        </div>
                        <div class="text-center mt-4">
                            <button id="proceedBtn" class="btn btn-proceed" onclick="proceedToQuestionnaire()">
                                <i class="bi bi-arrow-right-circle me-2"></i><?= t('proceed_application') ?>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Divider -->
                    <hr class="my-4" style="border-top: 2px solid #dee2e6;">
                    
                    <!-- Navigation Link -->
                    <div class="text-center">
                        <a href="login.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i><?= t('back_to_login') ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../en/legal.html#terms-conditions" class="text-white-50 text-decoration-none"><?= t('terms_conditions') ?></a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../en/legal.html#privacy-policy" class="text-white-50 text-decoration-none"><?= t('privacy_policy') ?></a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../en/about.html#faqs" class="text-white-50 text-decoration-none"><?= t('help') ?></a></li>
            </ul>
            <p class="small mb-0"><?= t('copyright') ?></p>
        </div>
    </footer>
    
    <script>
        const accountTypes = <?= json_encode($account_types) ?>;
        <?php if ($selected_type && isset($account_types[$selected_type])): ?>
        document.addEventListener('DOMContentLoaded', () => {
            selectAccountType('<?= $selected_type ?>');
        });
        <?php endif; ?>
    </script>
    <script src="../js/account-types.js"></script>
    <script src="../js/floating-language-widget.js"></script>
</body>
</html>
