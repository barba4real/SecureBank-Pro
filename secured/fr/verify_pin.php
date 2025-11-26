<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();
header('Content-Type: application/json');

$customer_id = getCustomerId();
$pin = $_POST['pin'] ?? '';
$pin_type = $_POST['type'] ?? 'transfer';

if (strlen($pin) !== 4 || !ctype_digit($pin)) {
    echo json_encode(['success' => false, 'error' => 'Format de PIN invalide']);
    exit;
}

try {
    // Check if tables exist, create if not
    $conn->query("CREATE TABLE IF NOT EXISTS customer_pins (
        user_id VARCHAR(50) PRIMARY KEY,
        transfer_pin VARCHAR(255) NOT NULL,
        card_pin VARCHAR(255) NOT NULL,
        pin_attempts INT DEFAULT 0,
        pin_locked_until DATETIME NULL,
        first_login BOOLEAN DEFAULT TRUE,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL
    )");
    
    $conn->query("CREATE TABLE IF NOT EXISTS pin_access_log (
        log_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(50) NOT NULL,
        pin_type ENUM('transfer', 'card_change') NOT NULL,
        action ENUM('success', 'failed', 'locked') NOT NULL,
        ip_address VARCHAR(45),
        created_at DATETIME NOT NULL
    )");
    
    // Check if PIN exists
    $pin_column = $pin_type === 'card' ? 'card_pin' : 'transfer_pin';
    $stmt = $conn->prepare("SELECT transfer_pin, card_pin, pin_attempts, pin_locked_until, first_login FROM customer_pins WHERE user_id = ?");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if (!$result) {
        // Create default PIN (last 4 numeric digits from customer ID)
        $numeric_only = preg_replace('/[^0-9]/', '', $customer_id);
        $default_pin = str_pad(substr($numeric_only, -4), 4, '0', STR_PAD_LEFT);
        
        // Ensure PIN is not weak patterns
        if (in_array($default_pin, ['1234', '0000', '1111', '2222', '3333'])) {
            $default_pin = '9876';
        }
        $hashed_pin = password_hash($default_pin, PASSWORD_DEFAULT);
        
        // Delete existing record first using prepared statement
        $stmt = $conn->prepare("DELETE FROM customer_pins WHERE user_id = ?");
        $stmt->bind_param('s', $customer_id);
        $stmt->execute();
        
        $stmt = $conn->prepare("INSERT INTO customer_pins (user_id, transfer_pin, card_pin, pin_attempts, first_login, created_at, updated_at) VALUES (?, ?, ?, 0, TRUE, NOW(), NOW())");
        $stmt->bind_param('sss', $customer_id, $hashed_pin, $hashed_pin);
        $stmt->execute();
        
        $result = ['transfer_pin' => $hashed_pin, 'card_pin' => $hashed_pin, 'pin_attempts' => 0, 'pin_locked_until' => null, 'first_login' => true];
    }
    
    // Check if locked
    if ($result['pin_locked_until'] && strtotime($result['pin_locked_until']) > time()) {
        $stmt = $conn->prepare("INSERT INTO pin_access_log (user_id, pin_type, action, ip_address, created_at) VALUES (?, ?, 'locked', ?, NOW())");
        $stmt->bind_param('sss', $customer_id, $pin_type, $_SERVER['REMOTE_ADDR']);
        $stmt->execute();
        
        echo json_encode(['success' => false, 'error' => 'PIN verrouillé. Réessayez plus tard.']);
        exit;
    }
    
    // Debug logging
    error_log("PIN Verification Debug: Customer ID: $customer_id, PIN Type: $pin_type, PIN Column: $pin_column");
    error_log("PIN Verification Debug: Input PIN: $pin, Stored Hash: " . substr($result[$pin_column], 0, 20) . "...");
    error_log("PIN Verification Debug: First Login: " . ($result['first_login'] ? 'TRUE' : 'FALSE'));
    
    // Verify PIN
    if (password_verify($pin, $result[$pin_column])) {
        error_log("PIN Verification Debug: PIN verification SUCCESSFUL");
        // Auto-fix first login flag for existing users
        if ($result['first_login']) {
            error_log("PIN Verification Debug: Auto-fixing first_login flag");
            $stmt = $conn->prepare("UPDATE customer_pins SET first_login = FALSE WHERE user_id = ?");
            $stmt->bind_param('s', $customer_id);
            $stmt->execute();
        }
        
        // Reset attempts on success
        $stmt = $conn->prepare("UPDATE customer_pins SET pin_attempts = 0, pin_locked_until = NULL WHERE user_id = ?");
        $stmt->bind_param('s', $customer_id);
        $stmt->execute();
        
        // Log success
        $stmt = $conn->prepare("INSERT INTO pin_access_log (user_id, pin_type, action, ip_address, created_at) VALUES (?, ?, 'success', ?, NOW())");
        $stmt->bind_param('sss', $customer_id, $pin_type, $_SERVER['REMOTE_ADDR']);
        $stmt->execute();
        
        echo json_encode(['success' => true]);
    } else {
        error_log("PIN Verification Debug: PIN verification FAILED");
        // Increment attempts
        $attempts = $result['pin_attempts'] + 1;
        $lock_until = $attempts >= 5 ? date('Y-m-d H:i:s', strtotime('+30 minutes')) : null;
        
        $stmt = $conn->prepare("UPDATE customer_pins SET pin_attempts = ?, pin_locked_until = ? WHERE user_id = ?");
        $stmt->bind_param('iss', $attempts, $lock_until, $customer_id);
        $stmt->execute();
        
        // Log failure
        $stmt = $conn->prepare("INSERT INTO pin_access_log (user_id, pin_type, action, ip_address, created_at) VALUES (?, ?, 'failed', ?, NOW())");
        $stmt->bind_param('sss', $customer_id, $pin_type, $_SERVER['REMOTE_ADDR']);
        $stmt->execute();
        
        $remaining = 5 - $attempts;
        echo json_encode(['success' => false, 'error' => "Échec de la vérification du PIN. Veuillez réessayer."]);
    }
    
} catch (Exception $e) {
    error_log('PIN verification error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Échec de la vérification du PIN']);
}
?>