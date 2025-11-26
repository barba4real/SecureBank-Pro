<?php
session_start();
require_once '../backend/db_connect.php';
require_once '../backend/form_processor.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $lang = $_POST['lang'] ?? 'en';
    header("Location: $lang/personal_questionnaire.php");
    exit;
}

// CSRF validation (token created in questionnaire form page)
$lang = $_POST['lang'] ?? 'en';
if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['application_error'] = 'Invalid or expired form submission.';
    // Force token regeneration to avoid fixation / replay after failure
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header("Location: $lang/personal_questionnaire.php");
    exit;
}

// Rotate CSRF token after successful validation to enforce single-use semantics
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$processor = new FormProcessor($conn);
$sanitizedPost = $_POST;
// Remove CSRF token from data before storing
unset($sanitizedPost['csrf_token']);
$result = $processor->processApplication('personal', $sanitizedPost, $_FILES);

if ($result['success']) {
    $_SESSION['application_success'] = true;
    $_SESSION['application_id'] = $result['application_id'];
    header("Location: $lang/application_success.php");
} else {
    $_SESSION['application_error'] = $result['message'];
    header("Location: $lang/personal_questionnaire.php");
}
exit;
?>