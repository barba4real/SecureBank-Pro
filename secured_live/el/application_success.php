<?php
session_start();
if (!isset($_SESSION['application_success']) || !$_SESSION['application_success']) {
    header('Location: account_types.php');
    exit;
}
unset($_SESSION['application_success'], $_SESSION['application_id']);
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Αίτηση υποβλήθηκε - SecureBank</title>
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
                    <h3>Η αίτηση υποβλήθηκε επιτυχώς</h3>
                    <p>Η αίτησή σας έχει ληφθεί</p>
                </div>
                <div class="p-4 text-center">
                    <p>Η αίτησή σας για άνοιγμα λογαριασμού έχει ληφθεί και βρίσκεται υπό εξέταση. Θα επικοινωνήσουμε μαζί σας εντός 2-3 εργάσιμων ημερών.</p>
                    <div class="mt-4">
                        <a href="../../index.html" class="btn btn-continue me-2">Επιστροφή στην αρχική</a>
                        <a href="login.php" class="btn btn-outline-primary">Σύνδεση</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>