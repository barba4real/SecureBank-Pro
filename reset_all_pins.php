<?php
require_once 'backend/db_connect.php';

// Function to get last 4 numeric characters from user ID
function getDefaultPin($userId) {
    // Extract only numeric characters from user ID
    $numericChars = preg_replace('/[^0-9]/', '', $userId);
    
    // Get last 4 digits, pad with zeros if needed
    $lastFour = substr($numericChars, -4);
    if (strlen($lastFour) < 4) {
        $lastFour = str_pad($lastFour, 4, '0', STR_PAD_LEFT);
    }
    
    return $lastFour;
}

try {
    // Get all users
    $stmt = $conn->prepare("SELECT user_id FROM users");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $updated = 0;
    $errors = [];
    
    while ($row = $result->fetch_assoc()) {
        $userId = $row['user_id'];
        $defaultPin = getDefaultPin($userId);
        $hashedPin = password_hash($defaultPin, PASSWORD_DEFAULT);
        
        // Check if user exists in customer_pins table
        $checkStmt = $conn->prepare("SELECT user_id FROM customer_pins WHERE user_id = ?");
        $checkStmt->execute([$userId]);
        
        if ($checkStmt->get_result()->num_rows > 0) {
            // Update existing record
            $updateStmt = $conn->prepare("UPDATE customer_pins SET transfer_pin = ?, card_pin = ?, updated_at = NOW() WHERE user_id = ?");
            if ($updateStmt->execute([$hashedPin, $hashedPin, $userId])) {
                $updated++;
                echo "Updated PIN for user $userId to default: $defaultPin<br>";
            } else {
                $errors[] = "Failed to update PIN for user $userId";
            }
        } else {
            // Insert new record
            $insertStmt = $conn->prepare("INSERT INTO customer_pins (user_id, transfer_pin, card_pin, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
            if ($insertStmt->execute([$userId, $hashedPin, $hashedPin])) {
                $updated++;
                echo "Created PIN for user $userId with default: $defaultPin<br>";
            } else {
                $errors[] = "Failed to create PIN for user $userId";
            }
        }
    }
    
    echo "<br><strong>Summary:</strong><br>";
    echo "Successfully updated PINs for $updated users<br>";
    
    if (!empty($errors)) {
        echo "<br><strong>Errors:</strong><br>";
        foreach ($errors as $error) {
            echo "$error<br>";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>