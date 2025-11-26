<?php
session_start();
try {
    require_once '../db_connect.php';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

header('Content-Type: application/json');

// Admin authentication check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

$sql = "SELECT u.user_id, u.full_name, u.email, u.date_joined, a.account_number, a.account_type, a.status 
        FROM users u 
        LEFT JOIN account_associations aa ON u.id = aa.user_id AND aa.role = 'Owner'
        LEFT JOIN accounts a ON aa.account_id = a.id 
        ORDER BY u.date_joined DESC";

$result = $conn->query($sql);

if (!$result) {
    error_log("Database query failed: " . $conn->error);
    http_response_code(500);
    echo json_encode(['error' => 'Database query failed']);
    exit;
}

$users = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

echo json_encode($users);

$conn->close();
?>