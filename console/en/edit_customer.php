<?php
require_once 'auth.php';
checkAuth();
$user_id = $_GET['id'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Customer - EurosBanks Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h2>Edit Customer</h2>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            Customer editing system is under development.
            <br><strong>Customer ID:</strong> <?= htmlspecialchars($user_id) ?>
        </div>
        <a href="customers.php" class="btn btn-primary">Back to Customers</a>
    </div>
</body>
</html>
