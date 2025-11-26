<?php
$servername = 'localhost';
$username = 'root';
$password = '';
$dbname = 'u835987194_db';

try {
    $conn = new mysqli($servername, $username, $password);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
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