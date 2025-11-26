<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!Security::validateCSRFToken($_POST['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token']);
    exit;
}

$customer_id = getCustomerId();
$account_id = $_POST['account_id'] ?? '';
$nickname = $_POST['nickname'] ?? '';
$notifications = isset($_POST['notifications']) ? 1 : 0;
$sms_alerts = isset($_POST['sms_alerts']) ? 1 : 0;
$daily_limit = floatval($_POST['daily_limit'] ?? 2000);

try {
    $stmt = $conn->prepare("INSERT INTO account_settings (user_id, account_id, nickname, notifications_enabled, sms_alerts, daily_limit) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE nickname = VALUES(nickname), notifications_enabled = VALUES(notifications_enabled), sms_alerts = VALUES(sms_alerts), daily_limit = VALUES(daily_limit)");
    $stmt->bind_param('sssiid', $customer_id, $account_id, $nickname, $notifications, $sms_alerts, $daily_limit);
    $stmt->execute();
    
    logCustomerActivity('account_settings_updated', "Updated settings for account $account_id");
    
    echo json_encode(['success' => true, 'message' => 'Account settings updated successfully']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error updating account settings']);
}
?>
