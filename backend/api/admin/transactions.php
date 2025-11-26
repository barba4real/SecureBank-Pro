<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    require_once '../../db_connect.php';
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

try {
    $sql = "SELECT t.transaction_id, t.type, t.amount, t.description, t.created_at,
                   a.account_number, u.full_name
            FROM transactions t
            LEFT JOIN accounts a ON t.account_id = a.id
            LEFT JOIN users u ON a.user_id = u.id
            ORDER BY t.created_at DESC
            LIMIT 100";
    
    $result = $conn->query($sql);
    $transactions = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $transactions[] = [
                'transaction_id' => $row['transaction_id'],
                'type' => $row['type'],
                'amount' => $row['amount'],
                'description' => $row['description'],
                'account_number' => $row['account_number'],
                'customer_name' => $row['full_name'],
                'created_at' => $row['created_at']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'transactions' => $transactions
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to load transactions']);
}

$conn->close();
?>