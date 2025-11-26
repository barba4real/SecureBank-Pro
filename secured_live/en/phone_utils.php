<?php
require_once '../../backend/security.php';
// Country codes for phone number validation
$country_codes = [
    'FR' => '+33',
    'DE' => '+49', 
    'ES' => '+34',
    'IT' => '+39',
    'NL' => '+31',
    'BE' => '+32',
    'AT' => '+43',
    'PT' => '+351',
    'IE' => '+353',
    'LU' => '+352',
    'GB' => '+44',
    'US' => '+1',
    'CA' => '+1'
];

function formatPhoneNumber($phone, $country_code = '+33') {
    // Remove all non-numeric characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Remove leading zero if present
    if (substr($phone, 0, 1) === '0') {
        $phone = substr($phone, 1);
    }
    
    return $country_code . $phone;
}

function validatePhoneNumber($phone) {
    // Check if phone starts with + and has 10-15 digits
    return preg_match('/^\+[1-9]\d{8,14}$/', $phone);
}

function parsePhoneNumber($phone) {
    global $country_codes;
    
    foreach ($country_codes as $country => $code) {
        if (strpos($phone, $code) === 0) {
            return [
                'country' => $country,
                'country_code' => $code,
                'number' => substr($phone, strlen($code)),
                'full' => $phone
            ];
        }
    }
    
    return null;
}

function getCountryOptions() {
    global $country_codes;
    if (!isset($country_codes)) {
        return '';
    }
    $options = '';
    foreach ($country_codes as $country => $code) {
        $selected = $country === 'FR' ? 'selected' : '';
        $options .= "<option value=\"" . Security::sanitizeOutput($code) . "\" $selected>" . Security::sanitizeOutput($country . ' (' . $code . ')') . "</option>";
    }
    return $options;
}
?>
