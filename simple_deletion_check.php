<?php
require_once 'backend/db_connect.php';

echo "<h2>Customer Deletion Analysis</h2>";

// Check tables with user_id columns using information schema
$query = "
    SELECT TABLE_NAME 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND COLUMN_NAME = 'user_id'
    AND TABLE_NAME NOT LIKE '%view%'
    ORDER BY TABLE_NAME
";

$result = $conn->query($query);
$tables = [];

echo "<h3>Tables with user_id column:</h3><ul>";
while ($row = $result->fetch_assoc()) {
    $tables[] = $row['TABLE_NAME'];
    echo "<li>" . $row['TABLE_NAME'] . "</li>";
}
echo "</ul>";

// Test with a sample user
$sampleQuery = "SELECT user_id FROM users LIMIT 1";
$sampleResult = $conn->query($sampleQuery);
$sampleUser = $sampleResult->fetch_assoc()['user_id'] ?? null;

if ($sampleUser) {
    echo "<h3>Record count for sample user ($sampleUser):</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Table</th><th>Records</th></tr>";
    
    foreach ($tables as $table) {
        try {
            $countQuery = "SELECT COUNT(*) as count FROM `$table` WHERE user_id = ?";
            $stmt = $conn->prepare($countQuery);
            $stmt->execute([$sampleUser]);
            $count = $stmt->get_result()->fetch_assoc()['count'];
            
            $style = $count > 0 ? 'background-color: #ffebee;' : '';
            echo "<tr style='$style'><td>$table</td><td>$count</td></tr>";
        } catch (Exception $e) {
            echo "<tr><td>$table</td><td>Error: " . $e->getMessage() . "</td></tr>";
        }
    }
    echo "</table>";
}

echo "<h3>Current Status:</h3>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px;'>";
echo "<strong>❌ NO CASCADE DELETION IMPLEMENTED</strong><br>";
echo "The admin console currently has NO customer deletion functionality.<br>";
echo "If a customer record is manually deleted from the database, it will leave orphaned records in related tables.";
echo "</div>";

echo "<h3>Tables that would need cleanup on customer deletion:</h3>";
echo "<ol>";
foreach ($tables as $table) {
    echo "<li>$table</li>";
}
echo "</ol>";
?>