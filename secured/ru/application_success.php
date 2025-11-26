<?php
session_start();
if (!isset($_SESSION['application_success']) || !$_SESSION['application_success']) {
    header('Location: account_types.php');
    exit;
}
unset($_SESSION['application_success'], $_SESSION['application_id']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Заявка отправлена - SecureBank</title>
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
                    <h3>Заявка успешно отправлена</h3>
                    <p>Ваша заявка получена</p>
                </div>
                <div class="p-4 text-center">
                    <p>Ваша заявка на открытие счета получена и находится на рассмотрении. Мы свяжемся с вами в течение 2-3 рабочих дней.</p>
                    <div class="mt-4">
                        <a href="../../index.html" class="btn btn-continue me-2">Вернуться на главную</a>
                        <a href="login.php" class="btn btn-outline-primary">Войти</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>