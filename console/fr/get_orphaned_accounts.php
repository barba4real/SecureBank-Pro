<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

if (!isSuperAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Non autorisé']);
    exit;
}

try {
    // First check if accounts table has account_name column
    $columns_result = $conn->query("SHOW COLUMNS FROM accounts LIKE 'account_name'");
    $has_account_name = $columns_result->num_rows > 0;
    
    if ($has_account_name) {
        $stmt = $conn->prepare("SELECT a.account_id, a.account_number, a.iban, a.account_type, a.user_id, COALESCE(a.account_name, '') as account_name 
                               FROM accounts a 
                               LEFT JOIN users u ON a.user_id = u.user_id 
                               WHERE u.user_id IS NULL 
                               ORDER BY a.account_id");
    } else {
        $stmt = $conn->prepare("SELECT a.account_id, a.account_number, a.iban, a.account_type, a.user_id, '' as account_name 
                               FROM accounts a 
                               LEFT JOIN users u ON a.user_id = u.user_id 
                               WHERE u.user_id IS NULL 
                               ORDER by a.account_id");
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $accounts = [];
    while ($row = $result->fetch_assoc()) {
        $accounts[] = $row;
    }
    
    echo json_encode(['success' => true, 'accounts' => $accounts, 'debug' => ['count' => count($accounts), 'has_account_name' => $has_account_name]]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>