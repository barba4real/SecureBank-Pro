<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();
header('Content-Type: application/json');

$customer_id = getCustomerId();
$action = $_POST['action'] ?? '';
$current_pin = $_POST['current_pin'] ?? '';
$new_pin = $_POST['new_pin'] ?? '';
$pin = $_POST['pin'] ?? '';

if ($action === 'verify') {
    if (strlen($pin) !== 4 || !ctype_digit($pin)) {
        echo json_encode(['success' => false, 'error' => 'Invalid PIN format']);
        exit;
    }
    
    try {
        $stmt = $conn->prepare("SELECT card_pin, first_login FROM customer_pins WHERE user_id = ?");
        $stmt->bind_param('s', $customer_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if (!$result) {
            $numeric_only = preg_replace('/[^0-9]/', '', $customer_id);
            $default_pin = str_pad(substr($numeric_only, -4), 4, '0', STR_PAD_LEFT);
            $hashed_pin = password_hash($default_pin, PASSWORD_DEFAULT);
            
            $conn->query("INSERT INTO customer_pins (user_id, transfer_pin, card_pin, first_login, created_at, updated_at) VALUES ('$customer_id', '$hashed_pin', '$hashed_pin', TRUE, NOW(), NOW()) ON DUPLICATE KEY UPDATE card_pin = '$hashed_pin'");
            
            $result = ['card_pin' => $hashed_pin, 'first_login' => true];
        }
        
        if (password_verify($pin, $result['card_pin'])) {
            if ($result['first_login']) {
                echo json_encode(['success' => false, 'first_login' => true, 'error' => 'Please change your default card PIN']);
            } else {
                echo json_encode(['success' => true]);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid card PIN']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Card PIN verification failed']);
    }
}

if ($action === 'change') {
    if (strlen($current_pin) !== 4 || strlen($new_pin) !== 4 || !ctype_digit($current_pin) || !ctype_digit($new_pin)) {
        echo json_encode(['success' => false, 'error' => 'Invalid PIN format']);
        exit;
    }
    
    if ($new_pin === '1234') {
        echo json_encode(['success' => false, 'error' => 'PIN cannot be 1234']);
        exit;
    }
    
    try {
        $stmt = $conn->prepare("SELECT card_pin FROM customer_pins WHERE user_id = ?");
        $stmt->bind_param('s', $customer_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if (!$result || !password_verify($current_pin, $result['card_pin'])) {
            echo json_encode(['success' => false, 'error' => 'Current card PIN is incorrect']);
            exit;
        }
        
        $hashed_new_pin = password_hash($new_pin, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE customer_pins SET card_pin = ?, updated_at = NOW() WHERE user_id = ?");
        $stmt->bind_param('ss', $hashed_new_pin, $customer_id);
        $stmt->execute();
        
        echo json_encode(['success' => true, 'message' => 'Card PIN changed successfully']);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Card PIN change failed']);
    }
}
?>