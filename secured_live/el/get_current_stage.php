<?php
session_start();
require_once '../../backend/db_connect.php';

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['current_stage' => 1]);
    exit;
}

header('Content-Type: application/json');

$customer_id = $_SESSION['customer_id'];
$transaction_id = $_POST['transaction_id'] ?? '';

if (!$transaction_id) {
    echo json_encode(['current_stage' => 1]);
    exit;
}

// Get current token from database
$stmt = $conn->prepare("SELECT transfer_token FROM transfer_logs WHERE transaction_id = ? AND user_id = ?");
$stmt->bind_param('ss', $transaction_id, $customer_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if ($result) {
    $token = $result['transfer_token'];
    $current_stage = 1;
    
    // Determine stage from token prefix
    if (strpos($token, 'ZTKN') === 0) $current_stage = 2;
    elseif (strpos($token, 'ETKN') === 0) $current_stage = 3;
    elseif (strpos($token, 'ATKN') === 0) $current_stage = 4;
    
    echo json_encode(['current_stage' => $current_stage]);
} else {
    echo json_encode(['current_stage' => 1]);
}
?>