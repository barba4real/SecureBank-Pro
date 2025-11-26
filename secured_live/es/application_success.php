<?php
session_start();
if (!isset($_SESSION['application_success']) || !$_SESSION['application_success']) {
    header('Location: account_types.php');
    exit;
}
unset($_SESSION['application_success'], $_SESSION['application_id']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitud enviada - SecureBank</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/questionnaire.css">
    <link rel="stylesheet" href="../css/mobile-responsive.css">
</head>
<body>
    <div class="questionnaire-container">
        <div class="container" style="max-width: 600px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-check-circle fa-3x mb-3"></i>
                    <h3>Solicitud enviada exitosamente</h3>
                    <p>Su solicitud ha sido recibida</p>
                </div>
                <div class="p-4 text-center">
                    <p>Su solicitud de apertura de cuenta ha sido recibida y está siendo revisada. Nos pondremos en contacto con usted en 2-3 días hábiles.</p>
                    <div class="mt-4">
                        <a href="../../index.html" class="btn btn-continue me-2">Volver al inicio</a>
                        <a href="login.php" class="btn btn-outline-primary">Iniciar sesión</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>