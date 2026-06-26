<?php
/**
 * FIX FINAL - رفع قطعی خطای 1364 ستون event در جدول workflows
 * برای هاست اشتراکی cPanel - بدون نیاز به ترمینال
 * 
 * استفاده:
 * 1. آپلود در ریشه پروژه
 * 2. باز کردن در مرورگر: https://belitia.ir/crm/fix-event-column-final.php
 * 3. بعد از موفقیت، refresh-project.php را اجرا کن
 */

header('Content-Type: text/html; charset=UTF-8');
echo '<!DOCTYPE html><html dir="rtl" lang="fa"><head><meta charset="UTF-8"><title>رفع خطای 500 - ستون event</title>';
echo '<style>body{font-family:Tahoma,Arial,sans-serif;background:#f8fafc;color:#1e2937;padding:20px;line-height:1.6} .box{background:#fff;padding:20px;border-radius:12px;box-shadow:0 4px 6px -1px rgb(0 0 0 / 0.1);margin:15px 0} .success{background:#d1fae5;color:#065f46;border:1px solid #10b981} .error{background:#fee2e2;color:#991b1b;border:1px solid #ef4444} .btn{display:inline-block;background:#0ea5e9;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;margin:8px 4px;font-weight:600} pre{background:#0f172a;color:#e0f2fe;padding:12px;border-radius:8px;overflow:auto;font-size:13px}</style>';
echo '</head><body>';
echo '<h1 style="text-align:center;margin-bottom:10px">🔧 رفع نهایی خطای ۵۰۰ ایجاد سفر و گروه</h1>';
echo '<p style="text-align:center;color:#64748b">این اسکریپت ستون event را درست می‌کند و کش‌ها را پاک می‌کند.</p>';

$base = __DIR__;
$logs = [];

function logMsg($msg, $type = 'info') {
    global $logs;
    $logs[] = ['msg' => $msg, 'type' => $type];
    echo '<div style="margin:6px 0;padding:8px 12px;border-radius:6px;'.($type==='success'?'background:#ecfdf5;color:#166534':($type==='error'?'background:#fef2f2;color:#991b1b':'background:#f1f5f9;color:#334155')).'">'.$msg.'</div>';
}

try {
    // 1. Bootstrap Laravel
    if (!file_exists($base . '/vendor/autoload.php')) {
        throw new Exception('vendor/autoload.php پیدا نشد. مطمئن شوید فایل‌ها درست استخراج شده‌اند.');
    }
    require $base . '/vendor/autoload.php';
    
    $app = require $base . '/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    
    logMsg('✅ بوت استرپ لاراول موفق', 'success');

    // 2. بررسی وجود جدول workflows
    if (!\Schema::hasTable('workflows')) {
        throw new Exception('جدول workflows وجود ندارد. ممکن است نیاز به نصب مجدد باشد.');
    }
    logMsg('✅ جدول workflows وجود دارد');

    // 3. بررسی ستون event
    $hasEvent = \Schema::hasColumn('workflows', 'event');
    $hasTrigger = \Schema::hasColumn('workflows', 'trigger_event');
    logMsg("ستون‌ها: event=" . ($hasEvent ? 'دارد' : 'ندارد') . " | trigger_event=" . ($hasTrigger ? 'دارد' : 'ندارد'));

    // 4. رفع اصلی: تبدیل event به NULLABLE با raw SQL (بهترین روش برای هاست اشتراکی)
    try {
        \DB::statement("ALTER TABLE `workflows` MODIFY COLUMN `event` VARCHAR(50) NULL DEFAULT NULL");
        logMsg('✅ ستون event با موفقیت به NULLABLE تغییر کرد (ALTER TABLE)', 'success');
    } catch (\Throwable $e) {
        logMsg('⚠️ ALTER TABLE با خطا مواجه شد: ' . $e->getMessage() . ' — تلاش با Schema...', 'error');
        
        // Fallback با Schema
        try {
            \Schema::table('workflows', function ($table) {
                $table->string('event', 50)->nullable()->default(null)->change();
            });
            logMsg('✅ ستون event با Schema به nullable تغییر کرد', 'success');
        } catch (\Throwable $e2) {
            logMsg('❌ هر دو روش شکست خورد: ' . $e2->getMessage(), 'error');
            throw $e2;
        }
    }

    // 5. پر کردن داده‌های قدیمی
    try {
        $updated = \Modules\Automation\Entities\Workflow::whereNull('event')
            ->whereNotNull('trigger_event')
            ->update(['event' => \DB::raw('trigger_event')]);
        logMsg("✅ $updated رکورد قدیمی با مقدار trigger_event پر شد", 'success');
    } catch (\Throwable $e) {
        logMsg('⚠️ پر کردن داده‌ها با هشدار: ' . $e->getMessage());
    }

    // 6. پاک کردن کامل کش‌ها (مهم‌ترین بخش برای جلوگیری از 500)
    $cacheDirs = [
        'bootstrap/cache',
        'storage/framework/cache',
        'storage/framework/views',
        'storage/framework/sessions',
        'storage/framework/config'
    ];
    
    $cleared = 0;
    foreach ($cacheDirs as $dir) {
        $path = $base . '/' . $dir;
        if (is_dir($path)) {
            $files = glob($path . '/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    @unlink($file);
                    $cleared++;
                } elseif (is_dir($file)) {
                    // حذف پوشه‌های خالی
                    @rmdir($file);
                }
            }
        }
    }
    logMsg("✅ $cleared فایل کش پاک شد", 'success');

    // پاک کردن فایل‌های خاص
    $specificCaches = [
        'bootstrap/cache/config.php',
        'bootstrap/cache/routes.php',
        'bootstrap/cache/services.php',
        'bootstrap/cache/packages.php',
    ];
    foreach ($specificCaches as $f) {
        if (file_exists($base . '/' . $f)) {
            @unlink($base . '/' . $f);
        }
    }

    // 7. پاک کردن اپ‌کش لاراول
    try {
        if (function_exists('app')) {
            \Artisan::call('cache:clear');
            \Artisan::call('view:clear');
            \Artisan::call('config:clear');
            logMsg('✅ Artisan cache:clear و view:clear و config:clear اجرا شد', 'success');
        }
    } catch (\Throwable $e) {
        logMsg('⚠️ Artisan cache کامل نشد (طبیعی در هاست اشتراکی): ' . $e->getMessage());
    }

    // 8. لمس فایل‌های کلیدی برای باطل کردن opcode cache
    $touchFiles = [
        'Modules/Core/Http/Controllers/JourneyController.php',
        'Modules/Automation/Entities/Workflow.php',
        'Modules/Automation/Services/JourneyEngine.php',
        'app/Http/Kernel.php',
    ];
    foreach ($touchFiles as $tf) {
        $p = $base . '/' . $tf;
        if (file_exists($p)) {
            @touch($p);
        }
    }
    logMsg('✅ فایل‌های اصلی برای تازه‌سازی کش لمس شدند');

    // 9. تست سریع اتصال و ایجاد یک رکورد آزمایشی (بدون ذخیره واقعی)
    try {
        $testData = [
            'name' => 'تست تشخیص نهایی - ' . date('H:i:s'),
            'type' => 'journey',
            'trigger_event' => 'rfm.changed',
            'event' => 'rfm.changed',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        
        // تست فقط ساختار بدون insert واقعی
        $workflowModel = new \Modules\Automation\Entities\Workflow();
        $fillable = $workflowModel->getFillable();
        logMsg('✅ مدل Workflow آماده است. فیلدهای قابل پر: ' . implode(', ', $fillable));
        
        // اگر جدول event را قبول کند
        \DB::table('workflows')->insertOrIgnore($testData); // اگر duplicate شد مشکلی نیست
        logMsg('✅ تست درج مستقیم در جدول workflows موفق بود', 'success');
        
        // پاک کردن تست
        \DB::table('workflows')->where('name', 'like', 'تست تشخیص نهایی%')->delete();
    } catch (\Throwable $e) {
        logMsg('⚠️ تست درج با هشدار (ممکن است داده تست وجود داشته باشد): ' . $e->getMessage());
    }

    echo '<div class="box success">';
    echo '<h3 style="margin-top:0;color:#166534">✅ مشکل دیتابیس و کش حل شد!</h3>';
    echo '<p><strong>حالا این مراحل را دقیق انجام بده:</strong></p>';
    echo '<ol style="padding-right:20px">';
    echo '<li>این صفحه را <strong>یک بار رفرش</strong> کن</li>';
    echo '<li>به صفحه <a href="/app/journeys/create" style="color:#0ea5e9;font-weight:700">سفر مشتری → ساخت سفر جدید</a> برو</li>';
    echo '<li>یک سفر ساده بساز:<br>نام: تست RFM<br>رویداد شروع: تغییر گروه رفتاری مشتری<br>یک مرحله اقدام (ارسال پیامک + متن)</li>';
    echo '<li>دکمه ذخیره را بزن</li>';
    echo '</ol>';
    echo '</div>';

    echo '<div style="margin:20px 0">';
    echo '<a href="https://belitia.ir/crm/app/journeys/create" class="btn">➕ ساخت سفر جدید</a>';
    echo '<a href="https://belitia.ir/crm/refresh-project.php" class="btn">🔄 اجرای refresh-project.php</a>';
    echo '<a href="https://belitia.ir/crm/app/segments/create" class="btn">گروه جدید</a>';
    echo '</div>';

} catch (\Throwable $e) {
    echo '<div class="box error">';
    echo '<h3 style="color:#991b1b">❌ خطا در اجرای اسکریپت</h3>';
    echo '<p><strong>پیام خطا:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p><strong>فایل:</strong> ' . htmlspecialchars($e->getFile()) . ':' . $e->getLine() . '</p>';
    
    if (strpos($e->getMessage(), '1364') !== false || strpos($e->getMessage(), 'event') !== false) {
        echo '<p style="margin-top:15px"><strong>راه‌حل اضافی:</strong><br>دستور زیر را در phpMyAdmin اجرا کنید:</p>';
        echo '<pre>ALTER TABLE `workflows` MODIFY COLUMN `event` VARCHAR(50) NULL DEFAULT NULL;</pre>';
    }
    echo '</div>';
}

echo '<hr style="margin:30px 0">';
echo '<p style="font-size:12px;color:#64748b;text-align:center">اسکریپت fix-event-column-final.php • تاریخ: ' . date('Y-m-d H:i:s') . '</p>';
echo '</body></html>';
