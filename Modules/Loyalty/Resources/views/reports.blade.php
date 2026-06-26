@extends('layouts.app')
@section('title','گزارش‌های باشگاه')
@section('heading','گزارش‌های پیشرفته باشگاه مشتریان')
@section('subtitle','گزارش خرید، امتیاز، کیف پول و معرفی دوستان')

@section('content')
<div class="grid grid-4">
    <div class="card stat"><div class="num">@fa(number_format($stats['members']))</div><div class="lbl">اعضا</div></div>
    <div class="card stat"><div class="num">@fa(number_format($stats['points_current']))</div><div class="lbl">امتیاز فعلی</div></div>
    <div class="card stat"><div class="num">@money($stats['wallet'])</div><div class="lbl">کیف پول کل (@unit)</div></div>
    <div class="card stat"><div class="num">@fa(number_format($stats['referrals']))</div><div class="lbl">کل معرفی‌ها</div></div>
</div>

<div class="grid grid-4">
    <div class="card stat"><div class="num">@fa(number_format($stats['order_points']))</div><div class="lbl">امتیاز داده‌شده از خرید</div></div>
    <div class="card stat"><div class="num">@money($stats['order_wallet'])</div><div class="lbl">اعتبار داده‌شده از خرید (@unit)</div></div>
    <div class="card stat"><div class="num">@fa(number_format($stats['rewarded_members']))</div><div class="lbl">اعضای پاداش‌گرفته از خرید</div></div>
    <div class="card stat"><div class="num">@money($stats['referral_sales'])</div><div class="lbl">فروش ناشی از معرفی (@unit)</div></div>
</div>

<div class="grid grid-4">
    <div class="card stat"><div class="num">@fa(number_format($stats['rollback_points']))</div><div class="lbl">برگشت امتیاز از لغو و مرجوعی</div></div>
    <div class="card stat"><div class="num">@money($stats['rollback_wallet'])</div><div class="lbl">برگشت کیف پول از لغو و مرجوعی (@unit)</div></div>
    <div class="card stat"><div class="num">@fa(number_format($stats['referred_buyers']))</div><div class="lbl">زیرمجموعه‌های دارای خرید</div></div>
    <div class="card stat"><div class="num">@fa(number_format($stats['orders']))</div><div class="lbl">کل سفارش‌ها</div></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">بیشترین اثر خرید روی باشگاه</h3>
        <div class="table-wrap"><table><thead><tr><th>عضو</th><th>سطح</th><th>امتیاز از خرید</th><th>کیف پول از خرید</th></tr></thead><tbody>
            @forelse($topPurchaseEffects as $m)
                <tr>
                    <td>{{ $m->customer?->full_name ?? '—' }}</td>
                    <td>{{ $m->tier?->name ?? '—' }}</td>
                    <td>@fa(number_format($m->purchase_points ?? 0))</td>
                    <td>@money($m->purchase_wallet ?? 0)</td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">هنوز اثری از پاداش خرید ثبت نشده است.</td></tr>
            @endforelse
        </tbody></table></div>
    </div>
    <div class="card">
        <h3 style="margin-top:0">بهترین معرف‌ها</h3>
        <div class="table-wrap"><table><thead><tr><th>عضو</th><th>تعداد معرفی مستقیم</th><th>کد معرفی</th></tr></thead><tbody>
            @foreach($topReferrers as $m)
                <tr><td>{{ $m->customer?->full_name ?? '—' }}</td><td>@fa($m->direct_referrals_count)</td><td class="ltr">{{ $m->referral_code }}</td></tr>
            @endforeach
        </tbody></table></div>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0">اثر سفارش‌ها روی باشگاه مشتریان</h3>
    <div class="table-wrap"><table><thead><tr><th>سفارش</th><th>مشتری</th><th>وضعیت</th><th>امتیاز داده‌شده</th><th>کیف پول داده‌شده</th><th>امتیاز برگشتی</th><th>کیف پول برگشتی</th><th>تاریخ</th></tr></thead><tbody>
        @forelse($recentOrderEffects as $row)
            <tr>
                <td><a href="{{ url('/app/orders/'.$row['order']->id) }}">#@fa($row['order']->number ?: $row['order']->id)</a></td>
                <td>{{ $row['customer']?->full_name ?? '—' }}</td>
                <td>{{ ['pending'=>'در انتظار','processing'=>'در حال آماده‌سازی','on_hold'=>'معلق','completed'=>'تکمیل‌شده','cancelled'=>'لغو شده','refunded'=>'مرجوعی','failed'=>'ناموفق'][$row['order']->status] ?? $row['order']->status }}</td>
                <td>@fa(number_format($row['points_added']))</td>
                <td>@money($row['wallet_added'])</td>
                <td>@fa(number_format($row['points_back']))</td>
                <td>@money($row['wallet_back'])</td>
                <td>@jdatetime($row['order']->placed_at)</td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty">هنوز اثری از سفارش‌ها در باشگاه ثبت نشده است.</td></tr>
        @endforelse
    </tbody></table></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">برترین امتیازها</h3>
        <div class="table-wrap"><table><thead><tr><th>عضو</th><th>سطح</th><th>امتیاز کل</th></tr></thead><tbody>
            @foreach($topPoints as $m)
                <tr><td>{{ $m->customer?->full_name ?? '—' }}</td><td>{{ $m->tier?->name ?? '—' }}</td><td>@fa(number_format($m->points_lifetime))</td></tr>
            @endforeach
        </tbody></table></div>
    </div>
    <div class="card">
        <h3 style="margin-top:0">اعضا نزدیک به سطح بعدی</h3>
        <div class="table-wrap"><table><thead><tr><th>عضو</th><th>سطح فعلی</th><th>امتیاز کل</th></tr></thead><tbody>
            @forelse($nearTier as $m)
                <tr><td>{{ $m->customer?->full_name ?? '—' }}</td><td>{{ $m->tier?->name ?? '—' }}</td><td>@fa(number_format($m->points_lifetime))</td></tr>
            @empty
                <tr><td colspan="3" class="empty">داده‌ای وجود ندارد.</td></tr>
            @endforelse
        </tbody></table></div>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0">برگشت‌ها بعد از لغو یا مرجوعی</h3>
    <div class="table-wrap"><table><thead><tr><th>عضو</th><th>نوع</th><th>مقدار</th><th>علت</th><th>تاریخ</th></tr></thead><tbody>
        @forelse($recentRollbacks as $tx)
            <tr>
                <td>{{ $tx->member?->customer?->full_name ?? '—' }}</td>
                <td>{{ \Modules\Loyalty\Entities\LoyaltyTransaction::KINDS[$tx->kind] ?? $tx->kind }}</td>
                <td>@fa(number_format($tx->amount))</td>
                <td class="muted">{{ $tx->reason }}</td>
                <td>@jdatetime($tx->created_at)</td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty">برگشتی ثبت نشده است.</td></tr>
        @endforelse
    </tbody></table></div>
</div>

<div class="card">
    <h3 style="margin-top:0">تراکنش‌های ۳۰ روز اخیر</h3>
    <div class="table-wrap"><table><thead><tr><th>تاریخ</th><th>نوع</th><th>جهت</th><th>جمع مقدار</th><th>تعداد</th></tr></thead><tbody>
        @forelse($dailyTransactions as $r)
            <tr>
                <td>{{ \Modules\Core\Support\Jalali::date(\Carbon\Carbon::parse($r->d)) }}</td>
                <td>{{ \Modules\Loyalty\Entities\LoyaltyTransaction::KINDS[$r->kind] ?? $r->kind }}</td>
                <td>{{ $r->direction==='credit'?'واریز':'برداشت' }}</td>
                <td>@fa(number_format($r->total))</td>
                <td>@fa($r->cnt)</td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty">داده‌ای وجود ندارد.</td></tr>
        @endforelse
    </tbody></table></div>
</div>
@endsection
