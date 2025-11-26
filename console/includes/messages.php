<?php
// Simple message display helper
require_once 'translation.php';

function showMessages() {
    $html = '';
    
    if (isset($_SESSION['error_message'])) {
        $html .= '<div class="alert alert-danger alert-dismissible fade show">';
        $html .= '<i class="fas fa-exclamation-triangle me-2"></i>' . htmlspecialchars($_SESSION['error_message']);
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        $html .= '</div>';
        unset($_SESSION['error_message']);
    }
    
    if (isset($_SESSION['success_message'])) {
        $html .= '<div class="alert alert-success alert-dismissible fade show">';
        $html .= '<i class="fas fa-check-circle me-2"></i>' . htmlspecialchars($_SESSION['success_message']);
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        $html .= '</div>';
        unset($_SESSION['success_message']);
    }
    
    return $html;
}
?>