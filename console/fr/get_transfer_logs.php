<?php
/**
 * Point d'API pour récupérer les journaux de virements (version FR)
 */
session_start();
require_once 'auth.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

try {
    $servername = "localhost";
    $username = "dave_eurosbnksuser"; 
    $password = "EurosBnksVPS2026";
    $dbname = "dave_eurosbnks";
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) throw new Exception("Connexion échouée: " . $conn->connect_error);

    $transaction_id = $_GET['transaction_id'] ?? '';
    $log_id = $_GET['log_id'] ?? '';
    $search_type = $_GET['search_type'] ?? '';
    $search_value = $_GET['search_value'] ?? '';
    $status_filter = $_GET['status_filter'] ?? '';

    $is_token_search = ($search_type === 'token_communication' && !empty($search_value));
    $is_all_logs = ($search_type === 'all_logs');
    $is_token_list = ($search_type === 'token_communication_list');
    $is_token_generation_search = ($search_type === 'token_generation_logs' && !empty($search_value));

    if (empty($transaction_id) && empty($log_id) && !$is_token_search && !$is_all_logs && !$is_token_list && !$is_token_generation_search) {
        throw new Exception("ID transaction, ID journal ou paramètres de recherche requis");
    }

    $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) AFTER status");
    $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS user_agent TEXT AFTER ip_address");

    $query = "SELECT 
                tl.*,
                COALESCE(u.full_name, cu.full_name, CONCAT('Client #', tl.customer_id)) as customer_name,
                COALESCE(u.email, cu.email, 'no-email@example.com') as customer_email,
                tl.customer_id,
                t.amount as transaction_amount,
                t.status as transaction_status
              FROM transfer_logs tl
              LEFT JOIN users u ON tl.user_id COLLATE utf8mb4_unicode_ci = u.user_id COLLATE utf8mb4_unicode_ci
              LEFT JOIN users cu ON tl.customer_id COLLATE utf8mb4_unicode_ci = cu.user_id COLLATE utf8mb4_unicode_ci
              LEFT JOIN transactions t ON tl.transaction_id COLLATE utf8mb4_unicode_ci = t.transaction_id COLLATE utf8mb4_unicode_ci 
                                        OR tl.transaction_id COLLATE utf8mb4_unicode_ci = t.id";

    if ($is_token_search) {
        $where_conditions = [];
        $params = [];
        $param_types = "";
        $where_conditions[] = "(tl.transaction_id = ? OR tl.id = ? OR t.transaction_id = ?)";
        $params[] = $search_value; $params[] = $search_value; $params[] = $search_value; $param_types .= 'sss';
        if (!empty($status_filter)) { $where_conditions[] = "tl.status = ?"; $params[] = $status_filter; $param_types .= 's'; }
        $where_conditions[] = "tl.transfer_token IS NOT NULL AND tl.transfer_token != ''";
        $where_conditions[] = "(tl.customer_id IS NOT NULL OR tl.user_id IS NOT NULL)";
        $query .= " WHERE " . implode(" AND ", $where_conditions) . " ORDER BY tl.created_at DESC LIMIT 20";
        $stmt = $conn->prepare($query);
        $stmt->bind_param($param_types, ...$params);
    } elseif ($is_token_generation_search) {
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
        $token_param_types = 'sss';
        if (!empty($status_filter)) { $token_query .= " AND tgl.token_status = ?"; $token_params[] = $status_filter; $token_param_types .= 's'; }
        $token_query .= " AND (tgl.customer_email IS NOT NULL AND tgl.customer_email != '' AND tgl.customer_email != 'no-email@example.com')";
        $token_query .= " ORDER BY tgl.generated_at DESC LIMIT 20";
        $stmt = $conn->prepare($token_query);
        $stmt->bind_param($token_param_types, ...$token_params);
    } elseif ($is_all_logs) {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20; $limit = max(1, min(100, $limit));
        $query .= " WHERE tl.transfer_token IS NOT NULL AND tl.transfer_token != '' 
                   AND (tl.customer_id IS NOT NULL OR tl.user_id IS NOT NULL)
                   ORDER BY tl.created_at DESC LIMIT ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $limit);
    } elseif ($is_token_list) {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20; $limit = max(1, min(100, $limit));
        $where_conditions = ["(tl.customer_id IS NOT NULL OR tl.user_id IS NOT NULL)"];
        $params = []; $param_types = '';
        if (!empty($status_filter)) { $where_conditions[] = "tl.status = ?"; $params[] = $status_filter; $param_types .= 's'; }
        if (!empty($_GET['search_value'])) {
            $sv = $_GET['search_value']; $pattern = "%{$sv}%";
            $where_conditions[] = "(tl.beneficiary_name LIKE ? OR tl.reference LIKE ? OR tl.transaction_id LIKE ? OR u.full_name LIKE ? OR cu.full_name LIKE ?)";
            $params = array_merge($params, [$pattern,$pattern,$pattern,$pattern,$pattern]);
            $param_types .= 'sssss';
        }
        if (!empty($_GET['date_range'])) {
            switch ($_GET['date_range']) {
                case 'today': $where_conditions[] = "DATE(tl.created_at) = CURDATE()"; break;
                case 'week': $where_conditions[] = "tl.created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK)"; break;
                case 'month': $where_conditions[] = "tl.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)"; break;
            }
        }
        if (!empty($_GET['from_date'])) { $where_conditions[] = "DATE(tl.created_at) >= ?"; $params[] = $_GET['from_date']; $param_types .= 's'; }
        if (!empty($_GET['to_date'])) { $where_conditions[] = "DATE(tl.created_at) <= ?"; $params[] = $_GET['to_date']; $param_types .= 's'; }
        if (!empty($_GET['amount_range'])) {
            switch ($_GET['amount_range']) {
                case '0-1000': $where_conditions[] = "tl.amount BETWEEN 0 AND 1000"; break;
                case '1000-5000': $where_conditions[] = "tl.amount BETWEEN 1000 AND 5000"; break;
                case '5000-10000': $where_conditions[] = "tl.amount BETWEEN 5000 AND 10000"; break;
                case '10000+': $where_conditions[] = "tl.amount > 10000"; break;
            }
        }
        $query .= " WHERE " . implode(" AND ", $where_conditions) . " ORDER BY tl.created_at DESC LIMIT ?";
        $params[] = $limit; $param_types .= 'i';
        $stmt = $conn->prepare($query);
        if (!empty($params)) $stmt->bind_param($param_types, ...$params);
    } elseif (!empty($log_id)) {
        $query .= " WHERE tl.id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $log_id);
    } else {
        $query .= " WHERE tl.transaction_id = ? ORDER BY tl.created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('s', $transaction_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $row['created_at_formatted'] = date('d/m/Y H:i:s', strtotime($row['created_at']));
        $row['execution_date_formatted'] = $row['execution_date'] ? date('d/m/Y', strtotime($row['execution_date'])) : 'N/A';
        $row['amount_formatted'] = number_format($row['amount'], 2, ',', ' ');
        $row['fee_formatted'] = number_format($row['fee'] ?? 0, 2, ',', ' ');
        $status_classes = [
            'pending' => 'bg-warning text-dark',
            'completed' => 'bg-success',
            'failed' => 'bg-danger',
            'used' => 'bg-info',
            'expired' => 'bg-secondary'
        ];
        $row['status_badge'] = $status_classes[$row['status']] ?? 'bg-light text-dark';
        $logs[] = $row;
    }

    echo json_encode(['success' => true, 'logs' => $logs]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    if (isset($conn)) $conn->close();
}
