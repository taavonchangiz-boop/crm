<?php
require __DIR__ . '/lib.php';

// اگر قبلاً نصب شده، اجازهٔ نصب مجدد نده
if (is_installed()) {
    http_response_code(403);
    echo render_locked();
    exit;
}

$step = $_GET['step'] ?? 'welcome';
$error = null;
$autoload = PROJECT_ROOT . '/vendor/autoload.php';
$hasVendor = is_file($autoload);
if ($hasVendor) {
    require $autoload;
}

// پردازش فرم‌ها (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ذخیرهٔ موقت داده‌ها در session
    session_start();

    if ($step === 'database') {
        $db = [
            'host'     => trim($_POST['db_host'] ?? '127.0.0.1'),
            'port'     => trim($_POST['db_port'] ?? '3306'),
            'database' => trim($_POST['db_database'] ?? ''),
            'username' => trim($_POST['db_username'] ?? ''),
            'password' => $_POST['db_password'] ?? '',
        ];
        [$ok, $res] = test_db($db);
        if (! $ok) {
            $error = 'اتصال به دیتابیس ناموفق بود: ' . $res;
        } else {
            $_SESSION['db'] = $db;
            redirect('admin');
        }
    }

    if ($step === 'admin') {
        $admin = [
            'name'     => trim($_POST['admin_name'] ?? ''),
            'email'    => trim($_POST['admin_email'] ?? ''),
            'password' => $_POST['admin_password'] ?? '',
            'app_url'  => trim($_POST['app_url'] ?? base_url()),
            'brand'    => trim($_POST['brand_name'] ?? 'مشتری‌یار'),
        ];
        if (! $admin['name'] || ! filter_var($admin['email'], FILTER_VALIDATE_EMAIL) || strlen($admin['password']) < 6) {
            $error = 'اطلاعات مدیر را کامل و معتبر وارد کنید (رمز حداقل ۶ کاراکتر).';
        } else {
            $_SESSION['admin'] = $admin;
            redirect('install');
        }
    }

    if ($step === 'install') {
        // اجرای فرایند نصب
        $result = do_install($_SESSION['db'] ?? [], $_SESSION['admin'] ?? []);
        if ($result['ok']) {
            redirect('finish');
        } else {
            $error = $result['error'];
            $step = 'install';
        }
    }
}

// ---------- اجرای نصب ----------
function do_install(array $db, array $admin): array
{
    try {
        if (! $db || ! $admin) {
            return ['ok' => false, 'error' => 'اطلاعات نصب ناقص است. مراحل را از ابتدا طی کنید.'];
        }

        // ۱) نوشتن .env
        $env = [
            'APP_NAME'    => $admin['brand'] ?: 'مشتری‌یار',
            'APP_ENV'     => 'production',
            'APP_DEBUG'   => 'false',
            'APP_URL'     => $admin['app_url'],
            'APP_KEY'     => generate_app_key(),
            'BRAND_NAME'  => $admin['brand'] ?: 'مشتری‌یار',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST'     => $db['host'],
            'DB_PORT'     => $db['port'],
            'DB_DATABASE' => $db['database'],
            'DB_USERNAME' => $db['username'],
            'DB_PASSWORD' => $db['password'],
            'QUEUE_CONNECTION' => 'database',
            'CACHE_STORE' => 'database',
            'SESSION_DRIVER' => 'database',
        ];
        if (! write_env($env)) {
            return ['ok' => false, 'error' => 'نوشتن فایل .env ناموفق بود. دسترسی نوشتن ریشهٔ پروژه را بررسی کنید.'];
        }

        // ۲) migrate
        [$mOk, $mOut] = run_artisan('migrate', ['--force' => true]);
        if (! $mOk) {
            return ['ok' => false, 'error' => 'اجرای migration ناموفق بود: ' . substr($mOut, 0, 500)];
        }

        // ۳) seed (نقش‌ها و وضعیت‌ها)
        run_artisan('db:seed', ['--force' => true]);

        // ۴) ساخت/به‌روزرسانی کاربر مدیر کل با اطلاعات واردشده
        run_artisan('install:admin', [
            'name' => $admin['name'],
            'email' => $admin['email'],
            'password' => $admin['password'],
        ]);

        // ۵) storage:link و کش
        run_artisan('storage:link');
        run_artisan('config:cache');

        // ۶) قفل نصب
        @file_put_contents(LOCK_FILE, 'installed at ' . date('c'));

        // پاک‌سازی session
        $_SESSION = [];

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

// ---------- نمایش ----------
require __DIR__ . '/views.php';
echo render($step, $error, $hasVendor);
