<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

try {
    // Create transfer_tokens table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS transfer_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        token VARCHAR(20) UNIQUE NOT NULL,
        user_id VARCHAR(50) NOT NULL,
        max_amount DECIMAL(15,2) NOT NULL,
        max_usage INT DEFAULT 1,
        current_usage INT DEFAULT 0,
        valid_hours INT DEFAULT 24,
        purpose TEXT,
        status ENUM('active', 'expired', 'used', 'cancelled') DEFAULT 'active',
        created_by VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NOT NULL,
        last_used_at TIMESTAMP NULL
    )");

    // Get token statistics
    $stats = ['total' => 0, 'active' => 0, 'expired' => 0, 'used' => 0];
    
    $result = $conn->query("SELECT COUNT(*) as total FROM transfer_tokens");
    $stats['total'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as active FROM transfer_tokens WHERE status = 'active' AND expires_at > NOW()");
    $stats['active'] = $result ? $result->fetch_assoc()['active'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as expired FROM transfer_tokens WHERE expires_at <= NOW() OR status = 'expired'");
    $stats['expired'] = $result ? $result->fetch_assoc()['expired'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as used FROM transfer_tokens WHERE status = 'used' OR current_usage >= max_usage");
    $stats['used'] = $result ? $result->fetch_assoc()['used'] : 0;

    // Get recent tokens with user details
    $tokens = [];
    $result = $conn->query("SELECT tt.*, u.full_name, u.email,
                           CASE 
                               WHEN tt.expires_at <= NOW() THEN 'expired'
                               WHEN tt.current_usage >= tt.max_usage THEN 'used'
                               WHEN tt.status = 'cancelled' THEN 'cancelled'
                               ELSE 'active'
                           END as actual_status
                           FROM transfer_tokens tt 
                           LEFT JOIN users u ON tt.user_id = u.user_id 
                           ORDER BY tt.created_at DESC LIMIT 50");
    
    if ($result) {
        $tokens = $result->fetch_all(MYSQLI_ASSOC);
    }

    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'tokens' => $tokens
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>