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
    $stats = [];
    
    // Total customers
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $stats['total_customers'] = $result ? $result->fetch_assoc()['count'] : 0;
    
    // Active accounts
    $result = $conn->query("SELECT COUNT(*) as count FROM accounts WHERE status = 'Active'");
    $stats['active_accounts'] = $result ? $result->fetch_assoc()['count'] : 0;
    
    // Pending reviews
    $result = $conn->query("SELECT COUNT(*) as count FROM accounts WHERE status = 'Pending'");
    $stats['pending_reviews'] = $result ? $result->fetch_assoc()['count'] : 0;
    
    // Total balance
    $result = $conn->query("SELECT COALESCE(SUM(balance), 0) as total FROM accounts");
    $stats['total_balance'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    // Recent transactions as activities
    $activities = [];
    $result = $conn->query("
        SELECT t.description, u.full_name as user_name, t.created_at, t.type
        FROM transactions t
        LEFT JOIN accounts a ON t.account_id = a.id
        LEFT JOIN users u ON a.user_id = u.id
        ORDER BY t.created_at DESC
        LIMIT 10
    ");
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $activities[] = [
                'description' => $row['description'] ?: 'Transaction processed',
                'user_name' => $row['user_name'] ?: 'System',
                'status' => 'success',
                'created_at' => $row['created_at']
            ];
        }
    }
    
    if (empty($activities)) {
        $activities[] = [
            'description' => 'Admin dashboard accessed',
            'user_name' => $_SESSION['admin_username'],
            'status' => 'success',
            'created_at' => date('Y-m-d H:i:s')
        ];
    }
    
    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'activities' => $activities
    ]);

} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load dashboard data']);
}

$conn->close();
?>