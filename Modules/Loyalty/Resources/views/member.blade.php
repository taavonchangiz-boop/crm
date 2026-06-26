@extends('layouts.app')
@section('title','پروندهٔ باشگاه')
@section('heading',$member->customer->full_name ?? 'عضو باشگاه')
@section('subtitle','جزئیات امتیاز و کیف پول')

@section('content')
<div class="grid grid-4">
    <div class="card stat"><div class="num">@fa(number_format($member->points))</div><div class="lbl">امتیاز فعلی</div></div>
    <div class="card stat"><div class="num">@money($member->wallet_balance)</div><div class="lbl">اعتبار کیف پول (@unit)</div></div>
    <div class="card stat"><div class="num">@if($member->tier)<span style="color:{{ $member->tier->color }}">{{ $member->tier->name }}</span>@else — @endif</div><div class="lbl">سطح عضویت</div></div>
    <div class="card stat"><div class="num ltr">{{ $member->referral_code }}</div><div class="lbl">کد معرف</div></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">شارژ/کسر دستی</h3>
        <form method="post" action="{{ url('/app/loyalty/'.$member->id.'/adjust') }}">
            @csrf
            <label>نوع</label>
            <select name="kind" style="margin-bottom:10px"><option value="point">امتیاز</option><option value="wallet">اعتبار کیف پول</option></select>
            <label>مقدار (برای کسر، منفی وارد کنید)</label><input name="amount" class="ltr" required style="margin-bottom:10px">
            <label>علت</label><input name="reason" required style="margin-bottom:12px">
            <button class="btn">ثبت</button>
        </form>
    </div>
    <div class="card">
        <h3 style="margin-top:0">تبدیل امتیاز به کیف پول</h3>
        <p class="muted">هر امتیاز = ۱٬۰۰۰ ریال اعتبار</p>
        <form method="post" action="{{ url('/app/loyalty/'.$member->id.'/convert') }}">
            @csrf
            <label>تعداد امتیاز برای تبدیل</label><input name="points" class="ltr" required style="margin-bottom:12px">
            <button class="btn">تبدیل</button>
        </form>
        <hr style="border-color:var(--line);margin:16px 0">
        <h3 style="margin-top:0">🎡 گردونهٔ شانس</h3>
        <p class="muted">یک‌بار گردونه را برای این مشتری بچرخانید؛ جایزه خودکار به حسابش اضافه می‌شود.</p>
        <form method="post" action="{{ url('/app/loyalty/wheel/'.$member->id.'/spin') }}">
            @csrf
            <button class="btn">🎁 چرخاندن گردونه</button>
        </form>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">لینک اختصاصی معرفی</h3>
        <p class="muted">این لینک را می‌توانید برای مشتری کپی کنید تا افراد جدید با معرف او ثبت‌نام شوند.</p>
        <label>لینک معرفی</label>
        <input class="ltr" value="{{ $member->referral_link }}" readonly onclick="this.select()">
        <a class="btn btn-ghost" style="display:inline-block;margin-top:12px" href="{{ $member->referral_link }}" target="_blank">باز کردن لینک</a>
    </div>
    <div class="card">
        <h3 style="margin-top:0">زیرمجموعه‌ها</h3>
        <div class="table-wrap">
        <table>
            <thead><tr><th>مشتری</th><th>وضعیت</th><th>پاداش</th><th>تاریخ</th></tr></thead>
            <tbody>
            @forelse($member->referralsMade as $r)
                <tr>
                    <td>{{ $r->referredCustomer?->full_name ?? '—' }}</td>
                    <td>{{ ['registered'=>'ثبت‌نام‌شده','qualified'=>'دارای خرید','rewarded'=>'پاداش‌داده‌شده','cancelled'=>'لغوشده'][$r->status] ?? $r->status }}</td>
                    <td class="muted">@fa(number_format($r->reward_points)) امتیاز / @money($r->reward_wallet)</td>
                    <td class="muted ltr">@jdatetime($r->created_at)</td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">هنوز زیرمجموعه‌ای ثبت نشده.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0">اثر سفارش‌ها روی باشگاه این عضو</h3>
    @php
        $orderEffects = $member->transactions->filter(function($t){
            return in_array($t->ref_type, ['order_reward','order_tier','rollback'], true) || str_contains((string) $t->reason, 'سفارش');
        });
    @endphp
    <div class="table-wrap">
    <table>
        <thead><tr><th>نوع</th><th>جهت</th><th>مقدار</th><th>علت</th><th>تاریخ</th></tr></thead>
        <tbody>
        @forelse($orderEffects as $t)
            <tr>
                <td>{{ \Modules\Loyalty\Entities\LoyaltyTransaction::KINDS[$t->kind] ?? $t->kind }}</td>
                <td>@if($t->direction==='credit')<span class="badge b-ok">اضافه شده</span>@else<span class="badge b-bad">کسر شده</span>@endif</td>
                <td class="ltr">@fa(number_format($t->amount))</td>
                <td class="muted">{{ $t->reason }}</td>
                <td class="muted ltr">@jdatetime($t->created_at)</td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty">هنوز اثری از سفارش‌ها روی باشگاه این عضو ثبت نشده است.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0">تاریخچهٔ تراکنش‌ها</h3>
    <div class="table-wrap">
    <table>
        <thead><tr><th>نوع</th><th>جهت</th><th>مقدار</th><th>موجودی پس از</th><th>علت</th><th>تاریخ</th></tr></thead>
        <tbody>
        @forelse($member->transactions as $t)
            <tr>
                <td>{{ \Modules\Loyalty\Entities\LoyaltyTransaction::KINDS[$t->kind] ?? $t->kind }}</td>
                <td>@if($t->direction==='credit')<span class="badge b-ok">دریافت</span>@else<span class="badge b-bad">کسر</span>@endif</td>
                <td class="ltr">@fa(number_format($t->amount))</td>
                <td class="ltr">@fa(number_format($t->balance_after))</td>
                <td class="muted">{{ $t->reason }}</td>
                <td class="muted ltr">@jdatetime($t->created_at)</td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">تراکنشی ثبت نشده.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
