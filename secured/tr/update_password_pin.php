<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $customer_id = getCustomerId();
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $current_pin = $_POST['current_pin'] ?? '';
    $new_pin = $_POST['new_pin'] ?? '';
    
    try {
        $conn->begin_transaction();
        
        // Verify current password
        $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
        $stmt->bind_param('s', $customer_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if (!$user || !password_verify($current_password, $user['password'])) {
            throw new Exception('Current password is incorrect');
        }
        
        // Verify current PIN
        $stmt = $conn->prepare("SELECT pin_hash FROM user_pins WHERE user_id = ?");
        $stmt->bind_param('s', $customer_id);
        $stmt->execute();
        $pin_data = $stmt->get_result()->fetch_assoc();
        
        if (!$pin_data || !password_verify($current_pin, $pin_data['pin_hash'])) {
            throw new Exception('Current PIN is incorrect');
        }
        
        // Update password
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $stmt->bind_param('ss', $new_password_hash, $customer_id);
        $stmt->execute();
        
        // Update PIN
        $new_pin_hash = password_hash($new_pin, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE user_pins SET pin_hash = ?, updated_at = NOW() WHERE user_id = ?");
        $stmt->bind_param('ss', $new_pin_hash, $customer_id);
        $stmt->execute();
        
        $conn->commit();
        echo json_encode(['success' => true]);
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
?>