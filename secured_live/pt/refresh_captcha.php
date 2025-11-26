<?php
session_start();

function generateCaptcha() {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $captcha = '';
    for ($i = 0; $i < 5; $i++) {
        $captcha .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $captcha;
}

$_SESSION['captcha'] = generateCaptcha();
$_SESSION['captcha_time'] = time();
echo $_SESSION['captcha'];
?>