<?php
if (function_exists('opcache_reset')) {
    $ok = opcache_reset();
    echo json_encode(['opcache_reset' => $ok]);
} else {
    echo json_encode(['opcache_reset' => 'function not available']);
}
