<?php
session_start();
require_once '../backend/db_connect.php';
require_once '../backend/security.php';
require_once 'includes/auth.php';

checkAdminAuth();

// Get transfers ready for stage 4 (admin approval)
$stmt = $conn->prepare("
    SELECT DISTINCT tt.user_id, tt.beneficiary_name, tt.beneficiary_iban, tt.max_amount, 
           bs.stage as beneficiary_stage, u.full_name, u.email,
           MAX(tt.created_at) as latest_request
    FROM transfer_tokens tt
    JOIN beneficiary_stages bs ON tt.user_id = bs.user_id AND tt.beneficiary_iban = bs.beneficiary_iban
    JOIN users u ON tt.user_id = u.user_id
    WHERE bs.stage = 3 
    AND NOT EXISTS (
        SELECT 1 FROM transfer_tokens tt2 
        WHERE tt2.user_id = tt.user_id 
        AND tt2.beneficiary_iban = tt.beneficiary_iban 
        AND tt2.token LIKE 'ATKN%'
    )
    GROUP BY tt.user_id, tt.beneficiary_iban
    ORDER BY latest_request DESC
");
$stmt->execute();
$pending_approvals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get all active tokens for monitoring
$stmt = $conn->prepare("
    SELECT tt.*, u.full_name, bs.stage as beneficiary_stage
    FROM transfer_tokens tt
    JOIN users u ON tt.user_id = u.user_id
    LEFT JOIN beneficiary_stages bs ON tt.user_id = bs.user_id AND tt.beneficiary_iban = bs.beneficiary_iban
    WHERE tt.status = 'active'
    ORDER BY tt.created_at DESC
    LIMIT 50
");
$stmt->execute();
$active_tokens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Token Management - Admin Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid mt-4">
        <h2><i class="bi bi-shield-check me-2"></i>Token Management</h2>
        
        <!-- Pending Final Approvals -->
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Pending Final Approvals (<?= count($pending_approvals) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($pending_approvals)): ?>
                    <p class="text-muted">No transfers pending final approval</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Beneficiary</th>
                                    <th>Amount</th>
                                    <th>Stages Completed</th>
                                    <th>Last Request</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_approvals as $approval): ?>
                                <tr>
                                    <td>
                                        <strong><?= Security::sanitizeOutput($approval['full_name']) ?></strong><br>
                                        <small class="text-muted"><?= Security::sanitizeOutput($approval['user_id']) ?></small>
                                    </td>
                                    <td>
                                        <strong><?= Security::sanitizeOutput($approval['beneficiary_name']) ?></strong><br>
                                        <small class="text-muted"><?= Security::sanitizeOutput($approval['beneficiary_iban']) ?></small>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-primary">€<?= number_format($approval['max_amount'], 2) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success">3/3 Customer Stages</span><br>
                                        <small class="text-muted">Ready for admin approval</small>
                                    </td>
                                    <td>
                                        <?= date('d/m/Y H:i', strtotime($approval['latest_request'])) ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-primary btn-sm" onclick="generateFinalToken('<?= $approval['user_id'] ?>', '<?= $approval['beneficiary_iban'] ?>', '<?= $approval['beneficiary_name'] ?>', <?= $approval['max_amount'] ?>)">
                                            <i class="bi bi-key me-1"></i>Generate Final Token
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Active Tokens Monitor -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-activity me-2"></i>Active Tokens Monitor</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Token</th>
                                <th>Customer</th>
                                <th>Beneficiary</th>
                                <th>Amount</th>
                                <th>Stage</th>
                                <th>Created</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($active_tokens as $token): ?>
                            <tr>
                                <td>
                                    <code><?= Security::sanitizeOutput($token['token']) ?></code>
                                </td>
                                <td>
                                    <?= Security::sanitizeOutput($token['full_name']) ?><br>
                                    <small class="text-muted"><?= Security::sanitizeOutput($token['user_id']) ?></small>
                                </td>
                                <td>
                                    <?= Security::sanitizeOutput($token['beneficiary_name']) ?><br>
                                    <small class="text-muted">****<?= substr($token['beneficiary_iban'], -4) ?></small>
                                </td>
                                <td>€<?= number_format($token['max_amount'], 2) ?></td>
                                <td>
                                    <?php
                                    $stage_info = '';
                                    if (strpos($token['token'], 'TKN') === 0) $stage_info = '1/4';
                                    elseif (strpos($token['token'], 'ZTKN') === 0) $stage_info = '2/4';
                                    elseif (strpos($token['token'], 'ETKN') === 0) $stage_info = '3/4';
                                    elseif (strpos($token['token'], 'ATKN') === 0) $stage_info = '4/4';
                                    ?>
                                    <span class="badge bg-secondary"><?= $stage_info ?></span>
                                </td>
                                <td>
                                    <?= date('d/m H:i', strtotime($token['created_at'])) ?>
                                </td>
                                <td>
                                    <span class="badge bg-success">Active</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Generate Token Modal -->
    <div class="modal fade" id="generateTokenModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-key me-2"></i>Generate Final Approval Token</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        This will generate the final ATKN token for transfer completion.
                    </div>
                    <div id="token-details"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirm-generate">Generate Token</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentApproval = null;

        function generateFinalToken(userId, beneficiaryIban, beneficiaryName, amount) {
            currentApproval = { userId, beneficiaryIban, beneficiaryName, amount };
            
            document.getElementById('token-details').innerHTML = `
                <div class="card bg-light">
                    <div class="card-body">
                        <h6>Transfer Details:</h6>
                        <p><strong>Customer:</strong> ${userId}<br>
                        <strong>Beneficiary:</strong> ${beneficiaryName}<br>
                        <strong>IBAN:</strong> ${beneficiaryIban}<br>
                        <strong>Amount:</strong> €${amount.toLocaleString()}</p>
                    </div>
                </div>
            `;
            
            new bootstrap.Modal(document.getElementById('generateTokenModal')).show();
        }

        document.getElementById('confirm-generate').addEventListener('click', function() {
            if (!currentApproval) return;
            
            fetch('generate_final_token.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(currentApproval)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Final token generated: ' + data.token);
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            });
        });
    </script>
</body>
</html>