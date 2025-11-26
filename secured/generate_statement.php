<?php
session_start();
require_once '../backend/db_connect.php';
require_once '../backend/security.php';

// Get language from request
$lang = $_GET['lang'] ?? 'en';
require_once $lang . '/auth.php';

checkCustomerAuth();

$customer_id = getCustomerId();
$account_id = $_GET['account_id'] ?? '';

if (!$account_id) {
    die('Invalid account ID');
}

try {
    // Verify account belongs to customer
    $stmt = $conn->prepare("SELECT * FROM accounts WHERE account_id = ? AND user_id = ?");
    $stmt->bind_param('ss', $account_id, $customer_id);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc();
    
    if (!$account) {
        die('Account not found');
    }
    
    // Get customer info
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $customer = $stmt->get_result()->fetch_assoc();
    
    // Get transactions for last 3 months
    $stmt = $conn->prepare("SELECT * FROM transactions WHERE (from_account = ? OR to_account = ?) AND created_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH) ORDER BY created_at DESC");
    $stmt->bind_param('ss', $account['account_number'], $account['account_number']);
    $stmt->execute();
    $transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
} catch (Exception $e) {
    die('Error generating statement');
}

// Set headers for PDF download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="statement_' . $account['account_number'] . '_' . date('Y-m-d') . '.pdf"');

// Simple HTML to PDF conversion (basic implementation)
$html = '
<!DOCTYPE html>
<html>
<head>
    <title>Account Statement</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 30px; }
        .account-info { margin-bottom: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .amount-credit { color: green; }
        .amount-debit { color: red; }
    </style>
</head>
<body>
    <div class="header">
        <h1>SecureBank</h1>
        <h2>Account Statement</h2>
        <p>Generated on: ' . date('d/m/Y H:i') . '</p>
    </div>
    
    <div class="account-info">
        <h3>Account Information</h3>
        <p><strong>Account Holder:</strong> ' . Security::sanitizeOutput($customer['full_name']) . '</p>
        <p><strong>Account Number:</strong> ' . Security::sanitizeOutput($account['account_number']) . '</p>
        <p><strong>Account Type:</strong> ' . ucfirst($account['account_type']) . '</p>
        <p><strong>Current Balance:</strong> €' . number_format($account['balance'], 2) . '</p>
        <p><strong>Statement Period:</strong> ' . date('d/m/Y', strtotime('-3 months')) . ' to ' . date('d/m/Y') . '</p>
    </div>
    
    <h3>Transaction History</h3>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Description</th>
                <th>Type</th>
                <th>Amount</th>
                <th>Balance</th>
            </tr>
        </thead>
        <tbody>';

foreach ($transactions as $txn) {
    $is_credit = ($txn['to_account'] === $account['account_number']);
    $amount_class = $is_credit ? 'amount-credit' : 'amount-debit';
    $amount_sign = $is_credit ? '+' : '-';
    
    $html .= '<tr>
        <td>' . date('d/m/Y', strtotime($txn['created_at'])) . '</td>
        <td>' . Security::sanitizeOutput($txn['name'] ?? 'Transaction') . '</td>
        <td>' . ucfirst($txn['transaction_type']) . '</td>
        <td class="' . $amount_class . '">' . $amount_sign . '€' . number_format($txn['amount'], 2) . '</td>
        <td>€' . number_format($account['balance'], 2) . '</td>
    </tr>';
}

$html .= '
        </tbody>
    </table>
    
    <div style="margin-top: 40px; font-size: 12px; color: #666;">
        <p>This statement is generated electronically and is valid without signature.</p>
        <p>For inquiries, contact SecureBank at +33 1 42 77 11 90</p>
    </div>
</body>
</html>';

// For basic implementation, output HTML (browsers can save as PDF)
// In production, use libraries like TCPDF or DomPDF for proper PDF generation
echo $html;
?>