<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';
require_once '../includes/security_utils.php';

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

    // Get token statistics with single optimized query
    $stats = ['total' => 0, 'active' => 0, 'expired' => 0, 'used' => 0];
    
    $result = $conn->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'active' AND expires_at > NOW() THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN expires_at <= NOW() OR status = 'expired' THEN 1 ELSE 0 END) as expired,
        SUM(CASE WHEN status = 'used' OR current_usage >= max_usage THEN 1 ELSE 0 END) as used
        FROM transfer_tokens");
    
    if ($result) {
        $row = $result->fetch_assoc();
        $stats = [
            'total' => (int)$row['total'],
            'active' => (int)$row['active'], 
            'expired' => (int)$row['expired'],
            'used' => (int)$row['used']
        ];
    }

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
        // Sanitize output data
        foreach ($tokens as &$token) {
            $token['full_name'] = SecurityUtils::sanitizeOutput($token['full_name'] ?? '');
            $token['email'] = SecurityUtils::sanitizeOutput($token['email'] ?? '');
            $token['purpose'] = SecurityUtils::sanitizeOutput($token['purpose'] ?? '');
        }
    }

    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'tokens' => $tokens
    ]);

} catch (Exception $e) {
    SecurityUtils::logSecurityEvent('Token data retrieval failed', ['error' => $e->getMessage()]);
    echo json_encode([
        'success' => false,
        'error' => 'Unable to retrieve token data'
    ]);
}
?>