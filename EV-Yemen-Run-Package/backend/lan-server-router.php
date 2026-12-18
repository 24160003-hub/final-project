<?php

$publicRoot = realpath(__DIR__.'/public');
$requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$relativePath = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $requestPath), DIRECTORY_SEPARATOR);
$candidate = realpath($publicRoot.DIRECTORY_SEPARATOR.$relativePath);

if ($candidate !== false && is_dir($candidate)) {
    foreach (['index.html', 'index.htm'] as $indexFile) {
        $indexPath = realpath($candidate.DIRECTORY_SEPARATOR.$indexFile);
        if ($indexPath !== false && is_file($indexPath)) {
            $candidate = $indexPath;
            break;
        }
    }
}

$publicPrefix = strtolower($publicRoot.DIRECTORY_SEPARATOR);
if (
    $requestPath !== '/'
    && $candidate !== false
    && is_file($candidate)
    && str_starts_with(strtolower($candidate), $publicPrefix)
    && strtolower(pathinfo($candidate, PATHINFO_EXTENSION)) !== 'php'
) {
    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($candidate);
    header('Content-Type: '.($mimeType ?: 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: '.filesize($candidate));
    readfile($candidate);
    exit;
}

require $publicRoot.DIRECTORY_SEPARATOR.'index.php';
