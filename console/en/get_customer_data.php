<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

if (!isset($_GET['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'User ID required']);
    exit;
}

$user_id = $_GET['user_id'];

try {
    // Get customer data with all related information
    $stmt = $conn->prepare("
        SELECT u.*, up.date_of_birth, up.mobile_number, up.address, up.city, up.postcode, up.country, 
               up.employment_status, up.monthly_income, ukp.status as kyc_status, ukp.tier_level,
               a.account_number, a.balance, a.account_type, a.account_id, a.iban,
               (SELECT COUNT(*) FROM user_documents WHERE user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci) as document_count,
               (SELECT COUNT(*) FROM transactions WHERE user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci) as transaction_count,
               COALESCE(u.phone_verified, 0) as phone_verified,
               COALESCE(u.email_verified, 0) as email_verified
        FROM users u 
        LEFT JOIN user_profiles up ON u.user_id COLLATE utf8mb4_general_ci = up.user_id COLLATE utf8mb4_general_ci
        LEFT JOIN user_kyc_profiles ukp ON u.user_id COLLATE utf8mb4_general_ci = ukp.user_id COLLATE utf8mb4_general_ci
        LEFT JOIN accounts a ON u.user_id COLLATE utf8mb4_general_ci = a.user_id COLLATE utf8mb4_general_ci
        WHERE u.user_id = ?
    ");
    
    $stmt->bind_param('s', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($customer = $result->fetch_assoc()) {
        // Get loan information
        $loan_stmt = $conn->prepare("SELECT loan_id, loan_type, amount, status, monthly_payment FROM loan_applications WHERE user_id COLLATE utf8mb4_general_ci = ? ORDER BY created_at DESC LIMIT 5");
        $loan_stmt->bind_param('s', $user_id);
        $loan_stmt->execute();
        $loan_result = $loan_stmt->get_result();
        $customer['loans'] = $loan_result->fetch_all(MYSQLI_ASSOC);
        
        echo json_encode([
            'success' => true,
            'customer' => $customer
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Customer not found']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>