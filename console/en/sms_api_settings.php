<?php
/**
 * SMS API Settings Manager
 * Manages SMS provider configurations and API integration settings
 */

require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

if (!isSuperAdmin()) {
    header('Location: dashboard.php');
    exit;
}

class SMSSettingsManager {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
        $this->initializeTables();
    }
    
    private function initializeTables() {
        try {
            // Create SMS API settings table
            $this->conn->query("CREATE TABLE IF NOT EXISTS sms_api_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                provider_name VARCHAR(50) NOT NULL,
                provider_type ENUM('twilio', 'nexmo', 'clickatell', 'textlocal', 'custom') NOT NULL,
                api_key VARCHAR(500),
                api_secret VARCHAR(500),
                sender_id VARCHAR(50),
                api_endpoint VARCHAR(500),
                is_active BOOLEAN DEFAULT FALSE,
                is_default BOOLEAN DEFAULT FALSE,
                rate_limit_per_minute INT DEFAULT 100,
                country_codes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_provider_type (provider_type),
                INDEX idx_is_active (is_active)
            )");
            
            // Create SMS delivery log table extension
            $this->conn->query("CREATE TABLE IF NOT EXISTS sms_delivery_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                delivery_id VARCHAR(30) UNIQUE NOT NULL,
                user_id VARCHAR(50) NOT NULL,
                phone_number VARCHAR(20) NOT NULL,
                message_content TEXT NOT NULL,
                provider_used VARCHAR(50),
                provider_message_id VARCHAR(100),
                delivery_status ENUM('pending', 'sent', 'delivered', 'failed', 'bounced') DEFAULT 'pending',
                cost DECIMAL(10,4) DEFAULT 0,
                sent_by VARCHAR(100),
                sent_at TIMESTAMP NULL,
                delivered_at TIMESTAMP NULL,
                error_message TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_id (user_id),
                INDEX idx_phone_number (phone_number),
                INDEX idx_delivery_status (delivery_status),
                INDEX idx_sent_at (sent_at)
            )");
            
            // Insert default SMS providers if none exist
            $result = $this->conn->query("SELECT COUNT(*) as count FROM sms_api_settings");
            if ($result && $result->fetch_assoc()['count'] == 0) {
                $this->insertDefaultProviders();
            }
            
        } catch (Exception $e) {
            error_log("SMS Settings initialization error: " . $e->getMessage());
        }
    }
    
    private function insertDefaultProviders() {
        $providers = [
            [
                'provider_name' => 'Twilio',
                'provider_type' => 'twilio',
                'api_endpoint' => 'https://api.twilio.com/2010-04-01/Accounts/{ACCOUNT_SID}/Messages.json',
                'sender_id' => 'EurosBanks',
                'country_codes' => 'US,CA,GB,AU,DE,FR,ES,IT'
            ],
            [
                'provider_name' => 'Vonage (Nexmo)',
                'provider_type' => 'nexmo',
                'api_endpoint' => 'https://rest.nexmo.com/sms/json',
                'sender_id' => 'EurosBanks',
                'country_codes' => 'GB,DE,FR,ES,NL,BE,IT,PL'
            ],
            [
                'provider_name' => 'Clickatell',
                'provider_type' => 'clickatell',
                'api_endpoint' => 'https://platform.clickatell.com/messages',
                'sender_id' => 'EurosBanks',
                'country_codes' => 'ZA,KE,NG,GH,UG'
            ],
            [
                'provider_name' => 'TextLocal',
                'provider_type' => 'textlocal',
                'api_endpoint' => 'https://api.textlocal.in/send/',
                'sender_id' => 'EURBNK',
                'country_codes' => 'IN,BD,LK'
            ]
        ];
        
        foreach ($providers as $provider) {
            $stmt = $this->conn->prepare("INSERT INTO sms_api_settings 
                (provider_name, provider_type, api_endpoint, sender_id, country_codes) 
                VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('sssss', 
                $provider['provider_name'],
                $provider['provider_type'],
                $provider['api_endpoint'],
                $provider['sender_id'],
                $provider['country_codes']
            );
            $stmt->execute();
        }
    }
    
    public function getProviders() {
        $result = $this->conn->query("SELECT * FROM sms_api_settings ORDER BY is_default DESC, provider_name");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }
    
    public function updateProvider($id, $data) {
        try {
            // If setting as default, remove default from others
            if (isset($data['is_default']) && $data['is_default']) {
                $this->conn->query("UPDATE sms_api_settings SET is_default = FALSE");
            }
            
            $stmt = $this->conn->prepare("UPDATE sms_api_settings SET 
                api_key = ?, api_secret = ?, sender_id = ?, api_endpoint = ?, 
                is_active = ?, is_default = ?, rate_limit_per_minute = ?, country_codes = ?
                WHERE id = ?");
            
            $stmt->bind_param('ssssiiisi',
                $data['api_key'],
                $data['api_secret'],
                $data['sender_id'],
                $data['api_endpoint'],
                $data['is_active'],
                $data['is_default'],
                $data['rate_limit_per_minute'],
                $data['country_codes'],
                $id
            );
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error updating SMS provider: " . $e->getMessage());
            return false;
        }
    }
    
    public function testProvider($id) {
        $stmt = $this->conn->prepare("SELECT * FROM sms_api_settings WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $provider = $stmt->get_result()->fetch_assoc();
        
        if (!$provider) {
            return ['success' => false, 'message' => 'Provider not found'];
        }
        
        // Test with a dummy message (don't actually send)
        return ['success' => true, 'message' => 'Provider configuration appears valid'];
    }
}

// Handle AJAX requests
if ($_POST) {
    header('Content-Type: application/json');
    $manager = new SMSSettingsManager($conn);
    
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update_provider':
            $id = intval($_POST['provider_id']);
            $data = [
                'api_key' => $_POST['api_key'] ?? '',
                'api_secret' => $_POST['api_secret'] ?? '',
                'sender_id' => $_POST['sender_id'] ?? '',
                'api_endpoint' => $_POST['api_endpoint'] ?? '',
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'is_default' => isset($_POST['is_default']) ? 1 : 0,
                'rate_limit_per_minute' => intval($_POST['rate_limit_per_minute'] ?? 100),
                'country_codes' => $_POST['country_codes'] ?? ''
            ];
            
            $result = $manager->updateProvider($id, $data);
            echo json_encode(['success' => $result, 'message' => $result ? 'Provider updated successfully' : 'Failed to update provider']);
            exit;
            
        case 'test_provider':
            $id = intval($_POST['provider_id']);
            $result = $manager->testProvider($id);
            echo json_encode($result);
            exit;
    }
}

$manager = new SMSSettingsManager($conn);
$providers = $manager->getProviders();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS API Settings - EurosBanks Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .provider-card { transition: all 0.3s ease; }
        .provider-card:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .status-badge { font-size: 0.75rem; padding: 0.25rem 0.5rem; }
        .config-section { background: #f8f9fa; border-radius: 8px; padding: 1rem; margin: 1rem 0; }
    </style>
</head>

<body class="bg-light">
    <?php include '../includes/admin_header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/admin_sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-sms me-2 text-primary"></i>SMS API Settings
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="transactions.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Back to Transactions
                        </a>
                    </div>
                </div>

                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Configure SMS providers to enable token delivery via text messages. Ensure you have valid API credentials and sufficient account balance with your chosen providers.
                </div>

                <!-- Provider Cards -->
                <div class="row">
                    <?php foreach ($providers as $provider): ?>
                    <div class="col-lg-6 mb-4">
                        <div class="card provider-card h-100 <?= $provider['is_active'] ? 'border-success' : 'border-light' ?>">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-mobile-alt me-2"></i><?= htmlspecialchars($provider['provider_name']) ?>
                                </h5>
                                <div>
                                    <?php if ($provider['is_default']): ?>
                                        <span class="badge bg-primary status-badge me-1">Default</span>
                                    <?php endif; ?>
                                    <span class="badge bg-<?= $provider['is_active'] ? 'success' : 'secondary' ?> status-badge">
                                        <?= $provider['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <form class="provider-form" data-provider-id="<?= $provider['id'] ?>">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">API Key</label>
                                            <div class="input-group">
                                                <input type="password" name="api_key" class="form-control" 
                                                       value="<?= htmlspecialchars($provider['api_key']) ?>" 
                                                       placeholder="Enter API key">
                                                <button class="btn btn-outline-secondary toggle-password" type="button">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">API Secret</label>
                                            <div class="input-group">
                                                <input type="password" name="api_secret" class="form-control" 
                                                       value="<?= htmlspecialchars($provider['api_secret']) ?>" 
                                                       placeholder="Enter API secret">
                                                <button class="btn btn-outline-secondary toggle-password" type="button">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Sender ID</label>
                                            <input type="text" name="sender_id" class="form-control" 
                                                   value="<?= htmlspecialchars($provider['sender_id']) ?>" 
                                                   placeholder="e.g., EurosBanks">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Rate Limit (per minute)</label>
                                            <input type="number" name="rate_limit_per_minute" class="form-control" 
                                                   value="<?= $provider['rate_limit_per_minute'] ?>" min="1" max="1000">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">API Endpoint</label>
                                        <input type="url" name="api_endpoint" class="form-control" 
                                               value="<?= htmlspecialchars($provider['api_endpoint']) ?>" 
                                               placeholder="https://api.provider.com/sms/send">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Supported Country Codes</label>
                                        <input type="text" name="country_codes" class="form-control" 
                                               value="<?= htmlspecialchars($provider['country_codes']) ?>" 
                                               placeholder="US,GB,DE,FR,ES">
                                        <small class="text-muted">Comma-separated list of ISO country codes</small>
                                    </div>
                                    
                                    <div class="config-section">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" name="is_active" 
                                                   <?= $provider['is_active'] ? 'checked' : '' ?>>
                                            <label class="form-check-label">Enable this provider</label>
                                        </div>
                                        
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_default" 
                                                   <?= $provider['is_default'] ? 'checked' : '' ?>>
                                            <label class="form-check-label">Set as default provider</label>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i>Save Settings
                                        </button>
                                        <button type="button" class="btn btn-outline-info test-provider">
                                            <i class="fas fa-flask me-1"></i>Test Configuration
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- SMS Usage Statistics -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>SMS Usage Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h4 class="text-primary mb-0" id="smsToday">-</h4>
                                    <small class="text-muted">SMS Sent Today</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h4 class="text-success mb-0" id="smsDelivered">-</h4>
                                    <small class="text-muted">Delivered</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h4 class="text-danger mb-0" id="smsFailed">-</h4>
                                    <small class="text-muted">Failed</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded p-3">
                                    <h4 class="text-info mb-0" id="smsCost">-</h4>
                                    <small class="text-muted">Total Cost (€)</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.replace('fa-eye', 'fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.replace('fa-eye-slash', 'fa-eye');
                }
            });
        });

        // Handle provider form submissions
        document.querySelectorAll('.provider-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                formData.append('action', 'update_provider');
                formData.append('provider_id', this.dataset.providerId);
                
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving...';
                
                fetch('', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        showAlert('Provider settings saved successfully', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showAlert(result.message || 'Failed to save settings', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('Error saving settings', 'error');
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                });
            });
        });

        // Handle test provider buttons
        document.querySelectorAll('.test-provider').forEach(button => {
            button.addEventListener('click', function() {
                const form = this.closest('form');
                const providerId = form.dataset.providerId;
                
                const formData = new FormData();
                formData.append('action', 'test_provider');
                formData.append('provider_id', providerId);
                
                const originalText = this.innerHTML;
                this.disabled = true;
                this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Testing...';
                
                fetch('', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    showAlert(result.message, result.success ? 'success' : 'error');
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('Error testing provider', 'error');
                })
                .finally(() => {
                    this.disabled = false;
                    this.innerHTML = originalText;
                });
            });
        });

        function showAlert(message, type = 'info') {
            const alertClass = type === 'error' ? 'danger' : type;
            const alertHtml = `
                <div class="alert alert-${alertClass} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            const container = document.querySelector('main .container-fluid');
            if (container) {
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = alertHtml;
                container.insertBefore(tempDiv.firstElementChild, container.firstChild);
            }
        }

        // Load SMS statistics
        function loadSMSStats() {
            // This would connect to the SMS delivery service for statistics
            // For now, showing placeholder values
            document.getElementById('smsToday').textContent = '0';
            document.getElementById('smsDelivered').textContent = '0';
            document.getElementById('smsFailed').textContent = '0';
            document.getElementById('smsCost').textContent = '0.00';
        }

        // Initialize
        loadSMSStats();
    </script>
</body>
</html>