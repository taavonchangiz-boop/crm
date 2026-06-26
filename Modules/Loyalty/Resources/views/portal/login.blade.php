@extends('layouts.customer_portal')
@section('title','ورود به باشگاه مشتریان')
@section('content')
<div class="grid grid-2" style="align-items:stretch;margin-top:30px">
    <div class="card hero" style="display:flex;flex-direction:column;justify-content:center">
        <div class="badge b-ok" style="width:max-content">ورود امن</div>
        <h1 style="margin:12px 0 8px">به باشگاه مشتری‌یار خوش آمدید</h1>
        <p class="muted">می‌توانید با موبایل یا ایمیل و رمز عبور وارد شوید. اگر رمز عبور در دسترس نبود، ورود با کد یک‌بارمصرف موبایل هم فعال است.</p>
    </div>
    <div class="card">
        <h2 style="margin-top:0">ورود با رمز عبور</h2>
        <form method="post" action="{{ route('club.login.password') }}">
            @csrf
            <label>موبایل یا ایمیل</label>
            <input name="login" class="ltr" value="{{ old('login') }}" placeholder="مثلاً ۰۹۱۲... یا نشانی ایمیل" required>
            <label>رمز عبور</label>
            <input type="password" name="password" required>
            <button class="btn" style="margin-top:14px;width:100%">ورود به باشگاه</button>
        </form>
        <hr style="border-color:var(--line);margin:22px 0">
        <h3 style="margin-top:0">ورود با کد پیامکی</h3>
        <form method="post" action="{{ route('club.login.send') }}">
            @csrf
            <label>شماره موبایل</label>
            <input name="phone" class="ltr" placeholder="۰۹۱۲..." required>
            <button class="btn btn-ghost" style="margin-top:14px;width:100%">دریافت کد ورود</button>
        </form>
        <p class="muted">هنوز عضو نیستید؟ <a href="{{ route('club.register') }}">ثبت‌نام کنید</a></p>
    </div>
</div>
@endsection
