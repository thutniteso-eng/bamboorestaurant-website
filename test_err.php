<?php
$logFile = __DIR__ . '/storage/logs/laravel.log';
if (file_exists($logFile)) {
    $lines = file($logFile);
    header('Content-Type: text/plain');
    echo implode("", array_slice($lines, -60));
} else {
    echo "No log found";
}
