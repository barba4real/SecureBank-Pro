<?php
require_once 'backend/db_connect.php';

// Function to get last 4 numeric characters from user ID
function getDefaultPin($userId) {
    $numericChars = preg_replace('/[^0-9]/', '', $userId);
    $lastFour = substr($numericChars, -4);
    if (strlen($lastFour) < 4) {
        $lastFour = str_pad($lastFour, 4, '0', STR_PAD_LEFT);
    }
    return $lastFour;
}

try {
    // Get all users with their PINs
    $stmt = $conn->prepare("
        SELECT u.user_id, cp.transfer_pin, cp.card_pin 
        FROM users u 
        LEFT JOIN customer_pins cp ON u.user_id = cp.user_id
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h3>PIN Verification Results:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>User ID</th><th>Expected PIN</th><th>Transfer PIN Valid</th><th>Card PIN Valid</th><th>Status</th></tr>";
    
    $verified = 0;
    $total = 0;
    
    while ($row = $result->fetch_assoc()) {
        $userId = $row['user_id'];
        $expectedPin = getDefaultPin($userId);
        $total++;
        
        $transferValid = false;
        $cardValid = false;
        $status = "No PIN Set";
        
        if ($row['transfer_pin'] && $row['card_pin']) {
            $transferValid = password_verify($expectedPin, $row['transfer_pin']);
            $cardValid = password_verify($expectedPin, $row['card_pin']);
            
            if ($transferValid && $cardValid) {
                $status = "✅ Valid";
                $verified++;
            } else {
                $status = "❌ Invalid";
            }
        }
        
        echo "<tr>";
        echo "<td>$userId</td>";
        echo "<td>$expectedPin</td>";
        echo "<td>" . ($transferValid ? "✅" : "❌") . "</td>";
        echo "<td>" . ($cardValid ? "✅" : "❌") . "</td>";
        echo "<td>$status</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    echo "<br><strong>Summary:</strong> $verified out of $total users have valid default PINs";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>