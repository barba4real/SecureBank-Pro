<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

$doc_id = $_GET['id'] ?? '';
$action = $_GET['action'] ?? '';

if (!empty($doc_id) && !empty($action)) {
    try {
        $doc_id = $conn->real_escape_string($doc_id);
        
        if ($action === 'verify') {
            $conn->query("UPDATE user_documents SET verification_status = 'verified' WHERE document_id = '$doc_id'");
            header('HTTP/1.1 200 OK');
            echo 'success';
        } elseif ($action === 'reject') {
            $conn->query("UPDATE user_documents SET verification_status = 'rejected' WHERE document_id = '$doc_id'");
            header('HTTP/1.1 200 OK');
            echo 'success';
        }
        exit;
    } catch (Exception $e) {
        header('HTTP/1.1 500 Internal Server Error');
        echo 'erreur: ' . $e->getMessage();
        exit;
    }
}

// Get document details
try {
    $result = $conn->query("SELECT * FROM user_documents WHERE document_id = '$doc_id'");
    $document = $result->fetch_assoc();
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Vérification de Pièce Justificative - Console EurosBanks</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body style="font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh;">
    <div class="container mt-4">
        <h2><i class="fas fa-file-check me-2"></i>Vérification de Pièce Justificative</h2>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($document): ?>
            <div class="card" style="border: none; border-radius: 25px; background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(20px); box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);">
                <div class="card-header" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-bottom: 1px solid rgba(255, 255, 255, 0.18); font-weight: 600; color: #2d3748; border-radius: 25px 25px 0 0 !important;">
                    <i class="fas fa-file-check me-2"></i>Détails de la Pièce Justificative
                </div>
                <div class="card-body" style="padding: 2rem;">
                    <h5><?php 
                        $type_translations = [
                            'passport' => 'Passeport',
                            'drivers_license' => 'Permis de Conduire',
                            'national_id' => 'Carte d\'Identité',
                            'proof_of_address' => 'Justificatif de Domicile',
                            'bank_statement' => 'Relevé Bancaire',
                            'utility_bill' => 'Facture Services',
                            'income_proof' => 'Justificatif de Revenus'
                        ];
                        echo $type_translations[$document['document_type']] ?? ucfirst($document['document_type']);
                    ?></h5>
                    <p><strong>Fichier :</strong> <?= htmlspecialchars($document['file_name']) ?></p>
                    <p><strong>Statut :</strong> <?php 
                        $status_translations = [
                            'pending' => 'En Attente d\'Examen',
                            'verified' => 'Vérifié et Validé',
                            'rejected' => 'Rejeté'
                        ];
                        echo $status_translations[$document['verification_status']] ?? ucfirst($document['verification_status']);
                    ?></p>
                    
                    <div class="mt-3">
                        <a href="verify_document.php?id=<?= $doc_id ?>&action=verify" class="btn btn-success" onclick="return confirm('Confirmer la validation de cette pièce justificative ?')">
                            <i class="fas fa-check me-1"></i>Valider le Document
                        </a>
                        <a href="verify_document.php?id=<?= $doc_id ?>&action=reject" class="btn btn-danger" onclick="return confirm('Confirmer le rejet de cette pièce justificative ?')">
                            <i class="fas fa-times me-1"></i>Rejeter le Document
                        </a>
                        <a href="document_management.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Retour à la Gestion
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
