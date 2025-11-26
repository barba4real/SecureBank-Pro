<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

if ($_POST) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        echo 'error';
        exit;
    } elseif ($new_password !== $confirm_password) {
        echo 'error';
        exit;
    } elseif (strlen($new_password) < 8) {
        echo 'error';
        exit;
    } else {
        try {
            $stmt = $conn->prepare("SELECT password_hash FROM admin_users WHERE id = ?");
            $stmt->bind_param('i', $_SESSION['admin_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            
            if (password_verify($current_password, $user['password_hash'])) {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
                $stmt->bind_param('si', $new_hash, $_SESSION['admin_id']);
                $stmt->execute();
                
                // Log password change
                logSessionEvent('password_change', $_SESSION['admin_id'], $_SESSION['admin_username']);
                
                echo 'success';
                exit;
            } else {
                echo 'error';
                exit;
            }
        } catch (Exception $e) {
            echo 'error';
            exit;
        }
    }
}

// If not POST, redirect to customers
header('Location: customers.php');
exit;
?>
