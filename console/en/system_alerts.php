<?php
require_once 'simple_auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

try {
    // Create alerts table if not exists
    $conn->query("CREATE TABLE IF NOT EXISTS system_alerts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        alert_type ENUM('critical', 'warning', 'info') NOT NULL,
        title VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        source VARCHAR(100),
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_created_read (created_at, is_read)
    )");
    
    $alerts = [];
    
    // Check for system issues and generate alerts
    
    // 1. High pending transaction count
    $result = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE status = 'pending'");
    $pending_count = $result ? $result->fetch_assoc()['count'] : 0;
    
    if ($pending_count > 20) {
        $alerts[] = [
            'type' => 'warning',
            'title' => 'High Pending Transaction Volume',
            'message' => "{$pending_count} transactions are currently pending approval",
            'source' => 'Transaction Monitor',
            'action' => 'Review pending transactions',
            'priority' => 2
        ];
    }
    
    // 2. Failed transactions in last hour
    $result = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE status = 'failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    $failed_count = $result ? $result->fetch_assoc()['count'] : 0;
    
    if ($failed_count > 5) {
        $alerts[] = [
            'type' => 'critical',
            'title' => 'Multiple Transaction Failures',
            'message' => "{$failed_count} transactions have failed in the last hour",
            'source' => 'Transaction Monitor',
            'action' => 'Investigate system issues',
            'priority' => 1
        ];
    }
    
    // 3. Stuck transactions (pending > 24 hours)
    $result = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE status = 'pending' AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    $stuck_count = $result ? $result->fetch_assoc()['count'] : 0;
    
    if ($stuck_count > 0) {
        $alerts[] = [
            'type' => 'warning',
            'title' => 'Stuck Transactions Detected',
            'message' => "{$stuck_count} transactions have been pending for over 24 hours",
            'source' => 'Transaction Monitor',
            'action' => 'Review and process manually',
            'priority' => 2
        ];
    }
    
    // 4. Expired active tokens
    $result = $conn->query("SELECT COUNT(*) as count FROM transfer_tokens WHERE status = 'active' AND expires_at < NOW()");
    if ($result) {
        $expired_count = $result->fetch_assoc()['count'];
        if ($expired_count > 0) {
            $alerts[] = [
                'type' => 'info',
                'title' => 'Token Cleanup Required',
                'message' => "{$expired_count} expired tokens need status update",
                'source' => 'Token System',
                'action' => 'Run token cleanup',
                'priority' => 3
            ];
        }
    }
    
    // 5. Large transactions requiring attention
    $result = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE amount >= 50000 AND status = 'pending' AND created_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)");
    $large_count = $result ? $result->fetch_assoc()['count'] : 0;
    
    if ($large_count > 0) {
        $alerts[] = [
            'type' => 'warning',
            'title' => 'Large Transactions Pending',
            'message' => "{$large_count} high-value transactions (≥€50,000) require review",
            'source' => 'Risk Monitor',
            'action' => 'Review in Live Transfer Flags',
            'priority' => 2
        ];
    }
    
    // Sort alerts by priority
    usort($alerts, function($a, $b) {
        return $a['priority'] - $b['priority'];
    });
    
    echo json_encode([
        'success' => true,
        'alerts' => array_slice($alerts, 0, 5), // Limit to 5 most important
        'total_count' => count($alerts),
        'critical_count' => count(array_filter($alerts, function($a) { return $a['type'] === 'critical'; })),
        'warning_count' => count(array_filter($alerts, function($a) { return $a['type'] === 'warning'; }))
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'alerts' => [],
        'total_count' => 0
    ]);
}
?>