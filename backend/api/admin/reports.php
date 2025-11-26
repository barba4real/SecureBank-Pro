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
    $reports = [];
    
    // Daily transaction summary
    $sql = "SELECT DATE(created_at) as date, 
                   COUNT(*) as transaction_count,
                   SUM(CASE WHEN type = 'Credit' THEN amount ELSE 0 END) as total_credits,
                   SUM(CASE WHEN type = 'Debit' THEN amount ELSE 0 END) as total_debits
            FROM transactions 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY DATE(created_at) 
            ORDER BY date DESC";
    
    $result = $conn->query($sql);
    $daily_transactions = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $daily_transactions[] = [
                'date' => $row['date'],
                'transaction_count' => $row['transaction_count'],
                'total_credits' => $row['total_credits'],
                'total_debits' => $row['total_debits']
            ];
        }
    }
    
    // Account status summary
    $sql = "SELECT status, COUNT(*) as count FROM accounts GROUP BY status";
    $result = $conn->query($sql);
    $account_status = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $account_status[] = [
                'status' => $row['status'],
                'count' => $row['count']
            ];
        }
    }
    
    // Monthly registration summary
    $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as registrations
            FROM users 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
            ORDER BY month DESC";
    
    $result = $conn->query($sql);
    $monthly_registrations = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $monthly_registrations[] = [
                'month' => $row['month'],
                'registrations' => $row['registrations']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'reports' => [
            'daily_transactions' => $daily_transactions,
            'account_status' => $account_status,
            'monthly_registrations' => $monthly_registrations
        ]
    ]);

} catch (Exception $e) {
    error_log("Reports API error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to generate reports']);
}

$conn->close();
?>