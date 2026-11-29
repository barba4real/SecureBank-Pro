<?php
/**
 * Point d'API pour compléter un virement à partir des journaux
 */
session_start();
require_once 'auth.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $log_id = $input['log_id'] ?? '';
    
    if (empty($log_id)) {
        throw new Exception("Identifiant de journal requis");
    }

    $servername = "localhost";
    $username = "dave_eurosbnksuser"; 
    $password = "EurosBnksVPS2026";
    $dbname = "dave_eurosbnks";

    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connexion base échouée: " . $conn->connect_error);
    }

    $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 
                  $_SERVER['HTTP_X_REAL_IP'] ?? 
                  $_SERVER['REMOTE_ADDR'] ?? 
                  'Inconnu';
    
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Inconnu';
    
    $stmt = $conn->prepare("SELECT tl.*, u.full_name, u.email 
                           FROM transfer_logs tl 
                           LEFT JOIN users u ON tl.user_id = u.user_id 
                           WHERE tl.id = ?");
    $stmt->bind_param("i", $log_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if (!$result || $result->num_rows === 0) {
        throw new Exception("Journal de virement introuvable");
    }
    
    $log = $result->fetch_assoc();
    
    if ($log['status'] === 'completed') {
        throw new Exception("Virement déjà complété");
    }
    
    if (!in_array($log['status'], ['pending', 'failed'])) {
        throw new Exception("Seuls les virements en attente ou échoués peuvent être complétés");
    }
    
    $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45)");
    $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS user_agent TEXT");
    $conn->query("ALTER TABLE transfer_logs ADD COLUMN IF NOT EXISTS admin_notes TEXT");
    
    $admin_notes = "Complété manuellement par admin: " . ($_SESSION['admin_username'] ?? 'Inconnu') . " | IP: " . $ip_address;
    
    $stmt = $conn->prepare("UPDATE transfer_logs SET 
                           status = 'completed',
                           completed_at = NOW(),
                           updated_at = NOW(),
                           ip_address = ?,
                           user_agent = ?,
                           admin_notes = CONCAT(COALESCE(admin_notes, ''), ?)
                           WHERE id = ?");
                            
    $note_addition = "\n[" . date('Y-m-d H:i:s') . "] " . $admin_notes;
    $stmt->bind_param("sssi", $ip_address, $user_agent, $note_addition, $log_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Échec de la mise à jour du virement");
    }
    
    if (!empty($log['transaction_id'])) {
        $stmt = $conn->prepare("UPDATE transactions SET 
                               status = 'completed',
                               updated_at = NOW()
                               WHERE transaction_id = ?");
        $stmt->bind_param("s", $log['transaction_id']);
        $stmt->execute();
    }
    
    if (!empty($log['email'])) {
        $subject = "Virement complété avec succès";
        $message = "Cher/Chère " . ($log['full_name'] ?? 'Client') . ",\n\n";
        $message .= "Votre virement a été complété avec succès.\n\n";
        $message .= "Détails:\n";
        $message .= "- ID Transaction: " . ($log['transaction_id'] ?? 'N/A') . "\n";
        $message .= "- Montant: €" . number_format($log['amount'], 2) . "\n";
        $message .= "- Bénéficiaire: " . ($log['beneficiary_name'] ?? 'N/A') . "\n";
        $message .= "- Référence: " . ($log['reference'] ?? 'N/A') . "\n";
        $message .= "- Date completion: " . date('Y-m-d H:i:s') . "\n\n";
        $message .= "Merci d'utiliser nos services.\n\n";
        $message .= "Cordialement,\nÉquipe EurosBank";
        @mail($log['email'], $subject, $message, "From: noreply@eurosbank.com");
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Virement complété avec succès',
        'log_id' => $log_id,
        'transaction_id' => $log['transaction_id'],
        'amount' => number_format($log['amount'], 2),
        'notification_sent' => !empty($log['email'])
    ]);

} catch (Exception $e) {
    error_log("Erreur completion virement: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>
