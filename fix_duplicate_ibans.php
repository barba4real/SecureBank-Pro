<?php
require_once __DIR__ . '/backend/db_connect.php';

echo "=== FIXING DUPLICATE IBANS ===\n\n";

// Find and merge duplicate IBANs
$stmt = $conn->query("SELECT user_id, beneficiary_iban FROM transfer_logs ORDER BY created_at");
$rows = $stmt->fetch_all(MYSQLI_ASSOC);

$processed = [];
foreach ($rows as $row) {
    $normalized_iban = strtoupper(str_replace(' ', '', $row['beneficiary_iban']));
    $user_id = $row['user_id'];
    $key = $user_id . '|' . $normalized_iban;
    
    if (!isset($processed[$key])) {
        $processed[$key] = [];
    }
    $processed[$key][] = $row['beneficiary_iban'];
}

// Update all IBANs to normalized format
$update_stmt = $conn->prepare("UPDATE transfer_logs SET beneficiary_iban = ? WHERE beneficiary_iban = ?");
$updated_count = 0;

foreach ($processed as $key => $ibans) {
    list($user_id, $normalized_iban) = explode('|', $key);
    
    foreach ($ibans as $original_iban) {
        if ($original_iban !== $normalized_iban) {
            $update_stmt->bind_param('ss', $normalized_iban, $original_iban);
            $update_stmt->execute();
            $updated_count += $update_stmt->affected_rows;
            echo "Updated: $original_iban -> $normalized_iban\n";
        }
    }
}

// Update beneficiary_verification table
$stmt = $conn->prepare("UPDATE beneficiary_verification SET beneficiary_iban = ? WHERE beneficiary_iban = ?");
foreach ($processed as $key => $ibans) {
    list($user_id, $normalized_iban) = explode('|', $key);
    
    foreach ($ibans as $original_iban) {
        if ($original_iban !== $normalized_iban) {
            $stmt->bind_param('ss', $normalized_iban, $original_iban);
            $stmt->execute();
        }
    }
}

echo "\nTotal rows updated: $updated_count\n";
echo "IBAN normalization complete!\n";
?>