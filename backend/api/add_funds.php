<?php
session_start();
require_once '../db_connect.php';
header('Content-Type: application/json');

// Security Check: Ensure an admin is logged in
if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Admin authentication required.']);
    exit;
}

$input = file_get_contents('php://input');
if ($input === false) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}
$data = json_decode($input, true);
if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit;
}
$response = ['success' => false, 'message' => 'An error occurred.'];

if (empty($data['account_number']) || !isset($data['amount']) || !is_numeric($data['amount']) || empty($data['description'])) {
    $response['message'] = 'Account number, valid amount, and description are required.';
    echo json_encode($response);
    exit;
}

$accountNumber = $data['account_number'];
$amount = floatval($data['amount']);
$description = $data['description'];

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Amount must be positive']);
    exit;
}

$conn->begin_transaction();

try {
    // 1. Find the account by account number
    $stmt = $conn->prepare("SELECT id FROM accounts WHERE account_number = ?");
    if (!$stmt) {
        throw new Exception("Database prepare failed");
    }
    $stmt->bind_param("s", $accountNumber);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows !== 1) {
        throw new Exception("Account not found");
    }
    $account = $result->fetch_assoc();
    $account_id = $account['id'];
    $stmt->close();
    
    // 2. Credit the user's account
    $stmt_credit = $conn->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ?");
    $stmt_credit->bind_param("di", $amount, $account_id);
    $stmt_credit->execute();
    $stmt_credit->close();
    
    // 3. Log the credit transaction
    $txnId = 'TXN_ADMIN_' . bin2hex(random_bytes(8));
    $stmt_log = $conn->prepare("INSERT INTO transactions (transaction_id, account_id, type, amount, description) VALUES (?, ?, 'Credit', ?, ?)");
    $stmt_log->bind_param("sids", $txnId, $account_id, $amount, $description);
    $stmt_log->execute();
    $stmt_log->close();

    $conn->commit();
    $response = ['success' => true, 'message' => 'Funds added successfully.'];

} catch (Exception $e) {
    $conn->rollback();
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);
$conn->close();
?>