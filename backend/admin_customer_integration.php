<?php
function approveApplicationAndCreateAccount($app_id, $admin_username) {
    global $conn;
    
    try {
        // Get application details
        $stmt = $conn->prepare("SELECT * FROM applications WHERE id = ?");
        $stmt->bind_param("i", $app_id);
        $stmt->execute();
        $app = $stmt->get_result()->fetch_assoc();
        
        if (!$app) {
            return ['success' => false, 'message' => 'Application not found'];
        }
        
        $data = json_decode($app['form_data'], true);
        $type = $app['application_type'];
        
        // Generate user_id using customers.php format
        $letters = 'ABCDEFGHIJKLMNPQRSTUVWXYZ';
        $random_letter = $letters[random_int(0, 24)];
        $hex_part = bin2hex(random_bytes(4));
        $user_id = 'USR' . $random_letter . strtoupper(substr($hex_part, 0, 7));
        
        $conn->begin_transaction();
        
        // Extract user info based on account type
        $user_info = extractUserInfo($type, $data);
        
        // Create user (matching add_customer.php structure)
        $conn->query("INSERT INTO users (user_id, full_name, email, status, created_at) VALUES ('$user_id', '{$user_info['full_name']}', '{$user_info['email']}', 'active', NOW())");
        
        // Create account
        $acc_random = '';
        for ($i = 0; $i < 12; $i++) {
            $acc_random .= $chars[rand(0, strlen($chars) - 1)];
        }
        $account_id = 'ACC' . $acc_random;
        $account_number = '1000' . str_pad(rand(100000, 999999), 6, '0', STR_PAD_LEFT);
        $country = $data['country'] ?? $data['nationality'] ?? 'DE';
        $country_codes = ['DE' => '89', 'FR' => '76', 'ES' => '91', 'IT' => '60', 'NL' => '91', 'BE' => '62', 'AT' => '61', 'PT' => '50', 'GR' => '16', 'IE' => '29'];
        $check_digits = $country_codes[$country] ?? '89';
        $iban = $country . $check_digits . $account_number . '0000000000';
        $account_type = ($type === 'business' || $type === 'corporate') ? 'business' : 'savings';
        
        $conn->query("INSERT INTO accounts (account_id, user_id, account_number, iban, balance, status, account_type) VALUES ('$account_id', '$user_id', '$account_number', '$iban', 0.00, 'active', '$account_type')");
        
        // Create profile (matching add_customer.php structure)
        $mobile_number = $user_info['phone'];
        $address = $data['address'] ?? '';
        $city = $data['city'] ?? '';
        $date_of_birth = $data['date_of_birth'] ?? null;
        
        $conn->query("INSERT INTO user_profiles (user_id, mobile_number, date_of_birth, address, city, country, created_at) VALUES ('$user_id', '$mobile_number', '$date_of_birth', '$address', '$city', '$country', NOW())");
        
        // Update application status with admin info
        $admin_id = $_SESSION['admin_id'] ?? 1;
        $conn->query("UPDATE applications SET status = 'approved', processed_by = $admin_id, processed_at = NOW() WHERE id = $app_id");
        
        // Log approval in activity_log
        $conn->query("INSERT INTO activity_log (user_id, username, action, description, ip_address, created_at) VALUES ($admin_id, '$admin_username', 'Application Approved', 'Approved application ID: $app_id, Created user: $user_id', '{$_SERVER['REMOTE_ADDR']}', NOW())");
        
        $conn->commit();
        
        return [
            'success' => true, 
            'user_id' => $user_id, 
            'account_number' => $account_number,
            'message' => 'Customer account created successfully'
        ];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Account creation failed: ' . $e->getMessage()];
    }
}

function extractUserInfo($type, $data) {
    switch ($type) {
        case 'personal':
        case 'student':
        case 'teen':
            return [
                'full_name' => trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? '')),
                'email' => $data['email_address'] ?? $data['email'] ?? '',
                'phone' => $data['phone_number'] ?? $data['phone'] ?? ''
            ];
        case 'business':
        case 'corporate':
            return [
                'full_name' => $data['legal_business_name'] ?? $data['legal_name'] ?? '',
                'email' => $data['contact_email'] ?? '',
                'phone' => $data['contact_phone'] ?? ''
            ];
        case 'joint':
            return [
                'full_name' => trim(($data['holder1_first_name'] ?? '') . ' ' . ($data['holder1_last_name'] ?? '')),
                'email' => $data['holder1_email'] ?? '',
                'phone' => $data['holder1_phone'] ?? ''
            ];
        default:
            return ['full_name' => '', 'email' => '', 'phone' => ''];
    }
}


?>