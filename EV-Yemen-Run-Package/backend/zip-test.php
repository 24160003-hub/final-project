<?php
$zip = new ZipArchive();
$result = $zip->open(__DIR__ . '/vendor/composer/test.zip', ZipArchive::CREATE);
var_dump($result);
if ($result === true) {
    $zip->addFromString('test.txt', 'hello');
    $zip->close();
}
