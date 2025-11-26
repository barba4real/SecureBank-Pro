<?php
require_once 'backend/db_connect.php';

// Fix first_login flag for all users
$stmt = $conn->prepare("UPDATE customer_pins SET first_login = 0");
$stmt->execute();

$affected = $conn->affected_rows;
echo "Fixed first_login flag for $affected users.<br>";
echo "All PINs should now work without requiring a PIN change.";
?>