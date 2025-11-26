<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();
header('Content-Type: application/json');

$customer_id = getCustomerId();
$current_pin = $_POST['current_pin'] ?? '';
$new_pin = $_POST['new_pin'] ?? '';
$pin_type = $_POST['type'] ?? 'transfer';

if (strlen($current_pin) !== 4 || strlen($new_pin) !== 4 || !ctype_digit($current_pin) || !ctype_digit($new_pin)) {
    echo json_encode(['success' => false, 'error' => 'Format de PIN invalide']);
    exit;
}

if ($new_pin === '1234') {
    echo json_encode(['success' => false, 'error' => 'Le PIN ne peut pas être 1234']);
    exit;
}

try {
    $pin_column = $pin_type === 'card' ? 'card_pin' : 'transfer_pin';
    
    $stmt = $conn->prepare("SELECT {$pin_column} FROM customer_pins WHERE user_id = ?");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if (!$result || !password_verify($current_pin, $result[$pin_column])) {
        echo json_encode(['success' => false, 'error' => 'Le PIN actuel est incorrect']);
        exit;
    }
    
    $hashed_new_pin = password_hash($new_pin, PASSWORD_DEFAULT);
    $update_fields = $pin_type === 'card' ? 'card_pin = ?' : 'transfer_pin = ?, first_login = FALSE';
    $stmt = $conn->prepare("UPDATE customer_pins SET {$update_fields}, updated_at = NOW() WHERE user_id = ?");
    $stmt->bind_param('ss', $hashed_new_pin, $customer_id);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'message' => 'PIN changé avec succès']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Échec du changement de PIN']);
}
?>