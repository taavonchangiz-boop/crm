<?php
/**
 * اسکریپت کمکی برای فاز ۱ — پروفایل ۳۶۰ مشتری
 * اجرا در مرورگر: https://belitia.ir/crm/fix-customer360-now.php
 * سپس refresh-project.php را اجرا کنید.
 */

header('Content-Type: text/html; charset=UTF-8');
echo '<html dir="rtl"><head><meta charset="UTF-8"><title>به‌روزرسانی پروفایل ۳۶۰</title></head><body style="font-family:Tahoma;padding:30px;background:#0f172a;color:#e2e8f0;line-height:1.6">';

echo '<h2 style="color:#e0f2fe">✅ آماده‌سازی پروفایل ۳۶۰ مشتری (فاز ۱)</h2>';

$base = __DIR__;

// پاک کردن کش
$cacheFolders = [
    'bootstrap/cache',
    'storage/framework/cache',
    'storage/framework/views',
    'storage/framework/sessions',
];

foreach ($cacheFolders as $folder) {
    $path = $base . '/' . $folder;
    if (is_dir($path)) {
        $files = glob($path . '/*');
        $count = 0;
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
                $count++;
            }
        }
        echo "<p style='color:#4ade80'>کش پاک شد: <strong>$folder</strong> ($count فایل)</p>";
    }
}

// بررسی فایل‌های کلیدی
$checks = [
    'Modules/Core/Services/Customer360Service.php' => 'سرویس ۳۶۰',
    'Modules/Core/Entities/Customer.php' => 'مدل مشتری',
    'Modules/Core/Http/Controllers/DashboardController.php' => 'کنترلر داشبورد',
    'resources/views/app/customer360.blade.php' => 'ویو ۳۶۰',
    'resources/views/partials/360/header.blade.php' => 'پارتیال هدر',
    'resources/views/partials/360/stats.blade.php' => 'پارتیال آمار',
];

echo '<h3 style="margin-top:30px">بررسی فایل‌ها:</h3>';
foreach ($checks as $file => $label) {
    $full = $base . '/' . $file;
    if (file_exists($full)) {
        echo "<p style='color:#4ade80'>✅ $label — موجود</p>";
    } else {
        echo "<p style='color:#f87171'>❌ $label — یافت نشد</p>";
    }
}

echo '<hr style="margin:30px 0; border-color:#334155">';

echo '<h3>دستورالعمل اجرا:</h3>';
echo '<ol style="padding-right:20px">';
echo '<li>به این آدرس بروید: <a href="https://belitia.ir/crm/refresh-project.php" style="color:#60a5fa">https://belitia.ir/crm/refresh-project.php</a></li>';
echo '<li>صبر کنید تا پیام «تمام شد» نمایش داده شود.</li>';
echo '<li>به لیست مشتریان بروید و روی لینک «نمای ۳۶۰» کلیک کنید.</li>';
echo '</ol>';

echo '<p style="margin-top:30px;background:#1e2937;padding:14px;border-radius:8px;">';
echo '<strong>توجه:</strong> تمام تغییرات با متن فارسی ساده، تاریخ جلالی و اعداد فارسی پیاده‌سازی شده‌اند.';
echo '</p>';

echo '<p><a href="https://belitia.ir/crm/app/customers" style="background:#3b82f6;color:white;padding:10px 18px;text-decoration:none;border-radius:6px;display:inline-block">رفتن به لیست مشتریان</a></p>';

echo '</body></html>';
