<?php
session_start();
require_once '../db_connect.php';
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_id"])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit;
}

$user_db_id = $_SESSION['user_id'];
$response = ['success' => false, 'data' => []];

try {
    $data = [];

    // 1. Get User's Full Name
    $stmt = $conn->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_db_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $data['userName'] = $user['full_name'];
    $stmt->close();

    // 2. Get User's Accounts and Balances
    $sql = "SELECT a.account_number, a.account_type, a.balance 
            FROM accounts a
            JOIN account_associations aa ON a.id = aa.account_id
            WHERE aa.user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_db_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $accounts = [];
    while($row = $result->fetch_assoc()) {
        $accounts[] = $row;
    }
    $data['accounts'] = $accounts;
    $stmt->close();

    // 3. Get Recent Transactions (for all of the user's accounts)
    $sql = "SELECT t.transaction_date, t.description, t.amount, t.type
            FROM transactions t
            WHERE t.account_id IN (SELECT account_id FROM account_associations WHERE user_id = ?)
            ORDER BY t.transaction_date DESC
            LIMIT 5"; // Get the 5 most recent transactions
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_db_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $transactions = [];
    while($row = $result->fetch_assoc()) {
        $transactions[] = $row;
    }
    $data['transactions'] = $transactions;
    $stmt->close();
    
    $response = ['success' => true, 'data' => $data];

} catch (Exception $e) {
    $response['message'] = 'Database query failed: ' . $e->getMessage();
}

echo json_encode($response);
$conn->close();
?>