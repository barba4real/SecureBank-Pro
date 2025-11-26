<?php
require_once '../db_connect.php';

$user_id = $_GET['user_id'] ?? '';

if (empty($user_id)) {
    echo json_encode(['error' => 'User ID required']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT document_id, document_type, file_name, file_path_id_document as file_path, verification_status FROM user_documents WHERE user_id = ?");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $documents = [];
    while ($row = $result->fetch_assoc()) {
        $documents[] = $row;
    }
    
    echo json_encode(['documents' => $documents]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>