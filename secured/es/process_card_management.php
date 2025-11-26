<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();
$customer_id = getCustomerId();

// Function to check admin controls for card management permissions
function getCardManagementControls($conn, $user_id) {
    try {
        // First check for user-specific settings
        $stmt = $conn->prepare("SELECT card_management_visible, allow_user_blocking, allow_user_cancellation, 
                                       allow_payment_controls, allow_limit_changes 
                               FROM admin_card_controls WHERE user_id = ? LIMIT 1");
        $stmt->bind_param('s', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $row = $result->fetch_assoc()) {
            // User-specific setting found
            return [
                'visible' => (bool)$row['card_management_visible'],
                'allow_blocking' => (bool)$row['allow_user_blocking'], 
                'allow_cancellation' => (bool)$row['allow_user_cancellation'],
                'allow_payment_controls' => (bool)$row['allow_payment_controls'],
                'allow_limit_changes' => (bool)$row['allow_limit_changes']
            ];
        }
        
        // No user-specific setting, check global default
        $stmt = $conn->prepare("SELECT card_management_visible, allow_user_blocking, allow_user_cancellation,
                                       allow_payment_controls, allow_limit_changes 
                               FROM admin_card_controls WHERE user_id IS NULL LIMIT 1");
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $row = $result->fetch_assoc()) {
            return [
                'visible' => (bool)$row['card_management_visible'],
                'allow_blocking' => (bool)$row['allow_user_blocking'],
                'allow_cancellation' => (bool)$row['allow_user_cancellation'],
                'allow_payment_controls' => (bool)$row['allow_payment_controls'],
                'allow_limit_changes' => (bool)$row['allow_limit_changes']
            ];
        }
    } catch (Exception $e) {
        error_log("Card management controls check failed: " . $e->getMessage());
    }
    
    // Fallback default if no settings exist or error occurred
    return [
        'visible' => true,
        'allow_blocking' => true, 
        'allow_cancellation' => false,
        'allow_payment_controls' => true,
        'allow_limit_changes' => true
    ];
}

// Check if card management is visible for this user
$admin_controls = getCardManagementControls($conn, $customer_id);
if (!$admin_controls['visible']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Card management features are not available for your account']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'update_settings':
                $atm_limit = floatval($_POST['atm_limit'] ?? 1000);
                $pos_limit = floatval($_POST['pos_limit'] ?? 5000);
                $online_limit = floatval($_POST['online_limit'] ?? 3000);
                $contactless_limit = floatval($_POST['contactless_limit'] ?? 50);
                $atm_enabled = isset($_POST['atm_enabled']) ? 1 : 0;
                $pos_enabled = isset($_POST['pos_enabled']) ? 1 : 0;
                $online_enabled = isset($_POST['online_enabled']) ? 1 : 0;
                $contactless_enabled = isset($_POST['contactless_enabled']) ? 1 : 0;
                $international_enabled = isset($_POST['international_enabled']) ? 1 : 0;
                $notifications_enabled = isset($_POST['notifications_enabled']) ? 1 : 0;
                
                $stmt = $conn->prepare("UPDATE card_settings SET atm_daily_limit=?, pos_daily_limit=?, online_daily_limit=?, contactless_limit=?, atm_enabled=?, pos_enabled=?, online_enabled=?, contactless_enabled=?, international_enabled=?, notifications_enabled=? WHERE user_id=?");
                $stmt->bind_param('ddddiiiiiis', $atm_limit, $pos_limit, $online_limit, $contactless_limit, $atm_enabled, $pos_enabled, $online_enabled, $contactless_enabled, $international_enabled, $notifications_enabled, $customer_id);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Settings updated successfully']);
                break;
                
            case 'update_card_status':
                $status = $_POST['status'] ?? 'active';
                $reason = $_POST['reason'] ?? 'Status change requested by customer';
                
                // First get the current status for audit logging
                $stmt = $conn->prepare("SELECT status, card_number FROM cards WHERE user_id=? AND is_primary=1");
                $stmt->bind_param('s', $customer_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $card_data = $result->fetch_assoc();
                
                if (!$card_data) {
                    echo json_encode(['success' => false, 'message' => 'Card not found']);
                    break;
                }
                
                $old_status = $card_data['status'];
                $card_number = $card_data['card_number'];
                
                // Get admin controls to check permissions
                $admin_controls = getCardManagementControls($conn, $customer_id);
                
                // Check if user is allowed to perform this status change
                if ($status === 'cancelled' || $status === 'disabled') {
                    if (!$admin_controls['allow_cancellation']) {
                        echo json_encode(['success' => false, 'message' => 'You are not authorized to cancel or disable your card. Please contact customer service.']);
                        break;
                    }
                }
                
                if ($status === 'blocked' && $old_status !== 'active') {
                    if (!$admin_controls['allow_blocking']) {
                        echo json_encode(['success' => false, 'message' => 'You are not authorized to modify card blocking settings. Please contact customer service.']);
                        break;
                    }
                }
                
                if ($status === 'active' && $old_status === 'blocked') {
                    if (!$admin_controls['allow_blocking']) {
                        echo json_encode(['success' => false, 'message' => 'You are not authorized to unblock your card. Please contact customer service.']);
                        break;
                    }
                }
                
                // Restrict users to only active<->blocked transitions unless admin permissions granted
                $allowed_user_statuses = ['active', 'blocked'];
                if (!$admin_controls['allow_cancellation'] && !in_array($status, $allowed_user_statuses)) {
                    echo json_encode(['success' => false, 'message' => 'You can only activate or block your card. For other changes, please contact customer service.']);
                    break;
                }
                
                // Don't update if status is the same
                if ($old_status === $status) {
                    echo json_encode(['success' => true, 'message' => 'Card status is already ' . $status]);
                    break;
                }
                
                // Update the card status
                $stmt = $conn->prepare("UPDATE cards SET status=?, updated_at=CURRENT_TIMESTAMP WHERE user_id=? AND is_primary=1");
                $stmt->bind_param('ss', $status, $customer_id);
                
                if ($stmt->execute()) {
                    // Log the status change in card_status_log
                    $log_stmt = $conn->prepare("INSERT INTO card_status_log (card_number, user_id, old_status, new_status, reason, changed_by, change_timestamp) VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)");
                    $log_stmt->bind_param('ssssss', $card_number, $customer_id, $old_status, $status, $reason, $customer_id);
                    $log_stmt->execute();
                    
                    echo json_encode(['success' => true, 'message' => 'Card status updated to ' . $status]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to update card status']);
                }
                break;
                
            case 'change_pin':
                $new_pin = $_POST['new_pin'] ?? '';
                if (strlen($new_pin) === 4 && is_numeric($new_pin)) {
                    $pin_hash = password_hash($new_pin, PASSWORD_DEFAULT);
                    
                    $stmt = $conn->prepare("UPDATE cards SET pin_hash=? WHERE user_id=? AND is_primary=1");
                    $stmt->bind_param('ss', $pin_hash, $customer_id);
                    $stmt->execute();
                    
                    echo json_encode(['success' => true, 'message' => 'PIN changed successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'PIN must be 4 digits']);
                }
                break;
                
            case 'save_card_settings':
                $controls = getCardManagementControls($conn, $customer_id);
                
                // Check if user is allowed to modify payment controls and limits
                if (!$controls['allow_payment_controls'] && !$controls['allow_limit_changes']) {
                    echo json_encode(['success' => false, 'message' => 'You do not have permission to modify card settings']);
                    break;
                }
                
                $updates = [];
                $types = '';
                $values = [];
                
                // Handle payment controls (if allowed)
                if ($controls['allow_payment_controls']) {
                    if (isset($_POST['online_payments'])) {
                        $updates[] = "online_payments_enabled = ?";
                        $types .= 'i';
                        $values[] = (int)$_POST['online_payments'];
                    }
                    if (isset($_POST['contactless'])) {
                        $updates[] = "contactless_enabled = ?";
                        $types .= 'i';
                        $values[] = (int)$_POST['contactless'];
                    }
                    if (isset($_POST['international'])) {
                        $updates[] = "international_enabled = ?";
                        $types .= 'i';
                        $values[] = (int)$_POST['international'];
                    }
                }
                
                // Handle transaction limits (if allowed)
                if ($controls['allow_limit_changes']) {
                    if (isset($_POST['contactless_limit'])) {
                        $limit = (float)$_POST['contactless_limit'];
                        if ($limit >= 25 && $limit <= 100) {
                            $updates[] = "contactless_limit = ?";
                            $types .= 'd';
                            $values[] = $limit;
                        }
                    }
                    if (isset($_POST['atm_limit'])) {
                        $limit = (float)$_POST['atm_limit'];
                        if ($limit >= 100 && $limit <= 2000) {
                            $updates[] = "atm_daily_limit = ?";
                            $types .= 'd';
                            $values[] = $limit;
                        }
                    }
                    if (isset($_POST['pos_limit'])) {
                        $limit = (float)$_POST['pos_limit'];
                        if ($limit >= 500 && $limit <= 10000) {
                            $updates[] = "pos_daily_limit = ?";
                            $types .= 'd';
                            $values[] = $limit;
                        }
                    }
                }
                
                if (empty($updates)) {
                    echo json_encode(['success' => false, 'message' => 'No valid settings to update']);
                    break;
                }
                
                // Get or create card_settings record
                $stmt = $conn->prepare("SELECT id FROM card_settings WHERE user_id = ?");
                $stmt->bind_param('s', $customer_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                $values[] = $customer_id;
                $types .= 's';
                
                if ($result->num_rows > 0) {
                    // Update existing record
                    $query = "UPDATE card_settings SET " . implode(', ', $updates) . ", updated_at = CURRENT_TIMESTAMP WHERE user_id = ?";
                } else {
                    // Insert new record with defaults and provided values
                    $default_fields = [
                        'online_payments_enabled' => 1,
                        'contactless_enabled' => 1, 
                        'international_enabled' => 0,
                        'contactless_limit' => 50.00,
                        'atm_daily_limit' => 1000.00,
                        'pos_daily_limit' => 5000.00
                    ];
                    
                    $all_fields = array_merge($default_fields, array_combine(
                        array_map(function($update) {
                            return trim(explode('=', $update)[0]);
                        }, $updates), 
                        array_slice($values, 0, -1) // exclude user_id
                    ));
                    
                    $field_names = array_keys($all_fields);
                    $field_placeholders = str_repeat('?,', count($field_names) - 1) . '?';
                    
                    $query = "INSERT INTO card_settings (user_id, " . implode(', ', $field_names) . ", created_at, updated_at) 
                              VALUES (?, " . $field_placeholders . ", CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
                    
                    // Rebuild values array for insert
                    $values = [$customer_id];
                    $types = 's';
                    foreach ($all_fields as $value) {
                        $values[] = $value;
                        $types .= is_int($value) ? 'i' : 'd';
                    }
                }
                
                $stmt = $conn->prepare($query);
                $stmt->bind_param($types, ...$values);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'Card settings updated successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to update card settings: ' . $conn->error]);
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>