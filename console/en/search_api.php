<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

$search = $_GET['q'] ?? '';
$type = $_GET['type'] ?? 'customers';

if (strlen($search) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

$results = [];

try {
    if ($type === 'customers') {
        $search_param = "%$search%";
        
        $sql = "SELECT u.user_id, u.full_name, u.email, u.status, 
                       up.mobile_number, up.city, up.country,
                       COALESCE(a.account_number, 'N/A') as account_number,
                       COALESCE(a.account_type, 'Standard') as account_type,
                       COALESCE(a.balance, 0) as balance
                FROM users u 
                LEFT JOIN user_profiles up ON u.user_id = up.user_id
                LEFT JOIN accounts a ON u.user_id = a.user_id
                WHERE u.full_name LIKE ? 
                   OR u.email LIKE ? 
                   OR u.user_id LIKE ?
                   OR a.account_number LIKE ?
                   OR up.mobile_number LIKE ?
                ORDER BY u.full_name ASC
                LIMIT 10";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssss", $search_param, $search_param, $search_param, $search_param, $search_param);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $results[] = [
                'id' => $row['user_id'],
                'name' => $row['full_name'],
                'email' => $row['email'],
                'phone' => $row['mobile_number'] ?? 'N/A',
                'account_number' => $row['account_number'],
                'account_type' => $row['account_type'],
                'status' => $row['status'],
                'balance' => number_format($row['balance'], 2),
                'location' => trim(($row['city'] ?? '') . ', ' . ($row['country'] ?? ''), ', ')
            ];
        }
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}

echo json_encode(['results' => $results]);
?>