<?php
session_start();
require_once '../../backend/db_connect.php';

// Simple admin check
$is_admin = isset($_GET['admin']) && $_GET['admin'] === 'demo2024';
if (!$is_admin) {
    die('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    $user_id = $_POST['user_id'] ?? '';
    
    if ($action === 'toggle_access' && $user_id) {
        $enabled = isset($_POST['enabled']) ? 1 : 0;
        
        try {
            $stmt = $conn->prepare("INSERT INTO admin_card_controls (user_id, card_management_visible, created_by) VALUES (?, ?, 'admin') ON DUPLICATE KEY UPDATE card_management_visible = ?, updated_at = CURRENT_TIMESTAMP");
            $stmt->bind_param('sii', $user_id, $enabled, $enabled);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Access updated']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    exit;
}

// Get users with their card access status
$users = [];
try {
    $sql = "SELECT u.user_id, u.full_name, u.email, 
                   COALESCE(acc.card_management_visible, 1) as card_access_enabled,
                   acc.updated_at
            FROM users u 
            LEFT JOIN admin_card_controls acc ON u.user_id = acc.user_id
            ORDER BY u.user_id";
    $result = $conn->query($sql);
    if ($result) {
        $users = $result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Card Access Control</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-4">
        <h2>Individual Card Management Access Control</h2>
        <p class="text-muted">Enable/disable card management features for individual customers</p>
        
        <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Card Access</th>
                            <th>Last Updated</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['user_id']) ?></td>
                            <td><?= htmlspecialchars($user['full_name']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <span class="badge bg-<?= $user['card_access_enabled'] ? 'success' : 'danger' ?>">
                                    <?= $user['card_access_enabled'] ? 'Enabled' : 'Disabled' ?>
                                </span>
                            </td>
                            <td><?= $user['updated_at'] ? date('Y-m-d H:i', strtotime($user['updated_at'])) : 'Default' ?></td>
                            <td>
                                <button class="btn btn-sm btn-<?= $user['card_access_enabled'] ? 'danger' : 'success' ?>" 
                                        onclick="toggleAccess('<?= htmlspecialchars($user['user_id']) ?>', <?= $user['card_access_enabled'] ? 0 : 1 ?>)">
                                    <?= $user['card_access_enabled'] ? 'Disable' : 'Enable' ?>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    async function toggleAccess(userId, enabled) {
        const formData = new FormData();
        formData.append('action', 'toggle_access');
        formData.append('user_id', userId);
        if (enabled) formData.append('enabled', '1');
        
        try {
            const response = await fetch('', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.success) {
                location.reload();
            } else {
                alert('Error: ' + result.message);
            }
        } catch (error) {
            alert('Network error');
        }
    }
    </script>
</body>
</html>