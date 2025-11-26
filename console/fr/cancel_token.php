<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

if ($_POST && isset($_POST['token'])) {
    try {
        $token = $conn->real_escape_string($_POST['token']);
        
        // Update token status to cancelled (allow cancelling any non-cancelled token)
        $result = $conn->query("UPDATE transfer_tokens SET status = 'cancelled' WHERE token = '$token' AND status != 'cancelled'");
        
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
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Token parameter required'
    ]);
}
?>