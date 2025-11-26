<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    require_once __DIR__ . '/../../backend/db_connect.php';
} catch (Exception $e) {
    error_log('Database connection error in generate_token.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

header('Content-Type: application/json');
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

try {
    $customer_id = $_SESSION['customer_id'];

$beneficiary_iban  = trim($_POST['beneficiary_iban']   ?? '');
$amount            = (float) ($_POST['amount']         ?? 0);
$transfer_type     = trim($_POST['transfer_type']      ?? '');
$from_account      = trim($_POST['from_account']       ?? '');
$beneficiary_name  = trim($_POST['beneficiary_name']   ?? '');
$reference         = trim($_POST['reference']          ?? '');
$execution_date_in = trim($_POST['execution_date']     ?? '');
$priority          = strtolower(trim($_POST['priority'] ?? 'standard'));
$bank_name         = trim($_POST['bank_name']          ?? '');
$bic_code          = trim($_POST['bic_code']           ?? '');

$beneficiary_iban = strtoupper(str_replace(' ', '', $beneficiary_iban));

if ($beneficiary_iban === '' || $amount <= 0 || $transfer_type === '' || $from_account === '' || $beneficiary_name === '') {
    echo json_encode(['success' => false, 'error' => 'Missing required transfer fields.']);
    exit;
}

$fee = 1.50;
if ($priority === 'express') $fee = 3.50;
if ($priority === 'instant') $fee = 6.00;

$today = date('Y-m-d');
if ($execution_date_in !== '' && $execution_date_in !== '0000-00-00' && strtotime($execution_date_in)) {
    $execution_date_input = $execution_date_in;
} else {
    $execution_date_input = $today;
}

// Check existing transfer record for this beneficiary
$existing_transfer_stmt = $conn->prepare("SELECT transfer_token, status, transaction_id, created_at, updated_at FROM transfer_logs WHERE user_id = ? AND beneficiary_iban = ?");
$existing_transfer_stmt->bind_param('ss', $customer_id, $beneficiary_iban);
$existing_transfer_stmt->execute();
$existing_transfer = $existing_transfer_stmt->get_result()->fetch_assoc();

// Debug: Log what we found
error_log("[generate_token] User: $customer_id, IBAN: $beneficiary_iban");
if ($existing_transfer) {
    error_log("[generate_token] Found existing: Token=" . $existing_transfer['transfer_token'] . ", Status=" . $existing_transfer['status'] . ", Created=" . $existing_transfer['created_at']);
} else {
    error_log("[generate_token] No existing transfer found");
}

// Handle existing transfers
if ($existing_transfer) {
    if ($existing_transfer['status'] === 'pending') {
        // Return existing pending token - show token insertion modal
        echo json_encode([
            'success' => true,
            'transaction_id' => $existing_transfer['transaction_id']
        ]);
        exit;
    } elseif ($existing_transfer['status'] === 'completed') {
        // Completed beneficiary - generate ATKN
        $start_stage = 4;
    } else {
        // Used token - determine next stage
        $current_token = $existing_transfer['transfer_token'];
        if (strpos($current_token, 'TKN') === 0 && strpos($current_token, 'ZTKN') !== 0 && strpos($current_token, 'ETKN') !== 0 && strpos($current_token, 'ATKN') !== 0) {
            $start_stage = 2;
        } elseif (strpos($current_token, 'ZTKN') === 0) {
            $start_stage = 3;
        } elseif (strpos($current_token, 'ETKN') === 0) {
            $start_stage = 4;
        } else {
            $start_stage = 4;
        }
    }
    $update_existing = true;
} else {
    // New beneficiary - start from Stage 1
    $start_stage = 1;
    $update_existing = false;
}

function generateTransactionId(): string {
    $timestamp = date('ymdHis');
    $random_hex = strtoupper(bin2hex(random_bytes(4)));
    $micro = substr(str_replace('.', '', microtime(true)), -4);
    return 'TXN' . $timestamp . $random_hex . $micro;
}

function generateStageToken(int $stage): string {
    $prefixes = [1 => 'TKN', 2 => 'ZTKN', 3 => 'ETKN', 4 => 'ATKN'];
    $prefix = $prefixes[$stage] ?? 'TKN';
    return $prefix . str_pad((string)rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
}

$token = generateStageToken($start_stage);
$transaction_id = generateTransactionId();

$activity_description = "Token generation initiated for beneficiary: " . substr($beneficiary_iban, -6) . ", Transaction ID: " . $transaction_id;
$activity_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_generation', ?, ?, NOW())");
$ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
$activity_stmt->bind_param('sss', $customer_id, $activity_description, $ip_address);
$activity_stmt->execute();

$contact_column = 'mobile_number';
try {
    $col_check = $conn->query("SHOW COLUMNS FROM users LIKE 'mobile_number'");
    if (!$col_check || $col_check->num_rows === 0) {
        $contact_column = 'phone';
    }
} catch (Exception $e) {
    $contact_column = 'phone';
}

$contact_sql = "SELECT full_name, email, " . $contact_column . " AS contact_number FROM users WHERE user_id = ?";
$customer_stmt = $conn->prepare($contact_sql);
$customer_stmt->bind_param('s', $customer_id);
$customer_stmt->execute();
$customer_details = $customer_stmt->get_result()->fetch_assoc();
$customer_name = $customer_details['full_name'] ?? '';
$customer_email = $customer_details['email'] ?? '';
$customer_phone = $customer_details['contact_number'] ?? '';

if (empty($customer_phone)) {
    error_log("[generate_token] Missing mobile_number for user {$customer_id}");
}

// Insert or update transfer log record
if (!$execution_date_input || $execution_date_input === '0000-00-00') {
    $execution_date_input = date('Y-m-d');
}

if ($update_existing) {
    // Update existing record
    $update_stmt = $conn->prepare("
        UPDATE transfer_logs 
        SET transaction_id = ?, transfer_token = ?, amount = ?, transfer_type = ?, 
            from_account = ?, beneficiary_name = ?, bank_name = ?, bic_code = ?, 
            reference = ?, execution_date = ?, priority = ?, fee = ?, 
            status = 'pending', updated_at = NOW()
        WHERE user_id = ? AND beneficiary_iban = ?
    ");
    $update_stmt->bind_param(
        'sssdsssssssdss', 
        $transaction_id, $token, $amount, $transfer_type, $from_account, 
        $beneficiary_name, $bank_name, $bic_code, $reference, $execution_date_input, 
        $priority, $fee, $customer_id, $beneficiary_iban
    );
    if (!$update_stmt->execute()) {
        echo json_encode(['success' => false, 'error' => 'Failed to update transfer log.']);
        exit;
    }
} else {
    // Insert new record
    $insert_stmt = $conn->prepare("
        INSERT INTO transfer_logs 
        (transaction_id, user_id, transfer_token, beneficiary_iban, amount, transfer_type, 
         from_account, beneficiary_name, bank_name, bic_code, reference, execution_date, 
         priority, fee, status, created_at, updated_at, balance_reserved, balance_finalized) 
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'pending',NOW(),NOW(),FALSE,FALSE)
    ");
    $insert_stmt->bind_param(
        'ssssdssssssssd', 
        $transaction_id, $customer_id, $token, $beneficiary_iban, $amount, $transfer_type, 
        $from_account, $beneficiary_name, $bank_name, $bic_code, $reference, 
        $execution_date_input, $priority, $fee
    );
    if (!$insert_stmt->execute()) {
        echo json_encode(['success' => false, 'error' => 'Failed to create transfer log.']);
        exit;
    }
}

try {
    $token_log_stmt = $conn->prepare("
        INSERT INTO token_generation_logs (
            token_id, transaction_id, user_id, customer_name, customer_email, customer_phone,
            beneficiary_name, beneficiary_iban, bank_name, bic_code, amount, fee, currency,
            transfer_type, priority, execution_date, reference, from_account, verification_stage,
            token_prefix, token_status, generated_by_ip, user_agent, session_id, funds_reserved
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $token_prefix = substr($token, 0, strpos($token, substr($token, -7))) ?: 'TKN';
    $session_id = session_id();
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $currency = 'EUR';
    $token_status = 'generated';
    $funds_reserved_flag = 1;

    $token_log_stmt->bind_param(
        'ssssssssssddssssssisssssi',
        $token, $transaction_id, $customer_id, $customer_name, $customer_email, $customer_phone,
        $beneficiary_name, $beneficiary_iban, $bank_name, $bic_code, $amount, $fee, $currency,
        $transfer_type, $priority, $execution_date_input, $reference, $from_account, $start_stage,
        $token_prefix, $token_status, $ip_address, $user_agent, $session_id, $funds_reserved_flag
    );
    
    if ($token_log_stmt->execute()) {
        $today = date('Y-m-d');
        $stats_update = $conn->prepare("
            INSERT INTO token_statistics_daily (stats_date, tokens_generated, tokens_stage1, tokens_stage2, tokens_stage3, tokens_stage4, total_transfer_amount, total_fees_collected)
            VALUES (?, 1, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                tokens_generated = tokens_generated + 1,
                tokens_stage1 = tokens_stage1 + VALUES(tokens_stage1),
                tokens_stage2 = tokens_stage2 + VALUES(tokens_stage2),
                tokens_stage3 = tokens_stage3 + VALUES(tokens_stage3),
                tokens_stage4 = tokens_stage4 + VALUES(tokens_stage4),
                total_transfer_amount = total_transfer_amount + VALUES(total_transfer_amount),
                total_fees_collected = total_fees_collected + VALUES(total_fees_collected),
                updated_at = NOW()
        ");
        
        $stage_counts = [0, 0, 0, 0];
        $stage_counts[$start_stage - 1] = 1;
        
        $stats_update->bind_param('siiiidd', $today, $stage_counts[0], $stage_counts[1], $stage_counts[2], $stage_counts[3], $amount, $fee);
        $stats_update->execute();
        
        $enhanced_activity_desc = "Token {$token} generated successfully. Amount: €" . number_format($amount, 2) . ", Beneficiary: " . substr($beneficiary_iban, -6) . ", Transaction: {$transaction_id}";
        $enhanced_activity_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_generated', ?, ?, NOW())");
        $enhanced_activity_stmt->bind_param('sss', $customer_id, $enhanced_activity_desc, $ip_address);
        $enhanced_activity_stmt->execute();
    }
} catch (Exception $e) {
    error_log("Token logging error: " . $e->getMessage());
}

try {
    $conn->begin_transaction();
    
    $total_deduction = $amount + $fee;
    
    $check_reserved_stmt = $conn->prepare("SELECT balance_reserved FROM transfer_logs WHERE transaction_id = ?");
    $check_reserved_stmt->bind_param('s', $transaction_id);
    $check_reserved_stmt->execute();
    $reserved_result = $check_reserved_stmt->get_result()->fetch_assoc();
    
    if (!$reserved_result['balance_reserved']) {
        $reserve_stmt = $conn->prepare("
            UPDATE accounts 
            SET balance = balance - ? 
            WHERE user_id = ? AND account_number = ? AND balance >= ? AND status = 'active'
        ");
        $reserve_stmt->bind_param('dssd', $total_deduction, $customer_id, $from_account, $total_deduction);
        
        if (!$reserve_stmt->execute() || $reserve_stmt->affected_rows === 0) {
            throw new Exception('Insufficient funds or account not found');
        }
        
        $mark_reserved_stmt = $conn->prepare("
            UPDATE transfer_logs 
            SET balance_reserved = TRUE, initiated_at = NOW() 
            WHERE transaction_id = ?
        ");
        $mark_reserved_stmt->bind_param('s', $transaction_id);
        $mark_reserved_stmt->execute();
        
        $activity_stmt = $conn->prepare("
            INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) 
            VALUES (?, 'funds_reserved', ?, ?, NOW())
        ");
        $description = "Funds reserved: €" . number_format($total_deduction, 2) . " for transfer " . substr($transaction_id, -8);
        $activity_stmt->bind_param('sss', $customer_id, $description, $ip_address);
        $activity_stmt->execute();
    }
    
    $conn->commit();
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
}

echo json_encode([
    'success' => true,
    'transaction_id' => $transaction_id
]);

} catch (Exception $e) {
    error_log('Error in generate_token.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Internal server error: ' . $e->getMessage()]);
} catch (Error $e) {
    error_log('Fatal error in generate_token.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Fatal error occurred']);
}
?>