<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Simple database connection
$servername = 'localhost';
$username = 'dave_eurosbnksuser';
$password = 'EurosBnksVPS2026';
$dbname = 'dave_eurosbnks';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$input = file_get_contents('php://input');
if ($input === false) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}

$data = json_decode($input, true);
if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit;
}

if (empty($data['username']) || empty($data['password']) || empty($data['twoFactorCode'])) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

$username = $data['username'];
$password = $data['password'];
$twoFactorCode = $data['twoFactorCode'];

// Simple hardcoded authentication for demo
if (($username === 'superadmin' && $password === 'super123' && $twoFactorCode === '123456') ||
    ($username === 'admin' && $password === 'admin123' && $twoFactorCode === '123456')) {
    
    $role = ($username === 'superadmin') ? 'super_admin' : 'admin';
    
    $_SESSION['admin_id'] = ($username === 'superadmin') ? 1 : 2;
    $_SESSION['admin_username'] = $username;
    $_SESSION['admin_role'] = $role;
    $_SESSION['admin_logged_in'] = true;
    
    echo json_encode([
        'success' => true,
        'admin' => [
            'id' => $_SESSION['admin_id'],
            'username' => $username,
            'email' => $username . '@eurosbnks.com',
            'role' => $role
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
}

$conn->close();
?>