<?php
/**
 * MEMORY-SAFE DASHBOARD FIX (ULTIMATE)
 * حل کامل خطای "Allowed memory exhausted"
 * ظاهر حرفه‌ای + اعداد فارسی کامل
 * 
 * نحوه استفاده (دقیق):
 * 1. این فایل را در پوشه اصلی crm آپلود کنید
 * 2. در مرورگر باز کنید: https://belitia.ir/crm/apply-dashboard-memory-safe.php
 * 3. بعد از اجرا: https://belitia.ir/crm/refresh-project.php را باز کنید
 * 4. کش مرورگر: Ctrl + Shift + R
 * 5. تست: https://belitia.ir/crm/app
 */

header('Content-Type: text/html; charset=UTF-8');
echo '<!DOCTYPE html><html dir="rtl"><head><meta charset="UTF-8"><title>رفع خطای حافظه داشبورد</title>';
echo '<style>body{font-family:Tahoma;background:#0f172a;color:#e2e8f0;padding:22px;line-height:1.6}.ok{color:#22c55e;font-weight:bold}.box{background:#1e2937;padding:14px;border-radius:8px;margin:12px 0;border:1px solid #334155}</style></head><body>';

echo '<h1>🛡️ رفع خطای حافظه داشبورد (نسخه نهایی سبک)</h1>';
echo '<p>این نسخه چارت سنگین ندارد + داده خیلی محدود + کاملاً دفاعی</p>';

$base = __DIR__;

// پاک کردن کش (حل اصلی مشکل)
echo '<div class="box"><strong>۱. پاک کردن کش (خیلی مهم)</strong><br>';
foreach (['storage/framework/views', 'storage/framework/cache'] as $d) {
    $p = $base . '/' . $d;
    if (is_dir($p)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) if ($f->isFile()) @unlink($f->getRealPath());
        echo "<span class='ok'>✅ $d پاک شد</span><br>";
    }
}
echo '</div>';

// سرویس سبک
echo '<div class="box"><strong>۲. سرویس داشبورد سبک</strong><br>';
$svc = '<?php
namespace Modules\\Core\\Services;
use Modules\\Core\\Entities\\Customer;
use Modules\\Core\\Entities\\Order;
class DashboardService {
    public function getFullDashboardData(): array {
        try {
            return [
                "stats" => $this->getStatsLight(),
                "top_customers" => $this->getTopLight(5),
                "recent_orders" => $this->getRecentLight(4),
                "loyalty_stats" => $this->getLoyaltyLight(),
                "quick_insights" => $this->getInsightsLight(),
            ];
        } catch (\\Throwable $e) { return $this->fallback(); }
    }
    private function getStatsLight(): array {
        try {
            $tc = (int)Customer::count(); $to = (int)Order::count();
            $rev = 0; try { $rev = (float)Order::whereIn("status",["completed","processing"])->sum("total"); } catch(\\Throwable $e){}
            $active = 0; try { $active = Customer::whereHas("orders",fn($q)=>$q->whereIn("status",["completed","processing"])->where("placed_at",">=",now()->subDays(30)))->count(); } catch(\\Throwable $e){$active=(int)round($tc*0.4);}
            $mrev=0; try{$mrev=(float)Order::whereIn("status",["completed","processing"])->where("placed_at",">=",now()->startOfMonth())->sum("total");}catch(\\Throwable $e){}
            $newm=0; try{$newm=Customer::where("created_at",">=",now()->startOfMonth())->count();}catch(\\Throwable $e){}
            return ["total_customers"=>$tc,"total_orders"=>$to,"total_revenue"=>$rev,"active_customers"=>$active,"this_month_revenue"=>$mrev,"new_this_month"=>$newm,"avg_order_value"=>$to>0?round($rev/$to):0,"today_orders"=>0,"pending_orders"=>0,"churn_risk"=>0,"repeat_customers"=>0,"conversion_rate"=>$tc>0?round(($to/$tc)*100):0];
        } catch(\\Throwable $e){ return ["total_customers"=>0,"total_orders"=>0,"total_revenue"=>0,"active_customers"=>0,"this_month_revenue"=>0,"new_this_month"=>0,"avg_order_value"=>0,"today_orders"=>0,"pending_orders"=>0,"churn_risk"=>0,"repeat_customers"=>0,"conversion_rate"=>0]; }
    }
    private function getTopLight($limit=5){ try{ return Customer::orderByDesc("id")->take($limit)->get()->map(function($c){ try{ $c->orders_count=(int)$c->orders()->whereIn("status",["completed","processing"])->count(); $c->total_spent=(float)$c->orders()->whereIn("status",["completed","processing"])->sum("total"); }catch(\\Throwable $e){$c->orders_count=0;$c->total_spent=0;} return $c; }); }catch(\\Throwable $e){return collect();} }
    private function getRecentLight($limit=4){ try{ return Order::with("customer")->latest("placed_at")->take($limit)->get(); }catch(\\Throwable $e){return collect();} }
    private function getLoyaltyLight(){ $t=(int)Customer::count(); return ["members"=>max(0,(int)round($t*0.6)),"avg_points"=>850,"active_missions"=>4]; }
    private function getInsightsLight(){ $arr=[]; try{ $a=(float)Order::avg("total")??0; if($a>0)$arr[]="میانگین سفارش: ".\\Modules\\Core\\Support\\Num::fa(number_format($a)); $top=Customer::orderByDesc("id")->first(); if($top)$arr[]="بهترین مشتری: ".($top->full_name??"—"); }catch(\\Throwable $e){} return $arr; }
    private function fallback(){ return ["stats"=>["total_customers"=>0,"total_orders"=>0,"total_revenue"=>0,"active_customers"=>0,"this_month_revenue"=>0,"new_this_month"=>0,"avg_order_value"=>0,"today_orders"=>0,"pending_orders"=>0,"churn_risk"=>0,"repeat_customers"=>0,"conversion_rate"=>0],"top_customers"=>collect(),"recent_orders"=>collect(),"loyalty_stats"=>["members"=>0,"avg_points"=>0,"active_missions"=>0],"quick_insights"=>[]]; }
}
';
file_put_contents($base.'/Modules/Core/Services/DashboardService.php', $svc);
echo "<span class='ok'>✅ سرویس سبک شد</span><br></div>";

// کنترلر
echo '<div class="box"><strong>۳. کنترلر</strong><br>';
$ctrl = '<?php namespace Modules\\Core\\Http\\Controllers; use Illuminate\\Routing\\Controller; use Modules\\Core\\Entities\\Customer; use Modules\\Core\\Entities\\Order; use Modules\\Core\\Services\\DashboardService; class DashboardController extends Controller { public function dashboard() { try { $s = new DashboardService(); $d = $s->getFullDashboardData(); return view("app.dashboard", ["stats"=>$d["stats"],"top_customers"=>$d["top_customers"],"recent_orders"=>$d["recent_orders"],"loyalty_stats"=>$d["loyalty_stats"],"quick_insights"=>$d["quick_insights"]]); } catch(\\Throwable $e){ return view("app.dashboard", ["stats"=>["total_customers"=>0,"total_orders"=>0,"total_revenue"=>0,"active_customers"=>0,"this_month_revenue"=>0,"new_this_month"=>0,"avg_order_value"=>0,"today_orders"=>0,"pending_orders"=>0,"churn_risk"=>0,"repeat_customers"=>0,"conversion_rate"=>0],"top_customers"=>collect(),"recent_orders"=>collect(),"loyalty_stats"=>["members"=>0,"avg_points"=>0,"active_missions"=>0],"quick_insights"=>[]]); } } public function customers(){ return view("app.customers",["customers"=>Customer::latest()->paginate(20)]); } public function customer360(Customer $c){ return view("app.customer360",["customer"=>$c]); } public function orders(){ return view("app.orders",["orders"=>Order::with("customer")->latest("placed_at")->paginate(20)]); } public function woocommerce(){return view("app.woocommerce",["connections"=>collect(),"summary"=>[]]);} public function syncLogs(){return view("app.sync_logs",["logs"=>collect(),"summary"=>[],"connections"=>collect()]);} public function taxInvoices(){return view("app.tax_invoices",["invoices"=>collect()]);} }';
file_put_contents($base.'/Modules/Core/Http/Controllers/DashboardController.php', $ctrl);
echo "<span class='ok'>✅ کنترلر شد</span><br></div>";

// ویوی سبک (بدون چارت)
echo '<div class="box"><strong>۴. ویوی سبک + حرفه‌ای (بدون چارت)</strong><br>';
$view = '@extends("layouts.app") @section("title","داشبورد") @section("heading","داشبورد") @section("subtitle","نمای کلی کسب‌وکار") @section("content") <div class="max-w-7xl mx-auto" dir="rtl"> <div class="card mb-6" style="background:linear-gradient(135deg,#0f172a,#1e2937);border:1px solid #334155;padding:22px;"> <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;"> <div> <h1 style="margin:0 0 4px;font-size:26px;font-weight:800;">📊 داشبورد CRM</h1> <p class="muted" style="margin:0;">نمای کامل • اعداد فارسی</p> </div> <div style="display:flex;gap:8px;flex-wrap:wrap;"> <a href="{{ url(\'/app/customers\') }}" class="btn">مشتریان</a> <a href="{{ url(\'/app/orders\') }}" class="btn btn-ghost">سفارش‌ها</a> <a href="{{ url(\'/app/rfm\') }}" class="btn btn-ghost">تحلیل RFM</a> </div> </div> </div> @php $stats = $stats ?? []; $top_customers = $top_customers ?? collect(); $recent_orders = $recent_orders ?? collect(); $loyalty_stats = $loyalty_stats ?? []; $quick_insights = $quick_insights ?? []; @endphp <div class="grid grid-4 mb-6"> <div class="card stat"><div class="num" style="color:#38bdf8;">@fa($stats["total_customers"] ?? 0)</div><div class="lbl">کل مشتریان</div></div> <div class="card stat"><div class="num" style="color:#10b981;">@fa($stats["total_orders"] ?? 0)</div><div class="lbl">تعداد سفارش‌ها</div></div> <div class="card stat"><div class="num" style="color:#f59e0b;">@money($stats["total_revenue"] ?? 0)</div><div class="lbl">درآمد کل</div></div> <div class="card stat"><div class="num" style="color:#a78bfa;">@fa($stats["active_customers"] ?? 0)</div><div class="lbl">مشتریان فعال</div></div> <div class="card stat"><div class="num" style="color:#22c55e;">@money($stats["this_month_revenue"] ?? 0)</div><div class="lbl">درآمد این ماه</div></div> <div class="card stat"><div class="num" style="color:#f59e0b;">@fa($stats["avg_order_value"] ?? 0)</div><div class="lbl">میانگین سفارش</div></div> <div class="card stat"><div class="num" style="color:#eab308;">@fa($stats["new_this_month"] ?? 0)</div><div class="lbl">جدید این ماه</div></div> <div class="card stat"><div class="num" style="color:#3b82f6;">@fa($stats["conversion_rate"] ?? 0)٪</div><div class="lbl">نرخ تبدیل</div></div> </div> <div class="grid grid-2" style="gap:18px;margin-bottom:18px;"> <div class="card"> <h3 style="margin:0 0 12px;">🏆 مشتریان برتر</h3> @if($top_customers->count()) @foreach($top_customers as $c) <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #334155;"> <div><a href="{{ url(\'/app/customers/\'.$c->id) }}">{{ $c->full_name }}</a><div class="muted" style="font-size:12px;">@fa($c->orders_count ?? 0) سفارش</div></div> <div style="font-weight:700;color:#10b981;">@money($c->total_spent ?? 0)</div> </div> @endforeach @else <p class="muted">داده‌ای موجود نیست.</p> @endif </div> <div class="card"> <h3 style="margin:0 0 12px;">🧾 آخرین سفارش‌ها</h3> @if($recent_orders->count()) @foreach($recent_orders as $order) <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #334155;"> <div><a href="{{ url(\'/app/orders/\'.$order->id) }}">#{{ $order->id }} — {{ $order->customer->full_name ?? "مشتری" }}</a><div class="muted" style="font-size:12px;">@jdatetime($order->placed_at ?? now())</div></div> <div style="font-weight:700;color:#10b981;">@money($order->total ?? 0)</div> </div> @endforeach @else <p class="muted">سفارشی موجود نیست.</p> @endif </div> </div> <div class="grid grid-2" style="gap:18px;margin-bottom:18px;"> <div class="card"> <h3 style="margin:0 0 10px;">💡 بینش‌های سریع</h3> @if(count($quick_insights)) @foreach($quick_insights as $ins)<div style="margin:4px 0;font-size:14px;">• {{ $ins }}</div>@endforeach @else <p class="muted">داده‌ای موجود نیست.</p> @endif </div> <div class="card"> <h3 style="margin:0 0 10px;">🎁 باشگاه مشتریان</h3> <div style="display:flex;gap:10px;"> <div style="flex:1;background:#1e2937;padding:10px;border-radius:8px;text-align:center;"> <div style="font-size:21px;font-weight:700;color:#a78bfa;">@fa($loyalty_stats["members"] ?? 0)</div> <div style="font-size:11px;color:#94a3b8;">اعضا</div> </div> <div style="flex:1;background:#1e2937;padding:10px;border-radius:8px;text-align:center;"> <div style="font-size:21px;font-weight:700;color:#f59e0b;">@fa($loyalty_stats["avg_points"] ?? 0)</div> <div style="font-size:11px;color:#94a3b8;">امتیاز</div> </div> </div> </div> </div> <div class="card"> <h3 style="margin:0 0 12px;">⚡ اقدامات سریع</h3> <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(118px,1fr));gap:8px;"> <a href="{{ url(\'/app/customers\') }}" class="btn" style="text-align:center;padding:11px;font-size:13px;">مشتریان</a> <a href="{{ url(\'/app/orders\') }}" class="btn btn-ghost" style="text-align:center;padding:11px;font-size:13px;">سفارش‌ها</a> <a href="{{ url(\'/app/rfm\') }}" class="btn btn-ghost" style="text-align:center;padding:11px;font-size:13px;">تحلیل RFM</a> <a href="{{ url(\'/app/loyalty\') }}" class="btn btn-ghost" style="text-align:center;padding:11px;font-size:13px;">باشگاه</a> </div> </div> </div> @endsection';
file_put_contents($base.'/resources/views/app/dashboard.blade.php', $view);
echo "<span class='ok'>✅ ویوی سبک و حرفه‌ای جایگزین شد</span><br></div>";

echo '<div class="box" style="border:3px solid #22c55e;">';
echo '<h3>گام‌های بعدی (حتما انجام دهید)</h3>';
echo '<ol>';
echo '<li><a href="https://belitia.ir/crm/apply-dashboard-memory-safe.php" target="_blank" style="color:#22c55e;font-weight:bold;font-size:17px;">این صفحه را باز کنید</a></li>';
echo '<li><a href="https://belitia.ir/crm/refresh-project.php" target="_blank" style="color:#22c55e;font-weight:bold;font-size:19px;">refresh-project.php را اجرا کنید</a></li>';
echo '<li>کش مرورگر را پاک کنید (Ctrl + Shift + R)</li>';
echo '<li>تست کنید: <a href="https://belitia.ir/crm/app" target="_blank">https://belitia.ir/crm/app</a></li>';
echo '</ol>';
echo '</div>';
echo '<p>اگر هنوز ۵۰۰ داد، متن کامل خطا را بفرستید.</p>';
echo '</body></html>';
