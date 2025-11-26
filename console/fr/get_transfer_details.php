<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

$transfer_id = $_GET['transfer_id'] ?? '';

if (empty($transfer_id)) {
    echo json_encode(['success' => false, 'error' => 'Transfer ID required']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT * FROM fund_transfers WHERE transfer_id = ?");
    $stmt->bind_param('s', $transfer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($transfer = $result->fetch_assoc()) {
        echo json_encode([
            'success' => true,
            'transfer' => $transfer
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Transfer not found']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Failed to load transfer details']);
}
?>