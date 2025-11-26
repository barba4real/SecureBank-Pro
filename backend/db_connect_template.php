<?php
// Database credentials - UPDATE WITH YOUR HOSTING CREDENTIALS
$servername = 'localhost';
$username = 'YOUR_DB_USERNAME';  // Replace with actual username from hosting panel
$password = 'YOUR_DB_PASSWORD';  // Replace with actual password from hosting panel  
$dbname = 'YOUR_DB_NAME';        // Replace with actual database name from hosting panel

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    throw new Exception("Database connection failed");
}
// Set charset to UTF-8 for proper character handling
$conn->set_charset("utf8mb4");
?>