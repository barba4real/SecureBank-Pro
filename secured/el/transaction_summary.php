<?php
// Transaction History Summary Report
require_once '../../backend/db_connect.php';

echo "<h2>Transaction History Summary Report</h2>";
echo "<p>Generated: " . date('Y-m-d H:i:s') . "</p>";

// Quick overview
echo "<div style='background: #f8f9fa; padding: 15px; margin: 10px 0; border-left: 4px solid #007bff;'>";
echo "<h3>🎯 Quick Overview</h3>";

try {
    // Check main tables
    $tables_to_check = ['transactions', 'transfer_logs', 'customer_activity_log', 'accounts'];
    $table_status = [];
    
    foreach ($tables_to_check as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        $exists = $result && $result->num_rows > 0;
        $table_status[$table] = $exists;
        
        if ($exists) {
            $count_result = $conn->query("SELECT COUNT(*) as count FROM $table");
            $count = $count_result ? $count_result->fetch_assoc()['count'] : 0;
            echo "<p><strong>✅ $table:</strong> " . number_format($count) . " records</p>";
        } else {
            echo "<p><strong>❌ $table:</strong> Table not found</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking tables: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";

// Recent activity summary
echo "<div style='background: #e8f5e8; padding: 15px; margin: 10px 0; border-left: 4px solid #28a745;'>";
echo "<h3>📊 Recent Activity (Last 24 Hours)</h3>";

try {
    // Recent transactions
    if ($table_status['transactions']) {
        $result = $conn->query("SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total_amount FROM transactions WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        if ($result && $row = $result->fetch_assoc()) {
            echo "<p><strong>Transactions:</strong> " . number_format($row['count']) . " transactions, €" . number_format($row['total_amount'], 2) . " total</p>";
        }
    }
    
    // Recent transfers
    if ($table_status['transfer_logs']) {
        $result = $conn->query("SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total_amount FROM transfer_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        if ($result && $row = $result->fetch_assoc()) {
            echo "<p><strong>Transfer Logs:</strong> " . number_format($row['count']) . " transfers, €" . number_format($row['total_amount'], 2) . " total</p>";
        }
    }
    
    // Recent customer activities
    if ($table_status['customer_activity_log']) {
        $result = $conn->query("SELECT COUNT(*) as count FROM customer_activity_log WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        if ($result && $row = $result->fetch_assoc()) {
            echo "<p><strong>Customer Activities:</strong> " . number_format($row['count']) . " activities logged</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking recent activity: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";

// System health check
echo "<div style='background: #fff3e0; padding: 15px; margin: 10px 0; border-left: 4px solid #ff9800;'>";
echo "<h3>🏥 System Health Check</h3>";

try {
    $health_issues = [];
    
    // Check for failed transactions
    if ($table_status['transactions']) {
        $result = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE status = 'failed'");
        $failed_count = $result ? $result->fetch_assoc()['count'] : 0;
        if ($failed_count > 0) {
            $health_issues[] = "$failed_count failed transactions found";
        } else {
            echo "<p>✅ No failed transactions</p>";
        }
    }
    
    // Check for old pending transfers
    if ($table_status['transfer_logs']) {
        $result = $conn->query("SELECT COUNT(*) as count FROM transfer_logs WHERE status = 'pending' AND created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)");
        $old_pending = $result ? $result->fetch_assoc()['count'] : 0;
        if ($old_pending > 0) {
            $health_issues[] = "$old_pending old pending transfers (>1h)";
        } else {
            echo "<p>✅ No old pending transfers</p>";
        }
    }
    
    // Check for unreserved balances
    if ($table_status['transfer_logs']) {
        $result = $conn->query("SELECT COUNT(*) as count FROM transfer_logs WHERE balance_reserved = 1 AND balance_finalized = 0");
        $unreserved = $result ? $result->fetch_assoc()['count'] : 0;
        if ($unreserved > 0) {
            $health_issues[] = "$unreserved transfers with reserved but unfinalized balance";
        } else {
            echo "<p>✅ All reserved balances properly finalized</p>";
        }
    }
    
    // Display health issues
    if (!empty($health_issues)) {
        echo "<div style='color: #d84315;'>";
        echo "<p><strong>⚠ Health Issues Found:</strong></p>";
        echo "<ul>";
        foreach ($health_issues as $issue) {
            echo "<li>" . htmlspecialchars($issue) . "</li>";
        }
        echo "</ul>";
        echo "</div>";
    } else {
        echo "<p style='color: #2e7d32;'><strong>✅ All systems appear healthy</strong></p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error during health check: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";

// Quick links
echo "<div style='background: #e3f2fd; padding: 15px; margin: 10px 0; border-left: 4px solid #2196f3;'>";
echo "<h3>🔗 Quick Links</h3>";
echo "<div style='display: flex; flex-wrap: wrap; gap: 10px;'>";

$links = [
    'check_transaction_history.php' => 'Full Transaction Analysis',
    'analyze_transfer_logs.php' => 'Transfer Logs Analysis', 
    'balance_system_monitor.php' => 'Balance System Monitor',
    'auto_reversal_cleanup.php' => 'Auto Reversal Cleanup',
    'dashboard.php#transactions-section' => 'Dashboard Transactions',
    'customer_activity_log' => 'Activity Log (if exists)'
];

foreach ($links as $url => $title) {
    if ($url === 'customer_activity_log') {
        // Check if we can create a customer activity viewer
        if ($table_status['customer_activity_log']) {
            echo "<a href='#' onclick=\"window.open('data:text/html;charset=utf-8," . urlencode('<?php require_once "secure_includes.php"; $result = $conn->query("SELECT * FROM customer_activity_log ORDER BY created_at DESC LIMIT 50"); echo "<table border=1><tr><th>User</th><th>Action</th><th>Description</th><th>Date</th></tr>"; while($row = $result->fetch_assoc()) echo "<tr><td>".$row["user_id"]."</td><td>".$row["action"]."</td><td>".$row["description"]."</td><td>".$row["created_at"]."</td></tr>"; echo "</table>";') . "', '_blank')\" style='padding: 8px 12px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px; font-size: 12px;'>$title</a>";
        }
    } else {
        echo "<a href='$url' style='padding: 8px 12px; background: #007bff; color: white; text-decoration: none; border-radius: 4px; font-size: 12px;'>$title</a>";
    }
}

echo "</div>";
echo "</div>";

// Performance metrics
echo "<div style='background: #f3e5f5; padding: 15px; margin: 10px 0; border-left: 4px solid #9c27b0;'>";
echo "<h3>⚡ Performance Metrics</h3>";

try {
    // Check table sizes
    $total_size_mb = 0;
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'><th>Table</th><th>Rows</th><th>Data Size</th><th>Index Size</th></tr>";
    
    foreach (['transactions', 'transfer_logs', 'customer_activity_log'] as $table) {
        if ($table_status[$table]) {
            $result = $conn->query("SHOW TABLE STATUS LIKE '$table'");
            if ($result && $row = $result->fetch_assoc()) {
                $data_mb = $row['Data_length'] / 1024 / 1024;
                $index_mb = $row['Index_length'] / 1024 / 1024;
                $total_size_mb += $data_mb + $index_mb;
                
                echo "<tr>";
                echo "<td style='padding: 5px;'>" . htmlspecialchars($table) . "</td>";
                echo "<td style='padding: 5px;'>" . number_format($row['Rows']) . "</td>";
                echo "<td style='padding: 5px;'>" . number_format($data_mb, 2) . " MB</td>";
                echo "<td style='padding: 5px;'>" . number_format($index_mb, 2) . " MB</td>";
                echo "</tr>";
            }
        }
    }
    
    echo "</table>";
    echo "<p><strong>Total Database Size:</strong> " . number_format($total_size_mb, 2) . " MB</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error getting performance metrics: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";

echo "<div style='margin-top: 20px; padding: 15px; background: #ffffff; border: 1px solid #ddd;'>";
echo "<h3>📋 Summary</h3>";
echo "<p>Transaction history logging appears to be comprehensive with multiple tracking systems:</p>";
echo "<ul>";
echo "<li><strong>Transactions Table:</strong> Main transaction records</li>";
echo "<li><strong>Transfer Logs:</strong> Detailed transfer tracking with token system</li>";
echo "<li><strong>Customer Activity Log:</strong> User action tracking</li>";
echo "<li><strong>Balance System:</strong> Reserved/finalized balance tracking</li>";
echo "</ul>";
echo "<p><em>Use the analysis tools above for detailed investigation of specific issues or patterns.</em></p>";
echo "</div>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.4; }
h2, h3 { color: #333; }
table { width: 100%; max-width: 800px; }
th, td { text-align: left; border: 1px solid #ddd; padding: 8px; }
th { background-color: #f2f2f2; font-weight: bold; }
a { text-decoration: none; }
a:hover { opacity: 0.8; }
</style>