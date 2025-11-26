<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();

$customer_id = getCustomerId();
$account_id = $_GET['account_id'] ?? '';

if (!$account_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid account ID']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT * FROM accounts WHERE account_id = ? AND user_id = ?");
    $stmt->bind_param('ss', $account_id, $customer_id);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc();
    
    if (!$account) {
        echo json_encode(['success' => false, 'message' => 'Account not found']);
        exit;
    }
    
    echo json_encode(['success' => true, 'account' => $account]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error retrieving account details']);
}
?>
