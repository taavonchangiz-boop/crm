<?php
$secret = 'CRM2026';
if (!isset($_GET['token']) || $_GET['token'] !== $secret) die('غیر مجاز');
$base = __DIR__;
header('Content-Type: text/html; charset=UTF-8');
echo '<html dir="rtl"><head><meta charset="UTF-8"><title>اسکن RFM</title></head><body style="font-family:Tahoma;padding:30px">';
echo '<h2>اسکن تغییرات گروه رفتاری</h2>';
try {
    require $base.'/vendor/autoload.php';
    $app = require $base.'/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    $e = app(\Modules\Automation\Services\JourneyEngine::class);
    $count = method_exists($e, 'scanRfmChanges') ? $e->scanRfmChanges() : 0;
    echo '<p style="color:green">انجام شد. تعداد: '.$count.'</p>';
} catch (Throwable $ex) {
    echo '<p style="color:red">خطا: '.htmlspecialchars($ex->getMessage()).'</p>';
}
echo '</body></html>';
