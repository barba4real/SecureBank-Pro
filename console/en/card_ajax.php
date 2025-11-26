<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

// Clean output buffer and set JSON header
while (ob_get_level()) ob_end_clean();
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'enable_card':
            $card_id = intval($_POST['card_id'] ?? 0);
            
            if ($card_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                exit;
            }
            
            $stmt = $conn->prepare("UPDATE card_info SET card_status = 'active' WHERE id = ?");
            $stmt->bind_param('i', $card_id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Card enabled successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to enable card']);
            }
            exit;
            
        case 'disable_card':
            $card_id = intval($_POST['card_id'] ?? 0);
            
            if ($card_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                exit;
            }
            
            $stmt = $conn->prepare("UPDATE card_info SET card_status = 'blocked' WHERE id = ?");
            $stmt->bind_param('i', $card_id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Card disabled successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to disable card']);
            }
            exit;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
            exit;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    exit;
}

// Ensure we always output valid JSON
if (!headers_sent()) {
    echo json_encode(['success' => false, 'message' => 'Unknown error occurred']);
}
exit;
?>