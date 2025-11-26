<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_token_stats':
            $stats = [
                'tokens_today' => 0,
                'tokens_used' => 0,
                'communications_sent' => 0,
                'pending_communications' => 0
            ];
            
            if (isset($conn) && $conn) {
                try {
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM transfer_logs WHERE transfer_token IS NOT NULL");
                    if ($stmt && $stmt->execute()) {
                        $result = $stmt->get_result();
                        $stats['tokens_today'] = $result->fetch_assoc()['count'] ?? 0;
                    }
                    
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM transfer_logs WHERE status IN ('completed', 'used')");
                    if ($stmt && $stmt->execute()) {
                        $result = $stmt->get_result();
                        $stats['tokens_used'] = $result->fetch_assoc()['count'] ?? 0;
                    }
                } catch (Exception $e) {
                    // Continue with default values if database queries fail
                    error_log('Token stats query failed: ' . $e->getMessage());
                }
            }
            
            echo json_encode(['success' => true, 'stats' => $stats]);
            break;
            
        case 'get_token_logs':
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $offset = ($page - 1) * $limit;
            
            $logs = [];
            $total = 0;
            
            if (isset($conn) && $conn) {
                try {
                    // Check if transfer_logs table exists
                    $table_check = $conn->query("SHOW TABLES LIKE 'transfer_logs'");
                    if ($table_check && $table_check->num_rows > 0) {
                        $sql = "SELECT tl.*, u.full_name as display_customer_name, u.email as display_customer_email, 
                                u.user_id as display_customer_id, u.mobile_number as display_customer_phone,
                                u.account_id as user_account_number
                                FROM transfer_logs tl 
                                LEFT JOIN users u ON tl.user_id = u.user_id 
                                ORDER BY tl.created_at DESC 
                                LIMIT ? OFFSET ?";
                        
                        $stmt = $conn->prepare($sql);
                        if ($stmt) {
                            $stmt->bind_param('ii', $limit, $offset);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            while ($row = $result->fetch_assoc()) {
                                $logs[] = $row;
                            }
                        }
                        
                        $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM transfer_logs");
                        if ($count_stmt && $count_stmt->execute()) {
                            $count_result = $count_stmt->get_result();
                            $total = $count_result->fetch_assoc()['total'] ?? 0;
                        }
                    }
                } catch (Exception $e) {
                    error_log('Token logs query failed: ' . $e->getMessage());
                    // Return empty results instead of failing
                }
            }
            
            $pagination = [
                'current_page' => $page,
                'per_page' => $limit,
                'total_records' => $total,
                'total_pages' => $total > 0 ? ceil($total / $limit) : 1
            ];
            
            echo json_encode(['success' => true, 'logs' => $logs, 'pagination' => $pagination]);
            break;
            
        case 'get_transfer_logs':
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 25);
            $offset = ($page - 1) * $limit;
            
            $logs = [];
            $total = 0;
            
            if (isset($conn) && $conn) {
                try {
                    // Check if transfer_logs table exists
                    $table_check = $conn->query("SHOW TABLES LIKE 'transfer_logs'");
                    if ($table_check && $table_check->num_rows > 0) {
                        $sql = "SELECT tl.*, u.full_name as customer_name, u.email as customer_email, 
                                u.mobile_number as customer_mobile
                                FROM transfer_logs tl 
                                LEFT JOIN users u ON tl.user_id = u.user_id 
                                ORDER BY tl.created_at DESC 
                                LIMIT ? OFFSET ?";
                        
                        $stmt = $conn->prepare($sql);
                        if ($stmt) {
                            $stmt->bind_param('ii', $limit, $offset);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            while ($row = $result->fetch_assoc()) {
                                $logs[] = $row;
                            }
                        }
                        
                        $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM transfer_logs");
                        if ($count_stmt && $count_stmt->execute()) {
                            $count_result = $count_stmt->get_result();
                            $total = $count_result->fetch_assoc()['total'] ?? 0;
                        }
                    }
                } catch (Exception $e) {
                    error_log('Transfer logs query failed: ' . $e->getMessage());
                    // Return empty results instead of failing
                }
            }
            
            $pagination = [
                'current_page' => $page,
                'per_page' => $limit,
                'total_records' => $total,
                'total_pages' => $total > 0 ? ceil($total / $limit) : 1
            ];
            
            echo json_encode(['success' => true, 'transfer_logs' => $logs, 'pagination' => $pagination]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>