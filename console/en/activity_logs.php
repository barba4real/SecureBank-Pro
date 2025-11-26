<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once '../auth.php';

checkAdminAuth();

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

// Filters
$user_filter = $_GET['user'] ?? '';
$action_filter = $_GET['action'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$where_conditions = [];
$params = [];
$param_types = '';

if ($user_filter) {
    $where_conditions[] = "cal.user_id LIKE ?";
    $params[] = "%$user_filter%";
    $param_types .= 's';
}
if ($action_filter) {
    $where_conditions[] = "cal.action LIKE ?";
    $params[] = "%$action_filter%";
    $param_types .= 's';
}
if ($date_from) {
    $where_conditions[] = "DATE(cal.created_at) >= ?";
    $params[] = $date_from;
    $param_types .= 's';
}
if ($date_to) {
    $where_conditions[] = "DATE(cal.created_at) <= ?";
    $params[] = $date_to;
    $param_types .= 's';
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_query = "SELECT COUNT(*) as total FROM customer_activity_log cal $where_clause";
$stmt = $conn->prepare($count_query);
if ($params) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$total_logs = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_logs / $per_page);

// Get logs
$logs_query = "SELECT cal.*, u.full_name, u.email 
               FROM customer_activity_log cal 
               LEFT JOIN users u ON cal.user_id = u.user_id 
               $where_clause 
               ORDER BY cal.log_id DESC 
               LIMIT ? OFFSET ?";

$extended_params = array_merge($params, [$per_page, $offset]);
$extended_param_types = $param_types . 'ii';

$stmt = $conn->prepare($logs_query);
$stmt->bind_param($extended_param_types, ...$extended_params);
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - Admin Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 bg-dark text-white p-3">
                <h5>Admin Console</h5>
                <nav class="nav flex-column">
                    <a class="nav-link text-white" href="dashboard.php">Dashboard</a>
                    <a class="nav-link text-white" href="transfer_tokens.php">Transfer Tokens</a>
                    <a class="nav-link text-white-50 active" href="activity_logs.php">Activity Logs</a>
                </nav>
            </div>
            <div class="col-md-10 p-4">
                <h2>Customer Activity Logs</h2>
                
                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">User ID/Email</label>
                                <input type="text" name="user" class="form-control" value="<?= htmlspecialchars($user_filter) ?>" placeholder="Search user...">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Action</label>
                                <select name="action" class="form-select">
                                    <option value="">All Actions</option>
                                    <option value="card_" <?= strpos($action_filter, 'card_') === 0 ? 'selected' : '' ?>>Card Actions</option>
                                    <option value="transfer_" <?= strpos($action_filter, 'transfer_') === 0 ? 'selected' : '' ?>>Transfer Actions</option>
                                    <option value="login" <?= $action_filter === 'login' ? 'selected' : '' ?>>Login</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">From Date</label>
                                <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($date_from) ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">To Date</label>
                                <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($date_to) ?>">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">Filter</button>
                                <a href="activity_logs.php" class="btn btn-outline-secondary">Clear</a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Logs Table -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between">
                        <h5 class="mb-0">Activity Logs (<?= number_format($total_logs) ?> total)</h5>
                        <button class="btn btn-sm btn-outline-primary" onclick="exportLogs()">Export CSV</button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date/Time</th>
                                        <th>User</th>
                                        <th>Action</th>
                                        <th>Description</th>
                                        <th>IP Address</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?= Security::sanitizeOutput($log['full_name'] ?? 'Unknown') ?></div>
                                            <small class="text-muted"><?= Security::sanitizeOutput($log['user_id']) ?></small><br>
                                            <small class="text-muted"><?= Security::sanitizeOutput($log['email'] ?? '') ?></small>
                                        </td>
                                        <td>
                                            <?php
                                            $action_badges = [
                                                'card_' => 'warning',
                                                'transfer_' => 'info', 
                                                'login' => 'success',
                                                'logout' => 'secondary'
                                            ];
                                            $badge_class = 'primary';
                                            foreach ($action_badges as $prefix => $class) {
                                                if (strpos($log['action'], $prefix) === 0) {
                                                    $badge_class = $class;
                                                    break;
                                                }
                                            }
                                            ?>
                                            <span class="badge bg-<?= $badge_class ?>"><?= Security::sanitizeOutput($log['action']) ?></span>
                                        </td>
                                        <td><?= Security::sanitizeOutput($log['description'] ?? '') ?></td>
                                        <td><small class="text-muted"><?= Security::sanitizeOutput($log['ip_address'] ?? 'N/A') ?></small></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                        <div class="card-footer">
                            <nav>
                                <ul class="pagination justify-content-center mb-0">
                                    <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">Previous</a>
                                    </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                                    </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next</a>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function exportLogs() {
            const params = new URLSearchParams(window.location.search);
            params.set('export', 'csv');
            window.location.href = 'export_logs.php?' + params.toString();
        }
    </script>
</body>
</html>