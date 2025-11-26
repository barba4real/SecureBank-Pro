<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';

// Check authentication
if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

header('Content-Type: application/json');

$customer_id = $_SESSION['customer_id'];
$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';

if (empty($current_password) || empty($new_password)) {
    echo json_encode(['success' => false, 'error' => 'All fields are required']);
    exit;
}

if (strlen($new_password) < 6) {
    echo json_encode(['success' => false, 'error' => 'Password must be at least 6 characters']);
    exit;
}

try {
    // Get current password
    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if (!$result) {
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }
    
    // Verify current password
    if (!password_verify($current_password, $result['password'])) {
        echo json_encode(['success' => false, 'error' => 'Current password is incorrect']);
        exit;
    }
    
    // Update password
    $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE user_id = ?");
    $stmt->bind_param('ss', $new_hashed_password, $customer_id);
    
    if ($stmt->execute()) {
        // Log activity
        $activity_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'password_changed', 'Password changed successfully', ?, NOW())");
        $activity_stmt->bind_param('ss', $customer_id, $_SERVER['REMOTE_ADDR']);
        $activity_stmt->execute();
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update password']);
    }
    
} catch (Exception $e) {
    error_log('Password change error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Password change failed']);
}
?>