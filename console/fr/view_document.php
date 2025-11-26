<?php
require_once 'simple_auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

$doc_id = $_GET['id'] ?? '';

if (empty($doc_id)) {
    header('HTTP/1.0 404 Not Found');
    exit;
}

try {
    $stmt = $conn->prepare("SELECT file_path_id_document, document_type, file_name FROM user_documents WHERE document_id = ?");
    $stmt->bind_param("s", $doc_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($doc = $result->fetch_assoc()) {
        $file_path = $doc['file_path_id_document'];
        
        // Check if file exists
        if ($file_path && file_exists('../../' . $file_path)) {
            $file_info = pathinfo($file_path);
            $mime_type = 'image/jpeg'; // Default
            
            switch (strtolower($file_info['extension'])) {
                case 'jpg':
                case 'jpeg':
                    $mime_type = 'image/jpeg';
                    break;
                case 'png':
                    $mime_type = 'image/png';
                    break;
                case 'gif':
                    $mime_type = 'image/gif';
                    break;
                case 'pdf':
                    $mime_type = 'application/pdf';
                    break;
            }
            
            header('Content-Type: ' . $mime_type);
            header('Content-Length: ' . filesize('../../' . $file_path));
            readfile('../../' . $file_path);
        } else {
            // Show placeholder image
            header('Content-Type: image/svg+xml');
            echo '<svg width="300" height="200" xmlns="http://www.w3.org/2000/svg">
                    <rect width="100%" height="100%" fill="#f8f9fa"/>
                    <text x="50%" y="50%" text-anchor="middle" dy=".3em" fill="#6c757d">Document Not Found</text>
                  </svg>';
        }
    } else {
        header('HTTP/1.0 404 Not Found');
    }
    
} catch (Exception $e) {
    header('HTTP/1.0 500 Internal Server Error');
}
?>