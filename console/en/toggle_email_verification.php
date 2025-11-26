<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

$user_id = $_GET['user_id'] ?? '';
$current_status = $_GET['status'] ?? '0';

if ($user_id) {
    $new_status = $current_status == '1' ? 0 : 1;
    
    $stmt = $conn->prepare("UPDATE users SET email_verified = ? WHERE user_id = ?");
    $stmt->bind_param("is", $new_status, $user_id);
    $stmt->execute();
}

header('Location: customers.php');
exit;
?>