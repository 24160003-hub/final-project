
<?php

$publicPath = realpath(__DIR__ . '/public');

$uri = rawurldecode(
    parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/'
);

// تحديد الملفات الثابتة الموجودة فعلًا
$file = $publicPath . DIRECTORY_SEPARATOR .
    ltrim(str_replace('/', DIRECTORY_SEPARATOR, $uri), DIRECTORY_SEPARATOR);

$realFile = realpath($file);

$extensions = [
    'css', 'js', 'png', 'jpg', 'jpeg', 'gif',
    'svg', 'ico', 'webp', 'woff', 'woff2', 'ttf', 'map'
];

if (
    $uri !== '/' &&
    $realFile !== false &&
    str_starts_with($realFile, $publicPath . DIRECTORY_SEPARATOR) &&
    is_file($realFile) &&
    in_array(strtolower(pathinfo($realFile, PATHINFO_EXTENSION)), $extensions, true)
) {
    return false;
}

// إجبار Laravel على التعامل مع الطلب باعتباره طلبًا إلى index.php
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $publicPath . DIRECTORY_SEPARATOR . 'index.php';
$_SERVER['DOCUMENT_ROOT'] = $publicPath;

require $publicPath . DIRECTORY_SEPARATOR . 'index.php';
