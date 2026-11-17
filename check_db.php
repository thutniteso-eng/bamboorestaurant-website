<?php
require __DIR__ . "/bootstrap/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle($request = Illuminate\Http\Request::capture());

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

header("Content-Type: application/json");

$prefix = DB::getTablePrefix();
$hasTablePlain = Schema::hasTable("order_menus");
$cols = DB::select("SHOW COLUMNS FROM " . $prefix . "order_menus");
$colNames = array_map(function($c) { return $c->Field; }, $cols);

// Execute the ALTER TABLE directly
$needed = [
    "is_cancelled" => "ALTER TABLE " . $prefix . "order_menus ADD COLUMN is_cancelled TINYINT(1) DEFAULT 0 AFTER subtotal",
    "cancel_reason" => "ALTER TABLE " . $prefix . "order_menus ADD COLUMN cancel_reason VARCHAR(255) NULL AFTER is_cancelled",
    "cancelled_at" => "ALTER TABLE " . $prefix . "order_menus ADD COLUMN cancelled_at DATETIME NULL AFTER cancel_reason",
    "cancelled_by" => "ALTER TABLE " . $prefix . "order_menus ADD COLUMN cancelled_by VARCHAR(100) NULL AFTER cancelled_at",
    "is_custom" => "ALTER TABLE " . $prefix . "order_menus ADD COLUMN is_custom TINYINT(1) DEFAULT 0 AFTER cancelled_by",
    "custom_notes" => "ALTER TABLE " . $prefix . "order_menus ADD COLUMN custom_notes TEXT NULL AFTER is_custom",
    "printer_station" => "ALTER TABLE " . $prefix . "order_menus ADD COLUMN printer_station VARCHAR(50) DEFAULT \"kitchen\" AFTER custom_notes",
];

$altered = [];
foreach ($needed as $col => $sql) {
    if (!in_array($col, $colNames)) {
        try {
            DB::statement($sql);
            $altered[$col] = "SUCCESS";
        } catch (\Throwable $e) {
            $altered[$col] = "ERROR: " . $e->getMessage();
        }
    } else {
        $altered[$col] = "ALREADY_EXISTS";
    }
}

// Check bamboo_void_logs table
$hasVoidLogs = Schema::hasTable("bamboo_void_logs");
if (!$hasVoidLogs) {
    Schema::create("bamboo_void_logs", function ($table) {
        $table->bigIncrements("id");
        $table->unsignedBigInteger("order_id")->nullable();
        $table->unsignedBigInteger("session_id")->nullable();
        $table->unsignedBigInteger("dining_table_id")->nullable();
        $table->string("table_name", 100)->nullable();
        $table->unsignedBigInteger("order_menu_id")->nullable();
        $table->unsignedBigInteger("menu_id")->nullable();
        $table->string("dish_name", 150);
        $table->integer("cancelled_qty")->default(1);
        $table->decimal("unit_price", 15, 2)->default(0);
        $table->decimal("void_amount", 15, 2)->default(0);
        $table->string("cancel_reason", 255)->nullable();
        $table->string("cancelled_by", 100)->nullable();
        $table->string("station", 50)->default("kitchen");
        $table->timestamps();
    });
    $voidLogsStatus = "CREATED";
} else {
    $voidLogsStatus = "ALREADY_EXISTS";
}

echo json_encode([
    "prefix" => $prefix,
    "hasTablePlain" => $hasTablePlain,
    "initialCols" => $colNames,
    "altered" => $altered,
    "voidLogsStatus" => $voidLogsStatus
]);
