<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    require_once '../../db_connect.php';
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || empty($data['user_id']) || empty($data['status'])) {
    echo json_encode(['success' => false, 'message' => 'User ID and status required']);
    exit;
}

$userId = $data['user_id'];
$status = $data['status'];

$allowedStatuses = ['Active', 'Pending', 'Suspended', 'Inactive'];
if (!in_array($status, $allowedStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    $stmt = $conn->prepare("UPDATE accounts a 
                           JOIN users u ON a.user_id = u.id 
                           SET a.status = ? 
                           WHERE u.user_id = ?");
    $stmt->bind_param("ss", $status, $userId);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found or no changes made']);
    }
    
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Update failed']);
}

$conn->close();
?>