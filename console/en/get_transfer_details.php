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
    
    // Query to get transaction details
    $query = "SELECT * FROM transactions WHERE id = ? OR transaction_id = ? LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $log_id, $log_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Transaction not found");
    }
    
    $transaction = $result->fetch_assoc();
    
    // Format the response
    $response = [
        'success' => true,
        'transaction' => [
            'id' => $transaction['id'],
            'transaction_id' => $transaction['transaction_id'],
            'amount' => number_format((float)$transaction['amount'], 2),
            'status' => $transaction['status'],
            'transaction_type' => $transaction['transaction_type'],
            'user_id' => $transaction['user_id'],
            'created_at' => $transaction['created_at'],
            'updated_at' => isset($transaction['updated_at']) ? $transaction['updated_at'] : null,
            'description' => isset($transaction['description']) ? $transaction['description'] : null,
            'reference' => isset($transaction['reference']) ? $transaction['reference'] : null,
            'from_account' => isset($transaction['from_account']) ? $transaction['from_account'] : null,
            'to_account' => isset($transaction['to_account']) ? $transaction['to_account'] : null,
            'beneficiary_name' => isset($transaction['beneficiary_name']) ? $transaction['beneficiary_name'] : null,
            'currency' => isset($transaction['currency']) ? $transaction['currency'] : 'EUR'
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