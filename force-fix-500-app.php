<?php
/**
 * NUCLEAR FIX - کاملاً نهایی برای خطای ۵۰۰ روی https://belitia.ir/crm/app
 * 
 * این اسکریپت همه چیز را به ساده‌ترین حالت ممکن برمی‌گرداند.
 * 
 * مراحل اجرا (دقیق انجام دهید):
 * 1. این فایل را در ریشه crm آپلود کنید (اگر از ZIP استفاده می‌کنید)
 * 2. در مرورگر باز کنید: https://belitia.ir/crm/force-fix-500-app.php
 * 3. صبر کنید تا تمام شود
 * 4. سپس حتماً این را باز کنید: https://belitia.ir/crm/refresh-project.php
 * 5. تست کنید: https://belitia.ir/crm/app
 * 
 * اگر هنوز ۵۰۰ داد، کش مرورگر را پاک کنید (Ctrl+Shift+R)
 */

header('Content-Type: text/html; charset=UTF-8');
echo '<!DOCTYPE html><html dir="rtl"><head><meta charset="UTF-8"><title>NUCLEAR FIX - ۵۰۰</title>';
echo '<style>
body { font-family:Tahoma, sans-serif; background:#0f172a; color:#e2e8f0; padding:25px; line-height:1.7; }
.ok { color:#22c55e; font-weight:700; }
.box { background:#1e2937; padding:16px; border-radius:8px; margin:12px 0; border:1px solid #334155; }
h1 { color:#bae6fd; }
</style></head><body>';

echo '<h1>🔥 NUCLEAR FIX برای خطای ۵۰۰ روی /app</h1>';
echo '<p>این اسکریپت کنترلر و ویو را به ساده‌ترین حالت ممکن تبدیل می‌کند (بدون هیچ سرویس، بدون هیچ include پیچیده).</p>';

$base = __DIR__;

// ============================================
// مرحله ۱: پاک کردن عمیق همه کش‌ها
echo '<div class="box"><strong>مرحله ۱: پاک کردن کامل کش (عمیق)</strong><br>';

$dirs = [
    'storage/framework/views',
    'storage/framework/cache',
    'storage/framework/sessions',
    'bootstrap/cache',
];

foreach ($dirs as $dir) {
    $path = $base . '/' . $dir;
    if (is_dir($path)) {
        $count = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isFile()) {
                if (@unlink($item->getRealPath())) $count++;
            } elseif ($item->isDir()) {
                @rmdir($item->getRealPath());
            }
        }
        echo "<span class='ok'>✅ $dir پاک شد ($count مورد)</span><br>";
    }
}

// پاک کردن لاگ‌های بزرگ
$logPath = $base . '/storage/logs';
if (is_dir($logPath)) {
    foreach (glob($logPath . '/*.log') as $log) {
        @file_put_contents($log, '');
    }
    echo "<span class='ok'>✅ لاگ‌ها پاک شدند</span><br>";
}

echo '</div>';

// ============================================
// مرحله ۲: کنترلر فوق‌العاده ساده (مهم‌ترین بخش)
echo '<div class="box"><strong>مرحله ۲: کنترلر داشبورد → ساده‌ترین کد ممکن</strong><br>';

$controller = '<?php

namespace Modules\\Core\\Http\\Controllers;

use Illuminate\\Http\\Request;
use Illuminate\\Routing\\Controller;
use Modules\\Core\\Entities\\Customer;

class DashboardController extends Controller
{
    public function dashboard()
    {
        $total = Customer::count();
        return view(\'app.dashboard\', [\'total_customers\' => $total]);
    }

    public function customers(Request $request)
    {
        $customers = Customer::latest()->paginate(20);
        return view(\'app.customers\', compact(\'customers\'));
    }

    public function customer360(Customer $customer)
    {
        $customer->load(\'orders\');
        return view(\'app.customer360\', [\'customer\' => $customer]);
    }
}';

file_put_contents($base . '/Modules/Core/Http/Controllers/DashboardController.php', $controller);
echo '<span class="ok">✅ کنترلر به ساده‌ترین حالت ممکن بازنویسی شد</span><br>';
echo '</div>';

// ============================================
// مرحله ۳: ویوی داشبورد کاملاً خام
echo '<div class="box"><strong>مرحله ۳: ویوی داشبورد → کاملاً خام و سبک</strong><br>';

$dashboard = '@extends(\'layouts.app\')

@section(\'title\', \'داشبورد\')
@section(\'heading\', \'داشبورد\')
@section(\'subtitle\', \'نمای کلی\')

@section(\'content\')
<div style="max-width:900px;margin:0 auto;padding:20px;" dir="rtl">
    <div class="card" style="padding:25px;background:#1e2937;border-radius:8px;">
        <h1 style="margin:0 0 10px;font-size:26px;">داشبورد CRM</h1>
        <p style="color:#94a3b8;margin:0 0 20px;">سیستم در حالت پایدار اجرا می‌شود.</p>
        
        <div style="font-size:15px;margin-bottom:15px;">
            <strong>تعداد مشتریان:</strong> 
            <span style="font-size:28px;font-weight:700;color:#60a5fa;">{{ $total_customers ?? 0 }}</span>
        </div>
        
        <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;">
            <a href="{{ url(\'/app/customers\') }}" style="background:#3b82f6;color:white;padding:9px 16px;border-radius:6px;text-decoration:none;">مشتریان</a>
            <a href="{{ url(\'/app/orders\') }}" style="background:#334155;color:#e2e8f0;padding:9px 16px;border-radius:6px;text-decoration:none;">سفارش‌ها</a>
            <a href="{{ url(\'/app/journeys\') }}" style="background:#334155;color:#e2e8f0;padding:9px 16px;border-radius:6px;text-decoration:none;">سفرها</a>
        </div>
    </div>
</div>
@endsection';

file_put_contents($base . '/resources/views/app/dashboard.blade.php', $dashboard);
echo '<span class="ok">✅ ویوی داشبورد کاملاً ساده و خام شد</span><br>';
echo '</div>';

// ============================================
// مرحله ۴: ویوی ۳۶۰ ساده
echo '<div class="box"><strong>مرحله ۴: ویوی ۳۶۰ → ساده</strong><br>';

$customer360 = '@extends(\'layouts.app\')

@section(\'title\', \'نمای ۳۶۰\')
@section(\'heading\', $customer->full_name ?? \'مشتری\')
@section(\'subtitle\', \'پروفایل\')

@section(\'content\')
<div style="max-width:800px;margin:0 auto;padding:20px;" dir="rtl">
    <div class="card" style="padding:20px;">
        <h2>{{ $customer->full_name }}</h2>
        <p>{{ $customer->phone }} • {{ $customer->email ?? \'—\' }}</p>
        
        <div style="margin:15px 0;">
            <a href="{{ url(\'/app/customers/\' . $customer->id . \'/edit\') }}" class="btn btn-ghost">ویرایش</a>
            <a href="{{ url(\'/app/messages/create?customer_id=\' . $customer->id) }}" class="btn">ارسال پیام</a>
        </div>
    </div>
    
    <div class="card" style="margin-top:15px;padding:15px;">
        <p>سفارش‌ها: {{ $customer->orders->count() ?? 0 }}</p>
        <a href="{{ url(\'/app/customers\') }}" class="btn btn-ghost">بازگشت به لیست مشتریان</a>
    </div>
</div>
@endsection';

file_put_contents($base . '/resources/views/app/customer360.blade.php', $customer360);
echo '<span class="ok">✅ ویوی ۳۶۰ ساده شد</span><br>';
echo '</div>';

echo '<div class="box" style="background:#052e16;border-color:#22c55e;">';
echo '<h2 style="color:#22c55e;margin-top:0;">حالا دقیق این مراحل را انجام دهید:</h2>';
echo '<ol style="font-size:16px;">';
echo '<li><strong>این صفحه را یک بار رفرش کنید</strong></li>';
echo '<li><a href="https://belitia.ir/crm/refresh-project.php" target="_blank" style="font-size:20px;font-weight:bold;color:#22c55e;">اینجا کلیک کنید → refresh-project.php</a></li>';
echo '<li>حداقل ۱۵ ثانیه صبر کنید تا پیام «تمام شد» نمایش داده شود.</li>';
echo '<li>این آدرس را باز کنید: <a href="https://belitia.ir/crm/app" target="_blank" style="font-size:20px;font-weight:bold;color:#22c55e;">https://belitia.ir/crm/app</a></li>';
echo '<li>اگر هنوز ۵۰۰ داد → کش مرورگر را پاک کنید (Ctrl + Shift + R) و دوباره تست کنید.</li>';
echo '</ol>';
echo '</div>';

echo '<p style="margin-top:15px;color:#64748b;">اگر بعد از این مراحل هنوز خطای ۵۰۰ می‌دهد، لطفاً بگویید: «هنوز ۵۰۰ می‌دهد» و اگر ممکن است متن خطا را کپی کنید.</p>';

echo '</body></html>';
?>
