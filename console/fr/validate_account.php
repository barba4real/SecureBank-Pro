<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

if (!isset($_POST['account_number'])) {
    echo json_encode(['exists' => false]);
    exit;
}

$account_number = trim($_POST['account_number']);

// Handle special bank reserves account for payment reversals
if ($account_number === 'BANK_RESERVES') {
    echo json_encode([
        'exists' => true,
        'account_holder' => 'Réserves de Liquidité Bancaire',
        'balance' => 'N/A'
    ]);
    exit;
}

try {
    // Check accounts table first
    $stmt = $conn->prepare("SELECT a.account_id, a.balance, u.full_name FROM accounts a JOIN users u ON a.user_id = u.user_id WHERE a.account_number = ? OR (a.account_id = ? AND a.account_id != '') OR a.user_id = ? OR u.email = ? LIMIT 1");
    $stmt->bind_param('ssss', $account_number, $account_number, $account_number, $account_number);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($account = $result->fetch_assoc()) {
        echo json_encode([
            'exists' => true,
            'account_holder' => $account['full_name'],
            'balance' => number_format($account['balance'], 2)
        ]);
    } else {
        echo json_encode(['exists' => false]);
    }
} catch (Exception $e) {
    echo json_encode(['exists' => false, 'error' => 'Database error']);
}
?>