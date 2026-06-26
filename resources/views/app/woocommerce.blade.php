@extends('layouts.app')
@section('title','اتصال ووکامرس')
@section('heading','اتصال ووکامرس')
@section('subtitle','مدیریت فروشگاه‌های متصل و بررسی وضعیت همگام‌سازی')

@section('content')
<div class="grid grid-4">
    <div class="card stat"><div class="num">@fa($summary['connections'] ?? 0)</div><div class="lbl">کل فروشگاه‌ها</div></div>
    <div class="card stat"><div class="num">@fa($summary['active'] ?? 0)</div><div class="lbl">اتصال‌های فعال</div></div>
    <div class="card stat"><div class="num">@fa($summary['direct'] ?? 0)</div><div class="lbl">اتصال مستقیم آماده</div></div>
    <div class="card stat"><div class="num">@fa($summary['failed_24h'] ?? 0)</div><div class="lbl">خطاهای ۲۴ ساعت اخیر</div></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">افزودن فروشگاه جدید</h3>
        <form method="post" action="{{ url('/app/woocommerce') }}">
            @csrf
            <label>نام فروشگاه</label>
            <input name="name" required placeholder="فروشگاه اصلی" style="margin-bottom:12px">
            <label>نشانی فروشگاه</label>
            <input name="store_url" required placeholder="https://shop.example.ir" style="margin-bottom:12px;direction:ltr">
            <label>کلید اتصال، اختیاری</label>
            <input name="consumer_key" placeholder="کلید اتصال را وارد کنید" style="margin-bottom:12px;direction:ltr">
            <label>رمز اتصال، اختیاری</label>
            <input name="consumer_secret" placeholder="رمز اتصال را وارد کنید" style="margin-bottom:12px;direction:ltr">
            <label>کلید امن اتصال، اختیاری</label>
            <input name="webhook_secret" placeholder="اگر خالی باشد، خودکار ساخته می‌شود" style="margin-bottom:14px;direction:ltr">
            <button class="btn">ساخت اتصال و دریافت اطلاعات لازم</button>
        </form>

        @if(session('new_connection'))
            @php $nc = session('new_connection'); @endphp
            <div class="card" style="margin-top:14px;background:var(--panel2)">
                <p class="badge b-ok">اتصال ساخته شد ✓</p>
                <p>این دو مقدار را در افزونه ووکامرس وارد کنید:</p>
                <p>نشانی اتصال:<br><code style="direction:ltr;word-break:break-all">{{ $nc['webhook_url'] }}</code></p>
                <p>کلید امنیتی:<br><code style="direction:ltr">{{ $nc['webhook_secret'] }}</code></p>
            </div>
        @endif
    </div>

    <div class="card">
        <h3 style="margin-top:0">راهنمای کار</h3>
        <div class="grid" style="gap:10px;">
            <div class="card" style="margin:0;background:var(--panel2)">
                <b>اگر اتصال مستقیم دارید</b>
                <p class="muted" style="margin:6px 0 0">کلید اتصال و رمز اتصال را وارد کنید و بعد با دکمه «آزمون دریافت مستقیم» سالم بودن ارتباط را بررسی کنید.</p>
            </div>
            <div class="card" style="margin:0;background:var(--panel2)">
                <b>اگر هاست‌ها به هم وصل نمی‌شوند</b>
                <p class="muted" style="margin:6px 0 0">از روش «ورود فایل داده» استفاده کنید. در وردپرس خروجی بگیرید و در همین صفحه وارد سامانه کنید.</p>
            </div>
            <div class="card" style="margin:0;background:rgba(245,158,11,.08);border-color:rgba(245,158,11,.25)">
                <b>اگر خطای زمان‌بر بودن اتصال دیدید</b>
                <p class="muted" style="margin:6px 0 0">این خطا معمولاً به خاطر بسته بودن ارتباط خروجی هاست، فایروال یا مشکل آدرس آی‌پی نسخه ۶ است. در این حالت موقتاً از ورود فایل داده استفاده کنید و از پشتیبانی هاست بخواهید ارتباط خروجی روی پورت ۴۴۳ و نسخه ۴ آی‌پی را بررسی کند.</p>
            </div>
            <div class="card" style="margin:0;background:var(--panel2)">
                <b>اگر خطایی رخ داد</b>
                <p class="muted" style="margin:6px 0 0">به صفحه «لاگ همگام‌سازی» بروید. علت خطا و دکمه ارسال دوباره در آنجا دیده می‌شود.</p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px">
        <h3 style="margin:0">فروشگاه‌های متصل</h3>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="btn btn-ghost" href="{{ url('/app/sync-logs') }}">مشاهده لاگ همگام‌سازی</a>
        </div>
    </div>

    @forelse($connections as $c)
        <div class="card" style="background:var(--panel2);margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;">
                <div style="flex:1;min-width:240px;">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                        <b style="font-size:1.06rem;">{{ $c->name }}</b>
                        @if($c->is_active)<span class="badge b-ok">فعال</span>@else<span class="badge b-bad">غیرفعال</span>@endif
                        @if($c->hasApiCredentials())<span class="badge b-ok">اتصال مستقیم</span>@else<span class="badge b-warn">ورود فایل داده</span>@endif
                    </div>
                    <div class="muted ltr" style="margin-bottom:8px;word-break:break-word;">{{ $c->store_url }}</div>
                    <div class="muted" style="font-size:.82rem;line-height:1.9;">
                        آخرین دریافت یا ارسال موفق: {{ $c->last_sync_at ? \Modules\Core\Support\Jalali::datetime($c->last_sync_at) : 'هنوز ثبت نشده' }}
                    </div>
                </div>

                <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
                    <button type="button" class="btn btn-ghost" style="padding:7px 10px" onclick="toggleEdit({{ $c->id }})">ویرایش</button>
                    <form method="post" action="{{ url('/app/woocommerce/'.$c->id.'/pull-test') }}" style="display:inline">@csrf<button class="btn btn-ghost" style="padding:7px 10px">آزمون دریافت مستقیم</button></form>
                    <form method="post" action="{{ url('/app/woocommerce/'.$c->id.'/pull-all-now') }}" style="display:inline">@csrf<input type="hidden" name="per_page" value="20"><button class="btn btn-ghost" style="padding:7px 10px">دریافت کامل</button></form>
                    <form method="post" action="{{ url('/app/woocommerce/'.$c->id) }}" style="display:inline" onsubmit="return confirm('این فروشگاه حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost" style="padding:7px 10px;color:var(--bad)">حذف</button></form>
                </div>
            </div>

            <div class="grid grid-4" style="margin-top:14px;gap:10px;">
                <div class="card stat" style="margin:0;padding:12px;background:rgba(255,255,255,.03)"><div class="num">@fa($c->map_counts['customer'] ?? 0)</div><div class="lbl">مشتری‌های وصل‌شده</div></div>
                <div class="card stat" style="margin:0;padding:12px;background:rgba(255,255,255,.03)"><div class="num">@fa($c->map_counts['order'] ?? 0)</div><div class="lbl">سفارش‌های وصل‌شده</div></div>
                <div class="card stat" style="margin:0;padding:12px;background:rgba(255,255,255,.03)"><div class="num">@fa($c->map_counts['product'] ?? 0)</div><div class="lbl">کالاهای وصل‌شده</div></div>
                <div class="card stat" style="margin:0;padding:12px;background:rgba(255,255,255,.03)"><div class="num">@fa($c->pending_logs_count ?? 0)</div><div class="lbl">موردهای در صف</div></div>
            </div>

            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;">
                <form method="post" action="{{ url('/app/woocommerce/'.$c->id.'/pull-now') }}" style="display:inline">@csrf<input type="hidden" name="per_page" value="20"><button class="btn btn-ghost" style="padding:7px 10px">دریافت فوری سفارش‌ها</button></form>
                <form method="post" action="{{ url('/app/woocommerce/'.$c->id.'/pull-customers-now') }}" style="display:inline">@csrf<input type="hidden" name="per_page" value="20"><button class="btn btn-ghost" style="padding:7px 10px">دریافت فوری مشتری‌ها</button></form>
                <form method="post" action="{{ url('/app/woocommerce/'.$c->id.'/pull-products-now') }}" style="display:inline">@csrf<input type="hidden" name="per_page" value="20"><button class="btn btn-ghost" style="padding:7px 10px">دریافت فوری کالاها</button></form>
            </div>

            <div style="margin-top:14px;">
                <form method="post" action="{{ url('/app/woocommerce/'.$c->id.'/import-file') }}" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                    @csrf
                    <input type="file" name="export_file" accept=".json,application/json,text/plain" required style="max-width:220px;padding:5px">
                    <button class="btn btn-ghost" style="padding:7px 10px">ورود فایل داده</button>
                </form>
            </div>
        </div>

        <div id="edit-{{ $c->id }}" class="card" style="display:none;background:var(--panel2);margin-top:8px;">
            <form method="post" action="{{ url('/app/woocommerce/'.$c->id) }}">
                @csrf @method('PUT')
                <div class="grid grid-2">
                    <div><label>نام فروشگاه</label><input name="name" value="{{ $c->name }}" required></div>
                    <div><label>نشانی فروشگاه</label><input name="store_url" value="{{ $c->store_url }}" required class="ltr"></div>
                    <div><label>کلید اتصال تازه</label><input name="consumer_key" class="ltr" placeholder="کلید تازه"></div>
                    <div><label>رمز اتصال تازه</label><input name="consumer_secret" class="ltr" placeholder="رمز تازه"></div>
                    <div><label>کلید امن اتصال</label><input name="webhook_secret" value="{{ $c->webhook_secret }}" class="ltr"></div>
                    <label style="display:flex;gap:8px;align-items:center;color:var(--txt);margin-top:18px"><input type="checkbox" name="is_active" value="1" style="width:auto" @checked($c->is_active)> فعال باشد</label>
                </div>
                <button class="btn" style="margin-top:12px">ذخیره تغییرات</button>
            </form>
        </div>
    @empty
        <div class="empty">هنوز فروشگاهی متصل نشده است. از فرم بالا اولین فروشگاه را اضافه کنید.</div>
    @endforelse
</div>

<script>
function toggleEdit(id){const row=document.getElementById('edit-'+id); row.style.display=row.style.display==='none'?'block':'none';}
</script>
@endsection