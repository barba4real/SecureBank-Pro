<?php
ob_start();
error_reporting(0);
ini_set('display_errors', 0);
session_start();

try {
    require_once 'auth.php';
    checkAuth();
    require_once '../../backend/db_connect.php';
    
    if (!isSuperAdmin()) {
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Accès refusé']);
        exit;
    }
    
    ob_clean();
    header('Content-Type: application/json');
} catch (Exception $e) {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Erreur de configuration']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

// Debug logging
error_log('Input data: ' . print_r($input, true));

try {
    switch ($action) {
        case 'create':
            // Generate user_id using customers.php format
            do {
                $letters = 'ABCDEFGHIJKLMNPQRSTUVWXYZ';
                $random_letter = $letters[random_int(0, 24)];
                $hex_part = bin2hex(random_bytes(4));
                $user_id = 'USR' . $random_letter . strtoupper(substr($hex_part, 0, 7));
            } while ($conn->query("SELECT user_id FROM applications WHERE user_id = '$user_id'"));
            
            $stmt = $conn->prepare("INSERT INTO applications (user_id) VALUES (?)");
            $stmt->bind_param("s", $user_id);
            $success = $stmt->execute();
            
            echo json_encode(['success' => $success, 'user_id' => $user_id, 'insert_id' => $conn->insert_id]);
            break;
            
        case 'update_field':
            $id = $input['id'];
            $field = $input['field'];
            $value = $input['value'];
            
            $allowed_fields = ['user_id', 'application_type', 'status'];
            if (!in_array($field, $allowed_fields)) {
                throw new Exception('Champ invalide');
            }
            
            $stmt = $conn->prepare("UPDATE applications SET `$field` = ? WHERE id = ?");
            $stmt->bind_param("si", $value, $id);
            $success = $stmt->execute();
            
            echo json_encode(['success' => $success]);
            break;
            
        case 'update_data':
            $id = $input['id'];
            $data = $input['data'];
            
            $stmt = $conn->prepare("UPDATE applications SET application_data = ? WHERE id = ?");
            $stmt->bind_param("si", $data, $id);
            $success = $stmt->execute();
            
            echo json_encode(['success' => $success]);
            break;
            
        case 'integrate_customer':
            $id = $input['id'];
            
            $conn->begin_transaction();
            try {
                // Get application
                $stmt = $conn->prepare("SELECT * FROM applications WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $app = $stmt->get_result()->fetch_assoc();
                
                if (!$app) throw new Exception('Demande non trouvée');
                
                $user_id = $app['user_id'];
                $app_data = json_decode($app['application_data'] ?? '{}', true);
                
                // Check if user exists
                $stmt = $conn->prepare("SELECT user_id FROM users WHERE user_id = ?");
                $stmt->bind_param("s", $user_id);
                $stmt->execute();
                $user_exists = $stmt->get_result()->fetch_assoc();
                
                if (!$user_exists) {
                    // Create user
                    $name = $app_data['full_name'] ?? 'Client ' . substr($user_id, -4);
                    $email = $app_data['email'] ?? strtolower($user_id) . '@example.com';

                    
                    $stmt = $conn->prepare("INSERT INTO users (user_id, full_name, email, status, created_at) VALUES (?, ?, ?, 'active', NOW())");
                    $stmt->bind_param("sss", $user_id, $name, $email);
                    $stmt->execute();
                }
                
                // Check if account exists
                $stmt = $conn->prepare("SELECT account_id FROM accounts WHERE user_id = ?");
                $stmt->bind_param("s", $user_id);
                $stmt->execute();
                $account_exists = $stmt->get_result()->fetch_assoc();
                
                if (!$account_exists) {
                    // Create account
                    $account_id = 'ACC' . strtoupper(substr(md5(uniqid()), 0, 8));
                    $account_number = '1000' . str_pad(rand(100000, 999999), 6, '0');
                    $country = $app_data['country'] ?? 'DE';
                    $iban = $country . '89' . $account_number . '0000000000';
                    
                    $stmt = $conn->prepare("INSERT INTO accounts (account_id, user_id, account_number, iban, balance, status, account_type) VALUES (?, ?, ?, ?, 0.00, 'active', 'savings')");
                    $stmt->bind_param("ssss", $account_id, $user_id, $account_number, $iban);
                    $stmt->execute();
                }
                
                // Check if profile exists
                $stmt = $conn->prepare("SELECT user_id FROM user_profiles WHERE user_id = ?");
                $stmt->bind_param("s", $user_id);
                $stmt->execute();
                $profile_exists = $stmt->get_result()->fetch_assoc();
                
                if (!$profile_exists) {
                    // Create profile
                    $country = $app_data['country'] ?? 'DE';
                    $address = $app_data['address'] ?? 'Adresse exemple';
                    $city = $app_data['city'] ?? 'Berlin';
                    $postal_code = $app_data['postal_code'] ?? '10115';
                    $dob = $app_data['date_of_birth'] ?? null;
                    
                    $stmt = $conn->prepare("INSERT INTO user_profiles (user_id, country, address, city, postal_code, date_of_birth) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssssss", $user_id, $country, $address, $city, $postal_code, $dob);
                    $stmt->execute();
                }
                
                // Update application status
                $stmt = $conn->prepare("UPDATE applications SET status = 'approved' WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                
                $conn->commit();
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                $conn->rollback();
                throw $e;
            }
            break;
            
        case 'delete':
            $id = $input['id'];
            
            $stmt = $conn->prepare("DELETE FROM applications WHERE id = ?");
            $stmt->bind_param("i", $id);
            $success = $stmt->execute();
            
            echo json_encode(['success' => $success]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Action invalide']);
    }
} catch (Exception $e) {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>