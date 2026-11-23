<?php
/**
 * Copy this file to config.php (gitignored) and fill in the relay device token.
 * Never commit config.php or any real token to Git.
 */

declare(strict_types=1);

return [
    'cloud_url' => 'https://bamboorestaurant.vn',
    'staff_token' => 'REPLACE_WITH_PRINT_RELAY_TOKEN',
    'default_printer_ip' => '192.168.1.199',
    'default_printer_port' => 9100,
    'poll_interval_seconds' => 1.5,
    'paper_width' => '80mm',
    'device_id' => 'LAN-Relay-192.168.1.199',
];
