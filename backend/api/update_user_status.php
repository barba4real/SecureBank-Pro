<?php
session_start();
require_once '../db_connect.php';
header('Content-Type: application/json');

// Security Check: Ensure an admin is logged in
if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Admin authentication required.']);
    exit;
}

$input = file_get_contents('php://input');
if ($input === false) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}
$data = json_decode($input, true);
if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit;
}
$response = ['success' => false, 'message' => 'An error occurred.'];

if (empty($data['user_id']) || empty($data['status'])) {
    $response['message'] = 'User ID and status are required.';
    echo json_encode($response);
    exit;
}

$userId = $data['user_id'];
$newStatus = $data['status'];

// Validate status
$allowedStatuses = ['Active', 'Pending', 'Suspended'];
if (!in_array($newStatus, $allowedStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    // Find the internal user database ID
    $stmt_user = $conn->prepare("SELECT id FROM users WHERE user_id = ?");
    $stmt_user->bind_param("s", $userId);
    $stmt_user->execute();
    $result_user = $stmt_user->get_result();
    if ($result_user->num_rows === 0) {
        throw new Exception("User not found.");
    }
    $user = $result_user->fetch_assoc();
    $user_db_id = $user['id'];
    $stmt_user->close();

    // Update the status in the accounts table
    $stmt_update = $conn->prepare("UPDATE accounts SET status = ? WHERE user_id = ?");
    $stmt_update->bind_param("si", $newStatus, $user_db_id);
    
    if ($stmt_update->execute()) {
        $response = ['success' => true, 'message' => 'User status updated successfully.'];
    } else {
        throw new Exception("Failed to update user status.");
    }
    $stmt_update->close();

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
$conn->close();
?>