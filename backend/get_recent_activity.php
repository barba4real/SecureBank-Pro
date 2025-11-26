<?php
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$activities = [];

try {
    // Create login_attempts table if not exists
    $conn->query("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(50),
        email VARCHAR(100),
        ip_address VARCHAR(45),
        user_agent TEXT,
        success BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Get recent transfers
    $stmt = $conn->prepare("
        SELECT 'transfer' as type, amount, created_at, 
               CONCAT('Transfer to ', COALESCE(recipient_name, 'Unknown')) as description,
               u.full_name as account_name
        FROM transactions t
        LEFT JOIN users u ON t.user_id = u.user_id
        WHERE t.user_id = ? AND t.transaction_type = 'transfer'
        ORDER BY t.created_at DESC LIMIT 5
    ");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $transfers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Get recent transactions
    $stmt = $conn->prepare("
        SELECT 'transaction' as type, amount, created_at,
               COALESCE(description, transaction_type) as description,
               u.full_name as account_name
        FROM transactions t
        LEFT JOIN users u ON t.user_id = u.user_id
        WHERE t.user_id = ? AND t.transaction_type != 'transfer'
        ORDER BY t.created_at DESC LIMIT 5
    ");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Get recent login attempts
    $stmt = $conn->prepare("
        SELECT 'login' as type, 0 as amount, created_at,
               CASE WHEN success = 1 THEN 'Successful login' ELSE 'Failed login attempt' END as description,
               u.full_name as account_name
        FROM login_attempts la
        LEFT JOIN users u ON la.user_id = u.user_id
        WHERE la.user_id = ?
        ORDER BY la.created_at DESC LIMIT 3
    ");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $logins = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Combine and sort by time
    $all_activities = array_merge($transfers, $transactions, $logins);
    usort($all_activities, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });

    // Format activities
    foreach (array_slice($all_activities, 0, 10) as $activity) {
        $time_diff = time() - strtotime($activity['created_at']);
        if ($time_diff < 60) {
            $time = $time_diff . 's ago';
        } elseif ($time_diff < 3600) {
            $time = floor($time_diff / 60) . 'm ago';
        } elseif ($time_diff < 86400) {
            $time = floor($time_diff / 3600) . 'h ago';
        } else {
            $time = date('M j', strtotime($activity['created_at']));
        }

        $icon = 'bi bi-circle-fill';
        $amount_class = '';
        $amount = '-';

        if ($activity['type'] === 'transfer') {
            $icon = 'bi bi-arrow-left-right';
            $amount = '-€' . number_format($activity['amount'], 2);
            $amount_class = 'text-danger fw-semibold';
        } elseif ($activity['type'] === 'transaction') {
            $icon = 'bi bi-credit-card';
            if ($activity['amount'] > 0) {
                $amount = '+€' . number_format($activity['amount'], 2);
                $amount_class = 'text-success fw-semibold';
            } else {
                $amount = '-€' . number_format(abs($activity['amount']), 2);
                $amount_class = 'text-danger fw-semibold';
            }
        } elseif ($activity['type'] === 'login') {
            $icon = strpos($activity['description'], 'Successful') !== false ? 'bi bi-shield-check' : 'bi bi-shield-x';
        }

        $activities[] = [
            'time' => $time,
            'description' => $activity['description'],
            'account_name' => $activity['account_name'] ?: 'Unknown',
            'amount' => $amount,
            'icon' => $icon,
            'amount_class' => $amount_class
        ];
    }

    echo json_encode(['success' => true, 'activities' => $activities]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>