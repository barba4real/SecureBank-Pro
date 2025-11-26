<?php
// Lists users missing mobile_number for audit/completion
if (PHP_SAPI !== 'cli') {
    echo "Run this script from the command line.\n";
    exit(1);
}
require_once __DIR__ . '/../backend/db_connect.php';

$sql = "SELECT user_id, full_name, email FROM users WHERE (mobile_number IS NULL OR mobile_number = '') ORDER BY user_id";
$result = $conn->query($sql);

if (!$result) {
    fwrite(STDERR, "Query failed: " . $conn->error . "\n");
    exit(1);
}

if ($result->num_rows === 0) {
    echo "All users have a mobile_number populated.\n";
    exit(0);
}

echo "Users missing mobile_number:" . PHP_EOL;
while ($row = $result->fetch_assoc()) {
    echo $row['user_id'] . "\t" . $row['full_name'] . "\t" . $row['email'] . PHP_EOL;
}
