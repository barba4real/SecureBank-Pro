<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();
header('Content-Type: application/json');

$customer_id = getCustomerId();
$reason = $_POST['reason'] ?? '';
$address = $_POST['address'] ?? '';
$urgent = $_POST['urgent'] === 'true';

if (!$reason || !$address) {
    echo json_encode(['success' => false, 'error' => 'All fields are required']);
    exit;
}

try {
    // Create card replacement request
    $request_id = 'CR' . strtoupper(substr(uniqid(), -8));
    $fee = $urgent ? 15.00 : 0.00;
    $delivery_days = $urgent ? 1 : 5;
    
    $conn->query("CREATE TABLE IF NOT EXISTS card_replacement_requests (
        request_id VARCHAR(20) PRIMARY KEY,
        user_id VARCHAR(50) NOT NULL,
        reason VARCHAR(50) NOT NULL,
        delivery_address TEXT NOT NULL,
        urgent_delivery BOOLEAN DEFAULT FALSE,
        fee DECIMAL(10,2) DEFAULT 0.00,
        status ENUM('pending', 'approved', 'processing', 'shipped', 'delivered') DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    $stmt = $conn->prepare("INSERT INTO card_replacement_requests (request_id, user_id, reason, delivery_address, urgent_delivery, fee) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('ssssid', $request_id, $customer_id, $reason, $address, $urgent, $fee);
    $stmt->execute();
    
    // Block current card for all replacement requests
    $stmt = $conn->prepare("UPDATE cards SET status = 'blocked' WHERE user_id = ? AND is_primary = 1");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    
    // Update card settings to disable all functions
    $stmt = $conn->prepare("UPDATE card_settings SET atm_enabled = 0, pos_enabled = 0, online_enabled = 0, contactless_enabled = 0 WHERE user_id = ?");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Card replacement requested successfully',
        'request_id' => $request_id,
        'delivery_days' => $delivery_days,
        'fee' => $fee
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Card replacement request failed']);
}
?>