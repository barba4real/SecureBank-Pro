<?php
require_once 'simple_auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

if (!isSuperAdmin()) {
    header('Location: dashboard.php');
    exit;
}

$action = $_GET['action'] ?? '';
$result = '';

try {
    switch ($action) {
        case 'verify_all_emails':
            $stmt = $conn->query("UPDATE users SET email_verified = 1 WHERE email_verified = 0 OR email_verified IS NULL");
            $affected = $stmt ? $conn->affected_rows : 0;
            $result = "✓ Verified $affected user emails";
            break;
            
        case 'reset_kyc_pending':
            $conn->query("CREATE TABLE IF NOT EXISTS user_kyc_profiles (
                user_id VARCHAR(50) PRIMARY KEY,
                status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
                tier_level INT DEFAULT 1
            )");
            $stmt = $conn->query("UPDATE user_kyc_profiles SET status = 'pending'");
            $affected = $stmt ? $conn->affected_rows : 0;
            $result = "✓ Reset $affected KYC statuses to pending";
            break;
            
        case 'update_timestamps':
            $stmt = $conn->query("UPDATE users SET updated_at = NOW() WHERE updated_at IS NULL");
            $affected = $stmt ? $conn->affected_rows : 0;
            $result = "✓ Updated $affected user timestamps";
            break;
            
        default:
            $result = "✗ Unknown action: $action";
    }
} catch (Exception $e) {
    $result = "✗ Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Quick Action Result</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Quick Action Result</h5>
                    </div>
                    <div class="card-body text-center">
                        <div class="alert alert-<?= strpos($result, '✓') === 0 ? 'success' : 'danger' ?>">
                            <h4><?= htmlspecialchars($result) ?></h4>
                        </div>
                        <a href="bulk_edit.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-1"></i>Back to Bulk Edit
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>