<?php
header('Content-Type: application/json');
echo json_encode([
    'sapi' => php_sapi_name(),
    'opcache_enabled' => function_exists('opcache_get_status') ? (opcache_get_status(false)['opcache_enabled'] ?? false) : false,
    'opcache_files' => function_exists('opcache_get_status') ? count(opcache_get_status(true)['scripts'] ?? []) : 0,
    'controller_mtime' => filemtime(__DIR__ . '/app/Http/Controllers/Bamboo/BambooSystemController.php'),
    'now' => time()
]);
