<?php
$servername = 'localhost';
$username = 'root';
$password = '';
$dbname = 'u835987194_db';

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Get all tables
    $result = $conn->query("SHOW TABLES");
    $tables = [];
    while ($row = $result->fetch_array()) {
        $tables[] = $row[0];
    }
    
    // Drop all tables first
    foreach ($tables as $table) {
        $conn->query("DROP TABLE IF EXISTS `$table`");
        echo "<p>Dropped table: $table</p>";
    }
    
    // Now drop database
    $conn->close();
    $conn = new mysqli($servername, $username, $password);
    
    $sql = "DROP DATABASE IF EXISTS `$dbname`";
    if ($conn->query($sql)) {
        echo "<h2 style='color: green;'>✓ Database '$dbname' deleted successfully!</h2>";
        echo "<p><a href='setup_database.php'>Recreate Database</a></p>";
    } else {
        throw new Exception("Error deleting database: " . $conn->error);
    }
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>Error: " . $e->getMessage() . "</h2>";
}
?>