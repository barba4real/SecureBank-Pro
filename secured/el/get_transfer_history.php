<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

header('Content-Type: application/json');

checkCustomerAuth();

$customer_id = getCustomerId();
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';

try {
    $where_conditions = ["t.user_id = ?", "t.transaction_type = 'transfer'"];
    $params = [$customer_id];
    $param_types = 's';
    
    if ($date_from) {
        $where_conditions[] = "DATE(t.created_at) >= ?";
        $params[] = $date_from;
        $param_types .= 's';
    }
    if ($date_to) {
        $where_conditions[] = "DATE(t.created_at) <= ?";
        $params[] = $date_to;
        $param_types .= 's';
    }
    if ($status) {
        $where_conditions[] = "t.status = ?";
        $params[] = $status;
        $param_types .= 's';
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM transactions t WHERE $where_clause";
    $stmt = $conn->prepare($count_query);
    $stmt->bind_param($param_types, ...$params);
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total / $per_page);
    
    // Get transfers
    $query = "SELECT t.* FROM transactions t WHERE $where_clause ORDER BY t.created_at DESC LIMIT ? OFFSET ?";
    $extended_params = array_merge($params, [$per_page, $offset]);
    $extended_param_types = $param_types . 'ii';
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($extended_param_types, ...$extended_params);
    $stmt->execute();
    $transfers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $html = '<div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Beneficiary</th>
                    <th>Amount</th>
                    <th>Fee</th>
                    <th>Status</th>
                    <th>Reference</th>
                </tr>
            </thead>
            <tbody>';
    
    if (empty($transfers)) {
        $html .= '<tr><td colspan="6" class="text-center text-muted">No transfers found</td></tr>';
    } else {
        foreach ($transfers as $transfer) {
            $status_class = ['completed' => 'success', 'pending' => 'warning', 'failed' => 'danger'][$transfer['status']] ?? 'secondary';
            $html .= '<tr>
                <td>' . date('d/m/Y H:i', strtotime($transfer['created_at'])) . '</td>
                <td>
                    <div>' . Security::sanitizeOutput($transfer['name']) . '</div>
                    <small class="text-muted">****' . substr($transfer['to_account'], -4) . '</small>
                </td>
                <td class="fw-bold">€' . number_format($transfer['amount'], 2) . '</td>
                <td class="text-danger">€1.50</td>
                <td><span class="badge bg-' . $status_class . '">' . ucfirst($transfer['status']) . '</span></td>
                <td><small>' . Security::sanitizeOutput($transfer['transaction_id']) . '</small></td>
            </tr>';
        }
    }
    
    $html .= '</tbody></table></div>';
    
    // Pagination
    if ($total_pages > 1) {
        $html .= '<nav><ul class="pagination justify-content-center">';
        
        if ($page > 1) {
            $html .= '<li class="page-item"><a class="page-link" href="#" onclick="loadTransferHistory(' . ($page - 1) . ')">Previous</a></li>';
        }
        
        for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++) {
            $active = $i === $page ? 'active' : '';
            $html .= '<li class="page-item ' . $active . '"><a class="page-link" href="#" onclick="loadTransferHistory(' . $i . ')">' . $i . '</a></li>';
        }
        
        if ($page < $total_pages) {
            $html .= '<li class="page-item"><a class="page-link" href="#" onclick="loadTransferHistory(' . ($page + 1) . ')">Next</a></li>';
        }
        
        $html .= '</ul></nav>';
    }
    
    echo json_encode(['success' => true, 'html' => $html]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error loading transfer history']);
}
?>