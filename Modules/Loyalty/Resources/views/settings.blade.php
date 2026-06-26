@extends('layouts.app')
@section('title','تنظیمات باشگاه')
@section('heading','تنظیمات باشگاه مشتریان')
@section('subtitle','سطوح عضویت و قوانین پاداش')

@section('content')
<div class="grid grid-2">
    {{-- سطوح --}}
    <div class="card">
        <h3 style="margin-top:0">سطوح عضویت</h3>
        <form method="post" action="{{ url('/app/loyalty/tiers') }}" class="row" style="margin-bottom:14px">
            @csrf
            <div style="flex:1;min-width:100px"><label>نام سطح</label><input name="name" required placeholder="طلایی"></div>
            <div style="min-width:90px"><label>حداقل امتیاز</label><input name="min_points" class="ltr" value="0"></div>
            <div style="min-width:90px"><label>کش‌بک ٪</label><input name="cashback_rate" class="ltr" value="0"></div>
            <div style="min-width:90px"><label>رنگ</label><input name="color" value="#f59e0b" class="ltr"></div>
            <button class="btn">افزودن</button>
        </form>
        <div class="table-wrap"><table>
            <thead><tr><th>سطح</th><th>حداقل امتیاز</th><th>کش‌بک</th></tr></thead>
            <tbody>
            @forelse($tiers as $t)
                <tr><td><span class="badge" style="background:{{ $t->color }}22;color:{{ $t->color }}">{{ $t->name }}</span></td>
                <td class="ltr">@fa(number_format($t->min_points))</td><td class="ltr">@fa($t->cashback_rate)٪</td></tr>
            @empty
                <tr><td colspan="3" class="empty">سطحی تعریف نشده.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    {{-- قوانین --}}
    <div class="card">
        <h3 style="margin-top:0">قوانین پاداش</h3>
        <form method="post" action="{{ url('/app/loyalty/rules') }}" style="margin-bottom:14px">
            @csrf
            <label>نام قانون</label><input name="name" required style="margin-bottom:8px" placeholder="امتیاز ثبت‌نام">
            <label>رویداد</label><select name="event" style="margin-bottom:8px">@foreach($events as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            <label>نوع پاداش</label><select name="reward_type" style="margin-bottom:8px">@foreach($rewardTypes as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            <div class="row">
                <div style="flex:1"><label>مقدار</label><input name="reward_value" class="ltr" required></div>
                <div style="flex:1"><label>سقف پاداش (اختیاری)</label><input name="max_reward" class="ltr"></div>
            </div>
            <button class="btn" style="margin-top:10px">افزودن قانون</button>
        </form>
        <div class="table-wrap"><table>
            <thead><tr><th>نام</th><th>رویداد</th><th>پاداش</th><th>وضعیت</th></tr></thead>
            <tbody>
            @forelse($rules as $r)
                <tr>
                    <td>{{ $r->name }}</td>
                    <td class="muted">{{ $events[$r->event] ?? $r->event }}</td>
                    <td class="muted">{{ $rewardTypes[$r->reward_type] ?? $r->reward_type }}: @fa($r->reward_value)</td>
                    <td><form method="post" action="{{ url('/app/loyalty/rules/'.$r->id.'/toggle') }}">@csrf<button class="btn btn-ghost" style="padding:4px 10px">{{ $r->is_active?'فعال':'غیرفعال' }}</button></form></td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">قانونی تعریف نشده.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</div>
<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">مأموریت‌ها</h3>
        <form method="post" action="{{ url('/app/loyalty/missions') }}">
            @csrf
            <label>عنوان</label><input name="title" required>
            <label>توضیح</label><input name="description">
            <label>رویداد</label><select name="event">@foreach($missionEvents as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            <div class="row"><div style="flex:1"><label>هدف</label><input name="target" value="1" class="ltr"></div><div style="flex:1"><label>نوع پاداش</label><select name="reward_type"><option value="points_fixed">امتیاز ثابت</option><option value="cashback_fixed">کیف پول ثابت</option></select></div><div style="flex:1"><label>مقدار پاداش</label><input name="reward_value" class="ltr" value="0"></div></div>
            <button class="btn" style="margin-top:10px">افزودن مأموریت</button>
        </form>
        <div class="table-wrap"><table><thead><tr><th>عنوان</th><th>رویداد</th><th>پاداش</th></tr></thead><tbody>@forelse($missions as $m)<tr><td>{{ $m->title }}</td><td>{{ $missionEvents[$m->event] ?? $m->event }}</td><td>@fa($m->reward_value)</td></tr>@empty<tr><td colspan="3" class="empty">مأموریتی تعریف نشده.</td></tr>@endforelse</tbody></table></div>
    </div>
    <div class="card">
        <h3 style="margin-top:0">نشان‌های افتخار</h3>
        <form method="post" action="{{ url('/app/loyalty/badges') }}">
            @csrf
            <div class="row"><div style="flex:1"><label>عنوان</label><input name="title" required></div><div style="width:80px"><label>آیکن</label><input name="icon" value="🏅"></div><div style="width:110px"><label>رنگ</label><input name="color" value="#38bdf8" class="ltr"></div></div>
            <label>توضیح</label><input name="description">
            <div class="row"><div style="flex:1"><label>شرط</label><select name="condition_type"><option value="points">امتیاز کل</option><option value="referrals">تعداد معرفی</option><option value="orders">تعداد سفارش</option><option value="manual">دستی</option></select></div><div style="flex:1"><label>مقدار شرط</label><input name="condition_value" value="0" class="ltr"></div></div>
            <button class="btn" style="margin-top:10px">افزودن نشان</button>
        </form>
        <div class="table-wrap"><table><thead><tr><th>نشان</th><th>شرط</th></tr></thead><tbody>@forelse($badges as $b)<tr><td><span style="color:{{ $b->color }}">{{ $b->icon }} {{ $b->title }}</span></td><td>{{ $b->condition_type }}: @fa($b->condition_value)</td></tr>@empty<tr><td colspan="2" class="empty">نشانی تعریف نشده.</td></tr>@endforelse</tbody></table></div>
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <h3 style="margin:0">کوپن‌های عمومی باشگاه</h3>
        <a class="btn btn-ghost" href="{{ url('/app/loyalty/coupons/export') }}">دریافت فایل کوپن‌ها برای ووکامرس</a>
    </div>
    <form method="post" action="{{ url('/app/loyalty/coupons') }}" class="row">
        @csrf
        <div style="flex:2"><label>عنوان</label><input name="title" required></div>
        <div><label>نوع</label><select name="discount_type"><option value="fixed">مبلغ ثابت</option><option value="percent">درصدی</option></select></div>
        <div><label>مقدار</label><input name="discount_value" class="ltr" required></div>
        <div><label>حداقل خرید</label><input name="min_order_total" class="ltr" value="0"></div>
        <div><label>انقضا</label><input name="expires_at" class="jdate" placeholder="۱۴۰۵/۰۳/۲۶"></div>
        <button class="btn">ساخت کوپن</button>
    </form>
    <div class="table-wrap"><table><thead><tr><th>کد</th><th>عنوان</th><th>تخفیف</th></tr></thead><tbody>@forelse($coupons as $c)<tr><td class="ltr">{{ $c->code }}</td><td>{{ $c->title }}</td><td>@fa($c->discount_value)</td></tr>@empty<tr><td colspan="3" class="empty">کوپنی ساخته نشده.</td></tr>@endforelse</tbody></table></div>
</div>

<div class="card">
    <h3 style="margin-top:0">تبدیل امتیاز به کوپن</h3>
    <form method="post" action="{{ url('/app/loyalty/redemption-rules') }}" class="row">
        @csrf
        <div style="flex:2;min-width:180px"><label>عنوان</label><input name="title" placeholder="کوپن ۱۰٪ با ۲۰۰۰ امتیاز" required></div>
        <div style="min-width:120px"><label>امتیاز لازم</label><input name="points_required" class="ltr" required></div>
        <div style="min-width:120px"><label>نوع تخفیف</label><select name="discount_type"><option value="fixed">مبلغی</option><option value="percent">درصدی</option></select></div>
        <div style="min-width:120px"><label>مقدار تخفیف</label><input name="discount_value" class="ltr" required></div>
        <div style="min-width:120px"><label>حداقل خرید</label><input name="min_order_total" class="ltr" value="0"></div>
        <div style="min-width:100px"><label>اعتبار روز</label><input name="expires_days" class="ltr" value="30"></div>
        <div style="min-width:80px"><label>دفعات مصرف</label><input name="usage_limit" class="ltr" value="1"></div>
        <div style="flex-basis:100%"><label>توضیح</label><input name="description"></div>
        <button class="btn">ساخت قانون تبدیل</button>
    </form>
    <div class="table-wrap" style="margin-top:14px"><table><thead><tr><th>عنوان</th><th>امتیاز لازم</th><th>تخفیف</th><th>اعتبار</th><th>وضعیت</th></tr></thead><tbody>
        @forelse($redemptionRules as $r)
            <tr><td>{{ $r->title }}</td><td>@fa(number_format($r->points_required))</td><td>{{ $r->discount_type==='percent' ? \Modules\Core\Support\Num::fa($r->discount_value).'٪' : \Modules\Core\Support\Money::show($r->discount_value).' '.\Modules\Core\Support\Money::unitLabel() }}</td><td>@fa($r->expires_days) روز</td><td><form method="post" action="{{ url('/app/loyalty/redemption-rules/'.$r->id.'/toggle') }}">@csrf<button class="btn btn-ghost" style="padding:4px 10px">{{ $r->is_active?'فعال':'غیرفعال' }}</button></form></td></tr>
        @empty<tr><td colspan="5" class="empty">قانونی تعریف نشده.</td></tr>@endforelse
    </tbody></table></div>
</div>

@endsection
