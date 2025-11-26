<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../backend/db_connect.php';

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

function generateTransactionId(): string {
    $timestamp = date('ymdHis');
    $random_hex = strtoupper(bin2hex(random_bytes(4)));
    $micro = substr(str_replace('.', '', microtime(true)), -4);
    return 'TXN' . $timestamp . $random_hex . $micro;
}

function finalizeTransferBalances($conn, $transaction_id, $customer_id) {
    try {
        $stmt = $conn->prepare("SELECT from_account, amount, fee, balance_finalized FROM transfer_logs WHERE transaction_id = ? AND user_id = ?");
        $stmt->bind_param('ss', $transaction_id, $customer_id);
        $stmt->execute();
        $transfer = $stmt->get_result()->fetch_assoc();
        
        if (!$transfer) {
            return ['success' => false, 'error' => 'Transfer not found'];
        }
        
        if ($transfer['balance_finalized']) {
            return ['success' => true, 'message' => 'Already finalized'];
        }
        
        $total_deduction = $transfer['amount'] + $transfer['fee'];
        
        $stmt = $conn->prepare("
            UPDATE accounts 
            SET 
                ledger_balance = ledger_balance - ?,
                book_balance = book_balance - ?
            WHERE user_id = ? AND account_number = ?
        ");
        $stmt->bind_param('ddss', $total_deduction, $total_deduction, $customer_id, $transfer['from_account']);
        
        if (!$stmt->execute()) {
            return ['success' => false, 'error' => 'Failed to update balances'];
        }
        
        $stmt = $conn->prepare("SELECT beneficiary_iban, beneficiary_name FROM transfer_logs WHERE transaction_id = ?");
        $stmt->bind_param('s', $transaction_id);
        $stmt->execute();
        $details = $stmt->get_result()->fetch_assoc();
        
        $stmt = $conn->prepare("
            INSERT INTO transactions (transaction_id, user_id, from_account, to_account, amount, transaction_type, name, status, created_at) 
            VALUES (?, ?, ?, ?, ?, 'transfer', ?, 'completed', NOW())
        ");
        $description = "Transfer to " . $details['beneficiary_name'];
        $stmt->bind_param('ssssds', $transaction_id, $customer_id, $transfer['from_account'], $details['beneficiary_iban'], $transfer['amount'], $description);
        $stmt->execute();
        
        $stmt = $conn->prepare("
            INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) 
            VALUES (?, 'transfer_completed', ?, ?, NOW())
        ");
        $description = "Transfer completed: €" . number_format($total_deduction, 2) . " to " . $details['beneficiary_name'];
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt->bind_param('sss', $customer_id, $description, $ip_address);
        $stmt->execute();
        
        return ['success' => true, 'message' => 'Transfer finalized successfully'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

header('Content-Type: application/json');

$customer_id = $_SESSION['customer_id'];
$token = strtoupper(trim($_POST['token'] ?? ''));
$transaction_id = $_POST['transaction_id'] ?? '';
$beneficiary_iban  = strtoupper(str_replace(' ', '', trim($_POST['beneficiary_iban'] ?? '')));
$amount            = isset($_POST['amount']) ? (float)$_POST['amount'] : null;
$transfer_type     = trim($_POST['transfer_type']      ?? '');
$from_account      = trim($_POST['from_account']       ?? '');
$beneficiary_name  = trim($_POST['beneficiary_name']   ?? '');
$reference         = trim($_POST['reference']          ?? '');
$execution_date_in = trim($_POST['execution_date']     ?? '');
$priority          = strtolower(trim($_POST['priority'] ?? ''));
$bank_name         = trim($_POST['bank_name']          ?? '');
$bic_code          = trim($_POST['bic_code']           ?? '');

if ($beneficiary_iban === '') {
    $beneficiary_iban = null;
}
$trusted_transfer = isset($_POST['trusted_transfer']) && $_POST['trusted_transfer'] == '1';

$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

if (!$token || !$transaction_id) {
    $error_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_error', 'Invalid token verification attempt - missing token or transaction ID', ?, NOW())");
    $error_stmt->bind_param('ss', $customer_id, $ip_address);
    $error_stmt->execute();
    
    echo json_encode(['success' => false, 'error' => 'Token and transaction ID required']);
    exit;
}

$current_stage = 1;
if (strpos($token, 'ZTKN') === 0) $current_stage = 2;
elseif (strpos($token, 'ETKN') === 0) $current_stage = 3;
elseif (strpos($token, 'ATKN') === 0) $current_stage = 4;

$stmt = $conn->prepare("SELECT * FROM transfer_logs WHERE transfer_token = ? AND transaction_id = ? AND user_id = ? LIMIT 1");
$stmt->bind_param('sss', $token, $transaction_id, $customer_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    $error_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_error', 'Invalid token verification attempt - token not found', ?, NOW())");
    $error_stmt->bind_param('ss', $customer_id, $ip_address);
    $error_stmt->execute();
    
    echo json_encode(['success' => false, 'error' => 'Invalid token. Please check your token and try again.']);
    exit;
}

if ($row['status'] === 'used') {
    $error_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_error', 'Token reuse attempt - token already used', ?, NOW())");
    $error_stmt->bind_param('ss', $customer_id, $ip_address);
    $error_stmt->execute();
    
    echo json_encode(['success' => false, 'error' => 'Token has already been used. Please request a new token.']);
    exit;
}

if ($row['status'] !== 'pending') {
    $error_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_error', 'Invalid token status: ' . ?, ?, NOW())");
    $error_stmt->bind_param('sss', $customer_id, $row['status'], $ip_address);
    $error_stmt->execute();
    
    echo json_encode(['success' => false, 'error' => 'Token is not valid for verification. Status: ' . $row['status']]);
    exit;
}

if ($beneficiary_iban === null) $beneficiary_iban = $row['beneficiary_iban'];
if ($amount === null) $amount = (float)$row['amount'];
if ($transfer_type === '') $transfer_type = $row['transfer_type'];
if ($from_account === '') $from_account = $row['from_account'];
if ($beneficiary_name === '') $beneficiary_name = $row['beneficiary_name'];
if ($bank_name === '') $bank_name = $row['bank_name'];
if ($bic_code === '') $bic_code = $row['bic_code'];
if ($reference === '') $reference = $row['reference'];
if ($priority === '') $priority = $row['priority'];
if ($execution_date_in === '') $execution_date_in = $row['execution_date'];

$log_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_verification', ?, ?, NOW())");
$log_description = "Token verification attempt for transaction " . substr($transaction_id, -8) . " prefix " . substr($token, 0, 4);
$log_stmt->bind_param('sss', $customer_id, $log_description, $ip_address);
$log_stmt->execute();

$beneficiary_iban_row = $row['beneficiary_iban'];
$max_completed_stage = 0;
try {
    $stmt = $conn->prepare("SELECT MAX(verification_stage) as max_stage FROM beneficiary_verification WHERE user_id = ? AND beneficiary_iban = ?");
    $stmt->bind_param('ss', $customer_id, $beneficiary_iban_row);
    $stmt->execute();
    $max_completed_stage = (int)($stmt->get_result()->fetch_assoc()['max_stage'] ?? 0);
} catch (mysqli_sql_exception $e) {
    $max_completed_stage = 0;
}

$stmt = $conn->prepare("UPDATE transfer_logs SET status = 'used' WHERE transfer_token = ? AND transaction_id = ?");
$stmt->bind_param('ss', $token, $transaction_id);
$stmt->execute();

try {
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $token_usage_stmt = $conn->prepare("UPDATE token_generation_logs SET token_status='used', submitted_at=NOW(), approved_at=NOW(), first_viewed_at = COALESCE(first_viewed_at, NOW()), updated_at=NOW() WHERE token_id=? AND transaction_id=?");
    $token_usage_stmt->bind_param('ss', $token, $transaction_id);
    $token_usage_stmt->execute();
    $activity_description = "Token {$token} used successfully.";
    $activity_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_used', ?, ?, NOW())");
    $activity_stmt->bind_param('sss', $customer_id, $activity_description, $ip_address);
    $activity_stmt->execute();
    $today = date('Y-m-d');
    $stats_update = $conn->prepare("INSERT INTO token_statistics_daily (stats_date, tokens_used) VALUES (?,1) ON DUPLICATE KEY UPDATE tokens_used = tokens_used + 1, updated_at = NOW()");
    $stats_update->bind_param('s', $today);
    $stats_update->execute();
} catch(Exception $e) { error_log('Token usage logging error: '.$e->getMessage()); }

try {
    $stmt = $conn->prepare("INSERT INTO beneficiary_verification (user_id, beneficiary_iban, verification_stage, verified_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE verification_stage = GREATEST(verification_stage, VALUES(verification_stage)), verified_at = NOW()");
    $stmt->bind_param('ssi', $customer_id, $beneficiary_iban_row, $current_stage);
    $stmt->execute();
} catch (mysqli_sql_exception $e) {
    error_log('Beneficiary verification table issue: ' . $e->getMessage());
}

$next_stage = $current_stage + 1;

if ($trusted_transfer && $current_stage == 4 && strpos($token, 'ATKN') === 0) {
    try {
        $conn->begin_transaction();
        
        $finalize_result = finalizeTransferBalances($conn, $transaction_id, $customer_id);
        if (!$finalize_result['success']) {
            throw new Exception($finalize_result['error']);
        }
        
        $stmt = $conn->prepare("UPDATE transfer_logs SET status = 'completed', completed_at = NOW(), balance_finalized = TRUE WHERE transaction_id = ?");
        $stmt->bind_param('s', $transaction_id);
        $stmt->execute();
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'stage_complete' => true,
            'all_complete' => true,
            'trusted_transfer' => true
        ]);
        exit;
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => 'Transfer completion failed: ' . $e->getMessage()]);
        exit;
    }
}

if ($current_stage < 4) {
    // Generate next stage token and update existing transfer record
    $next_stage = $current_stage + 1;
    $prefixes = [2 => 'ZTKN', 3 => 'ETKN', 4 => 'ATKN'];
    $next_token_prefix = $prefixes[$next_stage] ?? 'ATKN';
    $next_token = $next_token_prefix . str_pad((string)rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
    $new_transaction_id = generateTransactionId();
    
    // Update the same transfer record with next stage token
    $stmt = $conn->prepare("UPDATE transfer_logs SET transfer_token=?, transaction_id=?, status='pending', updated_at=NOW() WHERE user_id=? AND beneficiary_iban=?");
    $stmt->bind_param('ssss', $next_token, $new_transaction_id, $customer_id, $beneficiary_iban_row);
    $stmt->execute();
    
    echo json_encode([
        'success'=>true,
        'stage_complete'=>true,
        'all_complete'=>false,
        'current_stage'=>$current_stage,
        'next_stage'=>$next_stage,
        'transaction_id'=>$new_transaction_id
    ]);
    exit;
}

// Final stage (ATKN) - Complete transfer but keep token for future use
try {
    $conn->begin_transaction();
    $finalize = finalizeTransferBalances($conn, $transaction_id, $customer_id);
    if (!$finalize['success']) throw new Exception($finalize['error']);
    
    // Mark transfer as completed but keep token as 'used' for this specific transfer
    $stmt = $conn->prepare("UPDATE transfer_logs SET status='completed', completed_at=NOW(), balance_finalized=TRUE WHERE transaction_id=?");
    $stmt->bind_param('s', $transaction_id);
    $stmt->execute();
    
    $conn->commit();
    
    echo json_encode([
        'success'=>true,
        'stage_complete'=>true,
        'all_complete'=>true,
        'current_stage'=>4
    ]);
} catch(Exception $e) {
    $conn->rollback();
    echo json_encode(['success'=>false,'error'=>'Transfer completion failed: '.$e->getMessage()]);
}
?>