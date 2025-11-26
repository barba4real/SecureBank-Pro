<?php
// Simple Translation System for EurosBanks Console
require_once 'config.php';

class Translation {
    private static $translations = [];
    private static $loaded = false;
    
    private static function loadTranslations() {
        if (self::$loaded) return;
        
        $file = __DIR__ . '/lang/' . CURRENT_LANGUAGE . '.php';
        if (file_exists($file)) {
            self::$translations = include $file;
        }
        self::$loaded = true;
    }
    
    public static function get($key, $default = null) {
        self::loadTranslations();
        return self::$translations[$key] ?? $default ?? $key;
    }
}

// Helper function for easy translation
function __($key, $default = null) {
    return Translation::get($key, $default);
}
?>