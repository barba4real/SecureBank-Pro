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

try {
    $stmt = $conn->prepare("SELECT a.account_id, a.balance, u.user_id, u.full_name FROM accounts a JOIN users u ON a.user_id = u.user_id WHERE a.account_number = ? OR (a.account_id = ? AND a.account_id != '') OR u.user_id = ? OR u.email = ? OR u.full_name LIKE ? OR a.iban = ? LIMIT 1");
    $name_search = '%' . $account_number . '%';
    $stmt->bind_param('ssssss', $account_number, $account_number, $account_number, $account_number, $name_search, $account_number);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($account = $result->fetch_assoc()) {
        echo json_encode([
            'exists' => true,
            'user_id' => $account['user_id'],
            'account_holder' => $account['full_name'],
            'balance' => number_format($account['balance'], 2),
            'monthly_income' => '',
            'employment_status' => '',
            'credit_score' => ''
        ]);
    } else {
        echo json_encode(['exists' => false]);
    }
} catch (Exception $e) {
    echo json_encode(['exists' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>