<?php
/**
 * API endpoint to get transfer logs for a specific transaction
 */
session_start();
require_once 'auth.php';
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

try {
    // Database connection
    $servername = "localhost";
    $username = "dave_eurosbnksuser"; 
    $password = "EurosBnksVPS2026";
    $dbname = "dave_eurosbnks";

    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }

    // Get parameters from request
    $transaction_id = $_GET['transaction_id'] ?? '';
    $log_id = $_GET['log_id'] ?? '';
    $search_type = $_GET['search_type'] ?? '';
    $search_value = $_GET['search_value'] ?? '';
    $status_filter = $_GET['status_filter'] ?? '';
    
    // Check search type
    $is_token_search = ($search_type === 'token_communication' && !empty($search_value));
    $is_all_logs = ($search_type === 'all_logs');
    $is_token_list = ($search_type === 'token_communication_list');
    $is_token_generation_search = ($search_type === 'token_generation_logs' && !empty($search_value));
    
    if (empty($transaction_id) && empty($log_id) && !$is_token_search && !$is_all_logs && !$is_token_list && !$is_token_generation_search) {
        throw new Exception("Transaction ID, Log ID, or search parameters are required");
    }

    // Add IP logging column if it doesn't exist
    $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) AFTER status");
    $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS user_agent TEXT AFTER ip_address");
    
    // Enhanced query to get transfer logs with comprehensive customer information
    $query = "SELECT 
                tl.*,
                COALESCE(u.full_name, cu.full_name, CONCAT('Customer #', tl.customer_id)) as customer_name,
                COALESCE(u.email, cu.email, 'no-email@example.com') as customer_email,
                tl.customer_id,
                t.amount as transaction_amount,
                t.status as transaction_status
              FROM transfer_logs tl
              LEFT JOIN users u ON tl.user_id COLLATE utf8mb4_unicode_ci = u.user_id COLLATE utf8mb4_unicode_ci
              LEFT JOIN users cu ON tl.customer_id COLLATE utf8mb4_unicode_ci = cu.user_id COLLATE utf8mb4_unicode_ci
              LEFT JOIN transactions t ON tl.transaction_id COLLATE utf8mb4_unicode_ci = t.transaction_id COLLATE utf8mb4_unicode_ci 
                                        OR tl.transaction_id COLLATE utf8mb4_unicode_ci = t.id";
    
    // Build WHERE clause based on parameters
    if ($is_token_search) {
        // Token communication search - look for logs with tokens and customer info
        $where_conditions = [];
        $params = [];
        $param_types = "";
        
        // Search by transaction ID or log ID
        $where_conditions[] = "(tl.transaction_id = ? OR tl.id = ? OR t.transaction_id = ?)";
        $params[] = $search_value;
        $params[] = $search_value;
        $params[] = $search_value;
        $param_types .= "sss";
        
        // Filter by status if specified
        if (!empty($status_filter)) {
            $where_conditions[] = "tl.status = ?";
            $params[] = $status_filter;
            $param_types .= "s";
        }
        
        // Only show logs with tokens for communication
        $where_conditions[] = "tl.transfer_token IS NOT NULL AND tl.transfer_token != ''";
        
        // Ensure customer information exists
        $where_conditions[] = "(tl.customer_id IS NOT NULL OR tl.user_id IS NOT NULL)";
        
        $query .= " WHERE " . implode(" AND ", $where_conditions);
        $query .= " ORDER BY tl.created_at DESC LIMIT 20";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($param_types, ...$params);
        
    } else if ($is_token_generation_search) {
        // 🚀 NEW: Search comprehensive token generation logs
        $token_query = "SELECT 
                        tgl.*,
                        tch.communication_type,
                        tch.delivery_status as comm_delivery_status,
                        tch.sent_at as comm_sent_at,
                        tl.status as transfer_status,
                        tl.created_at as transfer_created_at
                      FROM token_generation_logs tgl
                      LEFT JOIN token_communication_history tch ON tgl.id = tch.token_log_id
                      LEFT JOIN transfer_logs tl ON tgl.transaction_id = tl.transaction_id
                      WHERE (tgl.transaction_id = ? OR tgl.id = ? OR tgl.token_id = ?)";
        
        $token_params = [$search_value, $search_value, $search_value];
        $token_param_types = "sss";
        
        // Filter by token status if specified
        if (!empty($status_filter)) {
            $token_query .= " AND tgl.token_status = ?";
            $token_params[] = $status_filter;
            $token_param_types .= "s";
        }
        
        // Ensure customer has email for communication
        $token_query .= " AND (tgl.customer_email IS NOT NULL AND tgl.customer_email != '' AND tgl.customer_email != 'no-email@example.com')";
        $token_query .= " ORDER BY tgl.generated_at DESC LIMIT 20";
        
        $stmt = $conn->prepare($token_query);
        $stmt->bind_param($token_param_types, ...$token_params);
        
    } else if ($is_all_logs) {
        // Get all transfer logs with tokens for email/text conversion
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $limit = max(1, min(100, $limit)); // Limit between 1 and 100
        
        $query .= " WHERE tl.transfer_token IS NOT NULL AND tl.transfer_token != '' 
                   AND (tl.customer_id IS NOT NULL OR tl.user_id IS NOT NULL)
                   ORDER BY tl.created_at DESC LIMIT ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $limit);
        
    } else if ($is_token_list) {
        // Get filtered transfer logs for Token Communication Service
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $limit = max(1, min(100, $limit));
        
        $where_conditions = [];
        $params = [];
        $param_types = "";
        
        // Always show logs with customer information
        $where_conditions[] = "(tl.customer_id IS NOT NULL OR tl.user_id IS NOT NULL)";
        
        // Apply filters
        if (!empty($status_filter)) {
            $where_conditions[] = "tl.status = ?";
            $params[] = $status_filter;
            $param_types .= "s";
        }
        
        if (!empty($_GET['search_value'])) {
            $search_value = $_GET['search_value'];
            $where_conditions[] = "(tl.beneficiary_name LIKE ? OR tl.reference LIKE ? OR tl.transaction_id LIKE ? OR u.full_name LIKE ? OR cu.full_name LIKE ?)";
            $search_pattern = "%{$search_value}%";
            $params[] = $search_pattern;
            $params[] = $search_pattern;
            $params[] = $search_pattern;
            $params[] = $search_pattern;
            $params[] = $search_pattern;
            $param_types .= "sssss";
        }
        
        // Date range filter
        if (!empty($_GET['date_range'])) {
            $date_range = $_GET['date_range'];
            switch ($date_range) {
                case 'today':
                    $where_conditions[] = "DATE(tl.created_at) = CURDATE()";
                    break;
                case 'week':
                    $where_conditions[] = "tl.created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
                    break;
                case 'month':
                    $where_conditions[] = "tl.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
                    break;
            }
        }
        
        // Custom date range
        if (!empty($_GET['from_date'])) {
            $where_conditions[] = "DATE(tl.created_at) >= ?";
            $params[] = $_GET['from_date'];
            $param_types .= "s";
        }
        if (!empty($_GET['to_date'])) {
            $where_conditions[] = "DATE(tl.created_at) <= ?";
            $params[] = $_GET['to_date'];
            $param_types .= "s";
        }
        
        // Amount range filter
        if (!empty($_GET['amount_range'])) {
            $amount_range = $_GET['amount_range'];
            switch ($amount_range) {
                case '0-1000':
                    $where_conditions[] = "tl.amount BETWEEN 0 AND 1000";
                    break;
                case '1000-5000':
                    $where_conditions[] = "tl.amount BETWEEN 1000 AND 5000";
                    break;
                case '5000-10000':
                    $where_conditions[] = "tl.amount BETWEEN 5000 AND 10000";
                    break;
                case '10000+':
                    $where_conditions[] = "tl.amount > 10000";
                    break;
            }
        }
        
        $query .= " WHERE " . implode(" AND ", $where_conditions);
        $query .= " ORDER BY tl.created_at DESC LIMIT ?";
        $params[] = $limit;
        $param_types .= "i";
        
        $stmt = $conn->prepare($query);
        if (!empty($params)) {
            $stmt->bind_param($param_types, ...$params);
        } else {
            // If no parameters except limit, we need to bind just the limit
            $stmt->bind_param("i", $limit);
        }
        
    } else if (!empty($log_id)) {
        $query .= " WHERE tl.id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $log_id);
    } else {
        $query .= " WHERE tl.transaction_id = ? ORDER BY tl.created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $transaction_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $logs = [];
    while ($row = $result->fetch_assoc()) {
        // Format dates for display
        $row['created_at_formatted'] = date('M j, Y H:i:s', strtotime($row['created_at']));
        $row['execution_date_formatted'] = $row['execution_date'] ? date('M j, Y', strtotime($row['execution_date'])) : 'N/A';
        
        // Format amount
        $row['amount_formatted'] = number_format($row['amount'], 2);
        $row['fee_formatted'] = number_format($row['fee'] ?? 0, 2);
        
        // Status badge class
        $status_classes = [
            'pending' => 'bg-warning text-dark',
            'completed' => 'bg-success',
            'failed' => 'bg-danger',
            'used' => 'bg-info',
            'expired' => 'bg-secondary'
        ];
        $row['status_class'] = $status_classes[$row['status']] ?? 'bg-secondary';
        
        $logs[] = $row;
    }
    
    // Return appropriate response based on query type
    if ($is_token_generation_search) {
        // 🚀 NEW: Token generation logs search - enhanced response
        foreach ($logs as &$log) {
            // Add enhanced formatting for token generation logs
            $log['generated_at_formatted'] = date('M j, Y H:i:s', strtotime($log['generated_at']));
            $log['total_amount'] = ($log['amount'] + ($log['fee'] ?? 0));
            $log['total_amount_formatted'] = number_format($log['total_amount'], 2);
            
            // Token status classes
            $token_status_classes = [
                'generated' => 'bg-primary',
                'sent_email' => 'bg-info',
                'sent_sms' => 'bg-info',
                'used' => 'bg-success',
                'expired' => 'bg-secondary',
                'cancelled' => 'bg-danger'
            ];
            $log['token_status_class'] = $token_status_classes[$log['token_status']] ?? 'bg-secondary';
            
            // Communication status
            $log['email_status_display'] = $log['email_delivery_status'] ?? 'Not sent';
            $log['sms_status_display'] = $log['sms_delivery_status'] ?? 'Not sent';
            
            // Enhanced customer info display
            $log['customer_display_name'] = $log['customer_name'] ?: 'Customer #' . $log['user_id'];
            $log['has_valid_email'] = !empty($log['customer_email']) && 
                                     $log['customer_email'] !== 'no-email@example.com' && 
                                     filter_var($log['customer_email'], FILTER_VALIDATE_EMAIL);
        }
        
        echo json_encode([
            'success' => count($logs) > 0,
            'logs' => $logs,
            'search_type' => 'token_generation_logs',
            'search_value' => $search_value,
            'status_filter' => $status_filter,
            'count' => count($logs),
            'message' => count($logs) > 0 ? 'Token generation logs found' : 'No token generation logs found for this search'
        ]);
    } else if ($is_token_search) {
        // Token communication search - return logs with additional metadata
        echo json_encode([
            'success' => count($logs) > 0,
            'logs' => $logs,
            'search_type' => 'token_communication',
            'search_value' => $search_value,
            'status_filter' => $status_filter,
            'count' => count($logs),
            'message' => count($logs) > 0 ? 'Transfer logs found' : 'No transfer logs found with tokens for this search'
        ]);
    } else if (!empty($log_id)) {
        // Single log query - return the log directly
        $log = count($logs) > 0 ? $logs[0] : null;
        echo json_encode([
            'success' => $log !== null,
            'log' => $log,
            'log_id' => $log_id
        ]);
    } else {
        // Multiple logs query - return array
        echo json_encode([
            'success' => true,
            'logs' => $logs,
            'transaction_id' => $transaction_id,
            'count' => count($logs)
        ]);
    }

} catch (Exception $e) {
    error_log("Transfer logs API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>