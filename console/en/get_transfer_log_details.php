<?php
// Check if admin is logged in
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

// Database connection
$servername = "localhost";
$username = "dave_eurosbnksuser";
$password = "EurosBnksVPS2026";
$dbname = "dave_eurosbnks";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Get log_id from request
    $log_id = isset($_GET['log_id']) ? $_GET['log_id'] : '';
    
    if (empty($log_id)) {
        throw new Exception("Log ID is required");
    }
    
    // Query to get transfer log details with user information
    $query = "SELECT 
                tl.*,
                u.full_name,
                u.email as user_email,
                u.phone,
                COALESCE(u.full_name, CONCAT('User #', tl.user_id)) as display_name
              FROM transfer_logs tl
              LEFT JOIN users u ON tl.user_id = u.id
              WHERE tl.id = ? OR tl.transaction_id = ? 
              LIMIT 1";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $log_id, $log_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Transfer log not found");
    }
    
    $transfer = $result->fetch_assoc();
    
    // Format the response
    $response = [
        'success' => true,
        'transfer' => [
            'id' => $transfer['id'],
            'transaction_id' => $transfer['transaction_id'],
            'transfer_token' => $transfer['transfer_token'],
            'user_id' => $transfer['user_id'],
            'display_name' => $transfer['display_name'],
            'full_name' => $transfer['full_name'],
            'user_email' => $transfer['user_email'],
            'phone' => $transfer['phone'],
            'amount' => number_format((float)$transfer['amount'], 2),
            'fee' => number_format((float)$transfer['fee'], 2),
            'currency' => 'EUR',
            'beneficiary_name' => $transfer['beneficiary_name'],
            'beneficiary_iban' => $transfer['beneficiary_iban'],
            'bank_name' => $transfer['bank_name'],
            'bic_code' => $transfer['bic_code'],
            'reference' => $transfer['reference'],
            'priority' => $transfer['priority'],
            'purpose_code' => $transfer['purpose_code'],
            'execution_date' => $transfer['execution_date'],
            'status' => $transfer['status'],
            'created_at' => $transfer['created_at'],
            'updated_at' => $transfer['updated_at'],
            'from_account' => $transfer['from_account'],
            'transfer_type' => $transfer['transfer_type']
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>