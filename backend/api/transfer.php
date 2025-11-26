<?php
session_start();
require_once '../db_connect.php';
header('Content-Type: application/json');

// Security Check: Ensure user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_id"])) {
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$response = ['success' => false, 'message' => 'An error occurred.'];
$loggedInUserId = $_SESSION['user_id'];

// --- Validation ---
if (empty($data['fromAccount']) || empty($data['beneficiaryAccount']) || empty($data['amount']) || !is_numeric($data['amount']) || $data['amount'] <= 0) {
    $response['message'] = 'Invalid transfer details provided.';
    echo json_encode($response);
    exit;
}

$fromAccountNumber = $data['fromAccount'];
$beneficiaryAccountNumber = $data['beneficiaryAccount'];
$amount = floatval($data['amount']);
$reference = $data['reference'] ?? 'Funds Transfer';

// Prevent self-transfer
if ($fromAccountNumber === $beneficiaryAccountNumber) {
    $response['message'] = 'Cannot transfer to the same account.';
    echo json_encode($response);
    exit;
}

// --- Begin Database Transaction ---
$conn->begin_transaction();

try {
    // 1. Get sender's account ID and check balance
    $sqlSender = "SELECT a.id, a.balance FROM accounts a JOIN account_associations aa ON a.id = aa.account_id WHERE aa.user_id = ? AND a.account_number = ?";
    $stmtSender = $conn->prepare($sqlSender);
    $stmtSender->bind_param("is", $loggedInUserId, $fromAccountNumber);
    $stmtSender->execute();
    $resultSender = $stmtSender->get_result();

    if ($resultSender->num_rows !== 1) {
        throw new Exception("Sender account not found or you do not have permission to use it.");
    }
    $senderAccount = $resultSender->fetch_assoc();
    $senderAccountId = $senderAccount['id'];

    if ($senderAccount['balance'] < $amount) {
        throw new Exception("Insufficient funds.");
    }
    $stmtSender->close();

    // 2. Get beneficiary's account ID
    $sqlBeneficiary = "SELECT id FROM accounts WHERE account_number = ?";
    $stmtBeneficiary = $conn->prepare($sqlBeneficiary);
    $stmtBeneficiary->bind_param("s", $beneficiaryAccountNumber);
    $stmtBeneficiary->execute();
    $resultBeneficiary = $stmtBeneficiary->get_result();
    
    if ($resultBeneficiary->num_rows !== 1) {
        throw new Exception("Beneficiary account not found.");
    }
    $beneficiaryAccount = $resultBeneficiary->fetch_assoc();
    $beneficiaryAccountId = $beneficiaryAccount['id'];
    $stmtBeneficiary->close();

    // 3. Debit sender's account
    $stmtDebit = $conn->prepare("UPDATE accounts SET balance = balance - ? WHERE id = ?");
    $stmtDebit->bind_param("di", $amount, $senderAccountId);
    $stmtDebit->execute();
    $stmtDebit->close();

    // 4. Credit beneficiary's account
    $stmtCredit = $conn->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ?");
    $stmtCredit->bind_param("di", $amount, $beneficiaryAccountId);
    $stmtCredit->execute();
    $stmtCredit->close();

    // 5. Log debit transaction for sender
    $debitDesc = "Transfer to " . $beneficiaryAccountNumber . " | " . $reference;
    $stmtLogDebit = $conn->prepare("INSERT INTO transactions (transaction_id, account_id, type, amount, description) VALUES (?, ?, 'Debit', ?, ?)");
    $txnId1 = 'TXN' . bin2hex(random_bytes(8));
    $stmtLogDebit->bind_param("sids", $txnId1, $senderAccountId, $amount, $debitDesc);
    $stmtLogDebit->execute();
    $stmtLogDebit->close();

    // 6. Log credit transaction for beneficiary
    $creditDesc = "Transfer from " . $fromAccountNumber . " | " . $reference;
    $stmtLogCredit = $conn->prepare("INSERT INTO transactions (transaction_id, account_id, type, amount, description) VALUES (?, ?, 'Credit', ?, ?)");
    $txnId2 = 'TXN' . bin2hex(random_bytes(8));
    $stmtLogCredit->bind_param("sids", $txnId2, $beneficiaryAccountId, $amount, $creditDesc);
    $stmtLogCredit->execute();
    $stmtLogCredit->close();

    // If all queries were successful, commit the transaction
    $conn->commit();
    $response = ['success' => true, 'message' => 'Transfer successful!'];

} catch (Exception $e) {
    // If any step fails, roll back all database changes
    $conn->rollback();
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
$conn->close();
?>