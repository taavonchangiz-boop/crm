<?php
// ULTRA SIMPLE - فقط ویرایش فایل (بدون لاراول)
header('Content-Type: text/html; charset=UTF-8');
echo '<!DOCTYPE html><html dir="rtl"><head><meta charset="UTF-8"><title>اصلاح برچسب‌ها</title>';
echo '<style>body{font-family:Tahoma;background:#f8fafc;padding:20px;color:#1e2937}.box{background:#fff;padding:16px;border-radius:10px;margin:12px 0;box-shadow:0 2px 4px rgba(0,0,0,.08)}.ok{background:#ecfdf5;color:#166534;border:1px solid #10b981}.err{background:#fee2e2;color:#991b1b;border:1px solid #ef4444}.btn{background:#0ea5e9;color:white;padding:10px 18px;border-radius:8px;text-decoration:none;margin:6px 4px;font-weight:600;display:inline-block}</style></head><body>';

echo '<h1>🇮🇷 اصلاح برچسب‌های انگلیسی</h1>';

$base = __DIR__;

// پاک کردن کش
$dirs = ['bootstrap/cache','storage/framework/cache','storage/framework/views'];
$cleared = 0;
foreach ($dirs as $d) {
    $p = $base.'/'.$d;
    if (is_dir($p)) {
        foreach (glob($p.'/*') as $f) {
            if (is_file($f)) { @unlink($f); $cleared++; }
        }
    }
}
echo "<div class='box ok'>✅ $cleared فایل کش پاک شد</div>";

// Workflow.php
$wf = $base.'/Modules/Automation/Entities/Workflow.php';
if (file_exists($wf)) {
    $c = file_get_contents($wf);
    $c = str_replace("'no_purchase_30d'  => 'سی روز بدون خرید'", "'no_purchase_30d'  => '۳۰ روز بدون خرید'", $c);
    $c = str_replace("'no_purchase_45d'  => 'چهل و پنج روز بدون خرید'", "'no_purchase_45d'  => '۴۵ روز بدون خرید'", $c);
    $c = str_replace("'no_purchase_60d'  => 'شصت روز بدون خرید'", "'no_purchase_60d'  => '۶۰ روز بدون خرید'", $c);
    $c = str_replace("'birthday_soon'    => 'نزدیک شدن تولد (هفت روز)'", "'birthday_soon'    => 'نزدیک شدن تولد (۷ روز)'", $c);
    $c = str_replace("'rfm.changed'      => 'تغییر گروه رفتاری مشتری'", "'rfm.changed'      => 'تغییر گروه رفتاری مشتری'", $c);
    file_put_contents($wf, $c);
    @touch($wf);
    echo "<div class='box ok'>✅ فایل Workflow.php اصلاح شد</div>";
}

// JourneyController
$ctrl = $base.'/Modules/Core/Http/Controllers/JourneyController.php';
if (file_exists($ctrl)) {
    $ct = file_get_contents($ctrl);
    $force = '    private function getEventLabel($event): string { $map = ["rfm.changed"=>"تغییر گروه رفتاری مشتری","no_purchase_30d"=>"۳۰ روز بدون خرید","no_purchase_45d"=>"۴۵ روز بدون خرید","no_purchase_60d"=>"۶۰ روز بدون خرید","birthday_soon"=>"نزدیک شدن تولد (۷ روز)"]; if(isset($map[$event])) return $map[$event]; return $event; }';
    $ct = preg_replace('/private function getEventLabel\([^)]+\)\s*\{[\s\S]*?\n    \}/', $force, $ct);
    file_put_contents($ctrl, $ct);
    @touch($ctrl);
    echo "<div class='box ok'>✅ تابع برچسب اصلاح شد</div>";
}

echo '<div class="box ok" style="margin-top:20px"><strong>✅ تمام شد</strong><br>۱. <a href="https://belitia.ir/crm/refresh-project.php" class="btn">refresh-project.php</a> را اجرا کن<br>۲. لیست سفرها را ببین</div>';
echo '<hr><a href="https://belitia.ir/crm/refresh-project.php" class="btn">refresh-project.php</a> <a href="https://belitia.ir/crm/app/journeys" class="btn">لیست سفرها</a>';
echo '</body></html>';