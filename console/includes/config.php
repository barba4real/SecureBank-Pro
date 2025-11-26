<?php
// Configuration for EurosBanks Console
define('DEBUG_MODE', false); // Set to true for development
define('LOG_ERRORS', true);
define('DEFAULT_LANGUAGE', 'en');

// Auto-detect language from URL
$current_lang = 'en';
if (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/fr/') !== false) {
    $current_lang = 'fr';
}
define('CURRENT_LANGUAGE', $current_lang);
?>