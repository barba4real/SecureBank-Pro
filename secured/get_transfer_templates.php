<?php
session_start();
require_once '../backend/db_connect.php';
require_once '../backend/security.php';

$lang = $_GET['lang'] ?? 'en';
require_once $lang . '/auth.php';

checkCustomerAuth();

$customer_id = getCustomerId();
$response = ['success' => false, 'templates' => []];

try {
    $stmt = $conn->prepare("SELECT * FROM transfer_templates WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $templates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $response = ['success' => true, 'templates' => $templates];
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Get templates error: ' . $e->getMessage());
}

header('Content-Type: application/json');
echo json_encode($response);
?>