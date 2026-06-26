@extends('layouts.customer_portal')
@section('title','پیشخوان باشگاه')
@section('content')
@php
$profileDone = $member->profile_completed;
@endphp
<div class="card hero">
    <div style="display:flex;justify-content:space-between;gap:18px;align-items:center;flex-wrap:wrap">
        <div>
            <div class="badge b-ok">خوش آمدید</div>
            <h1 style="margin:10px 0 4px">{{ $member->customer->full_name }} عزیز 👋</h1>
            <p class="muted">اینجا مرکز امتیازها، کیف پول، معرفی دوستان و پاداش‌های شماست.</p>
        </div>
        @if(!$profileDone)
        <div class="card" style="margin:0;background:rgba(245,158,11,.1);border-color:rgba(245,158,11,.35)">
            <b>🎯 پروفایل را کامل کنید</b>
            <div class="muted">نام، موبایل، ایمیل و تاریخ تولد را تکمیل کنید و امتیاز وفاداری بگیرید.</div>
            <a class="btn" href="{{ route('club.profile') }}" style="margin-top:10px;display:inline-block">تکمیل پروفایل</a>
        </div>
        @endif
    </div>
</div>
<div class="grid grid-4">
    <div class="card stat"><div class="num">@fa(number_format($member->points))</div><div class="muted">امتیاز فعلی</div></div>
    <div class="card stat"><div class="num">@money($member->wallet_balance)</div><div class="muted">کیف پول (@unit)</div></div>
    <div class="card stat"><div class="num">{{ $member->tier?->name ?? 'بدون سطح' }}</div><div class="muted">سطح عضویت</div></div>
    <div class="card stat"><div class="num">@fa(number_format($referralsCount))</div><div class="muted">زیرمجموعه‌ها</div></div>
</div>
<div class="card nav" style="justify-content:flex-start">
    <a href="{{ route('club.profile') }}">تکمیل پروفایل</a><a href="{{ route('club.transactions') }}">همه تراکنش‌ها</a><a href="{{ route('club.missions') }}">مأموریت‌ها</a><a href="{{ route('club.coupons') }}">کوپن‌ها</a><a href="{{ route('club.badges') }}">نشان‌ها</a><a href="{{ route('club.leaderboard') }}">برترین‌ها</a><a href="{{ route('club.notifications') }}">اعلان‌ها @if(($unreadCount ?? 0)>0)(@fa($unreadCount))@endif</a>
</div>
<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">لینک معرفی شما</h3>
        <p class="muted">این لینک را برای دوستان خود بفرستید. ثبت‌نام با این لینک به‌عنوان زیرمجموعه شما ثبت می‌شود.</p>
        <label>کد معرف</label><input class="ltr" value="{{ $member->referral_code }}" readonly onclick="this.select()">
        <label>لینک معرفی</label><input class="ltr" value="{{ $referralLink }}" readonly onclick="this.select()">
        <a class="btn" style="display:inline-block;margin-top:12px" href="{{ route('club.referrals') }}">مشاهده زیرمجموعه‌ها</a>
    </div>
    <div class="card">
        <h3 style="margin-top:0">آخرین تراکنش‌ها</h3>
        <div class="table-wrap"><table><thead><tr><th>نوع</th><th>مقدار</th><th>علت</th><th>مانده</th></tr></thead><tbody>
            @forelse($transactions as $t)
                <tr><td>{{ \Modules\Loyalty\Entities\LoyaltyTransaction::KINDS[$t->kind] ?? $t->kind }}</td><td>@fa(number_format($t->amount))</td><td>{{ $t->reason }}</td><td>@fa(number_format($t->balance_after))</td></tr>
            @empty<tr><td colspan="4" class="muted">تراکنشی ثبت نشده است.</td></tr>@endforelse
        </tbody></table></div>
    </div>
</div>
@endsection
