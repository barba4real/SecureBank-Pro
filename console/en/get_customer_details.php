<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

$user_id = $_GET['user_id'] ?? '';

if (empty($user_id)) {
    echo '<div class="alert alert-danger">Invalid user ID</div>';
    exit;
}

$user_id = $conn->real_escape_string($user_id);

try {
    // First get user data and extract timestamp from user_id for account lookup
    $sql = "SELECT DISTINCT u.user_id, u.full_name, u.email AS user_email, u.status, u.email_verified, u.created_at, up.*, ukp.*,
                   (SELECT COUNT(*) FROM user_documents WHERE user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci) as total_documents
            FROM users u 
            LEFT JOIN user_profiles up ON u.user_id COLLATE utf8mb4_general_ci = up.user_id COLLATE utf8mb4_general_ci
            LEFT JOIN user_kyc_profiles ukp ON u.user_id COLLATE utf8mb4_general_ci = ukp.user_id COLLATE utf8mb4_general_ci
            WHERE u.user_id = '$user_id'
            GROUP BY u.user_id";
    
    $result = $conn->query($sql);
    $customer = $result->fetch_assoc();
    
    if (!$customer) {
        echo '<div class="alert alert-danger">Customer not found</div>';
        exit;
    }

    // Look for account using proper user_id relationship
    $account_data = [
        'account_number' => 'N/A',
        'iban' => 'N/A', 
        'balance' => 0,
        'account_type' => 'N/A',
        'account_status' => 'N/A'
    ];
    
    $account_sql = "SELECT account_id, account_number, account_type, status, balance, iban 
                   FROM accounts 
                   WHERE user_id COLLATE utf8mb4_general_ci = '$user_id' COLLATE utf8mb4_general_ci
                   ORDER BY opening_date DESC LIMIT 1";
    $account_result = $conn->query($account_sql);
    
    if ($account_result && $account_result->num_rows > 0) {
        $account = $account_result->fetch_assoc();
        $account_data = [
            'account_number' => $account['account_number'] ?: $account['account_id'],
            'iban' => $account['iban'] ?: 'Not assigned',
            'balance' => $account['balance'],
            'account_type' => $account['account_type'],
            'account_status' => $account['status']
        ];
    }
    
    // Merge account data into customer array
    $customer = array_merge($customer, $account_data);
    
    // DEBUG: Check what's in the customer array
    echo '<!-- DEBUG USER_ID: ' . htmlspecialchars($user_id) . ' | EMAIL: ' . htmlspecialchars($customer['user_email'] ?? 'NULL') . ' -->';
    
    // Get documents
    $docs_result = $conn->query("SELECT * FROM user_documents WHERE user_id COLLATE utf8mb4_general_ci = '$user_id' ORDER BY uploaded_at DESC");
    $documents = $docs_result->fetch_all(MYSQLI_ASSOC);
    
} catch (Exception $e) {
    echo '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit;
}
?>

<div class="row">
    <div class="col-md-6">
        <h6><i class="fas fa-user me-2"></i>Personal Information</h6>
        <table class="table table-sm">
            <tr><td><strong>Full Name:</strong></td><td><?= htmlspecialchars($customer['full_name'] ?? 'N/A') ?></td></tr>
            <tr><td><strong>E-mail :</strong></td><td><?= htmlspecialchars($customer['user_email'] ?? 'N/A') ?></td></tr>
            <tr><td><strong>Mobile:</strong></td><td><?= htmlspecialchars($customer['mobile_number'] ?? 'N/A') ?></td></tr>
            <tr><td><strong>Date of Birth:</strong></td><td><?= $customer['date_of_birth'] ? date('M j, Y', strtotime($customer['date_of_birth'])) : 'N/A' ?></td></tr>
            <tr><td><strong>Address:</strong></td><td><?= htmlspecialchars($customer['address'] ?? 'N/A') ?></td></tr>
            <tr><td><strong>City:</strong></td><td><?= htmlspecialchars($customer['city'] ?? 'N/A') ?></td></tr>
            <tr><td><strong>Country:</strong></td><td><?= htmlspecialchars($customer['country'] ?? 'N/A') ?></td></tr>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6><i class="fas fa-briefcase me-2"></i>Account & Employment</h6>
        <table class="table table-sm">
            <tr><td><strong>Account Number:</strong></td><td style="font-family: monospace;"><?= htmlspecialchars($customer['account_number']) ?></td></tr>
            <tr><td><strong>IBAN:</strong></td><td style="font-family: monospace;"><?= $customer['iban'] !== 'N/A' ? trim(chunk_split($customer['iban'], 4, ' ')) : 'N/A' ?></td></tr>
            <tr><td><strong>Balance:</strong></td><td><strong class="text-success">€<?= number_format($customer['balance'], 2) ?></strong></td></tr>
            <tr><td><strong>Account Type:</strong></td><td><?= ucfirst($customer['account_type']) ?></td></tr>
            <tr><td><strong>Account Status:</strong></td><td>
                <?php 
                $account_status_class = $customer['account_status'] === 'active' ? 'success' : 'secondary';
                ?>
                <span class="badge bg-<?= $account_status_class ?>"><?= ucfirst($customer['account_status']) ?></span>
            </td></tr>
            <tr><td><strong>User Status:</strong></td><td>
                <?php 
                $user_status_class = $customer['status'] === 'active' ? 'success' : 'secondary';
                ?>
                <span class="badge bg-<?= $user_status_class ?>"><?= ucfirst($customer['status']) ?></span>
            </td></tr>
            <tr><td><strong>Email Verified:</strong></td><td><?= $customer['email_verified'] ? 'Yes' : 'No' ?></td></tr>
            <tr><td><strong>Send Verification:</strong></td><td>
                <?php if (!$customer['email_verified']): ?>
                    <button class="btn btn-sm btn-primary" onclick="sendEmailVerification('<?= $customer['user_id'] ?>')">
                        <i class="fas fa-envelope me-1"></i>Send Verification Email
                    </button>
                <?php else: ?>
                    <span class="text-muted">Email already verified</span>
                <?php endif; ?>
            </td></tr>
            <tr><td><strong>Employment:</strong></td><td><?= ucfirst($customer['employment_status'] ?? 'N/A') ?></td></tr>
            <tr><td><strong>Monthly Income:</strong></td><td>€<?= number_format($customer['monthly_income'] ?? 0, 2) ?></td></tr>
        </table>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-6">
        <h6><i class="fas fa-shield-alt me-2"></i>KYC Information</h6>
        <table class="table table-sm">
            <tr><td><strong>KYC Status:</strong></td><td>
                <?php 
                $kyc_status = $customer['status'] ?? 'incomplete';
                $kyc_class = $kyc_status === 'approved' ? 'success' : ($kyc_status === 'pending_review' ? 'warning' : 'danger');
                ?>
                <span class="badge bg-<?= $kyc_class ?>"><?= ucfirst(str_replace('_', ' ', $kyc_status)) ?></span>
            </td></tr>

            <tr><td><strong>Preferred Name:</strong></td><td><?= htmlspecialchars($customer['preferred_name'] ?? 'N/A') ?></td></tr>
            <tr><td><strong>Risk Tolerance:</strong></td><td><?= ucfirst($customer['risk_tolerance'] ?? 'N/A') ?></td></tr>
            <tr><td><strong>Net Worth:</strong></td><td>€<?= number_format($customer['net_worth'] ?? 0, 2) ?></td></tr>
            <tr><td><strong>Investment Experience:</strong></td><td><?= ucfirst($customer['investment_experience'] ?? 'N/A') ?></td></tr>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6><i class="fas fa-check-circle me-2"></i>Compliance Checks</h6>
        <table class="table table-sm">
            <tr><td><strong>Sanctions Check:</strong></td><td>
                <?php $sanctions = $customer['sanctions_check'] ?? 0; ?>
                <button class="btn btn-sm <?= $sanctions ? 'btn-success' : 'btn-danger' ?>" 
                        onclick="toggleCompliance('<?= $user_id ?>', 'sanctions_check', <?= $sanctions ? 'false' : 'true' ?>)">
                    <i class="fas <?= $sanctions ? 'fa-check' : 'fa-times' ?>"></i> <?= $sanctions ? 'Passed' : 'Failed' ?>
                </button>
            </td></tr>
            <tr><td><strong>Source of Wealth:</strong></td><td>
                <?php $wealth = $customer['source_of_wealth'] ?? 0; ?>
                <button class="btn btn-sm <?= $wealth ? 'btn-success' : 'btn-warning' ?>" 
                        onclick="toggleCompliance('<?= $user_id ?>', 'source_of_wealth', <?= $wealth ? 'false' : 'true' ?>)">
                    <i class="fas <?= $wealth ? 'fa-check' : 'fa-clock' ?>"></i> <?= $wealth ? 'Verified' : 'Pending' ?>
                </button>
            </td></tr>
            <tr><td><strong>Beneficial Ownership:</strong></td><td>
                <?php $ownership = $customer['beneficial_ownership'] ?? 0; ?>
                <button class="btn btn-sm <?= $ownership ? 'btn-success' : 'btn-warning' ?>" 
                        onclick="toggleCompliance('<?= $user_id ?>', 'beneficial_ownership', <?= $ownership ? 'false' : 'true' ?>)">
                    <i class="fas <?= $ownership ? 'fa-check' : 'fa-clock' ?>"></i> <?= $ownership ? 'Verified' : 'Pending' ?>
                </button>
            </td></tr>

            <tr><td><strong>Last KYC Update:</strong></td><td><?= $customer['updated_at'] ? date('M j, Y H:i', strtotime($customer['updated_at'])) : 'Never' ?></td></tr>
        </table>
    </div>
</div>

<?php if (!empty($documents)): ?>
<div class="row mt-3">
    <div class="col-12">
        <h6><i class="fas fa-file-alt me-2"></i>Uploaded Documents</h6>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Document Type</th>
                        <th>File Name</th>
                        <th>Status</th>
                        <th>Uploaded</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                    <tr>
                        <td><?= ucfirst($doc['document_type']) ?></td>
                        <td><?= htmlspecialchars($doc['file_name'] ?? 'N/A') ?></td>
                        <td><span class="badge bg-success">Uploaded</span></td>
                        <td><?= date('M j, Y', strtotime($doc['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<hr>
<div class="row mt-3">
    <div class="col-12">
        <h6><i class="fas fa-layer-group me-2"></i>Tier Management</h6>
        <div class="alert alert-info">
            <strong>Current Status:</strong> 
            <?php 
            $kyc_status = $customer['status'] ?? 'incomplete';
            $current_tier = $customer['tier_level'] ?? 1;
            echo "KYC: " . ucfirst(str_replace('_', ' ', $kyc_status)) . " | Tier: $current_tier | User ID: $user_id";
            ?>
        </div>
        <div class="row align-items-center">
            <div class="col-md-8">
                <select class="form-select" id="tierSelect">
                    <option value="1" <?= $current_tier == 1 ? 'selected' : '' ?>>Tier 1 - Basic (€10k limit)</option>
                    <option value="2" <?= $current_tier == 2 ? 'selected' : '' ?>>Tier 2 - Standard (€50k limit)</option>
                    <option value="3" <?= $current_tier == 3 ? 'selected' : '' ?>>Tier 3 - Premium (Unlimited)</option>
                </select>
            </div>
            <div class="col-md-4">
                <button class="btn btn-success" onclick="updateTierFromModal('<?= $user_id ?>')">
                    <i class="fas fa-arrow-up"></i> Update Tier
                </button>
            </div>
        </div>
        <small class="text-muted">Note: Tier changes will update the KYC status column</small>
    </div>
</div>

<hr>
<div class="row mt-3">
    <div class="col-12">
        <h6><i class="fas fa-shield-check me-2"></i>Compliance Management</h6>
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h6>Sanctions Check</h6>
                        <?php $sanctions = $customer['sanctions_check'] ?? 0; ?>
                        <div class="form-check form-switch d-flex justify-content-center">
                            <input class="form-check-input" type="checkbox" <?= $sanctions ? 'checked' : '' ?> 
                                   onchange="
                                       if (confirm('Update sanctions check status?')) {
                                           fetch('update_kyc_details.php', {
                                               method: 'POST',
                                               headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                                               body: 'user_id=<?= $user_id ?>&action=compliance&sanctions_check=' + (this.checked ? '1' : '0')
                                           })
                                               .then(response => response.json())
                                               .then(data => {
                                                   alert(data.success ? 'Status updated!' : 'Error: ' + data.message);
                                                   if (data.success) location.reload();
                                               })
                                               .catch(error => alert('Error: ' + error.message));
                                       } else {
                                           this.checked = !this.checked;
                                       }
                                   ">
                        </div>
                        <small class="text-<?= $sanctions ? 'success' : 'danger' ?>">
                            <i class="fas <?= $sanctions ? 'fa-check' : 'fa-times' ?>"></i> <?= $sanctions ? 'Passed' : 'Failed' ?>
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h6>Source of Wealth</h6>
                        <?php $wealth = $customer['source_of_wealth'] ?? 0; ?>
                        <div class="form-check form-switch d-flex justify-content-center">
                            <input class="form-check-input" type="checkbox" <?= $wealth ? 'checked' : '' ?> 
                                   onchange="
                                       if (confirm('Update source of wealth status?')) {
                                           fetch('update_kyc_details.php', {
                                               method: 'POST',
                                               headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                                               body: 'user_id=<?= $user_id ?>&action=compliance&source_of_wealth=' + (this.checked ? '1' : '0')
                                           })
                                               .then(response => response.json())
                                               .then(data => {
                                                   alert(data.success ? 'Status updated!' : 'Error: ' + data.message);
                                                   if (data.success) location.reload();
                                               })
                                               .catch(error => alert('Error: ' + error.message));
                                       } else {
                                           this.checked = !this.checked;
                                       }
                                   ">
                        </div>
                        <small class="text-<?= $wealth ? 'success' : 'warning' ?>">
                            <i class="fas <?= $wealth ? 'fa-check' : 'fa-clock' ?>"></i> <?= $wealth ? 'Verified' : 'Pending' ?>
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <h6>Beneficial Ownership</h6>
                        <?php $ownership = $customer['beneficial_ownership'] ?? 0; ?>
                        <div class="form-check form-switch d-flex justify-content-center">
                            <input class="form-check-input" type="checkbox" <?= $ownership ? 'checked' : '' ?> 
                                   onchange="
                                       if (confirm('Update beneficial ownership status?')) {
                                           fetch('update_kyc_details.php', {
                                               method: 'POST',
                                               headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                                               body: 'user_id=<?= $user_id ?>&action=compliance&beneficial_ownership=' + (this.checked ? '1' : '0')
                                           })
                                               .then(response => response.json())
                                               .then(data => {
                                                   alert(data.success ? 'Status updated!' : 'Error: ' + data.message);
                                                   if (data.success) location.reload();
                                               })
                                               .catch(error => alert('Error: ' + error.message));
                                       } else {
                                           this.checked = !this.checked;
                                       }
                                   ">
                        </div>
                        <small class="text-<?= $ownership ? 'success' : 'warning' ?>">
                            <i class="fas <?= $ownership ? 'fa-check' : 'fa-clock' ?>"></i> <?= $ownership ? 'Verified' : 'Pending' ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        <small class="text-muted">Toggle switches to update compliance status for this user</small>
    </div>
</div>

<script>
function toggleCompliance(userId, field, newValue) {
    const action = newValue === 'true' ? 'approve' : 'reject';
    const fieldName = field.replace('_', ' ');
    
    if (confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} ${fieldName}?`)) {
        fetch('update_kyc_details.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `user_id=${userId}&action=compliance&${field}=${newValue === 'true' ? '1' : '0'}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Compliance status updated successfully!');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
    }
}

function updateTierFromModal(userId) {
    const tierSelect = document.getElementById('tierSelect');
    if (!tierSelect) {
        alert('Error: Tier selection not found');
        return;
    }
    
    const newTier = tierSelect.value;
    if (confirm(`Update customer to Tier ${newTier}?`)) {
        fetch('update_kyc_details.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `user_id=${encodeURIComponent(userId)}&action=tier&tier_level=${encodeURIComponent(newTier)}`
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                alert('Tier updated successfully!');
                // Reload the modal content
                viewCustomerDetails(userId);
            } else {
                alert('Error: ' + (data.message || data.error || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating tier: ' + error.message);
        });
    }
}

function sendEmailVerification(userId) {
    if (confirm('Send email verification to customer?')) {
        const button = event.target;
        const originalText = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Sending...';
        
        fetch('send_verification_email.php?user_id=' + userId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    button.innerHTML = '<i class="fas fa-check me-1"></i>Verification Sent';
                    button.className = 'btn btn-sm btn-success';
                    alert('Verification email sent successfully!');
                } else {
                    button.disabled = false;
                    button.innerHTML = originalText;
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                button.disabled = false;
                button.innerHTML = originalText;
                alert('Error sending email: ' + error.message);
            });
    }
}
</script>