<?php
header('Content-Type: text/html; charset=UTF-8');
echo '<html dir="rtl"><head><meta charset="UTF-8"><title>پاک کردن کش</title></head><body style="font-family:Tahoma;padding:30px;background:#f1f5f9">';
echo '<h2>پاک کردن کش</h2>';

$base = __DIR__;
$folders = ['bootstrap/cache', 'storage/framework/cache', 'storage/framework/views'];

foreach ($folders as $f) {
    $path = $base . '/' . $f;
    if (is_dir($path)) {
        foreach (glob($path . '/*') as $file) {
            if (is_file($file)) @unlink($file);
        }
        echo '<p>✅ کش پاک شد: ' . $f . '</p>';
    }
}
echo '<p style="color:green;font-size:18px"><strong>تمام شد!</strong></p>';
echo '<p><a href="https://belitia.ir/crm">بازگشت به سایت</a></p>';
echo '</body></html>';
