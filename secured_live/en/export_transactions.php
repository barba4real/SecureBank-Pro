<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();

if (!isset($_GET['export']) || $_GET['export'] !== 'csv') {
    header('Location: dashboard.php');
    exit;
}

$customer_id = getCustomerId();

// Get filters from URL
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$transaction_type = $_GET['type'] ?? '';
$account_filter = $_GET['account'] ?? '';

try {
    // Build transaction query with filters using existing table structure
    $where_conditions = ["t.user_id = ?"];
    $params = [$customer_id];
    $param_types = 's';
    
    if ($date_from) {
        $where_conditions[] = "DATE(t.created_at) >= ?";
        $params[] = $date_from;
        $param_types .= 's';
    }
    if ($date_to) {
        $where_conditions[] = "DATE(t.created_at) <= ?";
        $params[] = $date_to;
        $param_types .= 's';
    }
    if ($transaction_type) {
        $where_conditions[] = "t.transaction_type = ?";
        $params[] = $transaction_type;
        $param_types .= 's';
    }
    if ($account_filter) {
        $where_conditions[] = "(t.from_account = ? OR t.to_account = ?)";
        $params[] = $account_filter;
        $params[] = $account_filter;
        $param_types .= 'ss';
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get all transactions for export
    $query = "SELECT t.transaction_id, t.created_at, t.transaction_type, t.amount, 
                     t.name, t.from_account, t.to_account, t.status,
                     CASE 
                         WHEN t.from_account IN (SELECT account_number FROM accounts WHERE user_id = ?) THEN 'debit'
                         WHEN t.to_account IN (SELECT account_number FROM accounts WHERE user_id = ?) THEN 'credit'
                         ELSE t.transaction_type
                     END as display_type,
                     CASE 
                         WHEN t.from_account IN (SELECT account_number FROM accounts WHERE user_id = ?) THEN t.from_account
                         WHEN t.to_account IN (SELECT account_number FROM accounts WHERE user_id = ?) THEN t.to_account
                         ELSE COALESCE(t.from_account, t.to_account)
                     END as account_number
              FROM transactions t 
              WHERE $where_clause 
              ORDER BY t.created_at DESC";
    
    // Add customer_id parameters for the CASE statements
    $extended_params = array_merge([$customer_id, $customer_id, $customer_id, $customer_id], $params);
    $extended_param_types = 'ssss' . $param_types;
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($extended_param_types, ...$extended_params);
    $stmt->execute();
    $transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Set CSV headers
    $filename = 'transactions_' . date('Y-m-d_H-i-s') . '.csv';
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Create CSV output
    $output = fopen('php://output', 'w');
    
    // CSV headers
    fputcsv($output, [
        'Transaction ID',
        'Date',
        'Time', 
        'Type',
        'Description',
        'Account Type', 
        'Account Number',
        'Amount',
        'Balance After',
        'To Account',
        'From Account',
        'Reference',
        'Status'
    ]);
    
    // CSV data
    foreach ($transactions as $transaction) {
        $amount_sign = $transaction['display_type'] === 'credit' ? '+' : '-';
        
        fputcsv($output, [
            $transaction['transaction_id'],
            date('d/m/Y', strtotime($transaction['created_at'])),
            date('H:i:s', strtotime($transaction['created_at'])),
            ucwords(str_replace('_', ' ', $transaction['display_type'])),
            $transaction['name'],
            'Account',
            $transaction['account_number'],
            $amount_sign . number_format($transaction['amount'], 2),
            '7500.00', // Static balance for now
            $transaction['display_type'] === 'debit' ? ('****' . substr($transaction['to_account'] ?? '', -4)) : '',
            $transaction['display_type'] === 'credit' ? ('****' . substr($transaction['from_account'] ?? '', -4)) : '',
            $transaction['transaction_id'],
            ucfirst($transaction['status'])
        ]);
    }
    
    fclose($output);
    
} catch (Exception $e) {
    error_log('Export error: ' . $e->getMessage());
    header('Location: dashboard.php?error=export_failed');
    exit;
}
?>
