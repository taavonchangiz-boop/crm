@extends('layouts.customer_portal')
@section('title','ثبت‌نام در باشگاه مشتریان')
@section('content')
<div class="grid grid-2" style="align-items:stretch;margin-top:24px">
    <div class="card hero" style="display:flex;flex-direction:column;justify-content:center">
        <div class="badge b-ok" style="width:max-content">باشگاه مشتریان</div>
        <h1 style="font-size:2rem;margin:12px 0 8px">عضو شو، امتیاز بگیر و جایزه ببر ✨</h1>
        <p class="muted">با ثبت‌نام در باشگاه، امتیاز وفاداری، کیف پول، کد معرف اختصاصی و مأموریت‌های جذاب دریافت می‌کنید.</p>
        <div class="grid grid-2" style="margin-top:18px">
            <div class="card stat" style="margin:0"><div class="num">🎁</div><div>پاداش ثبت‌نام</div></div>
            <div class="card stat" style="margin:0"><div class="num">🤝</div><div>درآمد از معرفی</div></div>
        </div>
    </div>
    <div class="card">
        <h2 style="margin-top:0">ساخت حساب باشگاه</h2>
        <p class="muted">نشانی ایمیل معتبر الزامی است. بعد از ثبت‌نام، با کامل کردن پروفایل امتیاز وفاداری می‌گیرید.</p>
        <form method="post" action="{{ route('club.register.store') }}">
            @csrf
            <div class="grid grid-2">
                <div><label>نام و نام خانوادگی</label><input name="full_name" value="{{ old('full_name') }}" required placeholder="مثلاً سارا محمدی"></div>
                <div><label>شماره موبایل</label><input name="phone" class="ltr" value="{{ old('phone',$phone) }}" required placeholder="۰۹۱۲... "></div>
                <div><label>ایمیل معتبر</label><input name="email" class="ltr" type="email" value="{{ old('email') }}" required placeholder="نشانی ایمیل خود را وارد کنید"></div>
                <div><label>تاریخ تولد، اختیاری</label><input name="birthday" class="jdate" value="{{ old('birthday') }}" placeholder="۱۴۰۰/۰۱/۰۱"></div>
                <div><label>رمز عبور</label><input name="password" type="password" required placeholder="حداقل ۶ کاراکتر"></div>
                <div><label>تکرار رمز عبور</label><input name="password_confirmation" type="password" required></div>
                <div style="grid-column:1/-1"><label>کد معرف، اختیاری</label><input name="referral_code" class="ltr" value="{{ old('referral_code',$ref) }}" placeholder="اگر از دوستتان کد دارید وارد کنید"></div>
            </div>
            <button class="btn" style="margin-top:18px;width:100%">ثبت‌نام و دریافت امتیاز</button>
        </form>
    </div>
</div>
@endsection
