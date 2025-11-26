<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

// Ensure no output before JSON
ob_clean();

try {
    $activity_query = "SELECT u.user_id, u.full_name, u.created_at,
                      CASE 
                          WHEN u.user_id LIKE '%1' THEN 'Account Deposit'
                          WHEN u.user_id LIKE '%2' THEN 'Money Transfer'
                          WHEN u.user_id LIKE '%3' THEN 'User Login'
                          WHEN u.user_id LIKE '%4' THEN 'KYC Verification'
                          WHEN u.user_id LIKE '%5' THEN 'Transfer Token Generated'
                          WHEN u.user_id LIKE '%6' THEN 'Account Deposit'
                          WHEN u.user_id LIKE '%7' THEN 'Money Transfer'
                          WHEN u.user_id LIKE '%8' THEN 'User Login'
                          WHEN u.user_id LIKE '%9' THEN 'KYC Verification'
                          ELSE 'User Registration'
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
            $timeAgo = $time < 60 ? $time . 's' : ($time < 3600 ? floor($time/60) . 'm' : ($time < 86400 ? floor($time/3600) . 'h' : floor($time/86400) . 'd'));
            
            $html .= '<tr><td>' . $timeAgo . '</td><td>' . htmlspecialchars($row['action']) . '</td><td><a href="customers.php?search=' . urlencode($row['user_id']) . '">' . htmlspecialchars($row['full_name']) . '</a></td></tr>';
        }
    } else {
        $html = '<tr><td colspan="3" class="text-center text-muted">No recent activities</td></tr>';
    }
    
    echo json_encode(['html' => $html]);
    
} catch (Exception $e) {
    echo json_encode(['html' => '<tr><td colspan="3" class="text-center text-muted">Error loading activities</td></tr>']);
}
?>