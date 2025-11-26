<?php
require_once 'simple_auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    if ($time < 60) return $time . 's ago';
    if ($time < 3600) return floor($time/60) . 'm ago';
    return floor($time/3600) . 'h ago';
}

function flagTransfer($transfer) {
    $amount = floatval($transfer['amount']);
    $priority = 'low';
    $color = 'success';
    $message = 'Normal Transfer';
    
    // High Priority Flags
    if ($amount >= 50000) {
        $priority = 'high';
        $color = 'danger';
        $message = 'Large Amount Alert';
    } elseif ($transfer['status'] === 'failed') {
        $priority = 'high';
        $color = 'danger';
        $message = 'Failed Transfer';
    } elseif (strpos($transfer['to_account'], 'UNKNOWN') !== false) {
        $priority = 'high';
        $color = 'danger';
        $message = 'Unverified Recipient';
    }
    // Medium Priority Flags
    elseif ($amount >= 10000) {
        $priority = 'medium';
        $color = 'warning';
        $message = 'High Value Transfer';
    } elseif ($transfer['status'] === 'pending' && strtotime($transfer['created_at']) < strtotime('-1 hour')) {
        $priority = 'medium';
        $color = 'warning';
        $message = 'Delayed Processing';
    } elseif (date('H', strtotime($transfer['created_at'])) < 6 || date('H', strtotime($transfer['created_at'])) > 22) {
        $priority = 'medium';
        $color = 'warning';
        $message = 'Off-Hours Transfer';
    }
    
    return [
        'flag_priority' => $priority,
        'flag_color' => $color,
        'flag_message' => $message
    ];
}

try {
    // Get transfers from last 30 minutes
    $query = "SELECT t.*, u.full_name, u.email,
              CASE 
                  WHEN t.transaction_type = 'transfer' THEN 'WIRE_TRANSFER'
                  WHEN t.transaction_type = 'deposit' THEN 'DEPOSIT'
                  WHEN t.transaction_type = 'withdrawal' THEN 'WITHDRAWAL'
                  ELSE 'OTHER'
              END as transfer_type,
              CONCAT('****', RIGHT(COALESCE(t.from_account, u.user_id), 4)) as from_account,
              CONCAT('****', RIGHT(COALESCE(t.to_account, 'EXTERNAL'), 4)) as to_account
              FROM transactions t 
              LEFT JOIN users u ON t.user_id = u.user_id 
              WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
              ORDER BY t.created_at DESC 
              LIMIT 20";
    
    $result = $conn->query($query);
    $transfers = [];
    $summary = ['high_priority' => 0, 'medium_priority' => 0, 'low_priority' => 0];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $flagData = flagTransfer($row);
            $transfer = array_merge($row, $flagData);
            $transfer['time_ago'] = timeAgo($transfer['created_at']);
            
            // Count priorities
            $summary[$flagData['flag_priority'] . '_priority']++;
            
            $transfers[] = $transfer;
        }
    }
    
    echo json_encode([
        'success' => true,
        'transfers' => $transfers,
        'summary' => $summary,
        'last_update' => date('H:i:s')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'transfers' => [],
        'summary' => ['high_priority' => 0, 'medium_priority' => 0, 'low_priority' => 0]
    ]);
}
?>