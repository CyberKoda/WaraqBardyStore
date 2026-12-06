<?php
date_default_timezone_set('Africa/Cairo');
$session_lifetime = 28800;

ini_set('session.gc_maxlifetime', $session_lifetime);
session_set_cookie_params($session_lifetime);

session_start();



ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../errors/php_errors.log');
error_reporting(E_ALL);


define('DB_HOST', 'localhost');
define('DB_NAME', 'wraq_bardi_db');
define('DB_USER', 'root');
define('DB_PASS', '');

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
$user = DB_USER;
$password = DB_PASS;

try {
    $db = new PDO($dsn, $user, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $error) {
    $errorMessage = "[" . date('Y-m-d H:i:s') . "] DB Error: " . $error->getMessage() . PHP_EOL;
    $file_path = __DIR__ . "/../errors/errors.txt";
    file_put_contents($file_path, $errorMessage, FILE_APPEND);
    die("عذراً، نواجه حالياً مشكلة في الاتصال بالخادم. يرجى المحاولة لاحقاً.");
}

define('SITE_NAME', 'ورق البردي للمفروشات');
define('WHATSAPP', '');
define('FACEBOOK', '');
define('ICON_PATH', 'assets/img/icon.png');
$path_img_logo = "assets/img/logo.png";



function compressAndUploadImage($source_tmp, $destination, $max_width = 1000, $quality = 75)
{
    $info = getimagesize($source_tmp);
    if ($info === false) {
        return false;
    }

    $mime = $info['mime'];
    $width = $info[0];
    $height = $info[1];

    // فتح الصورة حسب نوعها
    switch ($mime) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($source_tmp);
            break;
        case 'image/png':
            $image = imagecreatefrompng($source_tmp);
            break;
        case 'image/webp':
            $image = imagecreatefromwebp($source_tmp);
            break;
        default:
            return false;
    }

    // تصغير الأبعاد إذا كانت الصورة عريضة جداً مع الحفاظ على التناسب
    if ($width > $max_width) {
        $new_width = $max_width;
        $new_height = floor($height * ($max_width / $width));
        $tmp_img = imagecreatetruecolor($new_width, $new_height);

        // الحفاظ على الشفافية في صور PNG و WebP
        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($tmp_img, false);
            imagesavealpha($tmp_img, true);
        }

        imagecopyresampled($tmp_img, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);

        $image = $tmp_img;
    }

    // حفظ الصورة المضغوطة بصيغة WebP أو نفس صيغتها
    $saved = false;
    if ($mime === 'image/jpeg') {
        $saved = imagejpeg($image, $destination, $quality);
    } elseif ($mime === 'image/png') {
        // ضغط PNG يكون من 0 إلى 9 (الرقم 8 يعطي ضغطاً ممتازاً)
        $saved = imagepng($image, $destination, 8);
    } elseif ($mime === 'image/webp') {
        $saved = imagewebp($image, $destination, $quality);
    }


    return $saved;
}
