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
$current_pin = $_POST['current_pin'] ?? '';
$new_pin = $_POST['new_pin'] ?? '';
$pin_type = $_POST['type'] ?? 'transfer';

if (strlen($current_pin) !== 4 || !ctype_digit($current_pin) || strlen($new_pin) !== 4 || !ctype_digit($new_pin)) {
    echo json_encode(['success' => false, 'error' => 'Invalid PIN format']);
    exit;
}

if ($new_pin === '1234') {
    echo json_encode(['success' => false, 'error' => 'PIN cannot be 1234']);
    exit;
}

try {
    $pin_column = $pin_type === 'card' ? 'card_pin' : 'transfer_pin';
    
    // Get current PIN
    $stmt = $conn->prepare("SELECT transfer_pin, card_pin FROM customer_pins WHERE user_id = ?");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if (!$result) {
        echo json_encode(['success' => false, 'error' => 'PIN not found']);
        exit;
    }
    
    // Verify current PIN
    if (!password_verify($current_pin, $result[$pin_column])) {
        echo json_encode(['success' => false, 'error' => 'Current PIN is incorrect']);
        exit;
    }
    
    // Update PIN
    $new_hashed_pin = password_hash($new_pin, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE customer_pins SET {$pin_column} = ?, first_login = FALSE, updated_at = NOW() WHERE user_id = ?");
    $stmt->bind_param('ss', $new_hashed_pin, $customer_id);
    
    if ($stmt->execute()) {
        // Log activity
        $activity_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'pin_changed', ?, ?, NOW())");
        $description = ucfirst($pin_type) . " PIN changed successfully";
        $activity_stmt->bind_param('sss', $customer_id, $description, $_SERVER['REMOTE_ADDR']);
        $activity_stmt->execute();
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update PIN']);
    }
    
} catch (Exception $e) {
    error_log('PIN change error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'PIN change failed']);
}
?>