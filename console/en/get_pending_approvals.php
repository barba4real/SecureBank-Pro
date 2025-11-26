<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';
require_once '../includes/transfer_integration.php';
require_once '../includes/security_utils.php';

header('Content-Type: application/json');

try {
    $transferIntegration = new TransferIntegration($conn);
    
    // Get pending transfers requiring approval
    $pending_transfers = $transferIntegration->getPendingTransfers(50);
    
    // Sanitize output data
    foreach ($pending_transfers as &$transfer) {
        $transfer['full_name'] = SecurityUtils::sanitizeOutput($transfer['full_name'] ?? '');
        $transfer['beneficiary_name'] = SecurityUtils::sanitizeOutput($transfer['beneficiary_name'] ?? '');
        $transfer['description'] = SecurityUtils::sanitizeOutput($transfer['description'] ?? '');
        $transfer['time_ago'] = timeAgo($transfer['created_at']);
        
        // Add risk assessment
        $transfer['risk_level'] = assessRiskLevel($transfer);
    }
    
    echo json_encode([
        'success' => true,
        'pending_count' => count($pending_transfers),
        'transfers' => $pending_transfers,
        'last_update' => date('H:i:s')
    ]);
    
} catch (Exception $e) {
    SecurityUtils::logSecurityEvent('Pending approvals retrieval failed', ['error' => $e->getMessage()]);
    echo json_encode([
        'success' => false,
        'error' => 'Unable to retrieve pending approvals',
        'pending_count' => 0,
        'transfers' => []
    ]);
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    if ($time < 60) return $time . 's ago';
    if ($time < 3600) return floor($time/60) . 'm ago';
    return floor($time/3600) . 'h ago';
}

function assessRiskLevel($transfer) {
    $amount = floatval($transfer['amount']);
    
    if ($amount >= 50000) return 'high';
    if ($amount >= 25000) return 'medium';
    if ($amount >= 10000) return 'medium';
    
    return 'low';
}
?>