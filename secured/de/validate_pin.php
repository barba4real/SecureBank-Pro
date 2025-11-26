<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $pin = $_POST['pin'] ?? '';
    $customer_id = getCustomerId();
    
    if (strlen($pin) === 4 && ctype_digit($pin)) {
        try {
            $stmt = $conn->prepare("SELECT pin_hash FROM user_pins WHERE user_id = ?");
            $stmt->bind_param('s', $customer_id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            
            if (!$result) {
                // Create default PIN if not exists
                $default_hash = password_hash('1234', PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO user_pins (user_id, pin_hash) VALUES (?, ?)");
                $stmt->bind_param('ss', $customer_id, $default_hash);
                $stmt->execute();
                $result = ['pin_hash' => $default_hash];
            } else {
                // Check if this is the old Laravel 'password' hash and update it
                if (password_verify('password', $result['pin_hash'])) {
                    $new_hash = password_hash('1234', PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE user_pins SET pin_hash = ? WHERE user_id = ?");
                    $stmt->bind_param('ss', $new_hash, $customer_id);
                    $stmt->execute();
                    $result['pin_hash'] = $new_hash;
                }
            }
            
            if (password_verify($pin, $result['pin_hash'])) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid PIN']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Validation failed: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid PIN format']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
?>