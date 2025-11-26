<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    require_once '../../db_connect.php';
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || empty($data['user_id']) || !isset($data['amount']) || empty($data['description'])) {
    echo json_encode(['success' => false, 'message' => 'User ID, amount, and description required']);
    exit;
}

$userId = $data['user_id'];
$amount = floatval($data['amount']);
$description = $data['description'];

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Amount must be positive']);
    exit;
}

$conn->begin_transaction();

try {
    // Get account ID
    $stmt = $conn->prepare("SELECT a.id as account_id, a.account_number 
                           FROM accounts a 
                           JOIN users u ON a.user_id = u.id 
                           WHERE u.user_id = ?");
    $stmt->bind_param("s", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Account not found");
    }
    
    $account = $result->fetch_assoc();
    $accountId = $account['account_id'];
    $stmt->close();
    
    // Update balance
    $stmt = $conn->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ?");
    $stmt->bind_param("di", $amount, $accountId);
    $stmt->execute();
    $stmt->close();
    
    // Log transaction
    $txnId = 'TXN_ADMIN_' . bin2hex(random_bytes(8));
    $stmt = $conn->prepare("INSERT INTO transactions (transaction_id, account_id, type, amount, description, created_at) 
                           VALUES (?, ?, 'Credit', ?, ?, NOW())");
    $stmt->bind_param("sids", $txnId, $accountId, $amount, $description);
    $stmt->execute();
    $stmt->close();
    
    $conn->commit();
    echo json_encode(['success' => true, 'message' => "Successfully added €{$amount} to account"]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>