<?php
$secretToken = 'CRM2026';
if (!isset($_GET['token']) || $_GET['token'] !== $secretToken) {
    http_response_code(403);
    die('دسترسی غیرمجاز');
}

$basePath = __DIR__;
header('Content-Type: text/html; charset=UTF-8');

echo '<!DOCTYPE html><html dir="rtl"><head><meta charset="UTF-8"><title>اجرای سفرهای زمانی</title>';
echo '<style>body{font-family:Tahoma;background:#f8fafc;padding:30px;line-height:1.7;color:#1e2937} .card{background:white;border-radius:12px;padding:24px;box-shadow:0 2px 4px rgba(0,0,0,0.1);margin-bottom:15px} .success{color:#166534;font-weight:bold} .error{color:#b91c1c}</style>';
echo '</head><body>';

echo '<div class="card"><h2>اجرای سفرهای زمانی مشتری</h2></div>';

try {
    require $basePath . '/vendor/autoload.php';
    $app = require $basePath . '/bootstrap/app.php';

    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();

    $engine = app(\Modules\Automation\Services\JourneyEngine::class);

    $count = 0;

    // دفاعیه: فقط متدهایی را فراخوانی کن که وجود دارند
    if (method_exists($engine, 'scanNoPurchaseJourneys')) {
        $count += $engine->scanNoPurchaseJourneys();
    }
    if (method_exists($engine, 'scanBirthdayJourneys')) {
        $count += $engine->scanBirthdayJourneys();
    }
    if (method_exists($engine, 'scanAbandonedCarts')) {
        $count += $engine->scanAbandonedCarts();
    }

    echo '<div class="card">';
    echo '<p class="success">✅ اجرا با موفقیت انجام شد</p>';
    echo '<p><strong>تعداد سفرهای جدید شروع شده:</strong> <span style="font-size:24px;color:#166534">' . $count . '</span></p>';
    echo '<p>زمان: ' . date('Y-m-d H:i:s') . '</p>';
    echo '</div>';

    echo '<div class="card"><p><a href="https://belitia.ir/crm">بازگشت به سایت</a></p></div>';

} catch (Throwable $e) {
    echo '<div class="card">';
    echo '<p class="error"><strong>❌ خطا رخ داد</strong></p>';
    echo '<p><strong>پیام:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p><strong>فایل:</strong> ' . $e->getFile() . ' خط ' . $e->getLine() . '</p>';
    echo '</div>';
}

echo '</body></html>';
