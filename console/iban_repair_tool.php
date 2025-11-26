<?php
require_once '../backend/db_connect.php';
require_once 'iban_generator.php';

function repairAccountIbans($dry_run = true) {
    global $conn;
    
    echo $dry_run ? "DRY RUN MODE - No changes will be made\n" : "LIVE MODE - Changes will be applied\n";
    echo str_repeat("-", 50) . "\n";
    
    $stmt = $conn->prepare("SELECT account_id, user_id, account_number, iban FROM accounts WHERE iban IS NOT NULL AND iban != ''");
    $stmt->execute();
    $accounts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $stats = ['total' => 0, 'valid' => 0, 'invalid' => 0, 'fixed' => 0, 'errors' => 0];
    
    foreach ($accounts as $account) {
        $stats['total']++;
        $iban = $account['iban'];
        
        if (validateIBAN($iban)) {
            $stats['valid']++;
            continue;
        }
        
        $stats['invalid']++;
        echo "INVALID: {$account['account_id']} - {$iban}\n";
        
        try {
            // Extract country from existing IBAN
            $country = substr($iban, 0, 2);
            
            // Check if country is valid
            if (!ctype_alpha($country) || strlen($country) !== 2) {
                $country = 'DE'; // Default fallback
                echo "  Using default country: DE\n";
            }
            
            // Generate new valid IBAN
            $new_iban = generateIBAN($country, '20041');
            
            if (!$dry_run) {
                $update_stmt = $conn->prepare("UPDATE accounts SET iban = ? WHERE account_id = ?");
                $update_stmt->bind_param('ss', $new_iban, $account['account_id']);
                
                if ($update_stmt->execute()) {
                    $stats['fixed']++;
                    echo "  FIXED: {$new_iban}\n";
                } else {
                    $stats['errors']++;
                    echo "  ERROR: Failed to update database\n";
                }
            } else {
                echo "  WOULD FIX TO: {$new_iban}\n";
            }
            
        } catch (Exception $e) {
            $stats['errors']++;
            echo "  ERROR: " . $e->getMessage() . "\n";
        }
        
        echo "\n";
    }
    
    echo str_repeat("=", 50) . "\n";
    echo "SUMMARY:\n";
    echo "Total accounts: {$stats['total']}\n";
    echo "Valid IBANs: {$stats['valid']}\n";
    echo "Invalid IBANs: {$stats['invalid']}\n";
    echo "Fixed: {$stats['fixed']}\n";
    echo "Errors: {$stats['errors']}\n";
    
    return $stats;
}

// Command line interface
$dry_run = !isset($argv[1]) || $argv[1] !== '--apply';

echo "IBAN Repair Tool\n";
echo "================\n\n";

if ($dry_run) {
    echo "Running in DRY RUN mode. Use --apply to make actual changes.\n\n";
}

repairAccountIbans($dry_run);
?>