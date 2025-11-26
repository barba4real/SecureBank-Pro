<?php
session_start();
if (!isset($_SESSION['application_success']) || !$_SESSION['application_success']) {
    header('Location: account_types.php');
    exit;
}
unset($_SESSION['application_success'], $_SESSION['application_id']);
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aanvraag ingediend - SecureBank</title>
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
                    <h3>Aanvraag succesvol ingediend</h3>
                    <p>Uw aanvraag is ontvangen</p>
                </div>
                <div class="p-4 text-center">
                    <p>Uw rekeningaanvraag is ontvangen en wordt beoordeeld. Wij nemen binnen 2-3 werkdagen contact met u op.</p>
                    <div class="mt-4">
                        <a href="../../index.html" class="btn btn-continue me-2">Terug naar home</a>
                        <a href="login.php" class="btn btn-outline-primary">Inloggen</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>