<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

function getDocTypeInFrench($type) {
    $translations = [
        'id_document' => 'Pièce d\'Identité',
        'proof_address' => 'Justificatif de Domicile',
        'joint_id_document' => 'Pièce d\'Identité Conjoint',
        'incorporation_cert' => 'Certificat d\'Incorporation',
        'guardian_id_document' => 'Pièce d\'Identité Tuteur'
    ];
    return $translations[$type] ?? ucfirst(str_replace('_', ' ', $type));
}

$user_id = $_GET['user_id'] ?? '';

if (empty($user_id)) {
    echo json_encode(['error' => 'ID utilisateur requis']);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT 
            document_id,
            document_type,
            file_path_id_document,
            file_path_proof_address,
            file_path_joint_id_document,
            file_path_incorporation_cert,
            file_path_guardian_id_document,
            document_number,
            issuing_country,
            uploaded_at
        FROM user_documents 
        WHERE user_id = ?
        ORDER BY uploaded_at DESC
    ");
    
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $documents = [];
    while ($row = $result->fetch_assoc()) {
        $doc_images = [];
        
        // Check each document type and add to images array if exists
        $image_types = [
            'id_document' => $row['file_path_id_document'],
            'proof_address' => $row['file_path_proof_address'],
            'joint_id_document' => $row['file_path_joint_id_document'],
            'incorporation_cert' => $row['file_path_incorporation_cert'],
            'guardian_id_document' => $row['file_path_guardian_id_document']
        ];
        
        foreach ($image_types as $type => $file_path) {
            if (!empty($file_path)) {
                $full_path = '../../uploads/' . $file_path;
                if (file_exists($full_path)) {
                    $doc_images[] = [
                        'type' => getDocTypeInFrench($type),
                        'path' => $file_path,
                        'url' => '../../uploads/' . $file_path
                    ];
                }
            }
        }
        
        if (!empty($doc_images)) {
            $documents[] = [
                'document_id' => $row['document_id'],
                'document_type' => $row['document_type'],
                'document_number' => $row['document_number'],
                'issuing_country' => $row['issuing_country'],
                'uploaded_at' => $row['uploaded_at'],
                'images' => $doc_images
            ];
        }
    }
    
    echo json_encode(['success' => true, 'documents' => $documents]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
