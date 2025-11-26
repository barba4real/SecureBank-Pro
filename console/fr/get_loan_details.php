<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

if (!isset($_GET['loan_id'])) {
    echo json_encode(['success' => false, 'error' => 'Loan ID required']);
    exit;
}

$loan_id = $_GET['loan_id'];

try {
    $stmt = $conn->prepare("SELECT la.*, u.full_name, u.email 
                           FROM loan_applications la 
                           LEFT JOIN users u ON la.user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci 
                           WHERE la.loan_id = ?");
    $stmt->bind_param('s', $loan_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($loan = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'loan' => $loan]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Loan not found']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>