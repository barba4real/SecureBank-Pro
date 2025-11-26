<?php
require_once 'backend/db_connect.php';

$token = 'TKN38923E14';

$result = $conn->query("UPDATE transfer_tokens SET status = 'active' WHERE token = '$token'");

if ($result) {
    echo "Update executed successfully<br>";
    echo "Affected rows: " . $conn->affected_rows . "<br>";
} else {
    echo "Update failed: " . $conn->error . "<br>";
}

// Check the result
$check_result = $conn->query("SELECT token, status FROM transfer_tokens WHERE token = '$token'");
$row = $check_result->fetch_assoc();
echo "Token: " . $row['token'] . "<br>";
echo "Status: '" . $row['status'] . "'<br>";
?>