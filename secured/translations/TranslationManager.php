<?php
class TranslationManager {
    private static $translations = [];
    private static $currentLang = 'en';
    
    public static function setLanguage($lang) {
        self::$currentLang = $lang;
        if (!isset(self::$translations[$lang])) {
            self::loadLanguage($lang);
        }
    }
    
    private static function loadLanguage($lang) {
        $file = __DIR__ . "/lang/{$lang}.php";
        if (file_exists($file)) {
            self::$translations[$lang] = include $file;
        } else {
            self::$translations[$lang] = include __DIR__ . "/lang/en.php";
        }
    }
    
    public static function t($key) {
        $lang = self::$currentLang;
        return self::$translations[$lang][$key] ?? $key;
    }
}

function t($key) {
    return TranslationManager::t($key);
}
?>