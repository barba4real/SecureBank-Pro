<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once '../auth.php';

checkAuth();

$admin_id = getAdminName();

// Get pending tokens
try {
    $stmt = $conn->prepare("SELECT tt.*, u.full_name, u.email, u.phone FROM transfer_tokens tt JOIN users u ON tt.user_id = u.user_id WHERE tt.status IN ('pending', 'approved', '') ORDER BY tt.created_at DESC LIMIT 20");
    $stmt->execute();
    $pending_tokens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $pending_tokens = [];
    $error_message = "Error loading tokens: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Token Manager - SecureBank Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <h1 class="mb-4"><i class="bi bi-envelope me-2"></i>Token Manager</h1>
                
                <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-list me-2"></i>Transfer Tokens</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pending_tokens)): ?>
                            <p class="text-muted text-center">No tokens found</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Token</th>
                                            <th>Customer</th>
                                            <th>Email</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pending_tokens as $token): ?>
                                        <tr>
                                            <td><code><?= htmlspecialchars($token['token']) ?></code></td>
                                            <td><?= htmlspecialchars($token['full_name'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($token['email'] ?? 'N/A') ?></td>
                                            <td class="fw-bold text-primary">€<?= number_format($token['max_amount'] ?? 0, 2) ?></td>
                                            <td>
                                                <span class="badge bg-<?= empty($token['status']) ? 'warning' : 'primary' ?>">
                                                    <?= empty($token['status']) ? 'Pending' : htmlspecialchars($token['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('d/m/Y H:i', strtotime($token['created_at'])) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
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