<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    require_once '../../db_connect.php';
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

try {
    $sql = "SELECT al.id, al.action, al.description, al.created_at,
                   au.username as admin_username
            FROM admin_activity_logs al 
            LEFT JOIN admin_users au ON al.admin_id = au.id 
            ORDER BY al.created_at DESC 
            LIMIT 100";
    
    $result = $conn->query($sql);
    $logs = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $logs[] = [
                'id' => $row['id'],
                'action' => $row['action'],
                'description' => $row['description'],
                'admin_username' => $row['admin_username'],
                'created_at' => $row['created_at']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'logs' => $logs
    ]);

} catch (Exception $e) {
    error_log("Activity logs API error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load activity logs']);
}

$conn->close();
?>