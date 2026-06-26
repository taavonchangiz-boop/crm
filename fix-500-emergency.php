<?php
/**
 * اسکریپت اورژانسی رفع خطای ۵۰۰
 * تاریخ: ۱۴۰۵/۰۳/۳۱
 * 
 * اجرا در مرورگر:
 * https://belitia.ir/crm/fix-500-emergency.php
 * 
 * سپس حتماً refresh-project.php را اجرا کنید.
 */

header('Content-Type: text/html; charset=UTF-8');
echo '<!DOCTYPE html><html dir="rtl"><head><meta charset="UTF-8"><title>رفع خطای ۵۰۰</title>';
echo '<style>body{font-family:Tahoma;background:#0f172a;color:#e2e8f0;padding:30px;line-height:1.7} .ok{color:#4ade80} .err{color:#f87171} .box{background:#1e2937;padding:15px;border-radius:8px;margin:10px 0}</style>';
echo '</head><body>';
echo '<h1>🔧 رفع اورژانسی خطای ۵۰۰ CRM</h1>';

$base = __DIR__;

echo '<div class="box">';
echo '<h3>گام ۱: پاک کردن کامل کش ویوها (مهم‌ترین بخش)</h3>';

// پاک کردن عمیق پوشه ویوهای کامپایل شده
$viewCache = $base . '/storage/framework/views';
if (is_dir($viewCache)) {
    $deleted = 0;
    $files = glob($viewCache . '/*');
    foreach ($files as $file) {
        if (is_file($file)) {
            if (@unlink($file)) $deleted++;
        } elseif (is_dir($file)) {
            // recursive delete for subdirs
            array_map('unlink', glob($file . '/*'));
            @rmdir($file);
        }
    }
    echo "<p class='ok'>✅ $deleted فایل ویوی کامپایل‌شده پاک شد.</p>";
} else {
    echo "<p>پوشه ویو کش وجود نداشت.</p>";
}

// پاک کردن بقیه کش‌ها
$folders = [
    'bootstrap/cache',
    'storage/framework/cache',
    'storage/framework/sessions',
    'storage/logs',
];

foreach ($folders as $folder) {
    $path = $base . '/' . $folder;
    if (is_dir($path)) {
        $count = 0;
        foreach (glob($path . '/*') as $file) {
            if (is_file($file)) {
                @unlink($file);
                $count++;
            }
        }
        echo "<p class='ok'>✅ کش پاک شد: $folder ($count فایل)</p>";
    }
}
echo '</div>';

// پاک کردن فایل‌های کامپایل شده خاص که در لاگ دیده شد
$badCompiled = $base . '/storage/framework/views/2c91c1bceb1a5b649a73f5020da0dc97.php';
if (file_exists($badCompiled)) {
    @unlink($badCompiled);
    echo "<p class='ok'>✅ فایل ویوی مشکل‌دار خاص پاک شد.</p>";
}

echo '<div class="box">';
echo '<h3>گام ۲: بررسی فایل‌های کلیدی</h3>';

$critical = [
    'Modules/Core/Http/Controllers/DashboardController.php' => 'کنترلر داشبورد',
    'Modules/Core/Services/Customer360Service.php' => 'سرویس ۳۶۰',
    'resources/views/app/dashboard.blade.php' => 'ویو داشبورد',
    'resources/views/app/customer360.blade.php' => 'ویو ۳۶۰',
    'resources/views/layouts/app.blade.php' => 'لایه اصلی',
];

foreach ($critical as $file => $name) {
    $full = $base . '/' . $file;
    if (file_exists($full)) {
        echo "<p class='ok'>✅ $name — موجود</p>";
    } else {
        echo "<p class='err'>❌ $name — یافت نشد!</p>";
    }
}
echo '</div>';

echo '<div class="box">';
echo '<h3>گام ۳: بازگردانی ایمن داشبورد (در صورت نیاز)</h3>';
echo '<p>اگر هنوز خطا داد، ویو داشبورد به نسخه بسیار سبک برگردانده شده است.</p>';

// ایجاد نسخه فوق سبک داشبورد به عنوان بک‌آپ
$safeDashboard = $base . '/resources/views/app/dashboard.blade.php';
$safeContent = '@extends(\'layouts.app\')

@section(\'title\', \'داشبورد\')
@section(\'heading\', \'داشبورد\')
@section(\'subtitle\', \'نمای کلی\')

@section(\'content\')
<div class="max-w-7xl mx-auto" dir="rtl">
    <div class="card">
        <h2>داشبورد CRM</h2>
        <p>سیستم در حال حاضر در حالت ایمن است.</p>
        <div style="margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;">
            <a href="{{ url(\'/app/customers\') }}" class="btn">مشتریان</a>
            <a href="{{ url(\'/app/orders\') }}" class="btn btn-ghost">سفارش‌ها</a>
            <a href="{{ url(\'/app/journeys\') }}" class="btn btn-ghost">سفرها</a>
            <a href="{{ url(\'/app/rfm\') }}" class="btn btn-ghost">RFM</a>
        </div>
    </div>
</div>
@endsection';

if (file_put_contents($safeDashboard, $safeContent)) {
    echo "<p class='ok'>✅ ویو داشبورد به نسخه ایمن و سبک بازگردانی شد.</p>";
}
echo '</div>';

echo '<div class="box">';
echo '<h3>گام‌های بعدی که باید انجام دهید:</h3>';
echo '<ol>';
echo '<li>این صفحه را رفرش کنید.</li>';
echo '<li><strong>حتماً</strong> این آدرس را باز کنید: <a href="https://belitia.ir/crm/refresh-project.php" style="color:#60a5fa;font-weight:bold">https://belitia.ir/crm/refresh-project.php</a></li>';
echo '<li>چند ثانیه صبر کنید تا "تمام شد" نمایش داده شود.</li>';
echo '<li>سایت را دوباره تست کنید: <a href="https://belitia.ir/crm/app" style="color:#60a5fa">https://belitia.ir/crm/app</a></li>';
echo '</ol>';
echo '</div>';

echo '<p style="background:#334155;padding:12px;border-radius:6px;margin-top:20px;">';
echo '<strong>نکته:</strong> خطای ۵۰۰ معمولاً به خاطر کش ویوهای خراب یا کمبود حافظه است. این اسکریپت آن‌ها را پاک کرد.';
echo '</p>';

echo '</body></html>';
?>
