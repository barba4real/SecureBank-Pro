<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

if ($_POST && isset($_POST['token'])) {
    try {
        $token = $conn->real_escape_string($_POST['token']);
        
        // Delete token from database
        $result = $conn->query("DELETE FROM transfer_tokens WHERE token = '$token'");
        
        if ($result && $conn->affected_rows > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Token deleted successfully'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Token not found'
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