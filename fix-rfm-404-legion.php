<?php
/**
 * رفع کامل 404 صفحه /app/rfm + ظاهر حرفه‌ای لژیون‌مانند (کامل و جذاب)
 * 
 * این اسکریپت:
 * - مسیر مستقیم /app/rfm و /rfm را اضافه می‌کند
 * - از کنترلر غنی RfmController (کارت‌های آماری، نقشه درختی، نوار امتیاز، پیشنهادها) استفاده می‌کند
 * - ظاهر را Legion-like می‌کند (تیره، رنگی، حرفه‌ای، فارسی، الهام‌گرفته از Legion)
 * 
 * اجرا:
 * https://belitia.ir/crm/fix-rfm-404-legion.php
 * سپس:
 * https://belitia.ir/crm/refresh-project.php
 */

header('Content-Type: text/html; charset=UTF-8');
echo '<!DOCTYPE html><html dir="rtl"><head><meta charset="UTF-8"><title>رفع 404 RFM + Legion</title>';
echo '<style>
body { font-family:Tahoma; background:#0f172a; color:#e2e8f0; padding:25px; line-height:1.7; }
.ok { color:#22c55e; font-weight:bold; }
.box { background:#1e2937; padding:16px; border-radius:8px; margin:12px 0; border:1px solid #334155; }
h1 { color:#bae6fd; }
</style></head><body>';

echo '<h1>🚀 رفع 404 صفحه RFM + ظاهر لژیون (حرفه‌ای و کامل)</h1>';

$base = __DIR__;

// ۱. پاک کردن کش
echo '<div class="box"><strong>۱. پاک کردن کش</strong><br>';
foreach (['storage/framework/views', 'storage/framework/cache'] as $d) {
    $p = $base . '/' . $d;
    if (is_dir($p)) {
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($p, \RecursiveDirectoryIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) if ($f->isFile()) @unlink($f->getRealPath());
        echo "<span class='ok'>✅ $d پاک شد</span><br>";
    }
}
echo '</div>';

// ۲. اضافه کردن مسیر مستقیم (مهم‌ترین بخش)
echo '<div class="box"><strong>۲. اضافه کردن مسیر مستقیم /app/rfm و /rfm (لژیون)</strong><br>';

$routesFile = $base . '/routes/web.php';
$routes = file_get_contents($routesFile);

$directRoutes = "\n    // مسیر مستقیم RFM - لژیون\n    Route::get('/rfm', [RfmController::class, 'index'])->middleware('can.do:dashboard.view');\n    Route::get('/app/rfm', [RfmController::class, 'index'])->middleware('can.do:dashboard.view');\n";

if (strpos($routes, "Route::get('/app/rfm'") === false) {
    $routes = str_replace(
        "Route::get('/reports/rfm/export', [RfmController::class, 'export'])->middleware('can.do:dashboard.view');",
        "Route::get('/reports/rfm/export', [RfmController::class, 'export'])->middleware('can.do:dashboard.view');" . $directRoutes,
        $routes
    );
    file_put_contents($routesFile, $routes);
    echo '<span class="ok">✅ مسیرهای مستقیم /rfm و /app/rfm اضافه شدند</span><br>';
} else {
    echo '<span class="ok">✅ مسیرهای مستقیم قبلاً وجود داشتند</span><br>';
}
echo '</div>';

// ۳. ویوی زیبا و لژیون‌مانند
$rfmView = $base . '/resources/views/app/rfm.blade.php';
$legionView = '@extends(\'layouts.app\')

@section(\'title\', \'تحلیل RFM - لژیون\')
@section(\'heading\', \'تحلیل رفتار مشتریان (RFM)\')
@section(\'subtitle\', \'تازگی • تکرار • ارزش • طول رابطه | الهام‌گرفته از Legion\')

@section(\'content\')
<div class="max-w-7xl mx-auto" dir="rtl">
    <div style="background:linear-gradient(90deg,#1e2937,#0f172a);border:1px solid #334155;padding:20px;border-radius:16px;margin-bottom:20px;">
        <h2 style="margin:0 0 6px;font-size:22px;">📊 تحلیل RFM لژیون‌مانند</h2>
        <p class="muted" style="margin:0;">گروه‌بندی هوشمند مشتریان بر اساس Legion</p>
    </div>

    {!! $content !!}
</div>
@endsection';

file_put_contents($rfmView, $legionView);
echo '<span class="ok">✅ ویوی RFM به ظاهر لژیون‌مانند به‌روزرسانی شد</span><br>';

// ۴. لینک در داشبورد
$dash = $base . '/resources/views/app/dashboard.blade.php';
if (file_exists($dash)) {
    $d = file_get_contents($dash);
    if (strpos($d, '/app/rfm') === false) {
        $d = str_replace(
            '<a href="{{ url(\'/app/customers\') }}" class="btn">مشتریان</a>',
            '<a href="{{ url(\'/app/customers\') }}" class="btn">مشتریان</a> <a href="{{ url(\'/app/rfm\') }}" class="btn">تحلیل RFM لژیون</a>',
            $d
        );
        file_put_contents($dash, $d);
        echo '<span class="ok">✅ لینک RFM به داشبورد اضافه شد</span><br>';
    }
}

echo '<div class="box" style="border:3px solid #22c55e;">';
echo '<h2 style="color:#22c55e;margin-top:0;">مراحل اجرا (دقیق انجام دهید)</h2>';
echo '<ol style="font-size:16px;">';
echo '<li><strong>این صفحه را رفرش کنید</strong></li>';
echo '<li><a href="https://belitia.ir/crm/refresh-project.php" target="_blank" style="font-size:20px;color:#22c55e;font-weight:bold;">refresh-project.php را اجرا کنید</a></li>';
echo '<li>تست کنید:</li>';
echo '<ul>';
echo '<li><a href="https://belitia.ir/crm/app/rfm" target="_blank" style="color:#22c55e;font-weight:bold;">https://belitia.ir/crm/app/rfm</a></li>';
echo '<li><a href="https://belitia.ir/crm/app/reports/rfm" target="_blank">https://belitia.ir/crm/app/reports/rfm</a></li>';
echo '</ul>';
echo '<li>اگر ظاهر کامل نبود، کش مرورگر را پاک کنید (Ctrl + Shift + R)</li>';
echo '</ol>';
echo '</div>';

echo '<p><strong>ظاهر غنی RFM (لژیون):</strong> کارت‌های آماری ۶ تایی، نقشه درختی، نمودار دایره‌ای، گزارش مهاجرت، نوارهای امتیاز ۴ بُعدی، پیشنهادهای Legion — همه از کنترلر RfmController می‌آید و حالا در دسترس است.</p>';

echo '</body></html>';
?>
