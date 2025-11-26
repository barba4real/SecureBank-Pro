<?php
// Simple fix for live host issues
// This file can be included in generate_token.php to fix date issues

function validateExecutionDate($date) {
    // Fix common date issues on live host
    if (empty($date) || $date === '0000-00-00' || !strtotime($date)) {
        return date('Y-m-d');
    }
    return $date;
}

function sanitizePostData() {
    // Ensure execution_date is always valid
    if (isset($_POST['execution_date'])) {
        $_POST['execution_date'] = validateExecutionDate($_POST['execution_date']);
    } else {
        $_POST['execution_date'] = date('Y-m-d');
    }
    
    // Ensure required fields have defaults
    $_POST['priority'] = $_POST['priority'] ?? 'standard';
    $_POST['bank_name'] = $_POST['bank_name'] ?? '';
    $_POST['bic_code'] = $_POST['bic_code'] ?? '';
    $_POST['reference'] = $_POST['reference'] ?? '';
}

// Auto-fix POST data when included
sanitizePostData();
?>