<?php
echo "<h2>Server Environment Check</h2>";

echo "<h3>PHP Version:</h3>";
echo "<p>Server: " . PHP_VERSION . "</p>";

echo "<h3>Required Extensions:</h3>";
$extensions = ['mysqli', 'session', 'json', 'mbstring'];
foreach ($extensions as $ext) {
    $status = extension_loaded($ext) ? '✓' : '❌';
    echo "<p>$status $ext</p>";
}

echo "<h3>File Permissions Check:</h3>";
$files = [
    'secured/en/login.php',
    'secured/en/translations.php',
    'backend/db_connect.php',
    'backend/security_manager.php',
    'backend/captcha_helper.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        $perms = substr(sprintf('%o', fileperms($file)), -4);
        echo "<p>✓ $file (permissions: $perms)</p>";
    } else {
        echo "<p>❌ $file (missing)</p>";
    }
}

echo "<h3>Error Reporting:</h3>";
echo "<p>Display Errors: " . (ini_get('display_errors') ? 'ON' : 'OFF') . "</p>";
echo "<p>Log Errors: " . (ini_get('log_errors') ? 'ON' : 'OFF') . "</p>";
echo "<p>Error Log: " . ini_get('error_log') . "</p>";

echo "<h3>Include Path Test:</h3>";
$test_includes = [
    '../../backend/db_connect.php',
    '../../backend/security_manager.php',
    '../../backend/captcha_helper.php',
    'translations.php'
];

foreach ($test_includes as $inc) {
    $full_path = __DIR__ . '/secured/en/' . $inc;
    if (file_exists($full_path)) {
        echo "<p>✓ $inc</p>";
    } else {
        echo "<p>❌ $inc (path: $full_path)</p>";
    }
}
?>