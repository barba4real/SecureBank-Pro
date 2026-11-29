<?php
// Version FR - approbations en attente
session_start();
require_once 'auth.php';
header('Content-Type: application/json');
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

$servername = "localhost"; $username = "dave_eurosbnksuser"; $password = "EurosBnksVPS2026"; $dbname = "dave_eurosbnks";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) throw new Exception('Connexion échouée');

    $results = [
        'kyc_pending' => 0,
        'loan_pending' => 0,
        'documents_pending' => 0,
        'token_pending' => 0
    ];

    $q1 = $conn->query("SELECT COUNT(*) c FROM user_kyc_profiles WHERE status='pending_review'");
    if ($q1) $results['kyc_pending'] = (int)$q1->fetch_assoc()['c'];

    $q2 = $conn->query("SELECT COUNT(*) c FROM loan_applications WHERE status='pending'");
    if ($q2) $results['loan_pending'] = (int)$q2->fetch_assoc()['c'];

    $q3 = $conn->query("SELECT COUNT(*) c FROM user_documents WHERE status='pending'");
    if ($q3) $results['documents_pending'] = (int)$q3->fetch_assoc()['c'];

    $q4 = $conn->query("SELECT COUNT(*) c FROM transfer_logs WHERE status='pending'");
    if ($q4) $results['token_pending'] = (int)$q4->fetch_assoc()['c'];

    echo json_encode(['success' => true, 'data' => $results]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    if (isset($conn)) $conn->close();
}
