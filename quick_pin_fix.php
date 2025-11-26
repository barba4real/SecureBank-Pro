<?php
require_once 'backend/db_connect.php';

// Quick fix for all users - no login required
echo "<h2>Quick PIN Fix</h2>";

// Fix first_login flag for all users
$stmt = $conn->prepare("UPDATE customer_pins SET first_login = 0, pin_attempts = 0, pin_locked_until = NULL");
$stmt->execute();
$affected = $conn->affected_rows;

echo "✅ Fixed PIN issues for $affected users<br>";
echo "✅ Removed first_login requirement<br>";
echo "✅ Reset all failed attempts<br>";
echo "✅ Unlocked all accounts<br><br>";

echo "<strong>All PINs should now work with their default values!</strong><br><br>";

// Show all user PINs
echo "<h3>User PIN Reference:</h3>";
$result = $conn->query("SELECT user_id FROM users ORDER BY user_id");
echo "<table border='1'><tr><th>User ID</th><th>Default PIN</th></tr>";

while ($row = $result->fetch_assoc()) {
    $userId = $row['user_id'];
    $numericChars = preg_replace('/[^0-9]/', '', $userId);
    $defaultPin = str_pad(substr($numericChars, -4), 4, '0', STR_PAD_LEFT);
    echo "<tr><td>$userId</td><td><strong>$defaultPin</strong></td></tr>";
}
echo "</table>";
?>