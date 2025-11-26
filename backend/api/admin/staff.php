<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SESSION['admin_role'] !== 'super_admin') {
    echo json_encode(['success' => false, 'message' => 'Super admin access required']);
    exit;
}

try {
    require_once '../../db_connect.php';
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Get all staff members (hide super admins from regular admins)
        $sql = "SELECT id, username, email, role, status, last_login, created_at 
                FROM admin_users 
                ORDER BY created_at DESC";
        
        $result = $conn->query($sql);
        $staff = [];
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $staff[] = [
                    'id' => $row['id'],
                    'username' => $row['username'],
                    'email' => $row['email'],
                    'role' => $row['role'],
                    'status' => $row['status'],
                    'last_login' => $row['last_login'],
                    'created_at' => $row['created_at']
                ];
            }
        }
        
        echo json_encode(['success' => true, 'staff' => $staff]);
        
    } elseif ($method === 'POST') {
        // Create new staff member
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (!$data || empty($data['username']) || empty($data['email']) || empty($data['password']) || empty($data['role'])) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            exit;
        }
        
        $username = $data['username'];
        $email = $data['email'];
        $password = password_hash($data['password'], PASSWORD_BCRYPT);
        $role = $data['role'];
        $createdBy = $_SESSION['admin_id'];
        
        // Validate role
        if (!in_array($role, ['admin', 'super_admin'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid role']);
            exit;
        }
        
        // Check if username or email already exists
        $checkStmt = $conn->prepare("SELECT id FROM admin_users WHERE username = ? OR email = ?");
        $checkStmt->bind_param("ss", $username, $email);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Username or email already exists']);
            exit;
        }
        
        // Create new staff member
        $stmt = $conn->prepare("INSERT INTO admin_users (username, email, password_hash, role, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $username, $email, $password, $role, $createdBy);
        
        if ($stmt->execute()) {
            // Log activity
            $logStmt = $conn->prepare("INSERT INTO admin_activity_logs (admin_id, action, description) VALUES (?, 'create_staff', ?)");
            $description = "Created new {$role}: {$username}";
            $logStmt->bind_param("is", $createdBy, $description);
            $logStmt->execute();
            $logStmt->close();
            
            echo json_encode(['success' => true, 'message' => 'Staff member created successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create staff member']);
        }
        
        $stmt->close();
        $checkStmt->close();
        
    } elseif ($method === 'PUT') {
        // Update staff member
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (!$data || empty($data['id']) || empty($data['status'])) {
            echo json_encode(['success' => false, 'message' => 'ID and status are required']);
            exit;
        }
        
        $staffId = $data['id'];
        $status = $data['status'];
        
        if (!in_array($status, ['active', 'inactive'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid status']);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE admin_users SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $staffId);
        
        if ($stmt->execute()) {
            // Log activity
            $logStmt = $conn->prepare("INSERT INTO admin_activity_logs (admin_id, action, description) VALUES (?, 'update_staff', ?)");
            $description = "Updated staff member status to {$status}";
            $logStmt->bind_param("is", $_SESSION['admin_id'], $description);
            $logStmt->execute();
            $logStmt->close();
            
            echo json_encode(['success' => true, 'message' => 'Staff member updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update staff member']);
        }
        
        $stmt->close();
    }

} catch (Exception $e) {
    error_log("Staff API error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Operation failed']);
}

$conn->close();
?>