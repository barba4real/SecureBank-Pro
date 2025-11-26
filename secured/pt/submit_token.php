<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';
require_once '../../console/includes/transfer_integration.php';

checkCustomerAuth();

$customer_id = getCustomerId();
$transferIntegration = new TransferIntegration($conn);

// Handle token submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $token = Security::sanitizeInput($_POST['token'] ?? '');
    
    try {
        if (empty($token)) {
            throw new Exception('Token is required');
        }
        
        // Check token exists and is valid first
        $stmt = $conn->prepare("SELECT * FROM transfer_tokens WHERE token = ? AND user_id = ? AND status IN ('approved', 'active')");
        $stmt->bind_param('ss', $token, $customer_id);
        $stmt->execute();
        $token_data = $stmt->get_result()->fetch_assoc();
        
        if (!$token_data) {
            throw new Exception('Token not found or invalid');
        }
        
        // Check expiry
        if ($token_data['expires_at'] && strtotime($token_data['expires_at']) < time()) {
            throw new Exception('Token has expired. Please request a new token.');
        }
        
        // Submit token
        $result = $transferIntegration->submitToken($token, $customer_id);
        
        if ($result['completed'] && isset($result['atkn_preserved'])) {
            $success_message = "Transfer Authorized Successfully! Your transfer has been completed.";
        } elseif (isset($result['hierarchy_upgraded'])) {
            $next_token = $result['new_token'];
            $stage = $result['stage'];
            $success_message = "Stage {$stage} completed. Please enter the next token: {$next_token}";
        } else {
            $success_message = "Verification stage completed. Please wait for the next token.";
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Get transfer status for this customer
$transfer_status = $transferIntegration->getTransferStatus($customer_id);

// Get active tokens (approved/active and not expired)
$stmt = $conn->prepare("SELECT * FROM transfer_tokens WHERE user_id = ? AND status IN ('approved', 'active') AND (expires_at IS NULL OR expires_at > NOW()) ORDER BY created_at DESC");
$stmt->bind_param('s', $customer_id);
$stmt->execute();
$pending_tokens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Transfer Token - SecureBank</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="bi bi-shield-check me-2"></i>Transfer Verification</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-2"></i><?= $error_message ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (isset($success_message)): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle me-2"></i><?= $success_message ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($pending_tokens)): ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            You have <?= count($pending_tokens) ?> pending transfer(s) awaiting verification.
                        </div>
                        
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                            
                            <div class="mb-3">
                                <label for="token" class="form-label">Verification Token</label>
                                <input type="text" class="form-control" id="token" name="token" 
                                       placeholder="Enter your 6-digit token" maxlength="20" required>
                                <div class="form-text">
                                    Enter the token sent to your email or phone
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check-circle me-2"></i>Verify & Complete Transfer
                            </button>
                        </form>
                        
                        <!-- Transfer Status Overview -->
                        <div class="mt-4">
                            <h6>Transfer Verification Status:</h6>
                            <?php foreach ($transfer_status as $transfer): ?>
                            <div class="card mb-2">
                                <div class="card-body py-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong>€<?= number_format($transfer['max_amount'], 2) ?></strong>
                                            <br><small class="text-muted"><?= Security::sanitizeOutput($transfer['beneficiary_name']) ?></small>
                                        </div>
                                        <div class="text-end">
                                            <?php 
                                            $stage = $transfer['verification_stage'] ?? 0;
                                            $status = $transfer['status'];
                                            ?>
                                            <div class="progress mb-1" style="width: 100px; height: 8px;">
                                                <div class="progress-bar" style="width: <?= ($stage/3)*100 ?>%"></div>
                                            </div>
                                            <small class="text-<?= $status === 'approved' ? 'success' : 'warning' ?>">
                                                Stage <?= $stage ?>/3
                                                <?php if ($status === 'approved'): ?>
                                                    <br><span class="text-danger">Ready for verification</span>
                                                <?php else: ?>
                                                    <br><span class="text-muted">Awaiting admin approval</span>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            
                            <?php if (!empty($pending_tokens)): ?>
                            <div class="mt-3">
                                <h6 class="text-success">Active Tokens (Ready for Verification):</h6>
                                <?php foreach ($pending_tokens as $token): ?>
                                <div class="card border-success mb-2">
                                    <div class="card-body py-2">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong>€<?= number_format($token['max_amount'], 2) ?></strong>
                                                <br><small class="text-muted"><?= Security::sanitizeOutput($token['beneficiary_name']) ?></small>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-danger">
                                                    <?php if ($token['expires_at']): ?>
                                                        Expires: <?= date('H:i', strtotime($token['expires_at'])) ?>
                                                    <?php else: ?>
                                                        No expiry set
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            No pending transfers requiring verification.
                        </div>
                        <?php endif; ?>
                        
                        <div class="mt-3 text-center">
                            <a href="dashboard.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Security Notice -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6 class="text-warning"><i class="bi bi-shield-exclamation me-2"></i>Security Notice</h6>
                        <ul class="small text-muted mb-0">
                            <li>Each transfer requires 3 token verifications to complete</li>
                            <li>Tokens expire 15 minutes after admin approval</li>
                            <li>You can have maximum 2 active tokens at a time</li>
                            <li>New transfer requests will override oldest pending transfers</li>
                            <li>Never share your verification tokens with anyone</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh to update expiry times
        setInterval(() => {
            const now = new Date();
            document.querySelectorAll('[data-expires]').forEach(el => {
                const expires = new Date(el.dataset.expires);
                if (expires < now) {
                    el.textContent = 'EXPIRED';
                    el.className = 'text-danger fw-bold';
                }
            });
        }, 1000);
    </script>
</body>
</html>