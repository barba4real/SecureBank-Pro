<?php
function generateIBAN($country_code = 'FR', $bank_code = '20041') {
    // Input validation
    if (!is_string($country_code) || strlen($country_code) !== 2 || !ctype_alpha($country_code)) {
        throw new InvalidArgumentException('Invalid country code');
    }
    if (!is_string($bank_code) || !ctype_digit($bank_code)) {
        throw new InvalidArgumentException('Invalid bank code');
    }
    
    $country_code = strtoupper($country_code);
    
    // Generate random account number (10 digits)
    $account_number = str_pad(mt_rand(1, 9999999999), 10, '0', STR_PAD_LEFT);
    
    // Create IBAN without check digits
    $iban_base = $bank_code . '01001' . $account_number;
    
    // Calculate check digits
    $check_string = $iban_base . $country_code . '00';
    $check_string = str_replace(
        ['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z'], 
        ['10','11','12','13','14','15','16','17','18','19','20','21','22','23','24','25','26','27','28','29','30','31','32','33','34','35'], 
        $check_string
    );
    
    $check_digits = 98 - bcmod($check_string, 97);
    $check_digits = str_pad($check_digits, 2, '0', STR_PAD_LEFT);
    
    return $country_code . $check_digits . $iban_base;
}

function validateIBAN($iban) {
    if (!is_string($iban) || empty($iban)) return false;
    
    $iban = strtoupper(str_replace(' ', '', $iban));
    if (strlen($iban) < 15 || strlen($iban) > 34) return false;
    
    // Country-specific length validation
    $country_lengths = ['FR' => 27, 'DE' => 22, 'ES' => 24, 'IT' => 27, 'NL' => 18];
    $country = substr($iban, 0, 2);
    if (isset($country_lengths[$country]) && strlen($iban) !== $country_lengths[$country]) {
        return false;
    }
    
    $check_string = substr($iban, 4) . substr($iban, 0, 4);
    $check_string = str_replace(
        ['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z'], 
        ['10','11','12','13','14','15','16','17','18','19','20','21','22','23','24','25','26','27','28','29','30','31','32','33','34','35'], 
        $check_string
    );
    
    return bcmod($check_string, 97) == 1;
}

function formatIBAN($iban) {
    if (!is_string($iban) || empty($iban)) return '';
    return rtrim(chunk_split(strtoupper(str_replace(' ', '', $iban)), 4, ' '));
}
?>
