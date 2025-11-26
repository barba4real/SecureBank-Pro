<?php
// Translation function
function t($key, $default = '') {
    global $translations;
    $lang = $_SESSION['language'] ?? 'en';
    return $translations[$lang][$key] ?? $default;
}

// Translation arrays
$translations = [
    'en' => [
        'welcome' => 'Welcome',
        'login' => 'Login',
        'register' => 'Register',
        'dashboard' => 'Dashboard',
        'account' => 'Account',
        'balance' => 'Balance',
        'transfer' => 'Transfer',
        'transactions' => 'Transactions',
        'settings' => 'Settings',
        'logout' => 'Logout',
        'personal_banking' => 'Personal Banking',
        'business_banking' => 'Business Banking',
        'about_us' => 'About Us',
        'contact' => 'Contact',
        'services' => 'Services',
        'home' => 'Home'
    ],
    'fr' => [
        'welcome' => 'Bienvenue',
        'login' => 'Connexion',
        'register' => 'S\'inscrire',
        'dashboard' => 'Tableau de bord',
        'account' => 'Compte',
        'balance' => 'Solde',
        'transfer' => 'Virement',
        'transactions' => 'Transactions',
        'settings' => 'Paramètres',
        'logout' => 'Déconnexion',
        'personal_banking' => 'Banque Personnelle',
        'business_banking' => 'Banque d\'Affaires',
        'about_us' => 'À Propos',
        'contact' => 'Contact',
        'services' => 'Services',
        'home' => 'Accueil'
    ]
];
?>