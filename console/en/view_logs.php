<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

// Handle log clearing
if ($_POST && isset($_POST['action'])) {
    if ($_POST['action'] === 'clear_login_logs') {
        $stmt = $conn->prepare("DELETE FROM login_attempts WHERE success = FALSE");
        $stmt->execute();
        $success = "Failed login attempts cleared successfully";
    } elseif ($_POST['action'] === 'clear_all_logs') {
        $stmt = $conn->prepare("DELETE FROM login_attempts");
        $stmt->execute();
        $stmt = $conn->prepare("DELETE FROM customer_activity_log");
        $stmt->execute();
        $success = "All logs cleared successfully";
    }
}

// Get logs with pagination
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 50;
$offset = ($page - 1) * $per_page;
$log_type = $_GET['type'] ?? 'login';

if ($log_type === 'login') {
    $stmt = $conn->prepare("SELECT * FROM login_attempts ORDER BY attempt_time DESC LIMIT ? OFFSET ?");
    $stmt->bind_param('ii', $per_page, $offset);
    $stmt->execute();
    $logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM login_attempts");
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
} else {
    $stmt = $conn->prepare("SELECT * FROM customer_activity_log ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bind_param('ii', $per_page, $offset);
    $stmt->execute();
    $logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM customer_activity_log");
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
}

$total_pages = ceil($total / $per_page);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Logs - Admin Console</title>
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
                    <a class="nav-link text-white" href="customers.php">Customers</a>
                    <a class="nav-link text-white" href="applications.php">Applications</a>
                    <a class="nav-link text-white active" href="view_logs.php">View Logs</a>
                    <a class="nav-link text-white" href="../fr/view_logs.php">Français</a>
                </nav>
            </div>
            
            <div class="col-md-10 p-4">
                <h1>System Logs</h1>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <!-- Log Type Selection -->
                <div class="mb-4">
                    <a href="?type=login" class="btn <?= $log_type === 'login' ? 'btn-primary' : 'btn-outline-primary' ?>">Login Attempts</a>
                    <a href="?type=activity" class="btn <?= $log_type === 'activity' ? 'btn-primary' : 'btn-outline-primary' ?>">Customer Activity</a>
                </div>
                
                <!-- Clear Logs -->
                <div class="mb-4">
                    <form method="POST" class="d-inline" onsubmit="return confirm('Clear failed login attempts?')">
                        <input type="hidden" name="action" value="clear_login_logs">
                        <button type="submit" class="btn btn-warning">Clear Failed Logins</button>
                    </form>
                    <form method="POST" class="d-inline ms-2" onsubmit="return confirm('Clear ALL logs? This cannot be undone!')">
                        <input type="hidden" name="action" value="clear_all_logs">
                        <button type="submit" class="btn btn-danger">Clear All Logs</button>
                    </form>
                </div>
                
                <!-- Logs Table -->
                <div class="card">
                    <div class="card-header">
                        <h5><?= ucfirst($log_type) ?> Logs (<?= number_format($total) ?> total)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <?php if ($log_type === 'login'): ?>
                                        <th>Time</th>
                                        <th>IP Address</th>
                                        <th>Username</th>
                                        <th>Success</th>
                                        <?php else: ?>
                                        <th>Time</th>
                                        <th>User ID</th>
                                        <th>Action</th>
                                        <th>IP Address</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <?php if ($log_type === 'login'): ?>
                                        <td><?= date('d/m/Y H:i:s', strtotime($log['attempt_time'])) ?></td>
                                        <td><?= htmlspecialchars($log['ip_address']) ?></td>
                                        <td><?= htmlspecialchars($log['username'] ?? 'N/A') ?></td>
                                        <td>
                                            <?php if ($log['success']): ?>
                                            <span class="badge bg-success">Success</span>
                                            <?php else: ?>
                                            <span class="badge bg-danger">Failed</span>
                                            <?php endif; ?>
                                        </td>
                                        <?php else: ?>
                                        <td><?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></td>
                                        <td><?= htmlspecialchars($log['user_id']) ?></td>
                                        <td><?= htmlspecialchars($log['action']) ?></td>
                                        <td><?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?></td>
                                        <?php endif; ?>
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
                                        <a class="page-link" href="?type=<?= $log_type ?>&page=<?= $page - 1 ?>">Previous</a>
                                    </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?type=<?= $log_type ?>&page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?type=<?= $log_type ?>&page=<?= $page + 1 ?>">Next</a>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>