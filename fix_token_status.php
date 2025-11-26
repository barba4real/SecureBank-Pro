<?php
require_once 'backend/db_connect.php';

echo "<h2>Fix Token Status</h2>";

// Update empty status to 'pending'
$stmt = $conn->prepare("UPDATE transfer_tokens SET status = 'pending' WHERE status = '' OR status IS NULL");
$result = $stmt->execute();

if ($result) {
    echo "<p style='color: green;'>SUCCESS: Updated " . $stmt->affected_rows . " tokens to 'pending' status</p>";
} else {
    echo "<p style='color: red;'>ERROR: " . $stmt->error . "</p>";
}

// Show current tokens
echo "<h3>Current Tokens:</h3>";
$result = $conn->query("SELECT token, user_id, beneficiary_name, status, verification_stage, target_stage, created_at FROM transfer_tokens ORDER BY created_at DESC LIMIT 10");

if ($result && $result->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr><th>Token</th><th>User</th><th>Beneficiary</th><th>Status</th><th>Stage</th><th>Target</th><th>Created</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['token'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['beneficiary_name'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>" . $row['verification_stage'] . "</td>";
        echo "<td>" . $row['target_stage'] . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No tokens found</p>";
}
?>