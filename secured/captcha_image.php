<?php
session_start();

// Generate secure CAPTCHA
function generateSecureCaptcha() {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $captcha = '';
    for ($i = 0; $i < 5; $i++) {
        $captcha .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $captcha;
}

// Generate new CAPTCHA if not exists
if (!isset($_SESSION['captcha']) || !isset($_SESSION['captcha_time']) || 
    (time() - $_SESSION['captcha_time']) > 300) {
    $_SESSION['captcha'] = generateSecureCaptcha();
    $_SESSION['captcha_time'] = time();
    $_SESSION['captcha_attempts'] = 0;
}

$captcha = $_SESSION['captcha'];

// Check GD extension
if (!extension_loaded('gd')) {
    // Fallback to text display
    header('Content-Type: text/plain');
    echo $captcha;
    exit;
}

// Create image
$width = 150;
$height = 50;
$image = imagecreatetruecolor($width, $height);

// Colors
$bg_color = imagecolorallocate($image, 245, 245, 245);
imagefill($image, 0, 0, $bg_color);

$text_colors = [
    imagecolorallocate($image, 60, 60, 60),
    imagecolorallocate($image, 120, 60, 160),
    imagecolorallocate($image, 160, 60, 60)
];
$line_color = imagecolorallocate($image, 180, 180, 180);

// Add noise lines
for ($i = 0; $i < 3; $i++) {
    imageline($image, 
        rand(0, $width), rand(0, $height),
        rand(0, $width), rand(0, $height),
        $line_color
    );
}

// Add text
$x = 20;
for ($i = 0; $i < strlen($captcha); $i++) {
    $char = $captcha[$i];
    $color = $text_colors[array_rand($text_colors)];
    $y = rand(25, 35);
    
    imagestring($image, 5, $x, $y - 15, $char, $color);
    $x += 25;
}

// Output headers
header('Content-Type: image/png');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Output image
imagepng($image);
imagedestroy($image);
?>