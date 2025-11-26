<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';
require_once '../includes/transfer_integration.php';

header('Content-Type: application/json');

if ($_POST && isset($_POST['action'])) {
    $transferIntegration = new TransferIntegration($conn);
    $admin_id = getAdminName();
    
    try {
        if ($_POST['action'] === 'approve_transfer') {
            $transaction_id = $_POST['transaction_id'] ?? '';
            $user_id = $_POST['user_id'] ?? '';
            $amount = floatval($_POST['amount'] ?? 0);
            $beneficiary_name = $_POST['beneficiary_name'] ?? '';
            $beneficiary_iban = $_POST['beneficiary_iban'] ?? '';
            
            // Create token using new integration logic
            $token = $transferIntegration->createTransferToken($transaction_id, $user_id, $amount, $beneficiary_name, $beneficiary_iban);
            
            if ($token === 'ADMIN_APPROVAL_ONLY') {
                // Complete transfer immediately for known beneficiaries
                $stmt = $conn->prepare("UPDATE transactions SET status = 'completed' WHERE transaction_id = ?");
                $stmt->bind_param('s', $transaction_id);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Transfer approved - known beneficiary', 'auto_completed' => true]);
            } else {
                echo json_encode(['success' => true, 'token' => $token, 'message' => 'Token created for verification']);
            }
        } elseif ($_POST['action'] === 'update_expiry') {
            $token = $_POST['token'] ?? '';
            $expiry_hours = intval($_POST['expiry_hours'] ?? 23);
            $expires_at = date('Y-m-d H:i:s', strtotime("+{$expiry_hours} hours"));
            
            $stmt = $conn->prepare("UPDATE transfer_tokens SET expires_at = ? WHERE token = ? AND status IN ('approved', 'active')");
            $stmt->bind_param('ss', $expires_at, $token);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => "Token expiry updated to {$expiry_hours} hours", 'expires_at' => $expires_at]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Token not found or cannot be updated']);
            }
        } elseif ($_POST['action'] === 'send_token_email') {
            $token = $_POST['token'] ?? '';
            $expiry_hours = intval($_POST['expiry_hours'] ?? 23);
            
            // Update expiry before sending email
            $expires_at = date('Y-m-d H:i:s', strtotime("+{$expiry_hours} hours"));
            $stmt = $conn->prepare("UPDATE transfer_tokens SET expires_at = ? WHERE token = ?");
            $stmt->bind_param('ss', $expires_at, $token);
            $stmt->execute();
            
            $result = $transferIntegration->generateTokenEmail($token, $admin_id);
            $result['expiry_hours'] = $expiry_hours;
            
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>