<?php
require_once 'backend/db_connect.php';

try {
    // Reset PIN attempt counters and unlock all accounts
    $stmt = $conn->prepare("UPDATE customer_pins SET pin_attempts = 0, pin_locked_until = NULL");
    $stmt->execute();
    
    $affected = $conn->affected_rows;
    echo "Reset PIN attempts and unlocked $affected user accounts<br>";
    
    // Also reset first_login flag to allow PIN changes
    $stmt2 = $conn->prepare("UPDATE customer_pins SET first_login = 1");
    $stmt2->execute();
    
    $affected2 = $conn->affected_rows;
    echo "Reset first_login flag for $affected2 users<br>";
    
    echo "<br><strong>All PIN locks have been cleared and accounts are ready for use!</strong>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>