<?php
session_start();
require_once 'auth.php';
checkAuth();

// Additional security: Ensure only admin users can access card management
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_username'])) {
    header('Location: login.php');
    exit('Access denied');
}

require_once '../../backend/db_connect.php';

// Define page variables for header
$page_title = 'Card Management';
$additional_css = [];

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Initialize variables with input validation
$cards = [];
$filter = filter_input(INPUT_GET, 'filter', FILTER_SANITIZE_STRING) ?? 'all';
$search = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING) ?? '';
$page = max(1, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?? 1);
$per_page = 15;
$offset = ($page - 1) * $per_page;

// Card statistics
$stats = [
    'total' => 0,
    'active' => 0,
    'blocked' => 0,
    'disabled' => 0,
    'pending' => 0,
    'expired' => 0
];

// Card management functions
function logCardAction($card_id, $user_id, $action_type, $old_values = '', $new_values = '', $reason = '') {
    global $conn;
    if (isset($conn) && $conn) {
        try {
            // Try to log to card_admin_actions table (comprehensive schema)
            $stmt = $conn->prepare("INSERT INTO card_admin_actions (card_id, user_id, admin_id, admin_username, action_type, old_values, new_values, reason, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $admin_id = $_SESSION['admin_id'] ?? 0;
            $admin_username = $_SESSION['admin_username'] ?? 'Unknown';
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            $stmt->bind_param('ississssss', $card_id, $user_id, $admin_id, $admin_username, $action_type, $old_values, $new_values, $reason, $ip_address, $user_agent);
            if (!$stmt->execute()) {
                throw new Exception('Failed to insert into card_admin_actions');
            }
        } catch (Exception $e) {
            // Fallback to activity_log table if card_admin_actions doesn't exist
            try {
                $stmt = $conn->prepare("INSERT INTO activity_log (user_id, username, action, description, ip_address) VALUES (?, ?, ?, ?, ?)");
                $admin_username = $_SESSION['admin_username'] ?? 'Unknown';
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                $description = "Card Action: {$action_type} on card ID {$card_id} for user {$user_id}. Reason: {$reason}";
                $stmt->bind_param('issss', $admin_id ?? 0, $admin_username, $action_type, $description, $ip_address);
                return $stmt->execute();
            } catch (Exception $e2) {
                error_log('All card action logging failed: ' . $e->getMessage() . ' / ' . $e2->getMessage());
                return false;
            }
        }
        return true;
    }
    return false;
}

function logSecurityEvent($event_type, $details = '', $severity = 'medium') {
    global $conn;
    if (isset($conn) && $conn) {
        try {
            // Try to log security events to card_security_events table
            $stmt = $conn->prepare("INSERT INTO card_security_events (admin_id, admin_username, event_type, details, severity, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $admin_id = $_SESSION['admin_id'] ?? 0;
            $admin_username = $_SESSION['admin_username'] ?? 'Unknown';
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            $stmt->bind_param('issssss', $admin_id, $admin_username, $event_type, $details, $severity, $ip_address, $user_agent);
            if (!$stmt->execute()) {
                throw new Exception('Failed to insert into card_security_events');
            }
        } catch (Exception $e) {
            // Fallback to activity_log table
            try {
                $stmt = $conn->prepare("INSERT INTO activity_log (user_id, username, action, description, ip_address) VALUES (?, ?, ?, ?, ?)");
                $admin_username = $_SESSION['admin_username'] ?? 'Unknown';
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                $description = "Security Event [{$severity}]: {$event_type} - {$details}";
                $stmt->bind_param('issss', $admin_id ?? 0, $admin_username, 'security_event', $description, $ip_address);
                return $stmt->execute();
            } catch (Exception $e2) {
                error_log('Security event logging failed: ' . $e->getMessage() . ' / ' . $e2->getMessage());
                return false;
            }
        }
        return true;
    }
    return false;
}

// Get card statistics (adapted for existing table structure)
try {
    $result = $conn->query("SELECT COUNT(*) as total FROM card_info");
    $stats['total'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as active FROM card_info WHERE card_status = 'active'");
    $stats['active'] = $result ? $result->fetch_assoc()['active'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as blocked FROM card_info WHERE card_status = 'blocked'");
    $stats['blocked'] = $result ? $result->fetch_assoc()['blocked'] : 0;
    
    // Map 'disabled' to existing status or create as 0 for now
    $stats['disabled'] = 0; // Not in existing schema
    
    $result = $conn->query("SELECT COUNT(*) as pending FROM card_info WHERE card_status = 'pending'");
    $stats['pending'] = $result ? $result->fetch_assoc()['pending'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as expired FROM card_info WHERE card_status = 'expired' OR expiry_date < CURDATE()");
    $stats['expired'] = $result ? $result->fetch_assoc()['expired'] : 0;
    
} catch (Exception $e) {
    $error = "Failed to fetch statistics: " . $e->getMessage();
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Clean any output buffer and set JSON header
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
    
    $action = $_POST['action'];
    
    try {
        switch ($action) {
            case 'block_card':
                $card_id = intval($_POST['card_id'] ?? 0);
                $reason = $_POST['reason'] ?? '';
                
                if ($card_id <= 0) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                    return;
                }
                
                // Get current card details
                $stmt = $conn->prepare("SELECT card_status, user_id, card_number FROM card_info WHERE id = ?");
                $stmt->bind_param('i', $card_id);
                $stmt->execute();
                $card = $stmt->get_result()->fetch_assoc();
                
                if (!$card) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Card not found']);
                    return;
                }
                
                if ($card['card_status'] === 'blocked') {
                    logSecurityEvent('duplicate_block_attempt', "Attempted to block already blocked card ID {$card_id}", 'low');
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Card is already blocked']);
                    return;
                }
                
                // Block the card (using existing table structure)
                $stmt = $conn->prepare("UPDATE card_info SET card_status = 'blocked', updated_at = NOW() WHERE id = ?");
                $stmt->bind_param('i', $card_id);
                
                if ($stmt->execute()) {
                    logCardAction($card_id, $card['user_id'], 'card_blocked', $card['card_status'], 'blocked', $reason);
                    logSecurityEvent('card_blocked', "Card {$card['card_number']} blocked for user {$card['user_id']}. Reason: {$reason}", 'high');
                    echo json_encode(['success' => true, 'message' => 'Card blocked successfully']);
                } else {
                    logSecurityEvent('card_block_failed', "Failed to block card ID {$card_id}", 'high');
                    http_response_code(500);
                    echo json_encode(['success' => false, 'message' => 'Failed to block card']);
                }
                return;
                
            case 'unblock_card':
                $card_id = intval($_POST['card_id'] ?? 0);
                $reason = $_POST['reason'] ?? '';
                
                if ($card_id <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                    exit;
                }
                
                // Get current card details
                $stmt = $conn->prepare("SELECT card_status, user_id, card_number FROM card_info WHERE id = ?");
                $stmt->bind_param('i', $card_id);
                $stmt->execute();
                $card = $stmt->get_result()->fetch_assoc();
                
                if (!$card) {
                    echo json_encode(['success' => false, 'message' => 'Card not found']);
                    exit;
                }
                
                if ($card['card_status'] !== 'blocked') {
                    logSecurityEvent('invalid_unblock_attempt', "Attempted to unblock non-blocked card ID {$card_id} (status: {$card['card_status']})", 'medium');
                    echo json_encode(['success' => false, 'message' => 'Card is not blocked']);
                    exit;
                }
                
                // Unblock the card (using existing table structure)
                $stmt = $conn->prepare("UPDATE card_info SET card_status = 'active', updated_at = NOW() WHERE id = ?");
                $stmt->bind_param('i', $card_id);
                
                if ($stmt->execute()) {
                    logCardAction($card_id, $card['user_id'], 'card_unblocked', 'blocked', 'active', $reason);
                    logSecurityEvent('card_unblocked', "Card {$card['card_number']} unblocked for user {$card['user_id']}. Reason: {$reason}", 'medium');
                    echo json_encode(['success' => true, 'message' => 'Card unblocked successfully']);
                } else {
                    logSecurityEvent('card_unblock_failed', "Failed to unblock card ID {$card_id}", 'high');
                    echo json_encode(['success' => false, 'message' => 'Failed to unblock card']);
                }
                exit;
                
            case 'disable_card':
                $card_id = intval($_POST['card_id'] ?? 0);
                $reason = $_POST['reason'] ?? '';
                
                if ($card_id <= 0) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                    return;
                }
                
                // Get current card details
                $stmt = $conn->prepare("SELECT card_status, user_id, card_number FROM card_info WHERE id = ?");
                $stmt->bind_param('i', $card_id);
                $stmt->execute();
                $card = $stmt->get_result()->fetch_assoc();
                
                if (!$card) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Card not found']);
                    return;
                }
                
                if ($card['card_status'] === 'blocked') {
                    echo json_encode(['success' => false, 'message' => 'Card is already disabled']);
                    return;
                }
                
                // Disable the card by setting status to blocked
                $stmt = $conn->prepare("UPDATE card_info SET card_status = 'blocked', updated_at = NOW() WHERE id = ?");
                $stmt->bind_param('i', $card_id);
                
                if ($stmt->execute()) {
                    logCardAction($card_id, $card['user_id'], 'card_disabled', $card['card_status'], 'blocked', $reason);
                    logSecurityEvent('card_disabled', "Card {$card['card_number']} disabled for user {$card['user_id']}. Reason: {$reason}", 'medium');
                    echo json_encode(['success' => true, 'message' => 'Card disabled successfully']);
                } else {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'message' => 'Failed to disable card']);
                }
                return;
                
            case 'enable_card':
                $card_id = intval($_POST['card_id'] ?? 0);
                
                if ($card_id <= 0) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                    return;
                }
                
                // Get current card details
                $stmt = $conn->prepare("SELECT card_status, user_id, card_number FROM card_info WHERE id = ?");
                $stmt->bind_param('i', $card_id);
                $stmt->execute();
                $card = $stmt->get_result()->fetch_assoc();
                
                if (!$card) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Card not found']);
                    return;
                }
                
                if ($card['card_status'] === 'active') {
                    echo json_encode(['success' => false, 'message' => 'Card is already enabled']);
                    return;
                }
                
                // Enable the card by setting status to active
                $stmt = $conn->prepare("UPDATE card_info SET card_status = 'active', updated_at = NOW() WHERE id = ?");
                $stmt->bind_param('i', $card_id);
                
                if ($stmt->execute()) {
                    logCardAction($card_id, $card['user_id'], 'card_enabled', $card['card_status'], 'active', 'Card enabled via admin interface');
                    logSecurityEvent('card_enabled', "Card {$card['card_number']} enabled for user {$card['user_id']}", 'medium');
                    echo json_encode(['success' => true, 'message' => 'Card enabled successfully']);
                } else {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'message' => 'Failed to enable card']);
                }
                return;
                
            case 'get_card_details':
                $card_id = intval($_POST['card_id'] ?? 0);
                
                if ($card_id <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                    exit;
                }
                
                // Get comprehensive card and account details
                $stmt = $conn->prepare("\n                    SELECT ci.*, \n                           u.first_name, u.last_name, u.email, u.mobile_number,\n                           a.account_number, a.balance, a.account_type, a.iban,\n                           CASE WHEN ci.expiry_date < CURDATE() THEN 'expired' ELSE ci.card_status END as display_status,\n                           1000.00 as daily_limit, 30000.00 as monthly_limit, 500.00 as atm_limit, 2000.00 as pos_limit\n                    FROM card_info ci\n                    LEFT JOIN users u ON CONVERT(ci.user_id USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(u.user_id USING utf8mb4) COLLATE utf8mb4_unicode_ci\n                    LEFT JOIN accounts a ON CONVERT(u.account_id USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(a.account_id USING utf8mb4) COLLATE utf8mb4_unicode_ci\n                    WHERE ci.id = ?\n                ");
                $stmt->bind_param('i', $card_id);
                $stmt->execute();
                $card = $stmt->get_result()->fetch_assoc();
                
                if (!$card) {
                    logSecurityEvent('card_details_access_invalid', "Attempted to access details for non-existent card ID {$card_id}", 'medium');
                    echo json_encode(['success' => false, 'message' => 'Card not found']);
                    exit;
                }
                
                // Log card details access for security audit
                logSecurityEvent('card_details_accessed', "Accessed detailed view for card {$card['card_number']} belonging to user {$card['user_id']}", 'low');
                
                // Get recent transactions (last 10)
                $transactions = [];
                if (!empty($card['account_number'])) {
                    $trans_stmt = $conn->prepare("
                        SELECT transaction_type, amount, description, created_at, status
                        FROM transactions 
                        WHERE account_number = ? 
                        ORDER BY created_at DESC 
                        LIMIT 10
                    ");
                    $trans_stmt->bind_param('s', $card['account_number']);
                    $trans_stmt->execute();
                    $trans_result = $trans_stmt->get_result();
                    
                    while ($transaction = $trans_result->fetch_assoc()) {
                        $transactions[] = $transaction;
                    }
                }
                
                echo json_encode([
                    'success' => true,
                    'card' => $card,
                    'transactions' => $transactions
                ]);
                exit;
                
            case 'update_limits':
                $card_id = intval($_POST['card_id'] ?? 0);
                $daily_limit = floatval($_POST['daily_limit'] ?? 0);
                $monthly_limit = floatval($_POST['monthly_limit'] ?? 0);
                $atm_limit = floatval($_POST['atm_limit'] ?? 0);
                $pos_limit = floatval($_POST['pos_limit'] ?? 0);
                $online_limit = floatval($_POST['online_limit'] ?? 0);
                $contactless_limit = floatval($_POST['contactless_limit'] ?? 0);
                
                if ($card_id <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                    exit;
                }
                
                // Get current card details
                $stmt = $conn->prepare("SELECT user_id FROM card_info WHERE id = ?");
                $stmt->bind_param('i', $card_id);
                $stmt->execute();
                $card = $stmt->get_result()->fetch_assoc();
                
                if (!$card) {
                    echo json_encode(['success' => false, 'message' => 'Card not found']);
                    exit;
                }
                
                // Update card limits in card_info table
                $stmt = $conn->prepare("UPDATE card_info SET daily_limit = ?, monthly_limit = ?, atm_limit = ?, pos_limit = ?, online_limit = ?, contactless_limit = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param('ddddddi', $daily_limit, $monthly_limit, $atm_limit, $pos_limit, $online_limit, $contactless_limit, $card_id);
                
                if ($stmt->execute()) {
                    logCardAction($card_id, $card['user_id'], 'limits_updated', 'Previous limits', json_encode([
                        'daily_limit' => $daily_limit,
                        'monthly_limit' => $monthly_limit,
                        'atm_limit' => $atm_limit,
                        'pos_limit' => $pos_limit,
                        'online_limit' => $online_limit,
                        'contactless_limit' => $contactless_limit
                    ]), 'Card limits updated via admin interface');
                    echo json_encode(['success' => true, 'message' => 'Card limits updated successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to update card limits']);
                }
                exit;
                
            case 'issue_card':
                $user_id = $_POST['user_id'] ?? '';
                $card_type = $_POST['card_type'] ?? 'debit';
                
                if (empty($user_id)) {
                    echo json_encode(['success' => false, 'message' => 'User ID is required']);
                    exit;
                }
                
                // Generate PIN from last 4 numeric digits of user ID
                $numeric_chars = preg_replace('/[^0-9]/', '', $user_id);
                if (strlen($numeric_chars) < 4) {
                    echo json_encode(['success' => false, 'message' => 'User ID must contain at least 4 numeric digits']);
                    exit;
                }
                $pin = substr($numeric_chars, -4);
                
                // Check if user exists
                $stmt = $conn->prepare("SELECT user_id, full_name FROM users WHERE user_id = ?");
                $stmt->bind_param('s', $user_id);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                
                if (!$user) {
                    echo json_encode(['success' => false, 'message' => 'User not found']);
                    exit;
                }
                
                // Check if user already has an active card
                $stmt = $conn->prepare("SELECT id FROM card_info WHERE user_id = ? AND card_status IN ('active', 'pending')");
                $stmt->bind_param('s', $user_id);
                $stmt->execute();
                if ($stmt->get_result()->num_rows > 0) {
                    echo json_encode(['success' => false, 'message' => 'User already has an active card']);
                    exit;
                }
                
                // Generate card number (16 digits) - using secure random
                do {
                    $card_number = '5678' . str_pad(random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
                    $stmt = $conn->prepare("SELECT id FROM card_info WHERE card_number = ?");
                    $stmt->bind_param('s', $card_number);
                    $stmt->execute();
                } while ($stmt->get_result()->num_rows > 0);
                
                // Generate CVV (3 digits) - using secure random
                $cvv = str_pad(random_int(0, 999), 3, '0', STR_PAD_LEFT);
                
                // Generate expiry date (3 years from now)
                $expiry_date = date('Y-m-d', strtotime('+3 years'));
                
                // Hash the PIN
                $hashed_pin = password_hash($pin, PASSWORD_DEFAULT);
                
                // Insert card (using basic table structure)
                $issue_date = date('Y-m-d');
                $card_status = 'active';
                $stmt = $conn->prepare("INSERT INTO card_info (user_id, card_number, card_type, card_status, issue_date, expiry_date, cvv, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param('sssssss', $user_id, $card_number, $card_type, $card_status, $issue_date, $expiry_date, $cvv);
                
                if ($stmt->execute()) {
                    $card_id = $conn->insert_id;
                    logCardAction($card_id, $user_id, 'card_issued', '', json_encode([
                        'card_number_masked' => '****-****-****-' . substr($card_number, -4),
                        'card_type' => $card_type,
                        'expiry_date' => $expiry_date,
                        'card_status' => $card_status
                    ]), 'New card issued via admin interface');
                
                    echo json_encode([
                        'success' => true, 
                        'message' => 'Card issued successfully',
                        'card_data' => [
                            'card_number' => $card_number,
                            'cvv' => $cvv,
                            'expiry_date' => date('m/Y', strtotime($expiry_date)),
                            'user_name' => $user['full_name'],
                            'pin' => $pin
                        ]
                    ]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to issue card']);
                }
                exit;
                

                
            case 'delete_card':
                $card_id = intval($_POST['card_id'] ?? 0);
                $reason = $_POST['reason'] ?? '';
                
                if ($card_id <= 0) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Invalid card ID']);
                    return;
                }
                
                // Get current card details
                $stmt = $conn->prepare("SELECT card_status, user_id, card_number FROM card_info WHERE id = ?");
                $stmt->bind_param('i', $card_id);
                $stmt->execute();
                $card = $stmt->get_result()->fetch_assoc();
                
                if (!$card) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Card not found']);
                    return;
                }
                
                // Delete the card
                $stmt = $conn->prepare("DELETE FROM card_info WHERE id = ?");
                $stmt->bind_param('i', $card_id);
                
                if ($stmt->execute()) {
                    logCardAction($card_id, $card['user_id'], 'card_deleted', $card['card_status'], 'deleted', $reason);
                    logSecurityEvent('card_deleted', "Card {$card['card_number']} deleted for user {$card['user_id']}. Reason: {$reason}", 'high');
                    echo json_encode(['success' => true, 'message' => 'Card deleted successfully']);
                } else {
                    logSecurityEvent('card_delete_failed', "Failed to delete card ID {$card_id}", 'high');
                    http_response_code(500);
                    echo json_encode(['success' => false, 'message' => 'Failed to delete card']);
                }
                return;
                
            default:
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Unknown action']);
                return;
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
    
    // Fallback for unknown actions
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No valid action specified']);
    exit;
}

// Build card query based on filters
$where_conditions = ['1=1'];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(COALESCE(u.first_name, '') LIKE ? OR COALESCE(u.last_name, '') LIKE ? OR COALESCE(u.email, '') LIKE ? OR COALESCE(u.user_id, '') LIKE ? OR COALESCE(ci.card_number, '') LIKE ?)";
    $search_term = '%' . $search . '%';
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term, $search_term]);
    $param_types .= 'sssss';
}

if ($filter !== 'all') {
    $where_conditions[] = "ci.card_status = ?";
    $params[] = $filter;
    $param_types .= 's';
}

try {
    // Get total count for pagination
    $count_sql = "SELECT COUNT(*) as total 
                  FROM card_info ci
                  LEFT JOIN users u ON CONVERT(ci.user_id USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(u.user_id USING utf8mb4) COLLATE utf8mb4_unicode_ci
                  LEFT JOIN accounts a ON CONVERT(u.account_id USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(a.account_id USING utf8mb4) COLLATE utf8mb4_unicode_ci
                  WHERE " . implode(' AND ', $where_conditions);
    
    if (!empty($params)) {
        $stmt = $conn->prepare($count_sql);
        if (!empty($param_types)) {
            $stmt->bind_param($param_types, ...$params);
        }
        $stmt->execute();
        $total_cards = $stmt->get_result()->fetch_assoc()['total'];
    } else {
        $result = $conn->query($count_sql);
        $total_cards = $result->fetch_assoc()['total'];
    }
    
    $total_pages = ceil($total_cards / $per_page);
    
    // Get cards data with user and account information
    $sql = "SELECT ci.*, 
                   u.first_name, 
                   u.last_name, 
                   u.email, 
                   u.mobile_number, 
                   'active' as user_status,
                   a.account_number, 
                   a.balance, 
                   a.account_type,
                   CASE WHEN ci.expiry_date < CURDATE() THEN 'expired' ELSE COALESCE(ci.card_status, 'active') END as display_status,
                   'visa' as card_brand, 
                   1000.00 as daily_limit, 
                   30000.00 as monthly_limit, 
                   500.00 as atm_limit, 
                   2000.00 as pos_limit, 
                   1500.00 as online_limit, 
                   50.00 as contactless_limit
            FROM card_info ci
            LEFT JOIN users u ON CONVERT(ci.user_id USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(u.user_id USING utf8mb4) COLLATE utf8mb4_unicode_ci
            LEFT JOIN accounts a ON CONVERT(u.account_id USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(a.account_id USING utf8mb4) COLLATE utf8mb4_unicode_ci
            WHERE " . implode(' AND ', $where_conditions) . "
            ORDER BY ci.created_at DESC
            LIMIT ? OFFSET ?";
    
    $params[] = $per_page;
    $params[] = $offset;
    $param_types .= 'ii';
    
    $stmt = $conn->prepare($sql);
    if (!empty($param_types)) {
        $stmt->bind_param($param_types, ...$params);
    }
    
    if ($stmt->execute()) {
        $cards = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $error = "Failed to fetch cards: " . $stmt->error;
        $cards = [];
    }
    
} catch (Exception $e) {
    $error = "Failed to fetch cards: " . $e->getMessage();
    error_log("Card management error: " . $e->getMessage());
    $cards = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Card Management - EurosBanks Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
	    <link href="../assets/css/responsive.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
    <script src="../../js/floating-language-widget.js"></script>
    
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); box-shadow: 0 2px 4px rgba(0,0,0,.1);">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold">
                <i class="fas fa-university me-2"></i>EurosBanks Console
            </span>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-shield me-1"></i>Welcome, <strong><?= htmlspecialchars(getAdminName(), ENT_QUOTES, 'UTF-8') ?></strong>
                </span>
                <button type="button" class="btn btn-outline-light btn-sm rounded-pill me-2" onclick="openChangePasswordModal()">
                    <i class="fas fa-key me-1"></i>Change Password
                </button>
                <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid">
        <div class="row">
            <nav id="sidebar" class="col-md-2 d-md-block sidebar" role="navigation">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="customers.php">
                                <i class="fas fa-users me-2"></i>Customers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="transactions.php">
                                <i class="fas fa-exchange-alt me-2"></i>Transactions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="applications.php">
                                <i class="fas fa-file-contract me-2"></i>Applications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="kyc_management.php">
                                <i class="fas fa-id-card me-2"></i>KYC Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="card_management.php">
                                <i class="fas fa-credit-card me-2"></i>Card Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="loans.php">
                                <i class="fas fa-hand-holding-usd me-2"></i>Loan Applications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="funds.php">
                                <i class="fas fa-money-bill-wave me-2"></i>Fund Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="token_logs.php">
                                <i class="fas fa-key me-2"></i>Token Logs
                            </a>
                        </li>
                        <?php if (isSuperAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="database_manager.php">
                                <i class="fas fa-database me-2"></i>Database Manager
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="staff.php">
                                <i class="fas fa-user-tie me-2"></i>Staff Management
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </nav>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4">
                    <div>
                        <h1 class="h2 mb-0">
                            <i class="fas fa-credit-card me-2 text-primary"></i>Individual Card Management
                        </h1>
                        <p class="text-muted mb-0">Enable/disable individual customer cards and manage account-specific settings</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="input-group me-2" style="width: 250px;">
                            <input type="text" class="form-control form-control-sm" id="quickUserSearch" 
                                   placeholder="Quick User ID lookup..." 
                                   onkeypress="if(event.key==='Enter') quickSearchUser()">
                            <button class="btn btn-outline-primary btn-sm" onclick="quickSearchUser()">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#issueCardModal">
                            <i class="fas fa-plus me-1"></i>Issue New Card
                        </button>
                    </div>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= htmlspecialchars($success) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= htmlspecialchars($error) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                

                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <h3 class="text-primary"><?= $stats['total'] ?></h3>
                                <p class="text-muted mb-0">Total Cards</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?= $stats['active'] ?></h3>
                                <p class="text-muted mb-0">Active</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <h3 class="text-danger"><?= $stats['blocked'] ?></h3>
                                <p class="text-muted mb-0">Blocked</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <h3 class="text-secondary"><?= $stats['disabled'] ?></h3>
                                <p class="text-muted mb-0">Disabled</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <h3 class="text-warning"><?= $stats['pending'] ?></h3>
                                <p class="text-muted mb-0">Pending</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card stats-card">
                            <div class="card-body text-center">
                                <h3 class="text-orange"><?= $stats['expired'] ?></h3>
                                <p class="text-muted mb-0">Expired</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters and Search -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-5">
                                <label for="search" class="form-label">Search by User ID or Customer Info</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       placeholder="Enter User ID (e.g., USRA1234567) or customer name..." 
                                       value="<?= htmlspecialchars($search) ?>">
                                <div class="form-text">Search by User ID for individual account management</div>
                            </div>
                            <div class="col-md-4">
                                <label for="filter" class="form-label">Status Filter</label>
                                <select class="form-select" id="filter" name="filter">
                                    <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                                    <option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="blocked" <?= $filter === 'blocked' ? 'selected' : '' ?>>Blocked</option>
                                    <option value="pending" <?= $filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="expired" <?= $filter === 'expired' ? 'selected' : '' ?>>Expired</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="fas fa-search"></i>
                                    </button>
                                    <a href="card_management.php" class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-times"></i>
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if (!empty($search) && $total_cards > 0): ?>
                <!-- User Account Summary -->
                <div class="card mb-3">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0"><i class="fas fa-user me-2"></i>Individual Account Management</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <p class="mb-1"><strong>Search Results for:</strong> "<?= htmlspecialchars($search) ?>"</p>
                                <p class="text-muted mb-0">Showing cards for individual account management. Use enable/disable buttons to control card access.</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="badge bg-primary fs-6"><?= $total_cards ?> card(s) found</span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Cards Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <?php if (!empty($search)): ?>
                                Individual Cards for "<?= htmlspecialchars($search) ?>" (<?= number_format($total_cards ?? 0) ?> found)
                            <?php else: ?>
                                All Cards (<?= number_format($total_cards ?? 0) ?> total)
                            <?php endif; ?>
                        </h5>
                    </div>
                    <div class="p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Card Number</th>
                                        <th>Type/Brand</th>
                                        <th>Status</th>
                                        <th>Account</th>
                                        <th>Limits</th>
                                        <th>Expires</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($cards)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">
                                                <i class="fas fa-credit-card fa-3x mb-3 d-block opacity-25"></i>
                                                No cards found matching your criteria
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($cards as $card): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar bg-primary text-white rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                            <?= strtoupper(substr($card['first_name'] ?? 'U', 0, 1)) ?>
                                                        </div>
                                                        <div>
                                                            <div class="fw-semibold"><?= htmlspecialchars(($card['first_name'] ?? '') . ' ' . ($card['last_name'] ?? '')) ?></div>
                                                            <small class="text-muted"><?= htmlspecialchars($card['email'] ?? '') ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="masked-card"><?= htmlspecialchars($card['card_number'] ?? 'N/A') ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark me-1"><?= ucfirst($card['card_type'] ?? 'N/A') ?></span>
                                                    <small class="text-muted"><?= ucfirst($card['card_brand'] ?? 'N/A') ?></small>
                                                </td>
                                                <td>
                                                    <?php
                                                    $status = $card['display_status'] ?? $card['card_status'];
                                                    $statusClass = 'status-' . str_replace('_', '-', $status);
                                                    ?>
                                                    <span class="badge card-status-badge <?= $statusClass ?>"><?= ucfirst(str_replace('_', ' ', $status)) ?></span>
                                                </td>
                                                <td>
                                                    <?php if (!empty($card['account_number'])): ?>
                                                        <div>
                                                            <small class="text-muted"><?= htmlspecialchars($card['account_number']) ?></small><br>
                                                            <strong>€<?= number_format($card['balance'] ?? 0, 2) ?></strong>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-muted">No account linked</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        Daily: €<?= number_format($card['daily_limit'] ?? 0, 0) ?><br>
                                                        ATM: €<?= number_format($card['atm_limit'] ?? 0, 0) ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <?php
                                                    $expiry = new DateTime($card['expiry_date']);
                                                    $now = new DateTime();
                                                    $isExpired = $expiry < $now;
                                                    ?>
                                                    <span class="<?= $isExpired ? 'text-danger' : 'text-muted' ?>">
                                                        <?= $expiry->format('m/y') ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <?php if ($status === 'active'): ?>
                                                            <button class="btn btn-sm btn-outline-warning" 
                                                                    onclick="disableCard(<?= $card['id'] ?>, '<?= htmlspecialchars($card['first_name'] . ' ' . $card['last_name'], ENT_QUOTES) ?>')" 
                                                                    title="Disable Card">
                                                                <i class="fas fa-ban"></i>
                                                            </button>
                                                        <?php elseif ($status === 'blocked'): ?>
                                                            <button class="btn btn-sm btn-outline-success" 
                                                                    onclick="enableCard(<?= $card['id'] ?>, '<?= htmlspecialchars($card['first_name'] . ' ' . $card['last_name'], ENT_QUOTES) ?>')" 
                                                                    title="Enable Card">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                        
                                                        <button class="btn btn-sm btn-outline-info" 
                                                                onclick="viewCardDetails(<?= $card['id'] ?>)" 
                                                                title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        
                                                        <button class="btn btn-sm btn-outline-primary" 
                                                                onclick="editCardLimits(<?= $card['id'] ?>)" 
                                                                title="Edit Limits">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Pagination -->
                <?php if (($total_pages ?? 0) > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination pagination-sm justify-content-center">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $page - 1 ?>&filter=<?= urlencode($filter) ?>&search=<?= urlencode($search) ?>">Previous</a>
                            </li>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=<?= $i ?>&filter=<?= urlencode($filter) ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?page=<?= $page + 1 ?>&filter=<?= urlencode($filter) ?>&search=<?= urlencode($search) ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <!-- Issue Card Modal -->
    <div class="modal fade" id="issueCardModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Issue New Card</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="issueCardForm">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="action" value="issue_card">
                        <div id="issueCardErrors" class="d-none"></div>
                        
                        <div class="mb-3">
                            <label class="form-label">User ID <span class="text-danger">*</span></label>
                            <input type="text" name="user_id" id="issueUserId" class="form-control" required placeholder="Enter User ID (e.g., USRA1234567)" pattern="USR[A-Z][A-Z0-9]{7}" title="Must be in format: USRA1234567">
                            <div class="invalid-feedback" id="issueUserIdFeedback"></div>
                            <div class="form-text">The user must already exist in the system</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Card Type</label>
                            <select name="card_type" class="form-select" required>
                                <option value="debit" selected>Debit Card</option>
                                <option value="credit">Credit Card</option>
                                <option value="prepaid">Prepaid Card</option>
                            </select>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-key me-2"></i>
                            <strong>PIN Generation:</strong> The card PIN will be automatically set to the last 4 numeric digits of the User ID.
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> The card will be automatically activated upon successful creation.
                            Card number and security details will be displayed after creation.
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" onclick="issueCard()" id="issueCardBtn">
                        <i class="fas fa-credit-card me-1"></i>Issue Card
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Details Modal -->
    <div class="modal fade" id="cardDetailsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-credit-card me-2"></i>Card Issued Successfully</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Card has been successfully issued!</strong>
                    </div>
                    
                    <div class="card-details-display">
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Cardholder:</strong>
                                <p id="cardholderName" class="mb-2"></p>
                            </div>
                            <div class="col-md-6">
                                <strong>Card Type:</strong>
                                <p id="cardType" class="mb-2"></p>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-8">
                                <strong>Card Number:</strong>
                                <p id="cardNumber" class="font-monospace mb-2"></p>
                            </div>
                            <div class="col-md-4">
                                <strong>CVV:</strong>
                                <p id="cardCVV" class="font-monospace mb-2"></p>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Expiry Date:</strong>
                                <p id="cardExpiry" class="font-monospace mb-2"></p>
                            </div>
                            <div class="col-md-6">
                                <strong>PIN:</strong>
                                <p id="cardPIN" class="font-monospace mb-2"></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning mt-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Important:</strong> Please save these details securely. This information will not be displayed again in full.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" onclick="printCardDetails()">
                        <i class="fas fa-print me-1"></i>Print Details
                    </button>
                    <button type="button" class="btn btn-success" data-bs-dismiss="modal">
                        <i class="fas fa-check me-1"></i>Done
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Block Card Modal -->
    <div class="modal fade" id="blockCardModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Block Card</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to block the card for <strong id="blockCardCustomer"></strong>?</p>
                    <div class="mb-3">
                        <label for="blockReason" class="form-label">Reason for blocking (optional)</label>
                        <textarea class="form-control" id="blockReason" rows="3" placeholder="Enter reason for blocking this card..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmBlockCard">Block Card</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Unblock Card Modal -->
    <div class="modal fade" id="unblockCardModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Unblock Card</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to unblock the card for <strong id="unblockCardCustomer"></strong>?</p>
                    <div class="mb-3">
                        <label for="unblockReason" class="form-label">Reason for unblocking (optional)</label>
                        <textarea class="form-control" id="unblockReason" rows="3" placeholder="Enter reason for unblocking this card..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="confirmUnblockCard">Unblock Card</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Disable Card Modal -->
    <div class="modal fade" id="disableCardModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Disable Card</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to disable the card for <strong id="disableCardCustomer"></strong>?</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Disabling a card will prevent all transactions until re-enabled.
                    </div>
                    <div class="mb-3">
                        <label for="disableReasonSelect" class="form-label">Reason for disabling</label>
                        <select class="form-select" id="disableReasonSelect" required>
                            <option value="">Select reason</option>
                            <option value="Suspicious activity">Suspicious activity</option>
                            <option value="Customer request">Customer request</option>
                            <option value="Lost/stolen card">Lost/stolen card</option>
                            <option value="Fraud prevention">Fraud prevention</option>
                            <option value="Account closure">Account closure</option>
                            <option value="Compliance issue">Compliance issue</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3" id="disableReasonOther" style="display: none;">
                        <label for="disableReason" class="form-label">Additional details</label>
                        <textarea class="form-control" id="disableReason" rows="2" placeholder="Enter additional details..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-warning" id="confirmDisableCard">Disable Card</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Card Modal -->
    <div class="modal fade" id="deleteCardModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Delete Card</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Warning:</strong> This action cannot be undone. The card will be permanently deleted.
                    </div>
                    <p>Are you sure you want to delete the card for <strong id="deleteCardCustomer"></strong>?</p>
                    <div class="mb-3">
                        <label for="deleteReason" class="form-label">Reason for deletion <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="deleteReason" rows="3" placeholder="Enter reason for deleting this card..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteCard">Delete Card</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Limits Modal -->
    <div class="modal fade" id="cardLimitsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Card Limits</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="cardLimitsForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="dailyLimit" class="form-label">Daily Limit (€)</label>
                                    <input type="number" class="form-control" id="dailyLimit" min="0" max="50000" step="1">
                                </div>
                                <div class="mb-3">
                                    <label for="atmLimit" class="form-label">ATM Withdrawal Limit (€)</label>
                                    <input type="number" class="form-control" id="atmLimit" min="0" max="5000" step="1">
                                </div>
                                <div class="mb-3">
                                    <label for="posLimit" class="form-label">POS Purchase Limit (€)</label>
                                    <input type="number" class="form-control" id="posLimit" min="0" max="10000" step="1">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="monthlyLimit" class="form-label">Monthly Limit (€)</label>
                                    <input type="number" class="form-control" id="monthlyLimit" min="0" max="100000" step="1">
                                </div>
                                <div class="mb-3">
                                    <label for="onlineLimit" class="form-label">Online Purchase Limit (€)</label>
                                    <input type="number" class="form-control" id="onlineLimit" min="0" max="10000" step="1">
                                </div>
                                <div class="mb-3">
                                    <label for="contactlessLimit" class="form-label">Contactless Limit (€)</label>
                                    <input type="number" class="form-control" id="contactlessLimit" min="0" max="200" step="1">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Limits</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Card Details Modal -->
    <div class="modal fade" id="cardDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-credit-card me-2"></i>Card Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="cardDetailsContent">
                        <div class="text-center">
                            <div class="spinner-border" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // CSRF token for AJAX requests
        const csrfToken = '<?= $_SESSION['csrf_token'] ?>';
        
        // Current card ID for modals
        let currentCardId = null;
        
        // Block card functionality
        function blockCard(cardId, customerName) {
            currentCardId = cardId;
            document.getElementById('blockCardCustomer').textContent = customerName;
            document.getElementById('blockReason').value = '';
            new bootstrap.Modal(document.getElementById('blockCardModal')).show();
        }
        
        document.getElementById('confirmBlockCard').addEventListener('click', function() {
            const reason = document.getElementById('blockReason').value;
            
            fetch('card_management.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'block_card',
                    card_id: currentCardId,
                    reason: reason,
                    csrf_token: csrfToken
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert('danger', data.message);
                }
                bootstrap.Modal.getInstance(document.getElementById('blockCardModal')).hide();
            })
            .catch(error => {
                showAlert('danger', 'Error: ' + error.message);
                bootstrap.Modal.getInstance(document.getElementById('blockCardModal')).hide();
            });
        });
        
        // Unblock card functionality
        function unblockCard(cardId, customerName) {
            currentCardId = cardId;
            document.getElementById('unblockCardCustomer').textContent = customerName;
            document.getElementById('unblockReason').value = '';
            new bootstrap.Modal(document.getElementById('unblockCardModal')).show();
        }
        
        document.getElementById('confirmUnblockCard').addEventListener('click', function() {
            const reason = document.getElementById('unblockReason').value;
            
            fetch('card_management.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'unblock_card',
                    card_id: currentCardId,
                    reason: reason,
                    csrf_token: csrfToken
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert('danger', data.message);
                }
                bootstrap.Modal.getInstance(document.getElementById('unblockCardModal')).hide();
            })
            .catch(error => {
                showAlert('danger', 'Error: ' + error.message);
                bootstrap.Modal.getInstance(document.getElementById('unblockCardModal')).hide();
            });
        });
        
        // Disable card functionality
        function disableCard(cardId, customerName) {
            currentCardId = cardId;
            document.getElementById('disableCardCustomer').textContent = customerName;
            document.getElementById('disableReason').value = '';
            new bootstrap.Modal(document.getElementById('disableCardModal')).show();
        }
        
        document.getElementById('confirmDisableCard').addEventListener('click', function() {
            const reasonSelect = document.getElementById('disableReasonSelect').value;
            const reasonText = document.getElementById('disableReason').value;
            const reason = reasonSelect === 'Other' ? reasonText : reasonSelect;
            
            if (!reasonSelect) {
                showAlert('warning', 'Please select a reason for disabling the card.');
                return;
            }
            
            if (reasonSelect === 'Other' && !reasonText.trim()) {
                showAlert('warning', 'Please provide additional details.');
                return;
            }
            
            fetch('card_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'disable_card',
                    card_id: currentCardId,
                    reason: reason,
                    csrf_token: csrfToken
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert('danger', data.message);
                }
                bootstrap.Modal.getInstance(document.getElementById('disableCardModal')).hide();
            })
            .catch(error => {
                showAlert('danger', 'Error: ' + error.message);
                bootstrap.Modal.getInstance(document.getElementById('disableCardModal')).hide();
            });
        });
        
        // Enable card functionality
        function enableCard(cardId, customerName) {
            if (confirm(`Are you sure you want to enable the card for ${customerName}?`)) {
                fetch('card_ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'enable_card',
                        card_id: cardId,
                        csrf_token: csrfToken
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('success', data.message);
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showAlert('danger', data.message);
                    }
                })
                .catch(error => {
                    showAlert('danger', 'Error: ' + error.message);
                });
            }
        }
        
        // Delete card functionality
        function deleteCard(cardId, customerName) {
            currentCardId = cardId;
            document.getElementById('deleteCardCustomer').textContent = customerName;
            document.getElementById('deleteReason').value = '';
            new bootstrap.Modal(document.getElementById('deleteCardModal')).show();
        }
        
        document.getElementById('confirmDeleteCard').addEventListener('click', function() {
            const reason = document.getElementById('deleteReason').value;
            
            if (!reason.trim()) {
                showAlert('warning', 'Please provide a reason for deleting the card.');
                return;
            }
            
            fetch('card_management.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'delete_card',
                    card_id: currentCardId,
                    reason: reason,
                    csrf_token: csrfToken
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert('danger', data.message);
                }
                bootstrap.Modal.getInstance(document.getElementById('deleteCardModal')).hide();
            })
            .catch(error => {
                showAlert('danger', 'Error: ' + error.message);
                bootstrap.Modal.getInstance(document.getElementById('deleteCardModal')).hide();
            });
        });
        
        // Card limits functionality
        function editCardLimits(cardId) {
            currentCardId = cardId;
            
            // Fetch current limits and populate form
            // For now, show modal with default values
            new bootstrap.Modal(document.getElementById('cardLimitsModal')).show();
        }
        
        document.getElementById('cardLimitsForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData();
            formData.append('action', 'update_limits');
            formData.append('card_id', currentCardId);
            formData.append('daily_limit', document.getElementById('dailyLimit').value);
            formData.append('monthly_limit', document.getElementById('monthlyLimit').value);
            formData.append('atm_limit', document.getElementById('atmLimit').value);
            formData.append('pos_limit', document.getElementById('posLimit').value);
            formData.append('online_limit', document.getElementById('onlineLimit').value);
            formData.append('contactless_limit', document.getElementById('contactlessLimit').value);
            formData.append('csrf_token', csrfToken);
            
            fetch('card_management.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert('danger', data.message);
                }
                bootstrap.Modal.getInstance(document.getElementById('cardLimitsModal')).hide();
            })
            .catch(error => {
                showAlert('danger', 'Error: ' + error.message);
                bootstrap.Modal.getInstance(document.getElementById('cardLimitsModal')).hide();
            });
        });
        
        // View card details with comprehensive account information
        function viewCardDetails(cardId) {
            // Show loading state
            document.getElementById('cardDetailsContent').innerHTML = `
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading card details...</p>
                </div>
            `;
            
            // Show modal
            new bootstrap.Modal(document.getElementById('cardDetailsModal')).show();
            
            // Fetch card details
            fetch('card_management.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'get_card_details',
                    card_id: cardId,
                    csrf_token: csrfToken
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayCardDetails(data.card, data.transactions);
                } else {
                    document.getElementById('cardDetailsContent').innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            ${data.message || 'Failed to load card details'}
                        </div>
                    `;
                }
            })
            .catch(error => {
                document.getElementById('cardDetailsContent').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Error loading card details: ${error.message}
                    </div>
                `;
            });
        }
        
        function displayCardDetails(card, transactions) {
            const statusClass = 'status-' + (card.display_status || card.card_status).replace('_', '-');
            const balance = parseFloat(card.balance || 0);
            
            document.getElementById('cardDetailsContent').innerHTML = `
                <div class="row">
                    <!-- Card Information -->
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-credit-card me-2"></i>Card Information</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td><strong>Card Number:</strong></td>
                                        <td>**** **** **** ${card.card_number ? card.card_number.slice(-4) : 'N/A'}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Card Type:</strong></td>
                                        <td>${card.card_type || 'Debit'}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td><span class="badge card-status-badge ${statusClass}">${(card.display_status || card.card_status || 'unknown').replace('_', ' ')}</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Expiry Date:</strong></td>
                                        <td>${card.expiry_date ? new Date(card.expiry_date).toLocaleDateString() : 'N/A'}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Issue Date:</strong></td>
                                        <td>${card.issue_date ? new Date(card.issue_date).toLocaleDateString() : 'N/A'}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Account Information -->
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-university me-2"></i>Account Information</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td><strong>Account Number:</strong></td>
                                        <td>${card.account_number || 'N/A'}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>IBAN:</strong></td>
                                        <td>${card.iban || 'N/A'}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Account Type:</strong></td>
                                        <td>${card.account_type || 'Personal'}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Current Balance:</strong></td>
                                        <td><strong class="text-${balance >= 0 ? 'success' : 'danger'}">€${balance.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <!-- Customer Information -->
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-user me-2"></i>Customer Information</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td><strong>Name:</strong></td>
                                        <td>${card.first_name || ''} ${card.last_name || ''}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td>${card.email || 'N/A'}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Phone:</strong></td>
                                        <td>${card.mobile_number || 'N/A'}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>User ID:</strong></td>
                                        <td>${card.user_id || 'N/A'}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card Limits -->
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-shield-alt me-2"></i>Card Limits</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td><strong>Daily Limit:</strong></td>
                                        <td>€${parseInt(card.daily_limit || 0).toLocaleString()}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>ATM Limit:</strong></td>
                                        <td>€${parseInt(card.atm_limit || 0).toLocaleString()}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Monthly Limit:</strong></td>
                                        <td>€${parseInt(card.monthly_limit || 0).toLocaleString()}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>POS Limit:</strong></td>
                                        <td>€${parseInt(card.pos_limit || 0).toLocaleString()}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                ${transactions.length > 0 ? `
                <div class="row mt-3">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-history me-2"></i>Recent Transactions</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Type</th>
                                                <th>Description</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            ${transactions.map(t => `
                                                <tr>
                                                    <td>${new Date(t.created_at).toLocaleDateString()}</td>
                                                    <td><span class="badge bg-secondary">${t.transaction_type}</span></td>
                                                                                                       <td>${t.description || 'N/A'}</td>
                                                    <td class="text-${parseFloat(t.amount) >= 0 ? 'success' : 'danger'}">
                                                        ${parseFloat(t.amount) >= 0 ? '+' : ''}€${Math.abs(parseFloat(t.amount)).toFixed(2)}
                                                    </td>
                                                    <td><span class="badge bg-${t.status === 'completed' ? 'success' : t.status === 'pending' ? 'warning' : 'danger'}">${t.status}</span></td>
                                                </tr>
                                            `).join('')}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                ` : `
                <div class="row mt-3">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center text-muted">
                        </div>
                    </div>
                </div>
                `}
            `;
        }
        
        // Utility function to show alerts
        function showAlert(type, message) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            const container = document.querySelector('main');
            const firstChild = container.firstElementChild;
            container.insertBefore(alertDiv, firstChild);
            
            // Auto-dismiss after 5 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }
        
        // Issue Card function
        function issueCard() {
            const form = document.getElementById('issueCardForm');
            const formData = new FormData(form);
            const errorBox = document.getElementById('issueCardErrors');
            const userIdInput = document.getElementById('issueUserId');
            const userIdFeedback = document.getElementById('issueUserIdFeedback');
            // Reset previous errors
            errorBox.className = 'd-none';
            errorBox.innerHTML = '';
            userIdInput.classList.remove('is-invalid','is-valid');
            userIdFeedback.textContent='';
            
            // Basic validation
            const userId = formData.get('user_id').trim();
            
            if (!userId) {
                userIdInput.classList.add('is-invalid');
                userIdFeedback.textContent = 'User ID is required';
                displayInlineErrors(['User ID is required']);
                return;
            }
            
            // Check if User ID has at least 4 numeric digits
            const numericDigits = userId.replace(/[^0-9]/g, '');
            if (numericDigits.length < 4) {
                userIdInput.classList.add('is-invalid');
                userIdFeedback.textContent = 'Must contain at least 4 numeric digits (used for PIN)';
                displayInlineErrors(['User ID must contain at least 4 numeric digits for PIN generation']);
                return;
            }
            userIdInput.classList.add('is-valid');
            
            // Show loading state
            const issueBtn = document.querySelector('#issueCardModal .btn-success');
            const originalText = issueBtn.innerHTML;
            issueBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Issuing...';
            issueBtn.disabled = true;
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Close issue modal
                    bootstrap.Modal.getInstance(document.getElementById('issueCardModal')).hide();
                    
                    // Show card details
                    showCardDetails(data.card_data);
                    
                    // Reset form
                    form.reset();
                    
                    showAlert('success', data.message);
                    
                    // Refresh the page to show new card
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    displayInlineErrors([data.message || 'Failed to issue card']);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                displayInlineErrors(['An error occurred while issuing the card']);
            })
            .finally(() => {
                // Restore button state
                issueBtn.innerHTML = originalText;
                issueBtn.disabled = false;
            });
        }

        function displayInlineErrors(messages) {
            const box = document.getElementById('issueCardErrors');
            if (!box) return;
            box.className = 'alert alert-danger';
            box.setAttribute('role','alert');
            box.innerHTML = '<ul class="mb-0 small">' + messages.map(m => `<li>${m}</li>`).join('') + '</ul>';
        }

        // Reset modal state on open
        document.getElementById('issueCardModal').addEventListener('show.bs.modal', () => {
            const box = document.getElementById('issueCardErrors');
            const userIdInput = document.getElementById('issueUserId');
            const userIdFeedback = document.getElementById('issueUserIdFeedback');
            if (box) { box.className='d-none'; box.innerHTML=''; }
            if (userIdInput){ userIdInput.classList.remove('is-invalid','is-valid'); }
            if (userIdFeedback){ userIdFeedback.textContent=''; }
        });
        
        // Show card details in modal
        function showCardDetails(cardData) {
            document.getElementById('cardholderName').textContent = cardData.user_name;
            document.getElementById('cardType').textContent = cardData.card_type.charAt(0).toUpperCase() + cardData.card_type.slice(1);
            document.getElementById('cardNumber').textContent = formatCardNumber(cardData.card_number);
            document.getElementById('cardCVV').textContent = cardData.cvv;
            document.getElementById('cardExpiry').textContent = cardData.expiry_date;
            document.getElementById('cardPIN').textContent = cardData.pin;
            
            // Show modal
            new bootstrap.Modal(document.getElementById('cardDetailsModal')).show();
        }
        
        // Format card number with spaces
        function formatCardNumber(cardNumber) {
            return cardNumber.replace(/(.{4})/g, '$1 ').trim();
        }
        
        // Print card details
        function printCardDetails() {
            const cardData = {
                name: document.getElementById('cardholderName').textContent,
                type: document.getElementById('cardType').textContent,
                number: document.getElementById('cardNumber').textContent,
                cvv: document.getElementById('cardCVV').textContent,
                expiry: document.getElementById('cardExpiry').textContent
            };
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Card Details - ${cardData.name}</title>
                        <style>
                            body { font-family: Arial, sans-serif; padding: 20px; }
                            .card-info { border: 2px solid #000; padding: 20px; margin: 20px 0; border-radius: 10px; }
                            .field { margin: 10px 0; }
                            .label { font-weight: bold; }
                            .value { font-family: monospace; font-size: 16px; }
                        </style>
                    </head>
                    <body>
                        <h1>EurosBanks - Card Details</h1>
                        <div class="card-info">
                            <div class="field">
                                <span class="label">Cardholder Name:</span><br>
                                <span class="value">${cardData.name}</span>
                            </div>
                            <div class="field">
                                <span class="label">Card Type:</span><br>
                                <span class="value">${cardData.type}</span>
                            </div>
                            <div class="field">
                                <span class="label">Card Number:</span><br>
                                <span class="value">${cardData.number}</span>
                            </div>
                            <div class="field">
                                <span class="label">CVV:</span><br>
                                <span class="value">${cardData.cvv}</span>
                            </div>
                            <div class="field">
                                <span class="label">Expiry Date:</span><br>
                                <span class="value">${cardData.expiry}</span>
                            </div>
                        </div>
                        <p><strong>Important:</strong> Keep these details secure and confidential.</p>
                    </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }
        

        
        // Quick user search functionality
        function quickSearchUser() {
            const userId = document.getElementById('quickUserSearch').value.trim();
            if (userId) {
                // Redirect to search for this specific user
                window.location.href = `card_management.php?search=${encodeURIComponent(userId)}`;
            }
        }
        
        // Handle disable reason dropdown
        document.getElementById('disableReasonSelect').addEventListener('change', function() {
            const otherDiv = document.getElementById('disableReasonOther');
            if (this.value === 'Other') {
                otherDiv.style.display = 'block';
            } else {
                otherDiv.style.display = 'none';
                document.getElementById('disableReason').value = '';
            }
        });
        
        // Auto-hide alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    if (alert.parentNode) {
                        alert.remove();
                    }
                }, 5000);
            });
            
            // Focus on quick search if no results and search term exists
            const urlParams = new URLSearchParams(window.location.search);
            const searchTerm = urlParams.get('search');
            if (searchTerm) {
                document.getElementById('quickUserSearch').value = searchTerm;
            }
        });
    </script>
</body>
</html>
<?php
// Include shared Change Password modal at end of body
require_once __DIR__ . '/includes/change_password_modal.php';
if (function_exists('renderChangePasswordModal')) { renderChangePasswordModal(); }
?>