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

// Enable error reporting for debugging
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

try {
    // Include live host fixes
    if (!strpos(__DIR__, 'xampp')) {
        include_once 'fix_live_issues.php';
    }
    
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

// Normalize IBAN - remove spaces and convert to uppercase
$beneficiary_iban = strtoupper(str_replace(' ', '', $beneficiary_iban));

// Basic validation
if ($beneficiary_iban === '' || $amount <= 0 || $transfer_type === '' || $from_account === '' || $beneficiary_name === '') {
    echo json_encode(['success' => false, 'error' => 'Missing required transfer fields.']);
    exit;
}

// Derive fee
$fee = 1.50;
if ($priority === 'express') $fee = 3.50;
if ($priority === 'instant') $fee = 6.00;

// Determine execution_date - ensure valid date format
$today = date('Y-m-d');
if ($execution_date_in !== '' && $execution_date_in !== '0000-00-00' && strtotime($execution_date_in)) {
    $execution_date_input = $execution_date_in;
} else {
    $execution_date_input = $today;
}

// Check existing verification progress from beneficiary_verification table
$max_completed_stage = 0;
try {
    $stage_stmt = $conn->prepare("SELECT MAX(verification_stage) AS max_stage FROM beneficiary_verification WHERE user_id = ? AND beneficiary_iban = ?");
    $stage_stmt->bind_param('ss', $customer_id, $beneficiary_iban);
    $stage_stmt->execute();
    $max_completed_stage_row = $stage_stmt->get_result()->fetch_assoc();
    $max_completed_stage = (int)($max_completed_stage_row['max_stage'] ?? 0);
} catch (mysqli_sql_exception $e) {
    // Table or column doesn't exist, default to stage 0
    $max_completed_stage = 0;
}

// Next stage is always max_completed + 1, but cap at 4 (ATKN)
$start_stage = $max_completed_stage + 1;
if ($start_stage > 4) $start_stage = 4; // Always require ATKN for final transfer

// Token helpers
function generateTransactionId(): string {
    // Enhanced uniqueness: TXN + timestamp + random hex + microseconds
    $timestamp = date('ymdHis'); // YYMMDDHHMMSS for readability
    $random_hex = strtoupper(bin2hex(random_bytes(4))); // 8 char random hex
    $micro = substr(str_replace('.', '', microtime(true)), -4); // Last 4 digits of microseconds
    return 'TXN' . $timestamp . $random_hex . $micro;
}

function generateStageToken(int $stage): string {
    $prefixes = [1 => 'TKN', 2 => 'ZTKN', 3 => 'ETKN', 4 => 'ATKN'];
    $prefix = $prefixes[$stage] ?? 'TKN';
    return $prefix . str_pad((string)rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
}

// Always generate new token and transaction_id for each transfer
$token = generateStageToken($start_stage);
$transaction_id = generateTransactionId();

// Log the token generation activity
$activity_description = "Token generation initiated for beneficiary: " . substr($beneficiary_iban, -6) . ", Transaction ID: " . $transaction_id;
$activity_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_generation', ?, ?, NOW())");
$ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
$activity_stmt->bind_param('sss', $customer_id, $activity_description, $ip_address);
$activity_stmt->execute();

// Get customer details for comprehensive logging
// Adaptive contact column handling: prefer mobile_number, fallback to phone if schema not yet migrated
$contact_column = 'mobile_number';
try {
    $col_check = $conn->query("SHOW COLUMNS FROM users LIKE 'mobile_number'");
    if (!$col_check || $col_check->num_rows === 0) {
        $contact_column = 'phone';
    }
} catch (Exception $e) {
    // If SHOW COLUMNS fails unexpectedly, fallback silently
    $contact_column = 'phone';
}

// Build dynamic SQL with safe whitelisted column name
$contact_sql = "SELECT full_name, email, " . $contact_column . " AS contact_number FROM users WHERE user_id = ?";
$customer_stmt = $conn->prepare($contact_sql);
$customer_stmt->bind_param('s', $customer_id);
$customer_stmt->execute();
$customer_details = $customer_stmt->get_result()->fetch_assoc();
$customer_name = $customer_details['full_name'] ?? '';
$customer_email = $customer_details['email'] ?? '';
// Unified phone extraction (mobile only now)
$customer_phone = $customer_details['contact_number'] ?? '';

// If mobile number missing, log a soft warning for diagnostics
if (empty($customer_phone)) {
    error_log("[generate_token] Missing mobile_number for user {$customer_id}");
}

// Check if beneficiary row already exists - one row per user-beneficiary pair
$check_stmt = $conn->prepare("SELECT id, transfer_token, transaction_id, status FROM transfer_logs WHERE user_id = ? AND beneficiary_iban = ? LIMIT 1");
$check_stmt->bind_param('ss', $customer_id, $beneficiary_iban);
$check_stmt->execute();
$existing_row = $check_stmt->get_result()->fetch_assoc();

if ($existing_row) {
    // If there's a pending token, return it instead of generating new one
    if ($existing_row['status'] === 'pending') {
        echo json_encode([
            'success' => true,
            'transaction_id' => $existing_row['transaction_id'],
            'existing_token' => true
        ]);
        exit;
    }
    
    // UPDATE existing row - preserve created_at, update all other fields
    $update_stmt = $conn->prepare("
        UPDATE transfer_logs 
        SET transfer_token = ?, transaction_id = ?, transfer_type = ?, beneficiary_name = ?, 
            bank_name = ?, bic_code = ?, amount = ?, fee = ?, reference = ?, 
            priority = ?, execution_date = ?, status = 'pending', 
            updated_at = NOW(), balance_reserved = FALSE, balance_finalized = FALSE
        WHERE user_id = ? AND beneficiary_iban = ?
    ");
    
    // Ensure execution_date is valid before binding
    if (!$execution_date_input || $execution_date_input === '0000-00-00') {
        $execution_date_input = date('Y-m-d');
    }
    
    $update_stmt->bind_param(
        'ssssssdssssss', 
        $token, $transaction_id, $transfer_type, $beneficiary_name, 
        $bank_name, $bic_code, $amount, $fee, $reference, 
        $priority, $execution_date_input, $customer_id, $beneficiary_iban
    );
    
    if (!$update_stmt->execute()) {
        echo json_encode(['success' => false, 'error' => 'Failed to update transfer log.']);
        exit;
    }
} else {
    // INSERT new row - first transfer to this beneficiary
    $insert_stmt = $conn->prepare("
        INSERT INTO transfer_logs 
        (transaction_id, user_id, transfer_token, beneficiary_iban, amount, transfer_type, 
         from_account, beneficiary_name, bank_name, bic_code, reference, execution_date, 
         priority, fee, status, created_at, updated_at, balance_reserved, balance_finalized) 
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'pending',NOW(),NOW(),FALSE,FALSE)
    ");
    
    // Ensure execution_date is valid before binding
    if (!$execution_date_input || $execution_date_input === '0000-00-00') {
        $execution_date_input = date('Y-m-d');
    }
    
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

// 🚀 COMPREHENSIVE TOKEN GENERATION LOGGING
// Log complete token generation details to token_generation_logs table
try {
    $token_log_stmt = $conn->prepare("
        INSERT INTO token_generation_logs (
            token_id, transaction_id, user_id, customer_name, customer_email, customer_phone,
            beneficiary_name, beneficiary_iban, bank_name, bic_code, amount, fee, currency,
            transfer_type, priority, execution_date, reference, from_account, verification_stage,
            token_prefix, token_status, generated_by_ip, user_agent, session_id, funds_reserved
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    // Extract token prefix from the generated token
    $token_prefix = substr($token, 0, strpos($token, substr($token, -7))) ?: 'TKN';
    $session_id = session_id();
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
        // Prepare scalar variables for bind_param (no literals or expressions directly)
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
        $token_log_id = $conn->insert_id;
        
        // Update daily statistics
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
        
        $stage_counts = [0, 0, 0, 0]; // stages 1-4
        $stage_counts[$start_stage - 1] = 1; // Set current stage to 1
        
    // stats_date (s), stage1 (i), stage2 (i), stage3 (i), stage4 (i), amount (d), fee (d)
    $stats_update->bind_param('siiiidd', $today, $stage_counts[0], $stage_counts[1], $stage_counts[2], $stage_counts[3], $amount, $fee);
        $stats_update->execute();
        
        // Log successful token generation in customer activity
        $enhanced_activity_desc = "Token {$token} generated successfully. Amount: €" . number_format($amount, 2) . ", Beneficiary: " . substr($beneficiary_iban, -6) . ", Transaction: {$transaction_id}";
        $enhanced_activity_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_generated', ?, ?, NOW())");
        $enhanced_activity_stmt->bind_param('sss', $customer_id, $enhanced_activity_desc, $ip_address);
        $enhanced_activity_stmt->execute();
    }
} catch (Exception $e) {
    // Log the error but don't break the token generation process
    error_log("Token logging error: " . $e->getMessage());
}

// STAGE A: Balance Reservation System
// Reserve funds from available balance for new transfers
if (true) {
    try {
        // Start transaction for balance reservation
        $conn->begin_transaction();
        
        // Calculate total deduction (amount + fee)
        $total_deduction = $amount + $fee;
        
        // Check if balance has already been reserved for this transaction
        $check_reserved_stmt = $conn->prepare("SELECT balance_reserved FROM transfer_logs WHERE transaction_id = ?");
        $check_reserved_stmt->bind_param('s', $transaction_id);
        $check_reserved_stmt->execute();
        $reserved_result = $check_reserved_stmt->get_result()->fetch_assoc();
        
        if (!$reserved_result['balance_reserved']) {
            // Reserve funds from available balance
            $reserve_stmt = $conn->prepare("
                UPDATE accounts 
                SET balance = balance - ? 
                WHERE user_id = ? AND account_number = ? AND balance >= ? AND status = 'active'
            ");
            $reserve_stmt->bind_param('dssd', $total_deduction, $customer_id, $from_account, $total_deduction);
            
            if (!$reserve_stmt->execute() || $reserve_stmt->affected_rows === 0) {
                throw new Exception('Insufficient funds or account not found');
            }
            
            // Mark balance as reserved and set initiation time
            $mark_reserved_stmt = $conn->prepare("
                UPDATE transfer_logs 
                SET balance_reserved = TRUE, initiated_at = NOW() 
                WHERE transaction_id = ?
            ");
            $mark_reserved_stmt->bind_param('s', $transaction_id);
            $mark_reserved_stmt->execute();
            
            // Log customer activity
            $activity_stmt = $conn->prepare("
                INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) 
                VALUES (?, 'funds_reserved', ?, ?, NOW())
            ");
            $description = "Funds reserved: €" . number_format($total_deduction, 2) . " for transfer " . substr($transaction_id, -8);
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
            $activity_stmt->bind_param('sss', $customer_id, $description, $ip_address);
            $activity_stmt->execute();
        }
        
        // Commit transaction
        $conn->commit();
        
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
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