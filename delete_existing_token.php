<?php
require_once 'backend/db_connect.php';

$token = 'TKN6A7F6F9D';

$stmt = $conn->prepare("DELETE FROM transfer_tokens WHERE token = ?");
$stmt->bind_param('s', $token);
$stmt->execute();

echo "Deleted token: $token<br>";
echo "Affected rows: " . $stmt->affected_rows;
?>