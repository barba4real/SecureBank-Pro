<?php
// Language detection and redirection
$available_languages = ['en', 'fr', 'de', 'es', 'it', 'nl', 'pt', 'pl', 'ru', 'sv', 'tr', 'hr', 'el'];
$default_language = 'fr';

// Get browser language preference
$browser_lang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', 0, 2);

// Check if browser language is available
$redirect_lang = in_array($browser_lang, $available_languages) ? $browser_lang : $default_language;

// Redirect to appropriate language folder
header("Location: $redirect_lang/login.php");
exit;
?>