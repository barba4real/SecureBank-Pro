<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

if (!isSuperAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Non autorisé']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

function cascadeDeleteAccount($conn, $account_id) {
    $deleted = [];
    
    // Get user_id for this account
    $stmt = $conn->prepare("SELECT user_id FROM accounts WHERE account_id = ?");
    $stmt->bind_param('i', $account_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_id = $result->fetch_assoc()['user_id'] ?? null;
    
    // Delete related records
    $tables = [
        'transactions' => "DELETE FROM transactions WHERE account_id = ?",
        'user_documents' => "DELETE FROM user_documents WHERE user_id = ?",
        'user_kyc_profiles' => "DELETE FROM user_kyc_profiles WHERE user_id = ?", 
        'account_balances' => "DELETE FROM account_balances WHERE account_id = ?",
        'loans' => "DELETE FROM loans WHERE account_id = ?",
        'user_sessions' => "DELETE FROM user_sessions WHERE user_id = ?"
    ];
    
    foreach ($tables as $table => $query) {
        try {
            $stmt = $conn->prepare($query);
            $param = (strpos($query, 'user_id') !== false) ? $user_id : $account_id;
            if ($param) {
                $stmt->bind_param('s', $param);
                $stmt->execute();
                $deleted[$table] = $stmt->affected_rows;
            }
        } catch (Exception $e) {
            // Table might not exist, continue
        }
    }
    
    // Finally delete the account
    $stmt = $conn->prepare("DELETE FROM accounts WHERE account_id = ?");
    $stmt->bind_param('i', $account_id);
    $stmt->execute();
    
    return $deleted;
}

try {
    if (isset($input['delete_all']) && $input['delete_all']) {
        // Get all orphaned account IDs first
        $stmt = $conn->prepare("SELECT a.account_id FROM accounts a LEFT JOIN users u ON a.user_id = u.user_id WHERE u.user_id IS NULL");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $total_deleted = 0;
        $cleanup_summary = [];
        
        while ($row = $result->fetch_assoc()) {
            $deleted = cascadeDeleteAccount($conn, $row['account_id']);
            $total_deleted++;
            foreach ($deleted as $type => $count) {
                $cleanup_summary[$type] = ($cleanup_summary[$type] ?? 0) + $count;
            }
        }
        
        echo json_encode(['success' => true, 'count' => $total_deleted, 'cleanup' => $cleanup_summary]);
    } elseif (isset($input['account_id'])) {
        // Delete specific orphaned account
        $account_id = intval($input['account_id']);
        
        // Verify it's actually orphaned first
        $check_stmt = $conn->prepare("SELECT 1 FROM accounts a LEFT JOIN users u ON a.user_id = u.user_id WHERE a.account_id = ? AND u.user_id IS NULL");
        $check_stmt->bind_param('i', $account_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $deleted = cascadeDeleteAccount($conn, $account_id);
            echo json_encode(['success' => true, 'cleanup' => $deleted]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Compte non trouvé ou non orphelin']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Requête invalide']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>