<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

$user_id = $_GET['user_id'] ?? '';
$field = $_GET['field'] ?? '';
$value = $_GET['value'] ?? '';

if ($user_id === '' || empty($field) || $value === '') {
    echo json_encode(['success' => false, 'message' => "Missing parameters: user_id='$user_id', field='$field', value='$value'"]);
    exit;
}

$allowed_fields = ['sanctions_check', 'source_of_wealth', 'beneficial_ownership', 'tier_level'];
if (!in_array($field, $allowed_fields)) {
    echo json_encode(['success' => false, 'message' => 'Invalid field']);
    exit;
}

try {
    if ($field === 'tier_level') {
        $final_value = intval($value);
        
        // Check if record exists
        $check = $conn->prepare("SELECT COUNT(*) as count FROM user_kyc_profiles WHERE user_id = ?");
        $check->bind_param("s", $user_id);
        $check->execute();
        $result = $check->get_result();
        $count = $result->fetch_assoc()['count'];
        
        if ($count == 0) {
            // Create record with correct user_id
            $stmt = $conn->prepare("INSERT INTO user_kyc_profiles (user_id, tier_level) VALUES (?, ?)");
            $stmt->bind_param("si", $user_id, $final_value);
        } else {
            // Update existing record
            $stmt = $conn->prepare("UPDATE user_kyc_profiles SET tier_level = ? WHERE user_id = ?");
            $stmt->bind_param("is", $final_value, $user_id);
        }
        
        $stmt->execute();
        $affected = $stmt->affected_rows;
        echo json_encode(['success' => true, 'message' => "Tier updated for user $user_id (affected $affected rows)"]);
    } else {
        $final_value = $value === 'true' ? 1 : 0;
        
        $check = $conn->prepare("SELECT COUNT(*) as count FROM user_kyc_profiles WHERE user_id = ?");
        $check->bind_param("s", $user_id);
        $check->execute();
        $result = $check->get_result();
        $count = $result->fetch_assoc()['count'];
        
        if ($count == 0) {
            $stmt = $conn->prepare("INSERT INTO user_kyc_profiles (user_id, $field) VALUES (?, ?)");
            $stmt->bind_param("si", $user_id, $final_value);
        } else {
            $stmt = $conn->prepare("UPDATE user_kyc_profiles SET $field = ? WHERE user_id = ?");
            $stmt->bind_param("is", $final_value, $user_id);
        }
        
        $stmt->execute();
        echo json_encode(['success' => true, 'message' => 'Updated successfully']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>