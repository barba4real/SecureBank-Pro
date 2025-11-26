<?php
$lang = $_GET['lang'] ?? 'en';
require_once $lang . '/auth.php';
require_once '../backend/db_connect.php';
checkCustomerAuth();

$request_id = $_GET['request_id'] ?? 0;
$customer_id = getCustomerId();

if ($request_id) {
    $stmt = $conn->prepare("SELECT tt.halt_stages FROM transfer_requests tr 
                           JOIN transfer_tokens tt ON tr.user_id = tt.user_id 
                           WHERE tr.request_id = ? AND tr.user_id = ? 
                           ORDER BY tt.created_at DESC LIMIT 1");
    $stmt->bind_param('is', $request_id, $customer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    header('Content-Type: application/json');
    echo json_encode(['halt_stages' => $result['halt_stages'] ?? '30,55,85,98']);
} else {
    header('Content-Type: application/json');
    echo json_encode(['halt_stages' => '30,55,85,98']);
}
?>