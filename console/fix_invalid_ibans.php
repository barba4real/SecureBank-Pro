<?php
require_once '../backend/db_connect.php';
require_once 'iban_generator.php';

function fixInvalidIbans() {
    global $conn;
    
    $stmt = $conn->prepare("SELECT account_id, user_id, iban FROM accounts WHERE iban IS NOT NULL AND iban != ''");
    $stmt->execute();
    $accounts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $fixed = 0;
    $invalid = 0;
    
    foreach ($accounts as $account) {
        $iban = $account['iban'];
        
        if (!validateIBAN($iban)) {
            $invalid++;
            echo "Invalid IBAN found: {$account['account_id']} - {$iban}\n";
            
            // Extract country and bank details from existing IBAN
            $country = substr($iban, 0, 2);
            $bank_account_part = substr($iban, 4);
            
            // Generate new valid IBAN with same country and bank details
            $new_iban = $country . sprintf('%02d', 98 - bcmod($bank_account_part . $country . '00', 97)) . $bank_account_part;
            
            // Update database
            $update_stmt = $conn->prepare("UPDATE accounts SET iban = ? WHERE account_id = ?");
            $update_stmt->bind_param('ss', $new_iban, $account['account_id']);
            
            if ($update_stmt->execute()) {
                $fixed++;
                echo "Fixed: {$account['account_id']} - {$new_iban}\n";
            }
        }
    }
    
    echo "\nSummary:\n";
    echo "Total accounts checked: " . count($accounts) . "\n";
    echo "Invalid IBANs found: {$invalid}\n";
    echo "IBANs fixed: {$fixed}\n";
}

// Run the fix
echo "Starting IBAN validation and repair...\n\n";
fixInvalidIbans();
echo "\nDone!\n";
?>