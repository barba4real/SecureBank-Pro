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
    $sql = "SELECT d.id, d.document_type, d.file_path, d.status, d.uploaded_at,
                   u.full_name, u.email, u.user_id
            FROM documents d 
            LEFT JOIN users u ON d.user_id = u.id 
            ORDER BY d.uploaded_at DESC";
    
    $result = $conn->query($sql);
    $documents = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $documents[] = [
                'id' => $row['id'],
                'document_type' => $row['document_type'],
                'file_path' => $row['file_path'],
                'status' => $row['status'],
                'customer_name' => $row['full_name'],
                'customer_email' => $row['email'],
                'user_id' => $row['user_id'],
                'uploaded_at' => $row['uploaded_at']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'documents' => $documents
    ]);

} catch (Exception $e) {
    error_log("Documents API error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load documents']);
}

$conn->close();
?>