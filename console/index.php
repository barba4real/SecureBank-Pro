<?php
// Detect browser language and redirect
$browser_lang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', 0, 2);
$lang = ($browser_lang === 'en') ? 'en' : 'fr';

// Redirect to language-specific login
header('Location: ' . $lang . '/login.php');
exit;
?>