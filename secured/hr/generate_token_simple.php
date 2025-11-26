<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$customer_id = $_SESSION['customer_id'];

$beneficiary_iban  = trim($_POST['beneficiary_iban']   ?? '');
$amount            = (float) ($_POST['amount']         ?? 0);
$transfer_type     = trim($_POST['transfer_type']      ?? '');
$from_account      = trim($_POST['from_account']       ?? '');
$beneficiary_name  = trim($_POST['beneficiary_name']   ?? '');
$reference         = trim($_POST['reference']          ?? '');
$execution_date_in = trim($_POST['execution_date']     ?? '');
$priority          = strtolower(trim($_POST['priority'] ?? 'standard')); // standard | express | instant
$bank_name         = trim($_POST['bank_name']          ?? '');
$bic_code          = trim($_POST['bic_code']           ?? '');

// Normalize
$beneficiary_iban = strtoupper($beneficiary_iban);

// Basic validation
if ($beneficiary_iban === '' || $amount <= 0 || $transfer_type === '' || $from_account === '' || $beneficiary_name === '') {
    echo json_encode(['success' => false, 'error' => 'Missing required transfer fields.']);
    exit;
}

// Derive fee (must match front-end)
$fee = 1.50;
if ($priority === 'express') $fee = 3.50;
if ($priority === 'instant') $fee = 6.00;

// Determine execution_date
$today = date('Y-m-d');
$execution_date_input = ($execution_date_in !== '') ? $execution_date_in : $today;

// Check existing verification progress
$stage_stmt = $conn->prepare("
    SELECT MAX(verification_stage) AS max_stage
    FROM beneficiary_verification
    WHERE user_id = ? AND beneficiary_iban = ?
");
$stage_stmt->bind_param('ss', $customer_id, $beneficiary_iban);
$stage_stmt->execute();
$max_completed_stage_row = $stage_stmt->get_result()->fetch_assoc();
$max_completed_stage = (int)($max_completed_stage_row['max_stage'] ?? 0);

$start_stage = $max_completed_stage + 1;
if ($start_stage > 4) $start_stage = 4;

// Token helpers
function generateTransactionId(): string {
    return 'TXN_' . strtoupper(bin2hex(random_bytes(4)));
}

function generateStageToken(int $stage): string {
    $prefixes = [1 => 'TKN', 2 => 'ZTKN', 3 => 'ETKN', 4 => 'ATKN'];
    $prefix = $prefixes[$stage] ?? 'TKN';
    return $prefix . str_pad((string)rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
}

$transaction_id = generateTransactionId();
$token = generateStageToken($start_stage);

// Check if transfer log exists for this user + beneficiary
$fetch_stmt = $conn->prepare("
    SELECT transaction_id, execution_date
    FROM transfer_logs
    WHERE user_id = ? AND beneficiary_iban = ?
    LIMIT 1
");
$fetch_stmt->bind_param('ss', $customer_id, $beneficiary_iban);
$fetch_stmt->execute();
$existing = $fetch_stmt->get_result()->fetch_assoc();

if ($existing) {
    // Update existing row
    $original_execution_date = $existing['execution_date'] ?: $today;
    
    $update_stmt = $conn->prepare("
        UPDATE transfer_logs
        SET
            transaction_id   = ?,
            transfer_token   = ?,
            amount           = ?,
            transfer_type    = ?,
            from_account     = ?,
            beneficiary_name = ?,
            bank_name        = ?,
            bic_code         = ?,
            reference        = ?,
            priority         = ?,
            fee              = ?,
            status           = 'pending'
        WHERE user_id = ? AND beneficiary_iban = ?
        LIMIT 1
    ");
    
    $update_stmt->bind_param(
        'ssdsssssssdss',
        $transaction_id,
        $token,
        $amount,
        $transfer_type,
        $from_account,
        $beneficiary_name,
        $bank_name,
        $bic_code,
        $reference,
        $priority,
        $fee,
        $customer_id,
        $beneficiary_iban
    );

    if (!$update_stmt->execute()) {
        echo json_encode(['success' => false, 'error' => 'Failed to update transfer log.']);
        exit;
    }

    echo json_encode([
        'success'        => true,
        'transaction_id' => $transaction_id,
        'start_stage'    => $start_stage,
        'existing'       => true,
        'execution_date' => $original_execution_date
    ]);
    exit;

} else {
    // Insert new row
    $insert_stmt = $conn->prepare("
        INSERT INTO transfer_logs
        (transaction_id, user_id, transfer_token, beneficiary_iban, amount, transfer_type, 
         from_account, beneficiary_name, bank_name, bic_code, reference, execution_date, 
         priority, fee, status, created_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'pending',NOW())
    ");
    
    $insert_stmt->bind_param(
        'ssssdssssssssd',
        $transaction_id,
        $customer_id,
        $token,
        $beneficiary_iban,
        $amount,
        $transfer_type,
        $from_account,
        $beneficiary_name,
        $bank_name,
        $bic_code,
        $reference,
        $execution_date_input,
        $priority,
        $fee
    );

    if (!$insert_stmt->execute()) {
        echo json_encode(['success' => false, 'error' => 'Failed to insert transfer log.']);
        exit;
    }

    echo json_encode([
        'success'        => true,
        'transaction_id' => $transaction_id,
        'start_stage'    => $start_stage,
        'existing'       => false,
        'execution_date' => $execution_date_input
    ]);
    exit;
}
?>