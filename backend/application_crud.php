<?php
error_reporting(0);
ini_set('display_errors', 0);
ob_start();

session_start();
try {
    require_once __DIR__ . '/db_connect.php';
} catch (Exception $e) {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

ob_clean();
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            $result = $conn->query("SELECT * FROM applications ORDER BY created_at DESC");
            $applications = [];
            while ($row = $result->fetch_assoc()) {
                $applications[] = $row;
            }
            echo json_encode($applications);
            break;
            
        case 'get':
            $id = $_GET['id'];
            $stmt = $conn->prepare("SELECT * FROM applications WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $application = $result->fetch_assoc();
            
            if ($application) {
                echo json_encode(['success' => true, 'application' => $application]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Application not found']);
            }
            break;
            
        case 'update':
            $id = $input['id'];
            $field = $input['field'];
            $value = $input['value'];
            
            $allowed_fields = ['application_id', 'application_type', 'status', 'notes'];
            if (!in_array($field, $allowed_fields)) {
                throw new Exception('Invalid field');
            }
            
            $stmt = $conn->prepare("UPDATE applications SET `$field` = ? WHERE id = ?");
            $stmt->bind_param('si', $value, $id);
            $success = $stmt->execute();
            
            echo json_encode(['success' => $success]);
            break;
            
        case 'delete':
            $id = $input['id'];
            
            $stmt = $conn->prepare("DELETE FROM applications WHERE id = ?");
            $stmt->bind_param('i', $id);
            $success = $stmt->execute();
            
            echo json_encode(['success' => $success]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>