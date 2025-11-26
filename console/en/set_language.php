<?php
session_start();
$lang = $_GET['lang'] ?? 'en';

if (in_array($lang, ['en', 'fr'])) {
    $_SESSION['language'] = $lang;
    
    // Get current page name
    $currentPage = basename($_SERVER['HTTP_REFERER'] ?? 'dashboard.php');
    
    // Redirect to the same page in the selected language
    $redirectUrl = '../' . $lang . '/' . $currentPage;
    header('Location: ' . $redirectUrl);
    exit();
} else {
    header('Location: dashboard.php');
    exit();
}
?>