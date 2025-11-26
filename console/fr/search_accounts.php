<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

$search = $_GET['search'] ?? '';
$customers = [];

if (strlen($search) >= 2) {
    try {
        $search_term = '%' . $conn->real_escape_string($search) . '%';
        $stmt = $conn->prepare("SELECT u.user_id, u.full_name, u.email, u.monthly_income, u.employment_status, u.credit_score FROM users u INNER JOIN accounts a ON u.user_id = a.user_id WHERE u.full_name LIKE ? OR u.email LIKE ? OR u.user_id LIKE ? OR a.account_number LIKE ? OR a.account_id LIKE ? GROUP BY u.user_id ORDER BY u.full_name LIMIT 10");
        $stmt->bind_param('sssss', $search_term, $search_term, $search_term, $search_term, $search_term);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $customers[] = $row;
        }
    } catch (Exception $e) {
        // Return empty array on error
    }
}

echo json_encode($customers);
?>