<?php

if (!class_exists('finfo')) {
    if (!defined('FILEINFO_NONE')) define('FILEINFO_NONE', 0);
    if (!defined('FILEINFO_SYMLINK')) define('FILEINFO_SYMLINK', 2);
    if (!defined('FILEINFO_DEVICES')) define('FILEINFO_DEVICES', 8);
    if (!defined('FILEINFO_CONTINUE')) define('FILEINFO_CONTINUE', 32);
    if (!defined('FILEINFO_PRESERVE_ATIME')) define('FILEINFO_PRESERVE_ATIME', 128);
    if (!defined('FILEINFO_RAW')) define('FILEINFO_RAW', 256);
    if (!defined('FILEINFO_MIME_TYPE')) define('FILEINFO_MIME_TYPE', 16);
    if (!defined('FILEINFO_MIME_ENCODING')) define('FILEINFO_MIME_ENCODING', 1024);
    if (!defined('FILEINFO_MIME')) define('FILEINFO_MIME', 1040);

    class finfo {
        protected int $flags;
        public function __construct(int $flags = FILEINFO_NONE, ?string $magic_database = null) {
            $this->flags = $flags;
        }
        public function file(string $filename, int $flags = FILEINFO_NONE, $context = null): string|false {
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            return $this->mapExt($ext);
        }
        public function buffer(string $string, int $flags = FILEINFO_NONE, $context = null): string|false {
            if (str_starts_with($string, "\x89PNG")) return 'image/png';
            if (str_starts_with($string, "\xFF\xD8\xFF")) return 'image/jpeg';
            if (str_starts_with($string, "GIF8")) return 'image/gif';
            if (str_contains(substr($string, 0, 200), '<svg')) return 'image/svg+xml';
            return 'text/plain';
        }
        public function set_flags(int $flags): bool {
            $this->flags = $flags;
            return true;
        }
        protected function mapExt(string $ext): string {
            return match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                'svg' => 'image/svg+xml',
                'ico' => 'image/x-icon',
                'css' => 'text/css',
                'js' => 'application/javascript',
                'json' => 'application/json',
                'pdf' => 'application/pdf',
                'html', 'htm' => 'text/html',
                default => 'application/octet-stream',
            };
        }
    }
}

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->usePublicPath(__DIR__.'/public');

$kernel = $app->make(Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);