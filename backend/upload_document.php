<?php
// Include the database connection file
try {
    require_once 'db_connect.php';
} catch (Exception $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Start a session (if you need to link uploads to a logged-in user session)
session_start();

// Set the response header to JSON
header('Content-Type: application/json');

// Initialize response array
$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Define upload directory (make sure this directory exists and is writable by your web server!)
// It's recommended to store uploads outside of the publicly accessible web root for security,
// but for simplicity in XAMPP, a subfolder of your project is common.
$upload_dir = realpath(__DIR__ . '/../uploads/') . DIRECTORY_SEPARATOR;
if (!$upload_dir || !is_dir($upload_dir)) {
    $upload_dir = __DIR__ . '/../uploads/';
}

// Ensure the upload directory exists
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true); // Create recursively with full permissions (adjust for production)
}

// Get user_id and document_type from the POST data
// These are sent by your script.js uploadFile function
$user_id = $_POST['user_id'] ?? '';
$document_type = $_POST['document_type'] ?? '';

if (empty($user_id) || empty($document_type)) {
    $response['message'] = 'User ID and document type are required.';
    error_log("[UPLOAD ERROR] User ID or document type missing. User ID: " . htmlspecialchars($user_id) . ", Doc Type: " . htmlspecialchars($document_type));
    echo json_encode($response);
    exit;
}

// Check if a file was actually uploaded
if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
    switch ($_FILES['document']['error'] ?? null) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            $response['message'] = 'Uploaded file exceeds maximum size.';
            break;
        case UPLOAD_ERR_PARTIAL:
            $response['message'] = 'File upload was interrupted.';
            break;
        case UPLOAD_ERR_NO_FILE:
            $response['message'] = 'No file was uploaded.';
            break;
        default:
            $response['message'] = 'Unknown file upload error.';
            break;
    }
    error_log("[UPLOAD ERROR] File upload failed: " . $response['message'] . " for User ID: " . htmlspecialchars($user_id) . ", Doc Type: " . htmlspecialchars($document_type));
    echo json_encode($response);
    exit;
}

$file_tmp_name = $_FILES['document']['tmp_name'];
$file_name = $_FILES['document']['name'];
$file_size = $_FILES['document']['size'];
$file_type = $_FILES['document']['type'];
$file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

// --- Basic File Validation ---
// Define allowed file extensions
$allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];
if (!in_array($file_ext, $allowed_extensions)) {
    $response['message'] = 'Invalid file type. Only JPG, JPEG, PNG, PDF are allowed.';
    error_log("[UPLOAD ERROR] Invalid file type: " . htmlspecialchars($file_ext) . " for User ID: " . htmlspecialchars($user_id) . ", Doc Type: " . htmlspecialchars($document_type));
    echo json_encode($response);
    exit;
}

// Define maximum file size (e.g., 5MB)
$max_file_size = 5 * 1024 * 1024; // 5 MB
if ($file_size > $max_file_size) {
    $response['message'] = 'File size exceeds 5MB limit.';
    error_log("[UPLOAD ERROR] File size too large: " . $file_size . " for User ID: " . htmlspecialchars($user_id) . ", Doc Type: " . htmlspecialchars($document_type));
    echo json_encode($response);
    exit;
}

// Generate a unique filename to prevent overwrites and security issues
$new_file_name = 'USR_' . preg_replace('/[^a-zA-Z0-9]/', '', $user_id) . '_' . preg_replace('/[^a-zA-Z0-9_]/', '', $document_type) . '_' . bin2hex(random_bytes(8)) . '.' . $file_ext;
$target_file_path = $upload_dir . $new_file_name;

// --- Move Uploaded File ---
if (move_uploaded_file($file_tmp_name, $target_file_path)) {
    // File successfully moved, now update the database
    try {
        // --- Database Update Logic (CRITICAL: Update user_documents table) ---
        // The column to update depends on $document_type (e.g., 'file_path_proof_address', 'file_path_id_document')

        $update_column = '';
        switch ($document_type) {
            case 'proof_of_address':
                $update_column = 'file_path_proof_address';
                break;
            case 'id_document':
                $update_column = 'file_path_id_document';
                break;
            case 'joint_id_document':
                $update_column = 'file_path_joint_id_document';
                break;
            case 'incorporation_cert':
                $update_column = 'file_path_incorporation_cert';
                break;
            case 'guardian_id_document':
                $update_column = 'file_path_guardian_id_document';
                break;
            default:
                throw new Exception("Invalid document type for database update: " . $document_type);
        }

        if (empty($update_column)) {
            throw new Exception("Document type '$document_type' does not map to a known database column.");
        }

        // The file path to store in DB should be relative to your web root or a consistent base.
        // E.g., 'uploads/USR_abc_proof_of_address_123.pdf'
        $db_file_path = 'uploads/' . $new_file_name; 
        
        // Validate column name against whitelist
        $allowed_columns = [
            'file_path_proof_address',
            'file_path_id_document',
            'file_path_joint_id_document',
            'file_path_incorporation_cert',
            'file_path_guardian_id_document'
        ];
        
        if (!in_array($update_column, $allowed_columns)) {
            throw new Exception("Invalid column name");
        }
        
        // Prepare the update statement with whitelisted column
        $sql = "UPDATE user_documents SET `{$update_column}` = ? WHERE user_id = ?";
        $stmt_update = $conn->prepare($sql);
        if (!$stmt_update) {
            throw new Exception("Database update prepare failed: " . $conn->error);
        }
        
        $stmt_update->bind_param("ss", $db_file_path, $user_id);
        
        if (!$stmt_update->execute()) {
            throw new Exception("Database update failed: " . $stmt_update->error);
        }
        $stmt_update->close();

        // Success response
        $response['success'] = true;
        $response['message'] = ucfirst(str_replace('_', ' ', $document_type)) . ' uploaded and recorded successfully!';
        $response['file_path'] = $db_file_path;
        error_log("[UPLOAD SUCCESS] User: " . htmlspecialchars($user_id) . ", Doc Type: " . htmlspecialchars($document_type) . ", Path: " . htmlspecialchars($db_file_path));

    } catch (Exception $e) {
        $response['message'] = 'Failed to update database after file upload: ' . $e->getMessage();
        error_log("[UPLOAD ERROR] Database update failed: " . $e->getMessage() . " on line " . $e->getLine() . " in " . $e->getFile());
    }
} else {
    $response['message'] = 'Failed to move uploaded file.';
    error_log("[UPLOAD ERROR] Failed to move file: " . ($_FILES['document']['error'] ?? 'unknown') . " for User ID: " . htmlspecialchars($user_id) . ", Doc Type: " . htmlspecialchars($document_type));
}

echo json_encode($response);

// Close the database connection
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>