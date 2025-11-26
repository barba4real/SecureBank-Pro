<?php
require_once 'backend/db_connect.php';

try {
    // Add ledger_balance and book_balance columns
    $conn->query("ALTER TABLE accounts ADD COLUMN IF NOT EXISTS ledger_balance DECIMAL(15,2) DEFAULT 0.00");
    $conn->query("ALTER TABLE accounts ADD COLUMN IF NOT EXISTS book_balance DECIMAL(15,2) DEFAULT 0.00");
    
    // Initialize ledger_balance and book_balance with current balance
    $conn->query("UPDATE accounts SET ledger_balance = balance, book_balance = balance WHERE ledger_balance = 0 AND book_balance = 0");
    
    echo "Balance columns added successfully!<br>";
    echo "- ledger_balance: Actual account balance<br>";
    echo "- book_balance: Available balance (after pending transactions)<br>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>