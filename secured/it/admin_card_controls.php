<?php
/**
 * Admin Card Management Controls
 * Basic interface for admin to control card management visibility and permissions
 * Foundation for future full admin console
 */

session_start();
require_once '../../backend/db_connect.php';

// Basic admin authentication check (to be enhanced in future admin console)
$is_admin = isset($_SESSION['admin_user']) || isset($_GET['admin_key']) && $_GET['admin_key'] === 'admin_demo_key_2024';

if (!$is_admin) {
    die('Access denied. This is a demo admin interface.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_global_settings') {
            $visible = isset($_POST['card_management_visible']) ? 1 : 0;
            $allow_blocking = isset($_POST['allow_user_blocking']) ? 1 : 0;
            $allow_cancellation = isset($_POST['allow_user_cancellation']) ? 1 : 0;
            $reason = $_POST['setting_reason'] ?? 'Admin global setting update';
            
            // Update or insert global setting
            $stmt = $conn->prepare("INSERT INTO admin_card_controls (user_id, card_management_visible, allow_user_blocking, allow_user_cancellation, setting_reason, created_by) VALUES (NULL, ?, ?, ?, ?, 'admin') ON DUPLICATE KEY UPDATE card_management_visible=?, allow_user_blocking=?, allow_user_cancellation=?, setting_reason=?, updated_at=CURRENT_TIMESTAMP");
            $stmt->bind_param('iiisiiis', $visible, $allow_blocking, $allow_cancellation, $reason, $visible, $allow_blocking, $allow_cancellation, $reason);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Global settings updated successfully']);
            exit;
        }
        
        if ($action === 'update_user_settings') {
            $user_id = $_POST['user_id'] ?? '';
            $visible = isset($_POST['user_card_management_visible']) ? 1 : 0;
            $allow_blocking = isset($_POST['user_allow_blocking']) ? 1 : 0;
            $allow_cancellation = isset($_POST['user_allow_cancellation']) ? 1 : 0;
            $reason = $_POST['user_setting_reason'] ?? 'Admin user-specific setting';
            
            if (empty($user_id)) {
                echo json_encode(['success' => false, 'message' => 'User ID is required']);
                exit;
            }
            
            // Update or insert user-specific setting
            $stmt = $conn->prepare("INSERT INTO admin_card_controls (user_id, card_management_visible, allow_user_blocking, allow_user_cancellation, setting_reason, created_by) VALUES (?, ?, ?, ?, ?, 'admin') ON DUPLICATE KEY UPDATE card_management_visible=?, allow_user_blocking=?, allow_user_cancellation=?, setting_reason=?, updated_at=CURRENT_TIMESTAMP");
            $stmt->bind_param('siiiisiis', $user_id, $visible, $allow_blocking, $allow_cancellation, $reason, $visible, $allow_blocking, $allow_cancellation, $reason);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'User settings updated successfully']);
            exit;
        }
        
        if ($action === 'delete_user_setting') {
            $user_id = $_POST['user_id'] ?? '';
            
            if (empty($user_id)) {
                echo json_encode(['success' => false, 'message' => 'User ID is required']);
                exit;
            }
            
            $stmt = $conn->prepare("DELETE FROM admin_card_controls WHERE user_id = ?");
            $stmt->bind_param('s', $user_id);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'User-specific setting removed, will use global default']);
            exit;
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Fetch current settings
$global_settings = [];
$user_settings = [];

try {
    // Get global settings
    $result = $conn->query("SELECT * FROM admin_card_controls WHERE user_id IS NULL LIMIT 1");
    if ($result) {
        $global_settings = $result->fetch_assoc() ?: [
            'card_management_visible' => 1,
            'allow_user_blocking' => 1,
            'allow_user_cancellation' => 0,
            'setting_reason' => 'Default settings'
        ];
    }
    
    // Get user-specific settings
    $result = $conn->query("SELECT * FROM admin_card_controls WHERE user_id IS NOT NULL ORDER BY updated_at DESC");
    if ($result) {
        $user_settings = $result->fetch_all(MYSQLI_ASSOC);
    }
    
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Card Management Controls - SecureBank</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .admin-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem 0; margin-bottom: 2rem; }
        .settings-card { background: white; border-radius: 12px; box-shadow: 0 2px 15px rgba(0,0,0,0.1); margin-bottom: 2rem; }
        .settings-header { background: #f8f9fa; padding: 1.5rem; border-bottom: 1px solid #dee2e6; border-radius: 12px 12px 0 0; }
        .settings-body { padding: 2rem; }
        .permission-toggle { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 1rem; margin-bottom: 1rem; }
        .permission-toggle:hover { background: #e9ecef; }
        .status-badge { font-size: 0.85em; }
        .user-setting-row { background: #fff; border: 1px solid #dee2e6; border-radius: 8px; padding: 1rem; margin-bottom: 1rem; }
        .user-setting-row:hover { background: #f8f9fa; }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col">
                    <h1 class="mb-0"><i class="bi bi-shield-check me-2"></i>Admin Card Management Controls</h1>
                    <p class="mb-0 opacity-75">Control card management visibility and user permissions</p>
                </div>
                <div class="col-auto">
                    <a href="dashboard.php" class="btn btn-light"><i class="bi bi-arrow-left me-2"></i>Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i>Error: <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <!-- Global Settings -->
        <div class="settings-card">
            <div class="settings-header">
                <h3 class="mb-0"><i class="bi bi-globe me-2"></i>Global Default Settings</h3>
                <small class="text-muted">These settings apply to all users unless overridden by user-specific settings</small>
            </div>
            <div class="settings-body">
                <form id="globalSettingsForm">
                    <input type="hidden" name="action" value="update_global_settings">
                    
                    <div class="permission-toggle">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="card_management_visible" name="card_management_visible" 
                                   <?= $global_settings['card_management_visible'] ? 'checked' : '' ?>>
                            <label class="form-check-label fw-bold" for="card_management_visible">
                                Card Management Section Visible
                            </label>
                            <div class="text-muted small mt-1">Show/hide the entire card management section in customer dashboard</div>
                        </div>
                    </div>
                    
                    <div class="permission-toggle">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="allow_user_blocking" name="allow_user_blocking"
                                   <?= $global_settings['allow_user_blocking'] ? 'checked' : '' ?>>
                            <label class="form-check-label fw-bold" for="allow_user_blocking">
                                Allow Users to Block/Unblock Cards
                            </label>
                            <div class="text-muted small mt-1">Users can temporarily block and unblock their own cards</div>
                        </div>
                    </div>
                    
                    <div class="permission-toggle">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="allow_user_cancellation" name="allow_user_cancellation"
                                   <?= $global_settings['allow_user_cancellation'] ? 'checked' : '' ?>>
                            <label class="form-check-label fw-bold" for="allow_user_cancellation">
                                Allow Users to Cancel Cards
                            </label>
                            <div class="text-muted small mt-1">Users can permanently cancel their cards (admin-only by default)</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="setting_reason" class="form-label">Reason for Setting</label>
                        <input type="text" class="form-control" id="setting_reason" name="setting_reason" 
                               value="<?= htmlspecialchars($global_settings['setting_reason'] ?? '') ?>" 
                               placeholder="Reason for this configuration">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-2"></i>Update Global Settings
                    </button>
                </form>
            </div>
        </div>

        <!-- User-Specific Settings -->
        <div class="settings-card">
            <div class="settings-header d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="mb-0"><i class="bi bi-person-gear me-2"></i>User-Specific Overrides</h3>
                    <small class="text-muted">Override global settings for specific users</small>
                </div>
                <button class="btn btn-outline-primary btn-sm" onclick="toggleNewUserForm()">
                    <i class="bi bi-plus-circle me-2"></i>Add User Override
                </button>
            </div>
            <div class="settings-body">
                <!-- Add New User Setting Form -->
                <div id="newUserForm" class="d-none mb-4 p-3 bg-light rounded">
                    <h5>Add User-Specific Setting</h5>
                    <form id="userSettingsForm">
                        <input type="hidden" name="action" value="update_user_settings">
                        <div class="row">
                            <div class="col-md-6">
                                <label for="user_id" class="form-label">User ID</label>
                                <input type="text" class="form-control" id="user_id" name="user_id" required 
                                       placeholder="Enter user ID">
                            </div>
                            <div class="col-md-6">
                                <label for="user_setting_reason" class="form-label">Reason</label>
                                <input type="text" class="form-control" id="user_setting_reason" name="user_setting_reason" 
                                       placeholder="Reason for override">
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="user_card_management_visible" name="user_card_management_visible" checked>
                                    <label class="form-check-label" for="user_card_management_visible">Section Visible</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="user_allow_blocking" name="user_allow_blocking" checked>
                                    <label class="form-check-label" for="user_allow_blocking">Allow Blocking</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="user_allow_cancellation" name="user_allow_cancellation">
                                    <label class="form-check-label" for="user_allow_cancellation">Allow Cancellation</label>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-success me-2">Add User Override</button>
                            <button type="button" class="btn btn-secondary" onclick="toggleNewUserForm()">Cancel</button>
                        </div>
                    </form>
                </div>

                <!-- Current User-Specific Settings -->
                <div id="userSettingsList">
                    <?php if (empty($user_settings)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-people display-4"></i>
                        <p class="mt-2">No user-specific overrides configured.<br>All users will use global default settings.</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($user_settings as $setting): ?>
                    <div class="user-setting-row">
                        <div class="row align-items-center">
                            <div class="col-md-3">
                                <strong><?= htmlspecialchars($setting['user_id']) ?></strong>
                                <div class="small text-muted">User Override</div>
                            </div>
                            <div class="col-md-6">
                                <span class="badge <?= $setting['card_management_visible'] ? 'bg-success' : 'bg-secondary' ?> status-badge me-2">
                                    <?= $setting['card_management_visible'] ? 'Visible' : 'Hidden' ?>
                                </span>
                                <span class="badge <?= $setting['allow_user_blocking'] ? 'bg-primary' : 'bg-secondary' ?> status-badge me-2">
                                    <?= $setting['allow_user_blocking'] ? 'Can Block' : 'No Blocking' ?>
                                </span>
                                <span class="badge <?= $setting['allow_user_cancellation'] ? 'bg-warning' : 'bg-secondary' ?> status-badge">
                                    <?= $setting['allow_user_cancellation'] ? 'Can Cancel' : 'No Cancel' ?>
                                </span>
                                <?php if ($setting['setting_reason']): ?>
                                <div class="small text-muted mt-1"><?= htmlspecialchars($setting['setting_reason']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-3 text-end">
                                <div class="small text-muted"><?= date('d/m/Y H:i', strtotime($setting['updated_at'])) ?></div>
                                <button class="btn btn-outline-danger btn-sm mt-1" onclick="deleteUserSetting('<?= htmlspecialchars($setting['user_id']) ?>')">
                                    <i class="bi bi-trash"></i> Remove
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="text-center mb-5">
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>
                <strong>Note:</strong> This is a basic admin interface foundation. In a full admin console, this would include 
                user search, bulk operations, audit logs, and enhanced security features.
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleNewUserForm() {
            const form = document.getElementById('newUserForm');
            form.classList.toggle('d-none');
            if (!form.classList.contains('d-none')) {
                document.getElementById('user_id').focus();
            }
        }

        function showMessage(message, type = 'success') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
            document.querySelector('.container').insertBefore(alertDiv, document.querySelector('.settings-card'));
            setTimeout(() => alertDiv.remove(), 5000);
        }

        // Global settings form
        document.getElementById('globalSettingsForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            try {
                const response = await fetch('', { method: 'POST', body: formData });
                const result = await response.json();
                
                if (result.success) {
                    showMessage(result.message, 'success');
                } else {
                    showMessage(result.message, 'danger');
                }
            } catch (error) {
                showMessage('Network error occurred', 'danger');
            }
        });

        // User settings form
        document.getElementById('userSettingsForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            try {
                const response = await fetch('', { method: 'POST', body: formData });
                const result = await response.json();
                
                if (result.success) {
                    showMessage(result.message, 'success');
                    this.reset();
                    toggleNewUserForm();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showMessage(result.message, 'danger');
                }
            } catch (error) {
                showMessage('Network error occurred', 'danger');
            }
        });

        // Delete user setting
        async function deleteUserSetting(userId) {
            if (!confirm(`Remove user-specific settings for ${userId}? They will revert to global defaults.`)) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'delete_user_setting');
            formData.append('user_id', userId);

            try {
                const response = await fetch('', { method: 'POST', body: formData });
                const result = await response.json();
                
                if (result.success) {
                    showMessage(result.message, 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showMessage(result.message, 'danger');
                }
            } catch (error) {
                showMessage('Network error occurred', 'danger');
            }
        }
    </script>
</body>
</html>