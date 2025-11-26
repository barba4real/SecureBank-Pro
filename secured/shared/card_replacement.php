<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';

// Check authentication
if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

header('Content-Type: application/json');

$customer_id = $_SESSION['customer_id'];
$reason = $_POST['reason'] ?? '';
$address = $_POST['address'] ?? '';
$urgent = isset($_POST['urgent']) && $_POST['urgent'] === 'true';

if (empty($reason) || empty($address)) {
    echo json_encode(['success' => false, 'error' => 'All required fields must be filled']);
    exit;
}

try {
    // Create card replacement request
    $fee = $urgent ? 15.00 : 0.00;
    $delivery_type = $urgent ? 'urgent' : 'standard';
    $request_id = 'CR' . date('YmdHis') . rand(100, 999);
    
    $stmt = $conn->prepare("INSERT INTO card_replacement_requests (request_id, user_id, reason, delivery_address, delivery_type, fee, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
    $stmt->bind_param('sssssd', $request_id, $customer_id, $reason, $address, $delivery_type, $fee);
    
    if ($stmt->execute()) {
        // Log activity
        $activity_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'card_replacement_requested', ?, ?, NOW())");
        $description = "Card replacement requested - Reason: {$reason}, Request ID: {$request_id}";
        $activity_stmt->bind_param('sss', $customer_id, $description, $_SERVER['REMOTE_ADDR']);
        $activity_stmt->execute();
        
        echo json_encode(['success' => true, 'request_id' => $request_id]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to create replacement request']);
    }
    
} catch (Exception $e) {
    error_log('Card replacement error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Card replacement request failed']);
}
?>