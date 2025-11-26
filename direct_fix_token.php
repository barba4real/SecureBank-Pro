<?php
require_once 'backend/db_connect.php';

$token = 'TKN38923E14';

// Direct SQL update
$sql = "UPDATE transfer_tokens SET status = 'pending' WHERE token = '$token'";
$result = $conn->query($sql);

if ($result) {
    echo "Update executed successfully<br>";
    echo "Affected rows: " . $conn->affected_rows . "<br>";
} else {
    echo "Update failed: " . $conn->error . "<br>";
}

// Check the result
$check_sql = "SELECT token, status FROM transfer_tokens WHERE token = '$token'";
$check_result = $conn->query($check_sql);

if ($check_result && $check_result->num_rows > 0) {
    $row = $check_result->fetch_assoc();
    echo "Token: " . $row['token'] . "<br>";
    echo "Status: '" . $row['status'] . "'<br>";
} else {
    echo "Token not found<br>";
}
?>