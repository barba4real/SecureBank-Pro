<?php
require_once 'backend/db_connect.php';

$tables = ['customer_pins', 'user_pins', 'pin_access_log', 'pin_change_requests'];

foreach ($tables as $table) {
    echo "<h2>$table</h2>";
    
    // Get table structure
    $result = $conn->query("DESCRIBE $table");
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Purpose</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>";
        
        // Explain purpose based on field name
        switch ($row['Field']) {
            case 'user_id': echo "Links to users table"; break;
            case 'transfer_pin': echo "Hashed PIN for transfers"; break;
            case 'card_pin': echo "Hashed PIN for card operations"; break;
            case 'pin_hash': echo "Generic hashed PIN"; break;
            case 'pin_attempts': echo "Failed attempt counter"; break;
            case 'pin_locked_until': echo "Lockout expiry time"; break;
            case 'first_login': echo "Requires PIN change flag"; break;
            case 'pin_type': echo "Transfer or card PIN type"; break;
            case 'action': echo "Success/failed/locked status"; break;
            case 'ip_address': echo "Client IP for security"; break;
            case 'token': echo "Unique change request ID"; break;
            case 'status': echo "Request status"; break;
            case 'expires_at': echo "Token expiry time"; break;
            case 'completed_at': echo "When change was completed"; break;
            default: echo "Standard field"; break;
        }
        echo "</td></tr>";
    }
    echo "</table>";
    
    // Get record count
    $count = $conn->query("SELECT COUNT(*) as count FROM $table")->fetch_assoc()['count'];
    echo "<p><strong>Records:</strong> $count</p>";
}
?>