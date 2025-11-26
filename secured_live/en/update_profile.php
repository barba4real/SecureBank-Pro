<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();

// Verify CSRF token
if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    die(json_encode(['success' => false, 'message' => 'Invalid security token']));
}

$customer_id = getCustomerId();
$response = ['success' => false, 'message' => ''];

try {
    $action = $_POST['action'] ?? 'update_profile';
    
    if ($action === 'change_password') {
        changePassword();
    } else {
        updateProfile();
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Profile update error: ' . $e->getMessage());
}

header('Content-Type: application/json');
echo json_encode($response);

function changePassword() {
    global $conn, $customer_id, $response;
    
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    
    if (strlen($new_password) < 8) {
        throw new Exception('Password must be at least 8 characters long');
    }
    
    // Verify current password
    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if (!$user || !password_verify($current_password, $user['password'])) {
        throw new Exception('Current password is incorrect');
    }
    
    // Update password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE user_id = ?");
    $stmt->bind_param('ss', $hashed_password, $customer_id);
    $stmt->execute();
    
    // Log activity
    logCustomerActivity('password_changed', 'Password changed successfully');
    
    $response = ['success' => true, 'message' => 'Password changed successfully'];
}

function updateProfile() {
    global $conn, $customer_id, $response;
    
    // Check for existing pending updates
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM profile_updates WHERE user_id = ? AND status = 'pending'");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $pending_count = $stmt->get_result()->fetch_assoc()['count'];
    
    if ($pending_count > 0) {
        throw new Exception('You already have a pending profile update. Please wait for approval.');
    }
    
    // Collect editable fields
    $updates = [
        'address' => trim($_POST['address'] ?? ''),
        'city' => trim($_POST['city'] ?? ''),
        'postal_code' => trim($_POST['postal_code'] ?? ''),
        'country' => trim($_POST['country'] ?? ''),
        'nationality' => trim($_POST['nationality'] ?? ''),
        'occupation' => trim($_POST['occupation'] ?? ''),
        'annual_income' => trim($_POST['annual_income'] ?? ''),
        'employment_status' => trim($_POST['employment_status'] ?? ''),
        'preferred_language' => trim($_POST['preferred_language'] ?? 'en')
    ];
    
    // Create profile update request
    $update_data = json_encode($updates);
    $stmt = $conn->prepare("INSERT INTO profile_updates (user_id, update_data, status, created_at, expires_at) VALUES (?, ?, 'pending', NOW(), DATE_ADD(NOW(), INTERVAL 72 HOUR))");
    $stmt->bind_param('ss', $customer_id, $update_data);
    $stmt->execute();
    
    // Update account status to under_review
    $stmt = $conn->prepare("UPDATE users SET account_status = 'under_review', updated_at = NOW() WHERE user_id = ?");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    
    // Log activity
    logCustomerActivity('profile_update_requested', 'Profile update submitted for review');
    
    $response = ['success' => true, 'message' => 'Profile update submitted successfully. Changes will be reviewed within 72 hours.'];
}
?>
