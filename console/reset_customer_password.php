<?php
session_start();

// Simple auth check
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    header('Location: en/login.php');
    exit;
}

require_once '../backend/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    
    if (empty($user_id) || empty($new_password)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    if (strlen($new_password) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
        exit;
    }
    
    try {
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $stmt->bind_param('ss', $password_hash, $user_id);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            // Also log the password change
            $stmt2 = $conn->prepare("INSERT INTO customer_activity_log (user_id, action, ip_address, created_at) VALUES (?, 'password_reset_by_admin', ?, NOW())");
            $stmt2->bind_param('ss', $user_id, $_SERVER['REMOTE_ADDR']);
            $stmt2->execute();
            
            echo json_encode(['success' => true, 'message' => 'Password reset successfully for user: ' . $user_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'User not found: ' . $user_id]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    $user_id = $_GET['user_id'] ?? '';
    if (empty($user_id)) {
        echo "Invalid user ID";
        exit;
    }
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Reset Customer Password</h5>
                    </div>
                    <div class="card-body">
                        <form id="resetForm">
                            <input type="hidden" name="user_id" value="<?= htmlspecialchars($user_id) ?>">
                            <div class="mb-3">
                                <label class="form-label">User ID</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($user_id) ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" required minlength="8">
                            </div>
                            <button type="submit" class="btn btn-primary">Reset Password</button>
                            <button type="button" class="btn btn-secondary" onclick="window.close()">Cancel</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.getElementById('resetForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('reset_customer_password.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Password reset successfully');
                    window.close();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        });
    </script>
</body>
</html>
<?php } ?>