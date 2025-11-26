<?php
// Card access control functions for individual customer permissions
require_once 'db_connect.php';

/**
 * Check if a user has card management access
 */
function hasCardManagementAccess($user_id) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("SELECT card_management_enabled FROM account_permissions WHERE user_id = ? LIMIT 1");
        $stmt->bind_param('s', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            return (bool)$row['card_management_enabled'];
        }
        
        // Default to enabled if no record exists
        return true;
        
    } catch (Exception $e) {
        error_log("Card access check failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Update card management access for a user
 */
function updateCardManagementAccess($user_id, $enabled, $admin_username = 'admin') {
    global $conn;
    
    try {
        $stmt = $conn->prepare("INSERT INTO account_permissions (user_id, card_management_enabled, updated_by) 
                               VALUES (?, ?, ?) 
                               ON DUPLICATE KEY UPDATE 
                               card_management_enabled = VALUES(card_management_enabled), 
                               updated_by = VALUES(updated_by),
                               updated_at = CURRENT_TIMESTAMP");
        
        $enabled_int = $enabled ? 1 : 0;
        $stmt->bind_param('sis', $user_id, $enabled_int, $admin_username);
        
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Card access update failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all users with their card management permissions
 */
function getUsersWithCardPermissions($search = '', $limit = 50, $offset = 0) {
    global $conn;
    
    try {
        $where_clause = '';
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $where_clause = "WHERE u.user_id LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?";
            $search_term = '%' . $search . '%';
            $params = [$search_term, $search_term, $search_term];
            $types = 'sss';
        }
        
        $sql = "SELECT u.user_id, u.full_name, u.email, u.date_joined,
                       COALESCE(ap.card_management_enabled, 1) as card_management_enabled,
                       ap.updated_by, ap.updated_at,
                       a.account_number, a.status as account_status
                FROM users u
                LEFT JOIN account_permissions ap ON u.user_id = ap.user_id
                LEFT JOIN accounts a ON u.account_id = a.account_id
                $where_clause
                ORDER BY u.date_joined DESC
                LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        $stmt = $conn->prepare($sql);
        if (!empty($types)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
    } catch (Exception $e) {
        error_log("Get users with permissions failed: " . $e->getMessage());
        return [];
    }
}

/**
 * Get count of users for pagination
 */
function getUsersWithCardPermissionsCount($search = '') {
    global $conn;
    
    try {
        $where_clause = '';
        $params = [];
        $types = '';
        
        if (!empty($search)) {
            $where_clause = "WHERE u.user_id LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?";
            $search_term = '%' . $search . '%';
            $params = [$search_term, $search_term, $search_term];
            $types = 'sss';
        }
        
        $sql = "SELECT COUNT(*) as total
                FROM users u
                LEFT JOIN account_permissions ap ON u.user_id = ap.user_id
                $where_clause";
        
        $stmt = $conn->prepare($sql);
        if (!empty($types)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['total'];
        
    } catch (Exception $e) {
        error_log("Get users count failed: " . $e->getMessage());
        return 0;
    }
}
?>