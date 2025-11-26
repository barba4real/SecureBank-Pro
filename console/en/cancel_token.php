<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';
require_once '../includes/security_utils.php';

header('Content-Type: application/json');

if ($_POST && isset($_POST['token'])) {
    try {
        $token = SecurityUtils::sanitizeInput($_POST['token']);
        if (empty($token)) {
            throw new Exception('Invalid token parameter');
        }
        
        // Update token status to cancelled using prepared statement
        $stmt = $conn->prepare("UPDATE transfer_tokens SET status = 'cancelled' WHERE token = ? AND status != 'cancelled'");
        $stmt->bind_param('s', $token);
        $result = $stmt->execute();
        
        if ($result && $conn->affected_rows > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Token cancelled successfully'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Token not found or already inactive'
            ]);
        }
        
    } catch (Exception $e) {
        SecurityUtils::logSecurityEvent('Token cancellation failed', ['error' => $e->getMessage(), 'token' => $_POST['token'] ?? 'unknown']);
        echo json_encode([
            'success' => false,
            'error' => 'Unable to cancel token'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Token parameter required'
    ]);
}
?>