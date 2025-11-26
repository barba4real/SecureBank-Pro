<?php
session_start();
require_once 'db_connect.php';
require_once 'validate_transfer_token.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$user_id = $_SESSION['user_id'] ?? '';
$transfer_token = $data['transfer_token'] ?? '';
$recipient_account = $data['recipient_account'] ?? '';
$amount = floatval($data['amount'] ?? 0);
$description = $data['description'] ?? '';

if (empty($user_id) || empty($transfer_token) || empty($recipient_account) || $amount <= 0) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

try {
    // Validate transfer token
    $token_validation = validateTransferToken($transfer_token, $user_id, $amount);
    
    if (!$token_validation['valid']) {
        echo json_encode(['success' => false, 'error' => $token_validation['error']]);
        exit;
    }
    
    // Check sender account balance
    $balance_result = $conn->query("SELECT balance FROM accounts WHERE user_id = '$user_id'");
    $account = $balance_result->fetch_assoc();
    
    if (!$account || $account['balance'] < $amount) {
        echo json_encode(['success' => false, 'error' => 'Insufficient balance']);
        exit;
    }
    
    // Check recipient account exists
    $recipient_result = $conn->query("SELECT user_id FROM accounts WHERE account_number = '$recipient_account' OR user_id = '$recipient_account'");
    $recipient = $recipient_result->fetch_assoc();
    
    if (!$recipient) {
        echo json_encode(['success' => false, 'error' => 'Recipient account not found']);
        exit;
    }
    
    $recipient_user_id = $recipient['user_id'];
    
    // Process transfer
    $conn->begin_transaction();
    
    try {
        // Deduct from sender
        $conn->query("UPDATE accounts SET balance = balance - $amount, available_balance = available_balance - $amount WHERE user_id = '$user_id'");
        
        // Add to recipient
        $conn->query("UPDATE accounts SET balance = balance + $amount, available_balance = available_balance + $amount WHERE user_id = '$recipient_user_id'");
        
        // Create transaction records
        $transaction_id = 'TXN_' . uniqid();
        
        // Sender transaction
        $conn->query("INSERT INTO transactions (transaction_id, user_id, amount, transaction_type, status, description, created_at) 
                     VALUES ('$transaction_id', '$user_id', -$amount, 'transfer_out', 'completed', 'Transfer to $recipient_account: $description (Token: $transfer_token, Approved by: {$token_validation['generated_by']})', NOW())");
        
        // Recipient transaction
        $conn->query("INSERT INTO transactions (transaction_id, user_id, amount, transaction_type, status, description, created_at) 
                     VALUES ('$transaction_id', '$recipient_user_id', $amount, 'transfer_in', 'completed', 'Transfer from $user_id: $description (Admin approved)', NOW())");
        
        // Use the transfer token
        useTransferToken($transfer_token);
        
        $conn->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Transfer completed successfully',
            'transaction_id' => $transaction_id,
            'approved_by' => $token_validation['generated_by']
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Transfer failed: ' . $e->getMessage()]);
}
?>