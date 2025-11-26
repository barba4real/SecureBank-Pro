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
    $sql = "SELECT u.user_id, u.full_name, u.email, u.created_at, 
                   a.account_number, a.account_type, a.status, a.balance, a.account_id
            FROM users u 
            LEFT JOIN accounts a ON u.account_id = a.account_id 
            WHERE a.account_number IS NOT NULL
            ORDER BY u.created_at DESC";
    
    $result = $conn->query($sql);
    $accounts = [];
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $accounts[] = [
                'id' => $row['account_id'],
                'account_number' => $row['account_number'],
                'account_type' => $row['account_type'] ?: 'personal',
                'balance' => $row['balance'] ?: 0,
                'status' => $row['status'] ?: 'Active',
                'customer_name' => $row['full_name'],
                'customer_email' => $row['email'],
                'user_id' => $row['user_id'],
                'created_at' => $row['created_at']
            ];
        }
    } else {
        $sql = "SELECT user_id, full_name, email, created_at FROM users ORDER BY created_at DESC";
        $result = $conn->query($sql);
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $accounts[] = [
                    'id' => $row['user_id'],
                    'account_number' => 'N/A',
                    'account_type' => 'personal',
                    'balance' => 0,
                    'status' => 'Pending',
                    'customer_name' => $row['full_name'],
                    'customer_email' => $row['email'],
                    'user_id' => $row['user_id'],
                    'created_at' => $row['created_at']
                ];
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'accounts' => $accounts
    ]);

} catch (Exception $e) {
    error_log("Accounts API error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load accounts']);
}

$conn->close();
?>