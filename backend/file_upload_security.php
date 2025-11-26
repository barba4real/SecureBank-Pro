<?php
class FileUploadSecurity {
    private static $allowedTypes = [
        'image/jpeg', 'image/png', 'image/gif',
        'application/pdf', 'text/plain'
    ];
    
    private static $allowedExtensions = [
        'jpg', 'jpeg', 'png', 'gif', 'pdf', 'txt'
    ];
    
    private static $maxFileSize = 5242880; // 5MB
    
    public static function validateFile($file) {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['valid' => false, 'error' => 'Invalid file upload'];
        }
        
        if ($file['size'] > self::$maxFileSize) {
            return ['valid' => false, 'error' => 'File too large (max 5MB)'];
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, self::$allowedTypes)) {
            return ['valid' => false, 'error' => 'Invalid file type'];
        }
        
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::$allowedExtensions)) {
            return ['valid' => false, 'error' => 'Invalid file extension'];
        }
        
        return ['valid' => true, 'mime_type' => $mimeType, 'extension' => $extension];
    }
    
    public static function generateSecureFilename($originalName) {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        return bin2hex(random_bytes(16)) . '.' . $extension;
    }
}
?>