<?php
// Transfer Integration Logic between Customer Dashboard and Console Control
require_once 'security_utils.php';

class TransferIntegration {
    
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * Create transfer token when customer submits transfer
     */
    public function createTransferToken($transaction_id, $user_id, $amount, $beneficiary_name, $beneficiary_iban) {
        try {
            // Check for existing active token for this beneficiary to prevent duplicates
            $stmt = $this->conn->prepare("SELECT token FROM transfer_tokens WHERE user_id = ? AND beneficiary_iban = ? AND status = 'active' AND (expires_at IS NULL OR expires_at > NOW())");
            $stmt->bind_param('ss', $user_id, $beneficiary_iban);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            
            if ($existing) {
                return $existing['token']; // Return existing token
            }
            
            // Check active token limit (max 2 per customer)
            $active_count = $this->getActiveTokenCount($user_id);
            
            if ($active_count >= 2) {
                // Override oldest pending transfer if attempting 3rd
                $this->overrideOldestTransfer($user_id, $transaction_id, $amount, $beneficiary_name, $beneficiary_iban);
                return $this->getLatestTokenForUser($user_id);
            }
            
            // Get beneficiary stage progress
            $beneficiary_stage = $this->getBeneficiaryStage($user_id, $beneficiary_iban);
            
            // Always require full token verification - no bypasses for security
            
            // Only create first token (TKN) - others auto-generated after submission
            if ($beneficiary_stage > 0) {
                throw new Exception('Beneficiary verification already in progress');
            }
            
            $token = SecurityUtils::generateSecureToken('TKN', 4);
            $purpose = "Transfer to " . $beneficiary_name;
            
            // Insert first token (TKN) without expiry - admin will set expiry when sending
            $current_time = date('Y-m-d H:i:s');
            
            error_log("DEBUG: Creating token - User: $user_id, Token: $token, Amount: $amount, Beneficiary: $beneficiary_name");
            
            $stmt = $this->conn->prepare("INSERT INTO transfer_tokens (token, user_id, max_amount, beneficiary_name, beneficiary_iban, purpose, status, verification_stage, target_stage, created_by) VALUES (?, ?, ?, ?, ?, ?, 'pending', 0, 1, 'system')");
            $stmt->bind_param('ssdsss', $token, $user_id, $amount, $beneficiary_name, $beneficiary_iban, $purpose);
            $result = $stmt->execute();
            
            if (!$result) {
                error_log("ERROR: Token creation failed - SQL Error: " . $stmt->error);
                throw new Exception('Failed to create token - SQL error: ' . $stmt->error);
            }
            
            if ($stmt->affected_rows === 0) {
                error_log("ERROR: Token creation failed - No rows affected");
                throw new Exception('Failed to create token - no rows inserted');
            }
            
            error_log("SUCCESS: Token created successfully - Token: $token");
            
            return $token;
            
        } catch (Exception $e) {
            SecurityUtils::logSecurityEvent('Transfer token creation failed', ['error' => $e->getMessage(), 'transaction_id' => $transaction_id]);
            throw $e;
        }
    }
    
    /**
     * Get beneficiary verification stage progress (persistent)
     */
    private function getBeneficiaryStage($user_id, $beneficiary_iban) {
        $stmt = $this->conn->prepare("SELECT stage FROM beneficiary_stages WHERE user_id = ? AND beneficiary_iban = ?");
        $stmt->bind_param('ss', $user_id, $beneficiary_iban);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['stage'] ?? 0;
    }
    
    /**
     * Process expired tokens - reverse funds and delete tokens
     */
    public function processExpiredTokens() {
        try {
            $this->conn->begin_transaction();
            
            // Lock tables to prevent race conditions
            $this->conn->query("LOCK TABLES transfer_tokens WRITE, transactions WRITE, accounts WRITE");
            
            // Get expired tokens atomically
            $stmt = $this->conn->prepare("
                SELECT tt.token, tt.user_id, tt.max_amount, tt.beneficiary_iban,
                       TIMESTAMPDIFF(HOUR, tt.created_at, NOW()) as hours_elapsed
                FROM transfer_tokens tt 
                WHERE (tt.expires_at IS NOT NULL AND tt.expires_at < NOW())
                   OR (TIMESTAMPDIFF(HOUR, tt.created_at, NOW()) >= 72 AND tt.status = 'active' AND tt.expires_at IS NULL)
                FOR UPDATE
            ");
            $stmt->execute();
            $expired_tokens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            $processed_count = 0;
            $reversed_amount = 0;
            
            foreach ($expired_tokens as $token) {
                // Atomically check and reverse funds if deducted
                $stmt = $this->conn->prepare("
                    UPDATE accounts a, transactions t 
                    SET a.balance = a.balance + t.amount,
                        a.book_balance = a.book_balance + t.amount,
                        t.status = 'cancelled'
                    WHERE t.user_id = ? AND t.to_account = ? 
                    AND t.status IN ('reserved', 'pending')
                    AND a.user_id = t.user_id
                    AND t.created_at >= (SELECT created_at FROM transfer_tokens WHERE token = ?)
                ");
                $stmt->bind_param('sss', $token['user_id'], $token['beneficiary_iban'], $token['token']);
                $stmt->execute();
                
                if ($stmt->affected_rows > 0) {
                    $reversed_amount += $token['max_amount'];
                }
                
                // Mark token as expired
                $stmt = $this->conn->prepare("UPDATE transfer_tokens SET status = 'expired' WHERE token = ?");
                $stmt->bind_param('s', $token['token']);
                $stmt->execute();
                
                $this->logTokenActivity($token['token'], 'expired', "Token expired after {$token['hours_elapsed']} hours");
                $processed_count++;
            }
            
            $this->conn->query("UNLOCK TABLES");
            $this->conn->commit();
            
            return ['processed' => $processed_count, 'funds_reversed' => $processed_count, 'total_amount' => $reversed_amount];
            
        } catch (Exception $e) {
            $this->conn->query("UNLOCK TABLES");
            $this->conn->rollback();
            throw $e;
        }
    }
    
    /**
     * Update beneficiary stage progress (persistent)
     */
    private function updateBeneficiaryStage($user_id, $beneficiary_iban, $stage) {
        $stmt = $this->conn->prepare("INSERT INTO beneficiary_stages (user_id, beneficiary_iban, stage, updated_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE stage = GREATEST(stage, VALUES(stage)), updated_at = NOW()");
        $stmt->bind_param('ssi', $user_id, $beneficiary_iban, $stage);
        $stmt->execute();
    }
    

    
    /**
     * Get count of active tokens for user (including pending tokens awaiting admin)
     */
    private function getActiveTokenCount($user_id) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM transfer_tokens WHERE user_id = ? AND status IN ('pending', 'active') AND (expires_at IS NULL OR expires_at > NOW())");
        $stmt->bind_param('s', $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc()['count'];
    }
    
    /**
     * Override oldest pending transfer when customer attempts 3rd transfer
     */
    private function overrideOldestTransfer($user_id, $new_transaction_id, $amount, $beneficiary_name, $beneficiary_iban) {
        // Get oldest pending token
        $stmt = $this->conn->prepare("SELECT token FROM transfer_tokens WHERE user_id = ? AND status = 'pending' ORDER BY created_at ASC LIMIT 1");
        $stmt->bind_param('s', $user_id);
        $stmt->execute();
        $oldest = $stmt->get_result()->fetch_assoc();
        
        if ($oldest) {
            // Cancel old transaction (using new transaction_id parameter)
            $stmt = $this->conn->prepare("UPDATE transactions SET status = 'cancelled' WHERE transaction_id = ?");
            $stmt->bind_param('s', $new_transaction_id);
            $stmt->execute();
            
            // Update token with new transfer details
            $purpose = "Transfer to " . $beneficiary_name . " (" . $beneficiary_iban . ")";
            $stmt = $this->conn->prepare("UPDATE transfer_tokens SET max_amount = ?, beneficiary_name = ?, beneficiary_iban = ?, purpose = ?, created_at = NOW() WHERE token = ?");
            $stmt->bind_param('dssss', $amount, $beneficiary_name, $beneficiary_iban, $purpose, $oldest['token']);
            $stmt->execute();
            
            $this->logTokenActivity($oldest['token'], 'overridden', 'Transfer overridden by new request');
        }
    }
    
    /**
     * Get latest token for user
     */
    private function getLatestTokenForUser($user_id) {
        $stmt = $this->conn->prepare("SELECT token FROM transfer_tokens WHERE user_id = ? AND status = 'pending' ORDER BY created_at DESC LIMIT 1");
        $stmt->bind_param('s', $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result ? $result['token'] : null;
    }
    
    /**
     * Check if transfer needs admin approval based on risk factors
     */
    public function requiresApproval($amount, $user_id, $beneficiary_iban) {
        // Check if beneficiary has completed ATKN token (admin approval done before)
        $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM transfer_tokens WHERE user_id = ? AND beneficiary_iban = ? AND token LIKE 'ATKN%' AND status = 'completed'");
        $stmt->bind_param('ss', $user_id, $beneficiary_iban);
        $stmt->execute();
        $atkn_completed = $stmt->get_result()->fetch_assoc()['count'];
        
        // If ATKN exists and amount is under limit, skip admin approval
        if ($atkn_completed > 0 && $amount < 50000) {
            return false; // Skip admin approval for known beneficiary under limit
        }
        
        // High-risk criteria requiring approval
        if ($amount >= 10000) return true; // Large amounts
        
        // Check if new beneficiary
        $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = ? AND to_account = ? AND status = 'completed'");
        $stmt->bind_param('ss', $user_id, $beneficiary_iban);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result['count'] == 0) return true; // New beneficiary
        
        // Check daily transfer volume
        $stmt = $this->conn->prepare("SELECT COALESCE(SUM(amount), 0) as daily_total FROM transactions WHERE user_id = ? AND DATE(created_at) = CURDATE() AND transaction_type = 'transfer'");
        $stmt->bind_param('s', $user_id);
        $stmt->execute();
        $daily_total = $stmt->get_result()->fetch_assoc()['daily_total'];
        
        if (($daily_total + $amount) > 25000) return true; // High daily volume
        
        return false; // Auto-approve
    }
    
    /**
     * Auto-generate and send token email (stages 1-3 automatic, stage 4 admin only)
     */
    public function generateTokenEmail($token, $admin_id = 'system') {
        try {
            // Get token details
            $stmt = $this->conn->prepare("SELECT tt.*, u.email, u.full_name FROM transfer_tokens tt JOIN users u ON tt.user_id = u.user_id WHERE tt.token = ?");
            $stmt->bind_param('s', $token);
            $stmt->execute();
            $transfer = $stmt->get_result()->fetch_assoc();
            
            if (!$transfer) {
                throw new Exception('Token not found');
            }
            
            // Activate token and set expiry when admin sends it
            $token_prefix = substr($transfer['token'], 0, 4);
            $expiry_hours = ($token_prefix === 'ATKN') ? 24 : 48; // ATKN: 24h, others: 48h
            $expires_at = date('Y-m-d H:i:s', strtotime("+{$expiry_hours} hours"));
            $stmt = $this->conn->prepare("UPDATE transfer_tokens SET status = 'active', expires_at = ?, email_sent = 1 WHERE token = ?");
            $stmt->bind_param('ss', $expires_at, $token);
            $stmt->execute();
            
            // Send email automatically
            $email_sent = $this->sendTokenEmail($transfer['email'], $transfer['full_name'], $token, $transfer['max_amount']);
            
            return ['success' => true, 'email_sent' => $email_sent, 'expires_at' => $expires_at];
            
        } catch (Exception $e) {
            throw $e;
        }
    }
    
    /**
     * Send token via SMS (fallback)
     */
    public function sendTokenSMS($token, $admin_id) {
        try {
            // Get token and user details
            $stmt = $this->conn->prepare("SELECT tt.*, u.phone FROM transfer_tokens tt JOIN users u ON tt.user_id = u.user_id WHERE tt.token = ? AND tt.status = 'approved'");
            $stmt->bind_param('s', $token);
            $stmt->execute();
            $transfer = $stmt->get_result()->fetch_assoc();
            
            if (!$transfer) {
                throw new Exception('Token not found or not approved');
            }
            
            // Mock SMS sending
            $sms_sent = $this->sendTokenSMSMessage($transfer['phone'], $token);
            
            // Update SMS status
            $stmt = $this->conn->prepare("UPDATE transfer_tokens SET sms_sent = 1 WHERE token = ?");
            $stmt->bind_param('s', $token);
            $stmt->execute();
            
            $this->logTokenActivity($token, 'sms_sent', 'Token sent via SMS by admin: ' . $admin_id);
            
            return $sms_sent;
            
        } catch (Exception $e) {
            throw $e;
        }
    }
    
    /**
     * Customer submits token to continue transfer
     */
    public function submitToken($token, $user_id) {
        try {
            $this->conn->begin_transaction();
            
            // Verify token with expiry check - accept active tokens sent by admin
            $stmt = $this->conn->prepare("SELECT * FROM transfer_tokens WHERE token = ? AND user_id = ? AND status = 'active' AND (expires_at IS NULL OR expires_at > NOW())");
            $stmt->bind_param('ss', $token, $user_id);
            $stmt->execute();
            $transfer = $stmt->get_result()->fetch_assoc();
            
            if (!$transfer) {
                throw new Exception('Token not found, expired, or not sent by admin yet');
            }
            
            // Mark current token as completed
            $stmt = $this->conn->prepare("UPDATE transfer_tokens SET status = 'completed' WHERE token = ?");
            $stmt->bind_param('s', $token);
            $stmt->execute();
            
            // Get current stage and increment
            $current_stage = $transfer['verification_stage'] ?? 0;
            $new_stage = $current_stage + 1;
            
            // Update beneficiary stage permanently
            $this->updateBeneficiaryStage($user_id, $transfer['beneficiary_iban'], $new_stage);
            
            if ($new_stage > 4) {
                // All stages completed - transfer authorized
                $this->conn->commit();
                return ['completed' => true, 'stage' => 4, 'transfer_authorized' => true];
            } else {
                // Auto-generate next token with correct prefixes (including ATKN)
                $token_prefixes = [1 => 'TKN', 2 => 'ZTKN', 3 => 'ETKN', 4 => 'ATKN'];
                $next_token_prefix = $token_prefixes[$new_stage + 1] ?? null;
                
                if ($next_token_prefix) {
                    $next_token = SecurityUtils::generateSecureToken($next_token_prefix, 4);
                    
                    // Create next stage token
                    $stmt = $this->conn->prepare("INSERT INTO transfer_tokens (token, user_id, max_amount, beneficiary_name, beneficiary_iban, purpose, status, verification_stage, target_stage, created_by) VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, ?, 'system')");
                    $next_target = $new_stage + 1;
                    $stmt->bind_param('ssdssii', $next_token, $user_id, $transfer['max_amount'], $transfer['beneficiary_name'], $transfer['beneficiary_iban'], $transfer['purpose'], $new_stage, $next_target);
                    $stmt->execute();
                    
                    if ($stmt->affected_rows === 0) {
                        throw new Exception('Failed to create next stage token');
                    }
                    
                    $this->conn->commit();
                    return ['completed' => false, 'stage' => $new_stage, 'next_token_generated' => true, 'next_token' => $next_token];
                } else {
                    // No more tokens to generate - transfer ready for completion
                    $this->conn->commit();
                    return ['completed' => true, 'stage' => 4, 'transfer_authorized' => true];
                }
            }
            
        } catch (Exception $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
    

    
    /**
     * Get transfer verification status
     */
    public function getTransferStatus($user_id) {
        $stmt = $this->conn->prepare("SELECT token, verification_stage, max_amount, beneficiary_name, status FROM transfer_tokens WHERE user_id = ? AND status IN ('pending', 'approved') ORDER BY created_at DESC");
        $stmt->bind_param('s', $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Get pending transfers for console dashboard
     */
    public function getPendingTransfers($limit = 20) {
        $stmt = $this->conn->prepare("SELECT tt.*, u.full_name, u.email, u.phone FROM transfer_tokens tt JOIN users u ON tt.user_id = u.user_id WHERE tt.status IN ('pending', 'approved') ORDER BY tt.created_at DESC LIMIT ?");
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Log token activity
     */
    private function logTokenActivity($token, $action, $description) {
        try {
            $stmt = $this->conn->prepare("INSERT INTO token_logs (token, action, description, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param('sss', $token, $action, $description);
            $stmt->execute();
        } catch (Exception $e) {
            // Continue if logging fails
        }
    }
    
    /**
     * Mock email sending function
     */
    private function sendTokenEmail($email, $name, $token, $amount) {
        // Mock implementation - replace with actual email service
        $subject = "Transfer Verification Token";
        $message = "Dear {$name},\n\nYour transfer verification token is: {$token}\nAmount: €" . number_format($amount, 2) . "\nThis token expires in 23 hours.\n\nSecureBank";
        
        // Simulate email sending (90% success rate)
        return (rand(1, 10) <= 9);
    }
    
    /**
     * Mock SMS sending function
     */
    private function sendTokenSMSMessage($phone, $token) {
        // Mock implementation - replace with actual SMS service
        $message = "SecureBank: Your transfer token is {$token}. Expires in 23 hours.";
        
        // Simulate SMS sending (95% success rate)
        return (rand(1, 20) <= 19);
    }
    
    /**
     * Check if account is internal (same bank)
     */
    public function isInternalAccount($iban) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM accounts WHERE account_number = ?");
        $stmt->bind_param('s', $iban);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc()['count'] > 0;
    }
}
?>