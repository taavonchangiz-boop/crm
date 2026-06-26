<?php
/**
 * =====================================================
 * CRM CLEANUP SCRIPT - حذف فایل‌های زائد (فاز ۱)
 * =====================================================
 * 
 * این اسکریپت تمام فایل‌های موقتی، اسکریپت‌های apply/fix/run و فایل‌های duplicate را حذف می‌کند.
 * 
 * نحوه استفاده:
 * 1. این فایل را به نام cleanup-crm-junk.php در ریشه CRM آپلود کنید.
 * 2. در مرورگر باز کنید: https://belitia.ir/crm/cleanup-crm-junk.php
 * 3. روی دکمه حذف کلیک کنید.
 * 4. بعد از اتمام، فایل cleanup-crm-junk.php را حذف کنید.
 * 5. سپس refresh-project.php را اجرا کنید.
 */

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html dir="rtl">
<head>
<meta charset="UTF-8">
<title>پاکسازی فایل‌های زائد CRM</title>
<style>
body { font-family: Tahoma, sans-serif; background:#0f172a; color:#e2e8f0; padding:25px; line-height:1.7; }
.container { max-width: 920px; margin: auto; }
h1 { color:#bae6fd; }
.box { background:#1e2937; border:1px solid #334155; border-radius:10px; padding:20px; margin:15px 0; }
.success { color:#22c55e; }
.danger { color:#ef4444; }
.file-list { background:#0f172a; padding:12px; border-radius:6px; font-family:monospace; font-size:13px; max-height:320px; overflow:auto; margin:10px 0; }
.btn { background:#22c55e; color:#0f172a; border:0; padding:14px 28px; font-size:16px; font-weight:bold; border-radius:8px; cursor:pointer; }
.btn:hover { background:#16a34a; }
.stat { display:inline-block; background:#0f172a; padding:8px 16px; border-radius:6px; margin-right:12px; }
</style>
</head>
<body>
<div class="container">
<h1>🧹 پاکسازی فایل‌های زائد CRM</h1>

<div class="box">
<p><strong>این اسکریپت فقط فایل‌های موقتی و زائد را حذف می‌کند.</strong></p>
<p>فایل‌های واقعی پروژه (ویوها، کنترلرها، سرویس‌ها، مایگریشن‌ها) دست‌نخورده باقی می‌مانند.</p>
</div>

<?php
$base = __DIR__;

// ==================== لیست دقیق فایل‌های هدف برای حذف ====================
$junkPatterns = [
    'apply-*.php',
    'fix-*.php',
    'run-*.php',
    'restore-*.php',
    'force-*.php',
    'index.php',
    'test-*.php',
    'create-sample-*.php',
    'diagnose-*.php',
    'final-real-*.php',
    'ultimate-*.php',
    'replace-engine.php',
    '*.zip',
];

$rfmJunk = [
    'resources/views/app/rfm.blade.php',
    'resources/views/app/rfm_lite.blade.php',
    'resources/views/app/rfm_ultra.blade.php',
];

// جمع‌آوری فایل‌ها
$toDelete = [];

foreach ($junkPatterns as $pat) {
    foreach (glob($base . '/' . $pat) as $f) {
        $name = basename($f);
        if (in_array($name, ['refresh-project.php', 'cleanup-crm-junk.php'])) continue;
        $toDelete[] = $f;
    }
}

foreach ($rfmJunk as $rel) {
    $full = $base . '/' . $rel;
    if (file_exists($full)) $toDelete[] = $full;
}

$toDelete = array_unique($toDelete);

// نمایش لیست
if (empty($toDelete)) {
    echo '<div class="box"><p class="success">✅ هیچ فایل زائدی پیدا نشد. پروژه تمیز است.</p></div>';
} else {
    echo '<div class="box">';
    echo '<h3>فایل‌های پیدا شده برای حذف (' . count($toDelete) . ' مورد):</h3>';
    echo '<div class="file-list">';
    foreach ($toDelete as $f) {
        echo htmlspecialchars(str_replace($base.'/', '', $f)) . "<br>";
    }
    echo '</div>';
    echo '</div>';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_delete'])) {
        echo '<div class="box">';
        echo '<h3>در حال حذف...</h3>';
        echo '<div class="file-list">';
        $deleted = 0;
        foreach ($toDelete as $f) {
            $rel = str_replace($base.'/', '', $f);
            if (@unlink($f)) {
                echo '<span class="success">✅ ' . htmlspecialchars($rel) . '</span><br>';
                $deleted++;
            } else {
                echo '<span class="danger">❌ خطا: ' . htmlspecialchars($rel) . '</span><br>';
            }
        }
        echo '</div>';
        echo '<div class="stat">تعداد حذف شده: <strong class="success">' . $deleted . '</strong></div>';
        echo '</div>';

        echo '<div class="box" style="border:2px solid #22c55e;">';
        echo '<h3 class="success">پاکسازی انجام شد!</h3>';
        echo '<ol>';
        echo '<li><a href="refresh-project.php" style="color:#22c55e;font-weight:bold;">refresh-project.php را اجرا کنید</a></li>';
        echo '<li>مرورگر را با Ctrl + Shift + R رفرش کنید</li>';
        echo '<li>این فایل <code>cleanup-crm-junk.php</code> را از هاست حذف کنید</li>';
        echo '</ol>';
        echo '</div>';
    } else {
        echo '<div class="box">';
        echo '<form method="post">';
        echo '<button type="submit" name="do_delete" class="btn">🗑️ حذف ' . count($toDelete) . ' فایل زائد</button>';
        echo '</form>';
        echo '<p style="margin-top:15px;color:#f59e0b;">⚠️ این عملیات غیرقابل بازگشت است.</p>';
        echo '</div>';
    }
}
?>

<div class="box">
<h3>لیست دقیق فایل‌هایی که حذف می‌شوند</h3>
<ul>
    <li>تمام فایل‌های <code>apply-*.php</code></li>
    <li>تمام فایل‌های <code>fix-*.php</code></li>
    <li>تمام فایل‌های <code>run-*.php</code></li>
    <li>تمام فایل‌های <code>force-*.php</code></li>
    <li>تمام فایل‌های <code>restore-*.php</code></li>
    <li><code>index.php</code> (نسخه اضافی)</li>
    <li>فایل‌های تست و موقتی</li>
    <li>تمام فایل‌های <code>*.zip</code> در ریشه</li>
    <li>نسخه‌های duplicate RFM:
        <ul>
            <li>rfm.blade.php</li>
            <li>rfm_lite.blade.php</li>
            <li>rfm_ultra.blade.php</li>
        </ul>
    </li>
</ul>
<p><strong>فایل‌هایی که هرگز حذف نمی‌شوند:</strong></p>
<ul>
    <li><code>refresh-project.php</code></li>
    <li><code>rfm_safe.blade.php</code></li>
    <li>تمام فایل‌های واقعی CRM (views, controllers, services, modules و ...)</li>
</ul>
</div>

</div>
</body>
</html>
