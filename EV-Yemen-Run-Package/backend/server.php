<?php

$publicPath = realpath(getcwd());
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
$candidate = realpath($publicPath . DIRECTORY_SEPARATOR . ltrim($uri, '/\\'));

// Let PHP's built-in server serve real files only. Directories such as
// public/admin must continue through Laravel's router.
if (
    $uri !== '/'
    && $candidate !== false
    && strncasecmp($candidate, $publicPath . DIRECTORY_SEPARATOR, strlen($publicPath) + 1) === 0
    && is_file($candidate)
) {
    return false;
}

// PHP's built-in server may resolve public/admin/index.html for every
// /admin/* URL. Reset these values so Laravel matches the original URI.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $publicPath . DIRECTORY_SEPARATOR . 'index.php';
$_SERVER['PHP_SELF'] = '/index.php';
unset($_SERVER['PATH_INFO']);

require_once $_SERVER['SCRIPT_FILENAME'];
