<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/*
|--------------------------------------------------------------------------
| نصاب تحت مرورگر (بدون نیاز به ترمینال)
|--------------------------------------------------------------------------
| اگر برنامه هنوز نصب نشده (فایل قفل یا .env موجود نیست)، کاربر را به نصاب
| هدایت می‌کنیم. نصاب یک اپ PHP مستقل است و به بوت لاراول وابسته نیست.
*/
$projectRoot = __DIR__ . '/..';
$installed = file_exists($projectRoot . '/storage/installed.lock');
$hasEnv    = file_exists($projectRoot . '/.env');

if ((! $installed || ! $hasEnv)
    && strpos($_SERVER['REQUEST_URI'] ?? '', '/install') === false) {
    header('Location: install/index.php');
    exit;
}

// حالت تعمیر و نگهداری
if (file_exists($maintenance = $projectRoot.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $projectRoot.'/vendor/autoload.php';

$app = require_once $projectRoot.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
