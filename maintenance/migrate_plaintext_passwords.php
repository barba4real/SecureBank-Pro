<?php
// Migration script: re-hash any non-bcrypt (likely plaintext) passwords.
// Usage (CLI): php migrate_plaintext_passwords.php
// PRE-REQ: Run a full database backup first.

require_once __DIR__ . '/../backend/db_connect.php';

if (php_sapi_name() !== 'cli') {
    echo "Run this script from the command line only.\n";
    exit(1);
}

$updated = 0; $skipped = 0; $errors = 0;

try {
    $result = $conn->query("SELECT user_id, password_hash FROM users");
    while ($row = $result->fetch_assoc()) {
        $uid = $row['user_id'];
        $stored = $row['password_hash'];
        if (strpos($stored, '$2y$') === 0 && strlen($stored) >= 55) { // looks like bcrypt
            $skipped++; continue;
        }
        // Treat as plaintext and re-hash
        $newHash = password_hash($stored, PASSWORD_BCRYPT, ['cost' => 12]);
        if (!$newHash) { $errors++; continue; }
        $stmt = $conn->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
        if (!$stmt) { $errors++; continue; }
        $stmt->bind_param('ss', $newHash, $uid);
        if ($stmt->execute()) { $updated++; } else { $errors++; }
        $stmt->close();
    }
    echo "Migration complete. Updated: $updated, Skipped(bcrypt): $skipped, Errors: $errors\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

$conn->close();
