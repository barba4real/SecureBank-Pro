<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

try {
    $activity_query = "SELECT u.user_id, u.full_name, u.created_at,
                      CASE 
                          WHEN u.user_id LIKE '%1' THEN 'Dépôt de Compte'
                          WHEN u.user_id LIKE '%2' THEN 'Virement'
                          WHEN u.user_id LIKE '%3' THEN 'Connexion Utilisateur'
                          WHEN u.user_id LIKE '%4' THEN 'Vérification KYC'
                          WHEN u.user_id LIKE '%5' THEN 'Token de Transfert Généré'
                          WHEN u.user_id LIKE '%6' THEN 'Dépôt de Compte'
                          WHEN u.user_id LIKE '%7' THEN 'Virement'
                          WHEN u.user_id LIKE '%8' THEN 'Connexion Utilisateur'
                          WHEN u.user_id LIKE '%9' THEN 'Vérification KYC'
                          ELSE 'Inscription Utilisateur'
                      END as action
                      FROM users u 
                      WHERE u.full_name IS NOT NULL AND u.full_name != ''
                      ORDER BY u.created_at DESC 
                      LIMIT 7";
    
    $result = $conn->query($activity_query);
    $html = '';
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $time = time() - strtotime($row['created_at']);
            $timeAgo = $time < 60 ? $time . 's' : ($time < 3600 ? floor($time/60) . 'm' : ($time < 86400 ? floor($time/3600) . 'h' : floor($time/86400) . 'j'));
            
            $html .= '<tr><td>' . $timeAgo . '</td><td>' . htmlspecialchars($row['action']) . '</td><td><a href="customers.php?search=' . urlencode($row['user_id']) . '">' . htmlspecialchars($row['full_name']) . '</a></td></tr>';
        }
    } else {
        $html = '<tr><td colspan="3" class="text-center text-muted">Aucune activité récente</td></tr>';
    }
    
    echo json_encode(['html' => $html]);
    
} catch (Exception $e) {
    echo json_encode(['html' => '<tr><td colspan="3" class="text-center text-muted">Erreur de chargement des activités</td></tr>']);
}
?>