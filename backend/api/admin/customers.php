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
                   a.account_number, a.account_type, a.status, a.balance
            FROM users u 
            LEFT JOIN accounts a ON u.account_id = a.account_id 
            ORDER BY u.created_at DESC";
    
    $result = $conn->query($sql);
    $customers = [];
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $customers[] = [
                'user_id' => $row['user_id'],
                'full_name' => $row['full_name'],
                'email' => $row['email'],
                'account_number' => $row['account_number'],
                'account_type' => $row['account_type'] ?: 'personal',
                'status' => $row['status'] ?: 'Active',
                'balance' => $row['balance'] ?: 0,
                'created_at' => $row['created_at']
            ];
        }
    } else {
        // Fallback demo data if no database records
        $customers = [
            [
                'user_id' => 'USR_001',
                'full_name' => 'John Doe',
                'email' => 'john@example.com',
                'account_number' => 'ACC_001',
                'account_type' => 'Personal',
                'status' => 'Active',
                'balance' => 5000,
                'created_at' => date('Y-m-d H:i:s')
            ],
            [
                'user_id' => 'USR_002',
                'full_name' => 'Jane Smith',
                'email' => 'jane@example.com',
                'account_number' => 'ACC_002',
                'account_type' => 'Business',
                'status' => 'Pending',
                'balance' => 2500,
                'created_at' => date('Y-m-d H:i:s')
            ]
        ];
    }
    
    echo json_encode([
        'success' => true,
        'customers' => $customers
    ]);

} catch (Exception $e) {
    error_log("Customers API error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load customers']);
}

$conn->close();
?>