<?php
http_response_code(404);

// Detect user's preferred language
$lang = 'en'; // default
if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
    $accepted = $_SERVER['HTTP_ACCEPT_LANGUAGE'];
    if (strpos($accepted, 'fr') !== false) $lang = 'fr';
    elseif (strpos($accepted, 'de') !== false) $lang = 'de';
    elseif (strpos($accepted, 'es') !== false) $lang = 'es';
    elseif (strpos($accepted, 'it') !== false) $lang = 'it';
    elseif (strpos($accepted, 'nl') !== false) $lang = 'nl';
    elseif (strpos($accepted, 'pl') !== false) $lang = 'pl';
    elseif (strpos($accepted, 'pt') !== false) $lang = 'pt';
    elseif (strpos($accepted, 'ru') !== false) $lang = 'ru';
    elseif (strpos($accepted, 'tr') !== false) $lang = 'tr';
    elseif (strpos($accepted, 'el') !== false) $lang = 'el';
    elseif (strpos($accepted, 'sv') !== false) $lang = 'sv';
    elseif (strpos($accepted, 'hr') !== false) $lang = 'hr';
}

// Check if language 404 page exists, fallback to English
$file = __DIR__ . "/$lang/404.html";
if (!file_exists($file)) {
    $file = __DIR__ . "/en/404.html";
}

include $file;
?>