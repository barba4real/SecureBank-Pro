<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

if (!isSuperAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT a.account_id, a.account_number, a.iban, a.account_type, a.user_id, u.full_name 
                           FROM accounts a 
                           INNER JOIN users u ON a.user_id = u.user_id 
                           ORDER BY a.account_id 
                           LIMIT 50");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $accounts = [];
    while ($row = $result->fetch_assoc()) {
        $accounts[] = $row;
    }
    
    echo json_encode(['success' => true, 'accounts' => $accounts]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>