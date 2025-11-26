<?php
session_start();
require_once '../../backend/db_connect.php';
require_once 'auth.php';

checkCustomerAuth();
$customer_id = getCustomerId();

// Reset PIN to default and set first_login = TRUE
$numeric_only = preg_replace('/[^0-9]/', '', $customer_id);
$default_pin = str_pad(substr($numeric_only, -4), 4, '0', STR_PAD_LEFT);
$hashed_pin = password_hash($default_pin, PASSWORD_DEFAULT);

$conn->query("UPDATE customer_pins SET transfer_pin = '$hashed_pin', first_login = TRUE WHERE user_id = '$customer_id'");

echo "PIN reset to default: $default_pin<br>";
echo "<a href='dashboard.php'>Back to Dashboard</a>";
?>