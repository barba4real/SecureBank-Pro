<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';

// Log logout activity
if (isset($_SESSION['customer_id']) && isset($conn)) {
    try {
        $stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, ip_address, created_at) VALUES (?, 'logout', ?, NOW())");
        $stmt->bind_param('ss', $_SESSION['customer_id'], $_SERVER['REMOTE_ADDR']);
        $stmt->execute();
    } catch (Exception $e) {
        error_log('Logout log error: ' . $e->getMessage());
    }
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: login.php');
exit;
?>
