<?php
require_once '../../backend/db_connect.php';

function getCountryCode($country) {
    $map = [
        'Germany' => 'DE', 'Allemagne' => 'DE', 'France' => 'FR', 'United Kingdom' => 'GB', 'UK' => 'GB', 'Royaume-Uni' => 'GB',
        'Spain' => 'ES', 'Espagne' => 'ES', 'Italy' => 'IT', 'Italie' => 'IT', 'Netherlands' => 'NL', 'Holland' => 'NL', 'Pays-Bas' => 'NL'
    ];
    return $map[$country] ?? 'DE';
}

function generateCountryIBAN($account_number, $country_code) {
    $formats = [
        'DE' => ['bank' => '50010517', 'len' => 10],
        'FR' => ['bank' => '20041', 'len' => 11], 
        'GB' => ['bank' => 'NWBK', 'len' => 8],
        'ES' => ['bank' => '2100', 'len' => 10],
        'IT' => ['bank' => '05428', 'len' => 12],
        'NL' => ['bank' => 'ABNA', 'len' => 10]
    ];
    
    $format = $formats[$country_code] ?? $formats['DE'];
    $padded = str_pad($account_number, $format['len'], '0', STR_PAD_LEFT);
    
    return $country_code . '89' . $format['bank'] . $padded;
}

$result = $conn->query("
    SELECT a.account_id, a.account_number, COALESCE(up.country, 'Germany') as country 
    FROM accounts a 
    LEFT JOIN users u ON a.user_id = u.user_id 
    LEFT JOIN user_profiles up ON u.user_id = up.user_id
");

while ($account = $result->fetch_assoc()) {
    $country_code = getCountryCode($account['country']);
    $iban = generateCountryIBAN($account['account_number'], $country_code);
    
    $conn->query("UPDATE accounts SET iban = '$iban' WHERE account_id = '{$account['account_id']}'");
    echo "Mis à jour: {$account['account_id']} -> {$account['country']} ($country_code) -> $iban<br>";
}
echo "Terminé!";
?>