<?php
session_start();
require_once 'backend/db_connect.php';

function getCustomerId() {
    return $_SESSION['customer_id'] ?? null;
}

// Check if user is logged in
if (!isset($_SESSION['customer_logged_in']) || !$_SESSION['customer_logged_in']) {
    echo "❌ Not logged in. Please login first.";
    exit;
}

$customer_id = getCustomerId();
echo "<h2>Your PIN Information</h2>";
echo "Your User ID: <strong>$customer_id</strong><br>";

// Calculate expected PIN
$numericChars = preg_replace('/[^0-9]/', '', $customer_id);
$expectedPin = str_pad(substr($numericChars, -4), 4, '0', STR_PAD_LEFT);

echo "Your Default PIN: <strong style='font-size: 24px; color: red;'>$expectedPin</strong><br>";

// Check PIN status
$stmt = $conn->prepare("SELECT first_login, pin_attempts, pin_locked_until FROM customer_pins WHERE user_id = ?");
$stmt->execute([$customer_id]);
$result = $stmt->get_result()->fetch_assoc();

if ($result) {
    echo "<h3>PIN Status:</h3>";
    echo "First Login Required: " . ($result['first_login'] ? '❌ YES' : '✅ NO') . "<br>";
    echo "Failed Attempts: {$result['pin_attempts']}<br>";
    echo "Locked Until: " . ($result['pin_locked_until'] ?? '✅ Not locked') . "<br>";
    
    if ($result['first_login']) {
        echo "<br><strong style='color: red;'>⚠️ Your account requires a PIN change before use!</strong><br>";
        echo "<form method='POST'>";
        echo "<button type='submit' name='fix_first_login'>Allow PIN Usage Without Change</button>";
        echo "</form>";
    }
    
    if ($result['pin_attempts'] > 0) {
        echo "<br><form method='POST'>";
        echo "<button type='submit' name='reset_attempts'>Reset Failed Attempts</button>";
        echo "</form>";
    }
} else {
    echo "❌ No PIN record found for your account<br>";
}

// Handle fixes
if ($_POST) {
    if (isset($_POST['fix_first_login'])) {
        $conn->prepare("UPDATE customer_pins SET first_login = 0 WHERE user_id = ?")->execute([$customer_id]);
        echo "<br>✅ Fixed! You can now use your PIN without changing it.";
        echo "<script>setTimeout(() => location.reload(), 1000);</script>";
    }
    
    if (isset($_POST['reset_attempts'])) {
        $conn->prepare("UPDATE customer_pins SET pin_attempts = 0, pin_locked_until = NULL WHERE user_id = ?")->execute([$customer_id]);
        echo "<br>✅ Reset failed attempts and unlocked account.";
        echo "<script>setTimeout(() => location.reload(), 1000);</script>";
    }
}
?>