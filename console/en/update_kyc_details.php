<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

$user_id = $_POST['user_id'] ?? '';
$action = $_POST['action'] ?? 'tier';

if (empty($user_id)) {
    echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
    exit;
}

// Convert old user ID format to new format if needed
$new_user_id = $user_id;
if (preg_match('/^USR_[a-fA-F0-9]+$/', $user_id)) {
    $letters = 'ABCDEFGHIJKLMNPQRSTUVWXYZ';
    $random_letter = $letters[random_int(0, 24)];
    $hex_part = substr($user_id, 4, 7);
    $new_user_id = 'USR' . $random_letter . strtoupper($hex_part);
    
    // Update user_id in all related tables
    $stmt1 = $conn->prepare("UPDATE users SET user_id = ? WHERE user_id = ?");
    $stmt1->bind_param('ss', $new_user_id, $user_id);
    $stmt1->execute();
    
    $stmt2 = $conn->prepare("UPDATE user_profiles SET user_id = ? WHERE user_id = ?");
    $stmt2->bind_param('ss', $new_user_id, $user_id);
    $stmt2->execute();
    
    $stmt3 = $conn->prepare("UPDATE accounts SET user_id = ? WHERE user_id = ?");
    $stmt3->bind_param('ss', $new_user_id, $user_id);
    $stmt3->execute();
    
    $stmt4 = $conn->prepare("UPDATE user_kyc_profiles SET user_id = ? WHERE user_id = ?");
    $stmt4->bind_param('ss', $new_user_id, $user_id);
    $stmt4->execute();
    
    $stmt5 = $conn->prepare("UPDATE user_documents SET user_id = ? WHERE user_id = ?");
    $stmt5->bind_param('ss', $new_user_id, $user_id);
    $stmt5->execute();
    
    $stmt6 = $conn->prepare("UPDATE transactions SET user_id = ? WHERE user_id = ?");
    $stmt6->bind_param('ss', $new_user_id, $user_id);
    $stmt6->execute();
    
    $user_id = $new_user_id;
    error_log("User ID converted from $user_id to $new_user_id");
}

try {
    if ($action === 'compliance') {
        $sanctions_check = isset($_POST['sanctions_check']) ? intval($_POST['sanctions_check']) : 0;
        $source_of_wealth = isset($_POST['source_of_wealth']) ? intval($_POST['source_of_wealth']) : 0;
        $beneficial_ownership = isset($_POST['beneficial_ownership']) ? intval($_POST['beneficial_ownership']) : 0;
        
        // Check if KYC profile exists, create if not
        $check = $conn->prepare("SELECT id FROM user_kyc_profiles WHERE user_id = ?");
        $check->bind_param('s', $user_id);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows == 0) {
            $stmt = $conn->prepare("INSERT INTO user_kyc_profiles (user_id, sanctions_check, source_of_wealth, beneficial_ownership, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->bind_param('siii', $user_id, $sanctions_check, $source_of_wealth, $beneficial_ownership);
        } else {
            $stmt = $conn->prepare("UPDATE user_kyc_profiles SET sanctions_check = ?, source_of_wealth = ?, beneficial_ownership = ?, updated_at = NOW() WHERE user_id = ?");
            $stmt->bind_param('iiis', $sanctions_check, $source_of_wealth, $beneficial_ownership, $user_id);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Compliance status updated successfully', 'new_user_id' => $user_id]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to update compliance status']);
        }
        
    } elseif ($action === 'tier') {
        $tier_level = intval($_POST['tier_level'] ?? 1);
        
        // Validate tier level
        if ($tier_level < 1 || $tier_level > 4) {
            echo json_encode(['success' => false, 'error' => 'Invalid tier level. Must be between 1 and 4.']);
            exit;
        }
        
        // Check if KYC profile exists, create if not
        $check = $conn->prepare("SELECT id FROM user_kyc_profiles WHERE user_id = ?");
        $check->bind_param('s', $user_id);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows == 0) {
            $stmt = $conn->prepare("INSERT INTO user_kyc_profiles (user_id, tier_level, created_at) VALUES (?, ?, NOW())");
            $stmt->bind_param('si', $user_id, $tier_level);
        } else {
            $stmt = $conn->prepare("UPDATE user_kyc_profiles SET tier_level = ?, updated_at = NOW() WHERE user_id = ?");
            $stmt->bind_param('is', $tier_level, $user_id);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => "Tier updated to Level $tier_level successfully", 'new_user_id' => $user_id]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to update tier level']);
        }
        
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action specified']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>