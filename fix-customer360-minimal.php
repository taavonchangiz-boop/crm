<?php
/**
 * نسخه مینیمال و پایدار برای پروفایل ۳۶۰
 * این اسکریپت ویو مشتری ۳۶۰ را به نسخه بسیار ساده و بدون پیچیدگی برمی‌گرداند
 * اجرا: https://belitia.ir/crm/fix-customer360-minimal.php
 */

header('Content-Type: text/html; charset=UTF-8');
echo '<html dir="rtl"><head><meta charset="UTF-8"><title>تعمیر ۳۶۰</title></head><body style="font-family:Tahoma;background:#0f172a;color:#e2e8f0;padding:30px">';

echo '<h2>🔧 تعمیر پروفایل ۳۶۰ به نسخه پایدار</h2>';

$base = __DIR__;

// پاک کردن کش ویو
$viewDir = $base . '/storage/framework/views';
if (is_dir($viewDir)) {
    foreach (glob($viewDir . '/*') as $f) {
        if (is_file($f)) @unlink($f);
    }
    echo '<p style="color:#4ade80">✅ کش ویوها پاک شد</p>';
}

// ایجاد ویوی بسیار ساده و پایدار برای customer360
$simple360 = '@extends(\'layouts.app\')

@section(\'title\', \'نمای ۳۶۰ مشتری\')
@section(\'heading\', $customer->full_name ?? \'مشتری\')
@section(\'subtitle\', \'پروفایل کامل\')

@section(\'content\')
<div class="max-w-6xl mx-auto" dir="rtl">
    <div class="card mb-6">
        <h2>{{ $customer->full_name }}</h2>
        <p>{{ $customer->phone }} • {{ $customer->email ?? \'—\' }}</p>
        <div style="margin-top:12px;">
            <a href="{{ url(\'/app/customers/\' . $customer->id . \'/edit\') }}" class="btn btn-ghost">ویرایش</a>
            <a href="{{ url(\'/app/messages/create?customer_id=\' . $customer->id) }}" class="btn">ارسال پیام</a>
        </div>
    </div>

    <div class="grid grid-3 mb-6">
        <div class="card stat">
            <div class="num">@money($customer->lifetime_value ?? 0)</div>
            <div class="lbl">ارزش طول عمر</div>
        </div>
        <div class="card stat">
            <div class="num">@fa($customer->orders->count() ?? 0)</div>
            <div class="lbl">تعداد سفارش</div>
        </div>
        <div class="card stat">
            <div class="num">{{ $customer->getDaysSinceLastPurchase() ?? 0 }}</div>
            <div class="lbl">روز از آخرین خرید</div>
        </div>
    </div>

    <div class="card">
        <h3>سفارش‌های اخیر</h3>
        @if($customer->orders->count())
            <ul style="list-style:none;padding:0;">
            @foreach($customer->orders->sortByDesc(\'placed_at\')->take(8) as $order)
                <li style="padding:8px 0;border-bottom:1px solid #334155;">
                    سفارش #{{ $order->number ?? $order->id }} — @money($order->total)
                    <span class="badge">{{ $order->status }}</span>
                </li>
            @endforeach
            </ul>
        @else
            <p>سفارشی ثبت نشده.</p>
        @endif
    </div>

    <div style="margin-top:20px;">
        <a href="{{ url(\'/app/customers\') }}" class="btn btn-ghost">بازگشت به لیست مشتریان</a>
    </div>
</div>
@endsection';

file_put_contents($base . '/resources/views/app/customer360.blade.php', $simple360);
echo '<p style="color:#4ade80">✅ ویو customer360 به نسخه مینیمال و پایدار بازگردانی شد.</p>';

echo '<hr style="margin:30px 0;border-color:#334155">';
echo '<p><strong>حالا این کارها را انجام دهید:</strong></p>';
echo '<ol>';
echo '<li><a href="https://belitia.ir/crm/refresh-project.php" style="color:#60a5fa">refresh-project.php را اجرا کنید</a></li>';
echo '<li>سایت را تست کنید: <a href="https://belitia.ir/crm/app/customers" style="color:#60a5fa">لیست مشتریان</a></li>';
echo '</ol>';

echo '</body></html>';
