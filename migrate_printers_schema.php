<?php
require __DIR__ . "/bootstrap/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle($request = Illuminate\Http\Request::capture());

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

header("Content-Type: application/json");

$prefix = DB::getTablePrefix();
$cols = DB::select("SHOW COLUMNS FROM " . $prefix . "bamboo_printers");
$colNames = array_map(function($c) { return $c->Field; }, $cols);

$needed = [
    "font_family" => "ALTER TABLE " . $prefix . "bamboo_printers ADD COLUMN font_family VARCHAR(50) DEFAULT \"arial\" AFTER paper_width",
    "font_size" => "ALTER TABLE " . $prefix . "bamboo_printers ADD COLUMN font_size VARCHAR(30) DEFAULT \"standard\" AFTER font_family",
    "default_language" => "ALTER TABLE " . $prefix . "bamboo_printers ADD COLUMN default_language VARCHAR(20) DEFAULT \"vi\" AFTER font_size",
    "footer_note" => "ALTER TABLE " . $prefix . "bamboo_printers ADD COLUMN footer_note VARCHAR(255) NULL AFTER default_language",
];

$altered = [];
foreach ($needed as $col => $sql) {
    if (!in_array($col, $colNames)) {
        try {
            DB::statement($sql);
            $altered[] = $col;
        } catch (\Throwable $e) {
            $altered[] = "ERR: " . $col . " -> " . $e->getMessage();
        }
    }
}

// Ensure global print settings exist in bamboo_cms_settings
$defaultSettings = [
    "printer_font_family" => "arial",
    "printer_font_size" => "standard",
    "printer_paper_width" => "80mm",
    "printer_default_lang" => "vi",
];
foreach ($defaultSettings as $k => $v) {
    if (!DB::table("bamboo_cms_settings")->where("key", $k)->exists()) {
        DB::table("bamboo_cms_settings")->insert([
            "key" => $k,
            "value" => $v,
            "group" => "printer",
            "created_at" => now(),
            "updated_at" => now(),
        ]);
    }
}

$updatedCols = DB::select("SHOW COLUMNS FROM " . $prefix . "bamboo_printers");
$updatedColNames = array_map(function($c) { return $c->Field; }, $updatedCols);

echo json_encode([
    "ok" => true,
    "altered" => $altered,
    "columns" => $updatedColNames,
    "cms_printer_settings" => DB::table("bamboo_cms_settings")->where("group", "printer")->get(),
], JSON_PRETTY_PRINT);
