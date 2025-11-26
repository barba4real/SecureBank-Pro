<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'get_token_logs':
            handleGetTokenLogs();
            break;
            
        case 'send_token_communication':
            handleSendTokenCommunication();
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function handleGetTokenLogs() {
    global $conn;
    
    // Check if this is a request for communication history only
    if (isset($_GET['comm_history']) && $_GET['comm_history'] == '1') {
        return handleGetCommunicationHistory();
    }
    
    // Check if this is a stats-only request
    if (isset($_GET['stats_only']) && $_GET['stats_only'] == '1') {
        return handleGetTokenStats();
    }
    
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';
    $stage = $_GET['stage'] ?? '';
    $dateRange = $_GET['date_range'] ?? 'today';
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = max(1, min(100, intval($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    
    // Build WHERE clause
    $where = [];
    $params = [];
    
    if (!empty($search)) {
        $where[] = "(tl.transaction_id LIKE ? OR tl.transfer_token LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)";
        $searchParam = "%$search%";
        $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
    }
    
    if (!empty($status)) {
        $where[] = "tl.status = ?";
        $params[] = $status;
    }
    
    // Date range filter
    switch ($dateRange) {
        case 'today':
            $where[] = "DATE(tl.created_at) = CURDATE()";
            break;
        case 'yesterday':
            $where[] = "DATE(tl.created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
            break;
        case 'week':
            $where[] = "tl.created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
            break;
        case 'month':
            $where[] = "tl.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
            break;
        case 'all':
            // No date filter
            break;
    }
    
    // Add JOIN for user search
    $joinClause = "LEFT JOIN users u ON tl.user_id = u.user_id";
    $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM transfer_logs tl $joinClause $whereClause";
    $stmt = $conn->prepare($countQuery);
    if (!empty($params)) {
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    }
    $stmt->execute();
    $totalResult = $stmt->get_result();
    $total = $totalResult->fetch_assoc()['total'];
    
    // Get paginated results using transfer_logs as main table
    $query = "SELECT tl.*, 
                     u.full_name as customer_name,
                     u.email as customer_email,
                     COALESCE(u.mobile_number, u.phone) as customer_mobile,
                     tch.sent_at, 
                     tch.communication_type,
                     tch.delivery_status,
                     tch.recipient_email,
                     tch.recipient_phone,
                     tch.subject_line,
                     COUNT(tch.id) as communication_count
              FROM transfer_logs tl
              LEFT JOIN users u ON tl.user_id = u.user_id
              LEFT JOIN token_communication_history tch ON tl.id = tch.transfer_log_id
              $whereClause
              GROUP BY tl.id
              ORDER BY tl.created_at DESC
              LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($query);
    $allParams = array_merge($params, [$limit, $offset]);
    $types = str_repeat('s', count($params)) . 'ii';
    $stmt->bind_param($types, ...$allParams);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'logs' => $logs,
        'total' => $total,
        'page' => $page,
        'total_pages' => ceil($total / $limit)
    ]);
}

function handleSendTokenCommunication() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $tokenLogId = $input['token_log_id'] ?? '';
    $transactionId = $input['transaction_id'] ?? '';
    $customerEmail = $input['customer_email'] ?? '';
    $communicationType = $input['communication_type'] ?? 'email';
    $emailTemplate = $input['email_template'] ?? 'token_authorization';
    $smtpProvider = $input['smtp_provider'] ?? 'gmail';
    $priority = $input['priority'] ?? 'normal';
    $customMessage = $input['custom_message'] ?? '';
    
    if (empty($tokenLogId) || empty($transactionId) || empty($customerEmail)) {
        throw new Exception('Missing required parameters');
    }
    
    // Get transfer details from transfer_logs
    $stmt = $conn->prepare("SELECT tl.*, u.full_name as customer_name, u.email as customer_email, COALESCE(u.mobile_number, u.phone) as customer_mobile 
                           FROM transfer_logs tl 
                           LEFT JOIN users u ON tl.user_id = u.user_id 
                           WHERE tl.id = ?");
    $stmt->bind_param('i', $tokenLogId);
    $stmt->execute();
    $transferLog = $stmt->get_result()->fetch_assoc();
    
    if (!$transferLog) {
        throw new Exception('Transfer log not found');
    }
    
    // Prepare email data
    $emailData = [
        'transaction_id' => $transferLog['transaction_id'],
        'customer_email' => $transferLog['customer_email'],
        'customer_name' => $transferLog['customer_name'],
        'token_id' => $transferLog['transfer_token'],
        'amount' => $transferLog['amount'],
        'fee' => $transferLog['fee'],
        'beneficiary_name' => $transferLog['beneficiary_name'],
        'beneficiary_iban' => $transferLog['beneficiary_iban'],
        'email_template' => $emailTemplate,
        'smtp_provider' => $smtpProvider,
        'priority' => $priority,
        'custom_message' => $customMessage
    ];
    
    // Call the enhanced send_transfer_email.php
    $url = '../../backend/send_transfer_email.php';
    $postData = http_build_query($emailData);
    
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => 'Content-type: application/x-www-form-urlencoded',
            'content' => $postData
        ]
    ]);
    
    $response = file_get_contents($url, false, $context);
    $result = json_decode($response, true);
    
    if (!$result || !$result['success']) {
        throw new Exception($result['message'] ?? 'Failed to send communication');
    }
    
    // Update transfer log status
    if ($communicationType === 'email') {
        $stmt = $conn->prepare("UPDATE transfer_logs SET 
                               updated_at = NOW()
                               WHERE id = ?");
        $stmt->bind_param('i', $tokenLogId);
        $stmt->execute();
    }
    
    // Log the communication
    $stmt = $conn->prepare("INSERT INTO token_communication_history 
                           (transfer_log_id, communication_type, recipient_email, 
                            template_used, provider_name, subject_line, 
                            message_content, sent_at, delivery_status, 
                            sent_by_admin) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 'sent', ?)");
    
    $adminId = $_SESSION['admin_id'] ?? 'system';
    $stmt->bind_param('isssssss', 
        $tokenLogId, 
        $communicationType, 
        $customerEmail, 
        $emailTemplate, 
        $smtpProvider, 
        $subject, 
        $customMessage, 
        $adminId
    );
    $stmt->execute();
    
    // Update daily statistics
    $today = date('Y-m-d');
    $stmt = $conn->prepare("INSERT INTO token_statistics_daily 
                           (date, emails_sent, communications_initiated) 
                           VALUES (?, 1, 1)
                           ON DUPLICATE KEY UPDATE 
                           emails_sent = emails_sent + 1,
                           communications_initiated = communications_initiated + 1");
    $stmt->bind_param('s', $today);
    $stmt->execute();
    
    echo json_encode([
        'success' => true,
        'message' => 'Token communication sent successfully'
    ]);
}

function handleGetCommunicationHistory() {
    global $conn;
    
    $limit = max(1, min(50, intval($_GET['limit'] ?? 10)));
    
    $query = "SELECT tch.*, u.full_name as customer_name, tl.transfer_token
              FROM token_communication_history tch
              LEFT JOIN transfer_logs tl ON tch.transfer_log_id = tl.id
              LEFT JOIN users u ON tl.user_id = u.user_id
              ORDER BY tch.sent_at DESC
              LIMIT ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $history = [];
    while ($row = $result->fetch_assoc()) {
        $history[] = [
            'id' => $row['id'],
            'sent_at' => $row['sent_at'],
            'customer_name' => $row['customer_name'] ?? 'Unknown',
            'communication_type' => $row['communication_type'],
            'recipient' => $row['recipient_email'] ?? $row['recipient_phone'] ?? 'N/A',
            'status' => $row['delivery_status'],
            'subject' => $row['subject_line'],
            'template_used' => $row['template_used']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'communication_history' => $history
    ]);
}

function handleGetTokenStats() {
    global $conn;
    
    // Get today's token statistics
    $stats = [];
    
    // Tokens generated today
    $stmt = $conn->prepare("SELECT COUNT(*) as tokens_today FROM transfer_logs WHERE DATE(created_at) = CURDATE() AND transfer_token IS NOT NULL");
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['tokens_today'] = $result ? $result->fetch_assoc()['tokens_today'] : 0;
    
    // Tokens used today
    $stmt = $conn->prepare("SELECT COUNT(*) as tokens_used FROM transfer_logs WHERE status IN ('completed', 'used') AND DATE(updated_at) = CURDATE()");
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['tokens_used'] = $result ? $result->fetch_assoc()['tokens_used'] : 0;
    
    // Communications sent today
    $stmt = $conn->prepare("SELECT COUNT(*) as communications_sent FROM token_communication_history WHERE DATE(sent_at) = CURDATE() AND delivery_status = 'sent'");
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['communications_sent'] = $result ? $result->fetch_assoc()['communications_sent'] : 0;
    
    // Pending communications
    $stmt = $conn->prepare("SELECT COUNT(*) as pending_communications FROM token_communication_history WHERE delivery_status = 'queued'");
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['pending_communications'] = $result ? $result->fetch_assoc()['pending_communications'] : 0;
    
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
}
?>