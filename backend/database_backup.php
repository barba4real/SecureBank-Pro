<?php
require_once 'db_connect.php';

function createDatabaseBackup($filename = null) {
    global $conn;
    
    if (!$filename) {
        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    }
    
    $backup_dir = '../backups/';
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    $backup_file = $backup_dir . $filename;
    
    try {
        // Get database name
        $db_name = $conn->query("SELECT DATABASE() as db_name")->fetch_assoc()['db_name'];
        
        $backup_content = "-- Database Backup\n";
        $backup_content .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n";
        $backup_content .= "-- Database: $db_name\n\n";
        
        // Get all tables
        $tables_result = $conn->query("SHOW TABLES");
        
        while ($table_row = $tables_result->fetch_array()) {
            $table = $table_row[0];
            
            // Get table structure
            $create_table = $conn->query("SHOW CREATE TABLE `$table`")->fetch_assoc();
            $backup_content .= "\n-- Table structure for `$table`\n";
            $backup_content .= "DROP TABLE IF EXISTS `$table`;\n";
            $backup_content .= $create_table['Create Table'] . ";\n\n";
            
            // Get table data
            $data_result = $conn->query("SELECT * FROM `$table`");
            if ($data_result->num_rows > 0) {
                $backup_content .= "-- Data for table `$table`\n";
                
                while ($row = $data_result->fetch_assoc()) {
                    $backup_content .= "INSERT INTO `$table` VALUES (";
                    $values = [];
                    foreach ($row as $value) {
                        if ($value === null) {
                            $values[] = 'NULL';
                        } else {
                            $values[] = "'" . $conn->real_escape_string($value) . "'";
                        }
                    }
                    $backup_content .= implode(', ', $values) . ");\n";
                }
                $backup_content .= "\n";
            }
        }
        
        // Write backup file
        if (file_put_contents($backup_file, $backup_content)) {
            return [
                'success' => true,
                'filename' => $filename,
                'path' => $backup_file,
                'size' => filesize($backup_file)
            ];
        } else {
            return ['success' => false, 'error' => 'Failed to write backup file'];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Run backup if called directly
if (basename(__FILE__) == basename($_SERVER['SCRIPT_NAME'])) {
    $result = createDatabaseBackup();
    if ($result['success']) {
        echo "Backup created successfully: " . $result['filename'] . "\n";
        echo "Size: " . number_format($result['size'] / 1024, 2) . " KB\n";
    } else {
        echo "Backup failed: " . $result['error'] . "\n";
    }
}
?>