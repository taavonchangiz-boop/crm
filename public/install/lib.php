<?php
/**
 * توابع مشترک نصاب تحت مرورگر (مستقل از لاراول).
 * نصاب قبل از وجود .env هم باید کار کند، پس به بوت‌استرپ لاراول وابسته نیست.
 */

define('INSTALL_DIR', __DIR__);
define('PROJECT_ROOT', dirname(__DIR__, 2)); // ریشهٔ پروژه (یک سطح بالاتر از public)
define('ENV_PATH', PROJECT_ROOT . '/.env');
define('ENV_EXAMPLE', PROJECT_ROOT . '/.env.example');
define('LOCK_FILE', PROJECT_ROOT . '/storage/installed.lock');

function is_installed(): bool
{
    return file_exists(LOCK_FILE);
}

function base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? null) == 443;
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // مسیر تا ریشهٔ سایت (حذف /install/...)
    $path = preg_replace('#/install(/.*)?$#', '', $_SERVER['REQUEST_URI'] ?? '/');
    $path = rtrim(strtok($path, '?'), '/');
    return "{$scheme}://{$host}{$path}";
}

/** بررسی پیش‌نیازها */
function requirements(): array
{
    $ext = fn ($e) => extension_loaded($e);
    return [
        ['نسخهٔ PHP ≥ 8.2',      version_compare(PHP_VERSION, '8.2.0', '>='), PHP_VERSION],
        ['افزونهٔ pdo_mysql',    $ext('pdo_mysql'), ''],
        ['افزونهٔ mbstring',     $ext('mbstring'), ''],
        ['افزونهٔ openssl',      $ext('openssl'), ''],
        ['افزونهٔ curl',         $ext('curl'), ''],
        ['افزونهٔ gd',           $ext('gd'), ''],
        ['افزونهٔ intl',         $ext('intl'), ''],
        ['افزونهٔ fileinfo',     $ext('fileinfo'), ''],
        ['پوشهٔ vendor موجود',   is_dir(PROJECT_ROOT . '/vendor'), ''],
        ['قابلیت نوشتن storage', is_writable(PROJECT_ROOT . '/storage'), ''],
        ['قابلیت نوشتن ریشه (برای .env)', is_writable(PROJECT_ROOT) || file_exists(ENV_PATH), ''],
    ];
}

function requirements_ok(array $reqs): bool
{
    foreach ($reqs as $r) {
        if (! $r[1]) return false;
    }
    return true;
}

/** تست اتصال دیتابیس */
function test_db(array $c): array
{
    try {
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4";
        $pdo = new PDO($dsn, $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->query('SELECT 1');
        return [true, $pdo];
    } catch (Throwable $e) {
        return [false, $e->getMessage()];
    }
}

/** ساخت APP_KEY مشابه لاراول */
function generate_app_key(): string
{
    return 'base64:' . base64_encode(random_bytes(32));
}

/** نوشتن فایل .env از روی .env.example با مقادیر جدید */
function write_env(array $values): bool
{
    $tpl = file_exists(ENV_EXAMPLE) ? file_get_contents(ENV_EXAMPLE) : '';
    foreach ($values as $key => $val) {
        $escaped = (preg_match('/\s|#|"/', (string) $val)) ? '"' . str_replace('"', '\"', $val) . '"' : $val;
        if (preg_match('/^' . preg_quote($key, '/') . '=.*$/m', $tpl)) {
            $tpl = preg_replace('/^' . preg_quote($key, '/') . '=.*$/m', $key . '=' . $escaped, $tpl);
        } else {
            $tpl .= "\n{$key}={$escaped}";
        }
    }
    return (bool) file_put_contents(ENV_PATH, $tpl);
}

/** اجرای دستور artisan از طریق PHP (بدون نیاز به ترمینال) */
function run_artisan(string $command, array $params = []): array
{
    // بوت‌استرپ لاراول پس از آماده شدن .env
    $app = require PROJECT_ROOT . '/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

    $output = new Symfony\Component\Console\Output\BufferedOutput();
    $input = new Symfony\Component\Console\Input\ArrayInput(array_merge(['command' => $command], $params));
    $status = $kernel->handle($input, $output);

    return [$status === 0, $output->fetch()];
}

function redirect(string $step): void
{
    header('Location: index.php?step=' . $step);
    exit;
}
