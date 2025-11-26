<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';
require_once '../includes/security_utils.php';

header('Content-Type: application/json');

if (isset($_GET['token'])) {
    try {
        $token = SecurityUtils::sanitizeInput($_GET['token']);
        if (empty($token)) {
            throw new Exception('Invalid token parameter');
        }
        
        $stmt = $conn->prepare("SELECT tt.*, u.full_name, u.email,
                               CASE 
                                   WHEN tt.expires_at <= NOW() THEN 'expired'
                                   WHEN tt.current_usage >= tt.max_usage THEN 'used'
                                   WHEN tt.status = 'cancelled' THEN 'cancelled'
                                   ELSE 'active'
                               END as actual_status
                               FROM transfer_tokens tt 
                               LEFT JOIN users u ON tt.user_id = u.user_id 
                               WHERE tt.token = ?");
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $token_data = $result->fetch_assoc();
            // Sanitize output data
            $token_data['full_name'] = SecurityUtils::sanitizeOutput($token_data['full_name'] ?? '');
            $token_data['email'] = SecurityUtils::sanitizeOutput($token_data['email'] ?? '');
            $token_data['purpose'] = SecurityUtils::sanitizeOutput($token_data['purpose'] ?? '');
            
            echo json_encode([
                'success' => true,
                'token' => $token_data
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Jeton introuvable'
            ]);
        }
        
    } catch (Exception $e) {
        SecurityUtils::logSecurityEvent('Token details retrieval failed', ['error' => $e->getMessage(), 'token' => $_GET['token'] ?? 'unknown']);
        echo json_encode([
            'success' => false,
            'error' => 'Impossible de récupérer les détails du jeton'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Paramètre jeton requis'
    ]);
}
?>