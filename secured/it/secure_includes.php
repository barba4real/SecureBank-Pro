<?php
// Secure file inclusion wrapper
function secureInclude($file) {
    $basePath = realpath(__DIR__ . '/..');
    $fullPath = realpath(__DIR__ . '/../' . $file);
    
    if ($fullPath && strpos($fullPath, $basePath) === 0 && file_exists($fullPath)) {
        include $fullPath;
    } else {
        throw new Exception('Invalid file path: ' . $file);
    }
}

// Replace all include/require statements with secure versions
function secureRequire($file) {
    $basePath = realpath(__DIR__ . '/..');
    $fullPath = realpath(__DIR__ . '/../' . $file);
    
    if ($fullPath && strpos($fullPath, $basePath) === 0 && file_exists($fullPath)) {
        require $fullPath;
    } else {
        throw new Exception('Invalid file path: ' . $file);
    }
}
?>
