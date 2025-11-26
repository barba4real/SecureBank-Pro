<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

$doc_id = $_GET['id'] ?? '';

if (empty($doc_id)) {
    header('HTTP/1.0 404 Not Found');
    exit;
}

try {
    $stmt = $conn->prepare("SELECT * FROM user_documents WHERE document_id = ?");
    $stmt->bind_param("s", $doc_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $document = $result->fetch_assoc();
    
    if (!$document) {
        header('HTTP/1.0 404 Not Found');
        exit;
    }
    
    $file_path = '../../uploads/' . $document['file_name'];
    
    if (!file_exists($file_path)) {
        header('Content-Type: image/svg+xml');
        echo '<svg width="300" height="200" xmlns="http://www.w3.org/2000/svg">
                <rect width="100%" height="100%" fill="#f8f9fa"/>
                <text x="50%" y="50%" text-anchor="middle" dy=".3em" fill="#6c757d">Document Not Found</text>
              </svg>';
        exit;
    }
    
    $file_info = pathinfo($document['file_name']);
    $extension = strtolower($file_info['extension']);
    
    switch ($extension) {
        case 'pdf':
            header('Content-Type: application/pdf');
            break;
        case 'jpg':
        case 'jpeg':
            header('Content-Type: image/jpeg');
            break;
        case 'png':
            header('Content-Type: image/png');
            break;
        case 'gif':
            header('Content-Type: image/gif');
            break;
        default:
            header('Content-Type: application/octet-stream');
    }
    
    header('Content-Disposition: inline; filename="' . $document['file_name'] . '"');
    header('Content-Length: ' . filesize($file_path));
    readfile($file_path);
    
} catch (Exception $e) {
    header('HTTP/1.0 500 Internal Server Error');
    header('Content-Type: image/svg+xml');
    echo '<svg width="300" height="200" xmlns="http://www.w3.org/2000/svg">
            <rect width="100%" height="100%" fill="#f8f9fa"/>
            <text x="50%" y="50%" text-anchor="middle" dy=".3em" fill="#6c757d">Error Loading Document</text>
          </svg>';
}
?>