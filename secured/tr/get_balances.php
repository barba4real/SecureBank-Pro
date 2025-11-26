<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

header('Content-Type: application/json');

checkCustomerAuth();

$customer_id = getCustomerId();

try {
    // Get all customer accounts
    $stmt = $conn->prepare("SELECT account_number, balance FROM accounts WHERE user_id = ? ORDER BY account_type, account_id");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $accounts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $total_balance = 0;
    $account_balances = [];
    
    foreach ($accounts as $account) {
        $balance = floatval($account['balance']);
        $total_balance += $balance;
        $last_four = substr($account['account_number'], -4);
        $account_balances[$last_four] = $balance;
    }
    
    echo json_encode([
        'success' => true,
        'total_balance' => $total_balance,
        'accounts' => $account_balances
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch balances'
    ]);
}
?>