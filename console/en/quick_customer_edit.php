<?php
require_once 'simple_auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

$user_id = $_GET['id'] ?? '';
$action = $_GET['action'] ?? '';

if (empty($user_id) || empty($action)) {
    header('Location: customers.php');
    exit;
}

try {
    switch ($action) {
        case 'update_tier':
            $tier = $_GET['tier'] ?? 1;
            $stmt = $conn->prepare("UPDATE user_kyc_profiles SET tier_level = ? WHERE user_id = ?");
            $stmt->bind_param("is", $tier, $user_id);
            $stmt->execute();
            break;
            
        case 'activate':
            $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE user_id = ?");
            $stmt->bind_param("s", $user_id);
            $stmt->execute();
            break;
            
        case 'deactivate':
            $stmt = $conn->prepare("UPDATE users SET status = 'inactive' WHERE user_id = ?");
            $stmt->bind_param("s", $user_id);
            $stmt->execute();
            break;
    }
} catch (Exception $e) {
    // Handle error silently
}

header('Location: customers.php');
exit;
?>