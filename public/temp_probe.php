<?php
require __DIR__ . '/../bootstrap/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle($request = Illuminate\Http\Request::capture());
header('Content-Type: application/json');
$hasTable = Illuminate\Support\Facades\Schema::hasTable('bamboo_printers');
$count = $hasTable ? Illuminate\Support\Facades\DB::table('bamboo_printers')->count() : -1;
$rows = $hasTable ? Illuminate\Support\Facades\DB::table('bamboo_printers')->get() : [];
echo json_encode(['hasTable' => $hasTable, 'count' => $count, 'rows' => $rows]);
