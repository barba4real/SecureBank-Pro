<?php
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';

function checkCustomerAuth() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['customer_logged_in']) || $_SESSION['customer_logged_in'] !== true) {
        header('Location: login.php');
        exit;
    }
}

function getCustomerId() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    return $_SESSION['customer_id'] ?? null;
}

function getCustomerName() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    return $_SESSION['customer_name'] ?? 'Customer';
}

function logCustomerActivity($action, $description = '') {
    global $conn;
    $user_id = getCustomerId();
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    
    if ($user_id) {
        try {
            $stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssss', $user_id, $action, $description, $ip_address);
            $stmt->execute();
        } catch (Exception $e) {
            // Log error but don't break functionality
            error_log('Activity log error: ' . $e->getMessage());
        }
    }
}
?>