<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();

$customer_id = getCustomerId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php#transfer-section');
    exit;
}



// Verify CSRF token
if (!Security::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    header('Location: dashboard.php?transfer=error&msg=' . urlencode('Invalid security token'));
    exit;
}

try {
    $conn->begin_transaction();
    
    // Get form data
    $transfer_type = Security::sanitizeInput($_POST['transfer_type']);
    $from_account = Security::sanitizeInput($_POST['from_account']);
    $beneficiary_name = Security::sanitizeInput($_POST['beneficiary_name']);
    $beneficiary_iban = Security::sanitizeInput($_POST['beneficiary_iban']);
    $bank_name = Security::sanitizeInput($_POST['bank_name'] ?? '');
    $bic_code = Security::sanitizeInput($_POST['bic_code'] ?? '');
    $amount = floatval($_POST['amount']);
    $reference = Security::sanitizeInput($_POST['reference'] ?? '');
    $priority = Security::sanitizeInput($_POST['priority'] ?? 'standard');
    $purpose_code = Security::sanitizeInput($_POST['purpose_code'] ?? '');
    $execution_date = Security::sanitizeInput($_POST['execution_date'] ?? '');
    
    // Validate inputs
    if (empty($from_account) || empty($beneficiary_name) || empty($beneficiary_iban) || $amount <= 0) {
        throw new Exception('All required fields must be filled');
    }
    
    // Check daily/monthly limits
    $today = date('Y-m-d');
    $month_start = date('Y-m-01');
    
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as daily_total FROM transactions WHERE user_id = ? AND DATE(created_at) = ? AND transaction_type = 'transfer' AND status IN ('completed', 'pending')");
    $stmt->bind_param('ss', $customer_id, $today);
    $stmt->execute();
    $daily_used = $stmt->get_result()->fetch_assoc()['daily_total'];
    
    if (($daily_used + $amount) > 50000) {
        throw new Exception('Daily transfer limit exceeded (€50,000)');
    }
    
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as monthly_total FROM transactions WHERE user_id = ? AND DATE(created_at) >= ? AND transaction_type = 'transfer' AND status IN ('completed', 'pending')");
    $stmt->bind_param('ss', $customer_id, $month_start);
    $stmt->execute();
    $monthly_used = $stmt->get_result()->fetch_assoc()['monthly_total'];
    
    if (($monthly_used + $amount) > 200000) {
        throw new Exception('Monthly transfer limit exceeded (€200,000)');
    }
    
    // Calculate fees and check balance atomically
    $fee = 1.50;
    if ($priority === 'express') $fee = 3.50;
    if ($priority === 'instant') $fee = 6.00;
    $total_debit = $amount + $fee;
    
    // Verify account exists and has sufficient balance
    $stmt = $conn->prepare("SELECT balance FROM accounts WHERE user_id = ? AND account_number = ? AND balance >= ?");
    $stmt->bind_param('ssd', $customer_id, $from_account, $total_debit);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) {
        throw new Exception('Insufficient balance or invalid account');
    }
    
    // Generate transaction ID
    $transaction_id = 'TXN_' . strtoupper(bin2hex(random_bytes(8)));
    
    // Simple transfer approval logic (replace transfer_integration dependency)
    $requires_approval = ($amount > 10000) || ($amount > 5000 && $priority === 'instant');
    $status = $requires_approval ? 'pending' : 'completed';
    
    // Create transaction record
    $stmt = $conn->prepare("INSERT INTO transactions (transaction_id, user_id, from_account, to_account, amount, transaction_type, name, status, created_at) VALUES (?, ?, ?, ?, ?, 'transfer', ?, ?, NOW())");
    $description = "Transfer to " . $beneficiary_name . ($reference ? " - " . $reference : "");
    $stmt->bind_param('ssssdss', $transaction_id, $customer_id, $from_account, $beneficiary_iban, $amount, $description, $status);
    $stmt->execute();
    
    // Create transfer token for admin approval if needed
    $transfer_token = null;
    if ($requires_approval) {
        $transfer_token = 'TKN' . str_pad(rand(10000000, 99999999), 8, '0', STR_PAD_LEFT);
    }
    
    // Create detailed transfer log (skip if table doesn't exist)
    try {
        $stmt = $conn->prepare("INSERT INTO transfer_logs (transfer_token, transaction_id, user_id, transfer_type, from_account, beneficiary_name, beneficiary_iban, bank_name, bic_code, amount, fee, reference, priority, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param('sssssssssddsss', $transfer_token, $transaction_id, $customer_id, $transfer_type, $from_account, $beneficiary_name, $beneficiary_iban, $bank_name, $bic_code, $amount, $fee, $reference, $priority, $status);
        $stmt->execute();
    } catch (mysqli_sql_exception $e) {
        // Continue if transfer_logs table doesn't exist
    }
    
    // Debit from source account atomically
    $stmt = $conn->prepare("UPDATE accounts SET balance = balance - ? WHERE user_id = ? AND account_number = ? AND balance >= ?");
    $stmt->bind_param('dssd', $total_debit, $customer_id, $from_account, $total_debit);
    $stmt->execute();
    
    if ($stmt->affected_rows === 0) {
        throw new Exception('Insufficient balance or account not found');
    }
    
    // Check if destination is internal account and credit if auto-approved
    if (!$requires_approval) {
        // Simple check: if beneficiary IBAN exists in our accounts table, it's internal
        $stmt = $conn->prepare("SELECT account_id FROM accounts WHERE account_number = ?");
        $stmt->bind_param('s', $beneficiary_iban);
        $stmt->execute();
        $is_internal = $stmt->get_result()->fetch_assoc();
        
        if ($is_internal) {
            $stmt = $conn->prepare("UPDATE accounts SET balance = balance + ? WHERE account_number = ?");
            $stmt->bind_param('ds', $amount, $beneficiary_iban);
            $stmt->execute();
        }
    }
    
    // Log customer activity
    logCustomerActivity('transfer_initiated', "Transfer of €" . number_format($amount, 2) . " to " . $beneficiary_name);
    
    $conn->commit();
    
    // Redirect with success (no token in URL for security)
    $redirect_params = 'transfer=success&txn=' . urlencode($transaction_id);
    if ($transfer_token) {
        $redirect_params .= '&approval=required';
        // Store token securely in session for internal tracking only
        $_SESSION['last_transfer_token'] = $transfer_token;
    } else {
        $redirect_params .= '&approval=auto';
    }
    header('Location: dashboard.php?' . $redirect_params . '#transfer-section');
    exit;
    
} catch (Exception $e) {
    $conn->rollback();
    header('Location: dashboard.php?transfer=error&msg=' . urlencode($e->getMessage()) . '#transfer-section');
    exit;
}
?>