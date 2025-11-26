<?php
require_once __DIR__ . '/backend/db_connect.php';

$user_id = 'USRB7E6A176';

echo "=== FINDING PENDING ETKN TOKENS ===\n\n";

$stmt = $conn->prepare("SELECT transfer_token, transaction_id, status, beneficiary_iban FROM transfer_logs WHERE user_id = ? AND transfer_token LIKE 'ETKN%' AND status = 'pending'");
$stmt->bind_param('s', $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "ETKN Token: " . $row['transfer_token'] . "\n";
        echo "Transaction ID: " . $row['transaction_id'] . "\n";
        echo "IBAN: " . $row['beneficiary_iban'] . "\n";
        echo "Status: " . $row['status'] . "\n";
        echo "---\n";
    }
} else {
    echo "No pending ETKN tokens found\n";
    
    // Check all ETKN tokens regardless of status
    echo "\n=== ALL ETKN TOKENS ===\n";
    $stmt = $conn->prepare("SELECT transfer_token, transaction_id, status, beneficiary_iban FROM transfer_logs WHERE user_id = ? AND transfer_token LIKE 'ETKN%' ORDER BY created_at DESC");
    $stmt->bind_param('s', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        echo "ETKN Token: " . $row['transfer_token'] . "\n";
        echo "Transaction ID: " . $row['transaction_id'] . "\n";
        echo "IBAN: " . $row['beneficiary_iban'] . "\n";
        echo "Status: " . $row['status'] . "\n";
        echo "---\n";
    }
}
?>