<?php
session_start();
require_once 'translations.php';
$user_id = $_GET['id'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitud Exitosa - SecureBank</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .success-container { background: rgba(255,255,255,0.95); border-radius: 20px; padding: 50px; margin: 100px auto; max-width: 600px; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <div class="success-container">
            <div class="text-success mb-4">
                <i class="bi bi-check-circle" style="font-size: 4rem;"></i>
            </div>
            <h2 class="text-success mb-4">¡Solicitud Enviada Exitosamente!</h2>
            <p class="lead mb-4">Su solicitud de cuenta personal ha sido recibida y está siendo procesada.</p>
            
            <?php if ($user_id): ?>
            <div class="alert alert-info">
                <strong>ID de Usuario:</strong> <?= htmlspecialchars($user_id) ?><br>
                <small>Guarde este ID para futuras referencias</small>
            </div>
            <?php endif; ?>
            
            <p class="mb-4">Recibirá una confirmación por correo electrónico dentro de las próximas 24 horas.</p>
            
            <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                <a href="../../es/index.html" class="btn btn-primary">Volver al Inicio</a>
                <a href="login.php" class="btn btn-outline-primary">Iniciar Sesión</a>
            </div>
        </div>
    </div>
</body>
</html>