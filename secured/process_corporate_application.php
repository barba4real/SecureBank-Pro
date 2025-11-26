<?php
session_start();
require_once '../backend/db_connect.php';
require_once '../backend/form_processor.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $lang = $_POST['lang'] ?? 'en';
    header("Location: $lang/corporate_questionnaire.php");
    exit;
}

$lang = $_POST['lang'] ?? 'en';
$processor = new FormProcessor($conn);
$result = $processor->processApplication('corporate', $_POST, $_FILES);

if ($result['success']) {
    $_SESSION['application_success'] = true;
    $_SESSION['application_id'] = $result['application_id'];
    header("Location: $lang/application_success.php");
} else {
    $_SESSION['application_error'] = $result['message'];
    header("Location: $lang/corporate_questionnaire.php");
}
exit;
?>