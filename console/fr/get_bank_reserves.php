<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

try {
    $result = $conn->query("SELECT SUM(amount) as total FROM bank_liquidity WHERE status = 'active'");
    $reserves = $result->fetch_assoc();
    
    echo json_encode([
        'total' => $reserves['total'] ?? 0,
        'formatted' => number_format($reserves['total'] ?? 0, 2)
    ]);
} catch (Exception $e) {
    echo json_encode(['total' => 0, 'error' => $e->getMessage()]);
}
?>
