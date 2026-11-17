<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);

$baseDir = file_exists(__DIR__ . '/vendor/autoload.php') ? __DIR__ : dirname(__DIR__);
require $baseDir . '/vendor/autoload.php';
$app = require_once $baseDir . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Run migration
$migrateOutput = '';
try {
    Artisan::call('migrate', ['--force' => true]);
    $migrateOutput = Artisan::output();
} catch (\Throwable $e) {
    $migrateOutput = 'ERR: ' . $e->getMessage();
}

// Clear compiled views
foreach (glob($baseDir . '/storage/framework/views/*.php') as $f) {
    @unlink($f);
}

// Test staff list
$staffs = DB::table('admin_users')->select('user_id', 'username', 'name', 'pos_role', 'pin_code', 'status')->get();

header('Content-Type: application/json');
echo json_encode([
    'ok' => true,
    'migrate_output' => $migrateOutput,
    'staffs' => $staffs,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

@unlink(__FILE__);