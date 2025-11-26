<?php
require_once 'db_connect.php';

// Find users without profiles
$stmt = $conn->query("SELECT u.user_id FROM users u LEFT JOIN user_profiles up ON u.user_id = up.user_id WHERE up.user_id IS NULL");
$users_without_profiles = $stmt->fetch_all(MYSQLI_ASSOC);

foreach ($users_without_profiles as $user) {
    $user_id = $user['user_id'];
    
    // Create basic profile
    $stmt = $conn->prepare("INSERT INTO user_profiles (user_id, created_at) VALUES (?, NOW())");
    $stmt->bind_param('s', $user_id);
    $stmt->execute();
    
    echo "Created profile for user: $user_id\n";
}

echo "Fixed " . count($users_without_profiles) . " existing customers\n";
?>