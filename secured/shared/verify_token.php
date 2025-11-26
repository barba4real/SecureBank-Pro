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

// Detect language from request path
$language = 'en'; // default
if (strpos($_SERVER['REQUEST_URI'], '/pt/') !== false) {
    $language = 'pt';
} elseif (strpos($_SERVER['REQUEST_URI'], '/pl/') !== false) {
    $language = 'pl';
} elseif (strpos($_SERVER['REQUEST_URI'], '/ru/') !== false) {
    $language = 'ru';
} elseif (strpos($_SERVER['REQUEST_URI'], '/el/') !== false) {
    $language = 'el';
} elseif (strpos($_SERVER['REQUEST_URI'], '/sv/') !== false) {
    $language = 'sv';
} elseif (strpos($_SERVER['REQUEST_URI'], '/tr/') !== false) {
    $language = 'tr';
}

// Error messages by language
$error_messages = [
    'en' => [
        'token_required' => 'Token and transaction ID required',
        'invalid_token' => 'Invalid token. Please check your token and try again.',
        'token_used' => 'Token has already been used. Please request a new token.',
        'invalid_status' => 'Token is not valid for verification. Status: '
    ],
    'pt' => [
        'token_required' => 'Token e ID de transação obrigatórios',
        'invalid_token' => 'Token inválido. Verifique o seu token e tente novamente.',
        'token_used' => 'Token já foi usado. Solicite um novo token.',
        'invalid_status' => 'Token não é válido para verificação. Status: '
    ],
    'pl' => [
        'token_required' => 'Token i ID transakcji są wymagane',
        'invalid_token' => 'Nieprawidłowy token. Sprawdź swój token i spróbuj ponownie.',
        'token_used' => 'Token został już użyty. Poproś o nowy token.',
        'invalid_status' => 'Token nie jest ważny do weryfikacji. Status: '
    ],
    'ru' => [
        'token_required' => 'Требуется токен и ID транзакции',
        'invalid_token' => 'Недействительный токен. Проверьте токен и попробуйте снова.',
        'token_used' => 'Токен уже был использован. Запросите новый токен.',
        'invalid_status' => 'Токен недействителен для проверки. Статус: '
    ],
    'el' => [
        'token_required' => 'Απαιτείται token και ID συναλλαγής',
        'invalid_token' => 'Μη έγκυρο token. Παρακαλώ ελέγξτε το token σας και δοκιμάστε ξανά.',
        'token_used' => 'Το token έχει ήδη χρησιμοποιηθεί. Παρακαλώ ζητήστε νέο token.',
        'invalid_status' => 'Το token δεν είναι έγκυρο για επαλήθευση. Κατάσταση: '
    ],
    'sv' => [
        'token_required' => 'Token och transaktions-ID krävs',
        'invalid_token' => 'Ogiltigt token. Vänligen kontrollera ditt token och försök igen.',
        'token_used' => 'Token har redan använts. Vänligen begär ett nytt token.',
        'invalid_status' => 'Token är inte giltigt för verifiering. Status: '
    ],
    'tr' => [
        'token_required' => 'Token ve işlem ID gerekli',
        'invalid_token' => 'Geçersiz token. Lütfen tokeninizi kontrol edin ve tekrar deneyin.',
        'token_used' => 'Token zaten kullanılmış. Lütfen yeni bir token talep edin.',
        'invalid_status' => 'Token doğrulama için geçerli değil. Durum: '
    ]
];

$messages = $error_messages[$language] ?? $error_messages['en'];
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
    
    echo json_encode(['success' => false, 'error' => $messages['token_required']]);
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
    
    echo json_encode(['success' => false, 'error' => $messages['invalid_token']]);
    exit;
}

if ($row['status'] === 'used') {
    $error_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_error', 'Token reuse attempt - token already used', ?, NOW())");
    $error_stmt->bind_param('ss', $customer_id, $ip_address);
    $error_stmt->execute();
    
    echo json_encode(['success' => false, 'error' => $messages['token_used']]);
    exit;
}

if ($row['status'] !== 'pending') {
    $error_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_error', 'Invalid token status: ' . ?, ?, NOW())");
    $error_stmt->bind_param('sss', $customer_id, $row['status'], $ip_address);
    $error_stmt->execute();
    
    echo json_encode(['success' => false, 'error' => $messages['invalid_status'] . $row['status']]);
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

// Token usage logging (but don't mark as used yet)
try {
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $token_usage_stmt = $conn->prepare("UPDATE token_generation_logs SET first_viewed_at = COALESCE(first_viewed_at, NOW()), updated_at=NOW() WHERE token_id=? AND transaction_id=?");
    $token_usage_stmt->bind_param('ss', $token, $transaction_id);
    $token_usage_stmt->execute();
    $activity_description = "Token {$token} verification started.";
    $activity_stmt = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, description, ip_address, created_at) VALUES (?, 'token_verification_started', ?, ?, NOW())");
    $activity_stmt->bind_param('sss', $customer_id, $activity_description, $ip_address);
    $activity_stmt->execute();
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
    // Mark current token as used and generate next stage token
    $stmt = $conn->prepare("UPDATE transfer_logs SET status = 'used' WHERE transfer_token = ? AND transaction_id = ?");
    $stmt->bind_param('ss', $token, $transaction_id);
    $stmt->execute();
    
    // Log token usage
    try {
        $token_usage_stmt = $conn->prepare("UPDATE token_generation_logs SET token_status='used', submitted_at=NOW(), approved_at=NOW(), updated_at=NOW() WHERE token_id=? AND transaction_id=?");
        $token_usage_stmt->bind_param('ss', $token, $transaction_id);
        $token_usage_stmt->execute();
        $today = date('Y-m-d');
        $stats_update = $conn->prepare("INSERT INTO token_statistics_daily (stats_date, tokens_used) VALUES (?,1) ON DUPLICATE KEY UPDATE tokens_used = tokens_used + 1, updated_at = NOW()");
        $stats_update->bind_param('s', $today);
        $stats_update->execute();
    } catch(Exception $e) { error_log('Token usage logging error: '.$e->getMessage()); }
    
    $next_stage = $current_stage + 1;
    $prefixes = [2 => 'ZTKN', 3 => 'ETKN', 4 => 'ATKN'];
    $next_token_prefix = $prefixes[$next_stage] ?? 'ATKN';
    $next_token = $next_token_prefix . str_pad((string)rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
    $new_transaction_id = generateTransactionId();
    
    // Update existing record with next stage token
    $stmt = $conn->prepare("
        UPDATE transfer_logs 
        SET transaction_id = ?, transfer_token = ?, status = 'pending', updated_at = NOW()
        WHERE user_id = ? AND beneficiary_iban = ?
    ");
    $stmt->bind_param('ssss', $new_transaction_id, $next_token, $customer_id, $beneficiary_iban_row);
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

// Final stage (ATKN) - Complete transfer
try {
    $conn->begin_transaction();
    
    // Mark current token as used first
    $stmt = $conn->prepare("UPDATE transfer_logs SET status = 'used' WHERE transfer_token = ? AND transaction_id = ?");
    $stmt->bind_param('ss', $token, $transaction_id);
    $stmt->execute();
    
    // Log token usage
    try {
        $token_usage_stmt = $conn->prepare("UPDATE token_generation_logs SET token_status='used', submitted_at=NOW(), approved_at=NOW(), updated_at=NOW() WHERE token_id=? AND transaction_id=?");
        $token_usage_stmt->bind_param('ss', $token, $transaction_id);
        $token_usage_stmt->execute();
        $today = date('Y-m-d');
        $stats_update = $conn->prepare("INSERT INTO token_statistics_daily (stats_date, tokens_used) VALUES (?,1) ON DUPLICATE KEY UPDATE tokens_used = tokens_used + 1, updated_at = NOW()");
        $stats_update->bind_param('s', $today);
        $stats_update->execute();
    } catch(Exception $e) { error_log('Token usage logging error: '.$e->getMessage()); }
    
    $finalize = finalizeTransferBalances($conn, $transaction_id, $customer_id);
    if (!$finalize['success']) throw new Exception($finalize['error']);
    
    // Mark transfer as completed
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