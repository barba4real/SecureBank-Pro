<?php
require_once 'db_connect.php';

function logActivity($user_id, $username, $action, $description = null, $amount = null) {
    global $conn;
    
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    
    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, username, action, description, amount, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssds", $user_id, $username, $action, $description, $amount, $ip_address);
    
    return $stmt->execute();
}

function logTransferAlert($user_id, $username, $recipient, $amount, $token_required = true) {
    $action = $token_required ? 'Transfer Token Required' : 'Transfer Initiated';
    $description = "Transfer to {$recipient} - Amount: €{$amount}";
    return logActivity($user_id, $username, $action, $description, $amount);
}

// Auto-log some sample activities for demonstration
function generateSampleActivities() {
    global $conn;
    
    // Check if we have recent activities (last 5 minutes)
    $recent_check = $conn->query("SELECT COUNT(*) as count FROM activity_log WHERE created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    $recent_count = $recent_check->fetch_assoc()['count'];
    
    if ($recent_count < 3) {
        // Get random users for sample activities
        $users_result = $conn->query("SELECT user_id, full_name FROM users ORDER BY RAND() LIMIT 5");
        $users = [];
        while ($user = $users_result->fetch_assoc()) {
            $users[] = $user;
        }
        
        if (!empty($users)) {
            $activities = [
                ['action' => 'Account Login', 'amount' => null],
                ['action' => 'Deposit', 'amount' => rand(100, 5000)],
                ['action' => 'Transfer Token Required', 'amount' => rand(50, 2000)],
                ['action' => 'Transfer Initiated', 'amount' => rand(50, 2000)],
                ['action' => 'Password Changed', 'amount' => null],
                ['action' => 'KYC Submitted', 'amount' => null],
                ['action' => 'Document Uploaded', 'amount' => null]
            ];
            
            // Add 2-3 random activities
            for ($i = 0; $i < rand(2, 3); $i++) {
                $user = $users[array_rand($users)];
                $activity = $activities[array_rand($activities)];
                
                logActivity(
                    $user['user_id'], 
                    $user['full_name'],
                    $activity['action'],
                    null,
                    $activity['amount']
                );
            }
        }
    }
}

// Call this function when dashboard loads
generateSampleActivities();
?>