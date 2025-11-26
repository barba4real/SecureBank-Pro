<?php
$servername = 'localhost';
$username = 'root';
$password = '';

try {
    $conn = new mysqli($servername, $username, $password);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $sql = "CREATE DATABASE IF NOT EXISTS eurosbanks_new";
    if ($conn->query($sql) === TRUE) {
        echo "Database 'eurosbanks_new' created successfully!<br>";
        echo '<a href="en/login.php">Go to Console Login</a>';
    } else {
        echo "Error creating database: " . $conn->error;
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>