<?php
class LoanProcessor {
    private $conn;
    
    public function __construct($database_connection) {
        $this->conn = $database_connection;
    }
    
    public function processLoanApplication($user_id, $data) {
        $required = ['loan_amount', 'loan_purpose', 'employment_status', 'monthly_income'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'message' => "Field $field is required"];
            }
        }
        
        try {
            $loan_id = 'LOAN' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            $stmt = $this->conn->prepare("INSERT INTO loan_applications (loan_id, user_id, loan_amount, loan_purpose, employment_status, monthly_income, application_data, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            
            $json_data = json_encode($data);
            $stmt->bind_param('ssdssds', $loan_id, $user_id, $data['loan_amount'], $data['loan_purpose'], $data['employment_status'], $data['monthly_income'], $json_data);
            
            if ($stmt->execute()) {
                return ['success' => true, 'loan_id' => $loan_id, 'message' => 'Loan application submitted'];
            }
            
            return ['success' => false, 'message' => 'Database error'];
            
        } catch (Exception $e) {
            error_log('Loan processing error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Processing error'];
        }
    }
}

// Create loan_applications table if not exists
$create_table = "CREATE TABLE IF NOT EXISTS loan_applications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    loan_id VARCHAR(20) UNIQUE NOT NULL,
    user_id VARCHAR(20) NOT NULL,
    loan_amount DECIMAL(15,2) NOT NULL,
    loan_purpose VARCHAR(100) NOT NULL,
    employment_status VARCHAR(50) NOT NULL,
    monthly_income DECIMAL(10,2) NOT NULL,
    application_data JSON NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'disbursed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    processed_by INT NULL,
    notes TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    INDEX idx_status (status),
    INDEX idx_user (user_id)
)";

try {
    $conn->query($create_table);
} catch (Exception $e) {
    error_log('Loan table creation error: ' . $e->getMessage());
}
?>