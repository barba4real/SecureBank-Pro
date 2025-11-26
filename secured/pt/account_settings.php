<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();
$customer_id = getCustomerId();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account_id = $_POST['account_id'] ?? '';
    $nickname = $_POST['nickname'] ?? '';
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    $sms_notifications = isset($_POST['sms_notifications']) ? 1 : 0;
    $daily_limit = floatval($_POST['daily_limit'] ?? 1000);
    
    try {
        $stmt = $conn->prepare("INSERT INTO account_settings (account_id, user_id, nickname, email_notifications, sms_notifications, daily_limit) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE nickname=?, email_notifications=?, sms_notifications=?, daily_limit=?");
        $stmt->bind_param('sssiidsiid', $account_id, $customer_id, $nickname, $email_notifications, $sms_notifications, $daily_limit, $nickname, $email_notifications, $sms_notifications, $daily_limit);
        $stmt->execute();
        
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    $account_id = $_GET['account_id'] ?? '';
    
    try {
        $stmt = $conn->prepare("SELECT * FROM account_settings WHERE account_id = ? AND user_id = ?");
        $stmt->bind_param('ss', $account_id, $customer_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if (!$result) {
            $result = [
                'nickname' => '',
                'email_notifications' => 1,
                'sms_notifications' => 1,
                'daily_limit' => 1000
            ];
        }
        
        echo json_encode(['success' => true, 'settings' => $result]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>