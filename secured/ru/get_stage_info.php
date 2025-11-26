<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();
header('Content-Type: application/json');

$stage = intval($_GET['stage'] ?? 1);

try {
    $stmt = $conn->prepare("SELECT * FROM token_stages WHERE stage_number = ?");
    $stmt->bind_param('i', $stage);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'stage' => $result
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Stage not found'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error'
    ]);
}
?>