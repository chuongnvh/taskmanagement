<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Chạy trong thư mục con qua .htaccess ở gốc dự án (XAMPP, ví dụ /taskmanagement):
// Apache báo SCRIPT_NAME = /taskmanagement/public/index.php, trong khi trình duyệt gọi
// /taskmanagement/overview. Bỏ "/public" để Laravel nhận gốc web là /taskmanagement.
// Không ảnh hưởng khi chạy "php artisan serve" hoặc khi máy chủ trỏ thẳng vào public/.
$publicDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
if (basename($publicDir) === 'public'
    && isset($_SERVER['REQUEST_URI'])
    && ! str_starts_with($_SERVER['REQUEST_URI'], $publicDir.'/')
    && $_SERVER['REQUEST_URI'] !== $publicDir) {
    $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = rtrim(dirname($publicDir), '/\\').'/index.php';
}
unset($publicDir);

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
