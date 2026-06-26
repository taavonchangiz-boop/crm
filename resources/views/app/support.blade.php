@extends('layouts.app')
@section('title','پشتیبانی')
@section('heading','تماس با پشتیبانی')
@section('subtitle','هومن‌وب همراه شماست')

@section('content')
<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">راه‌های ارتباط با {{ config('brand.owner') }}</h3>
        <p>📧 ایمیل پشتیبانی: <a class="email" href="mailto:{{ config('brand.support') }}">{{ config('brand.support') }}</a></p>
        <p>🌐 وب‌سایت: <a class="ltr" href="{{ config('brand.url') }}" target="_blank">{{ config('brand.domain') }}</a></p>
        @if(config('brand.phone'))
            <p>📞 تلفن: <span class="ltr">@fa(config('brand.phone'))</span></p>
        @endif
        <p class="muted" style="margin-top:16px">ساعات پاسخ‌گویی: شنبه تا چهارشنبه، ۹ تا ۱۷</p>
        <hr style="border-color:var(--line)">
        <p class="muted">{{ config('brand.name') }} — {{ config('brand.tagline') }}<br>محصولی از {{ config('brand.owner') }}</p>
    </div>

    <div class="card">
        <h3 style="margin-top:0">ارسال پیام سریع</h3>
        <p class="muted">پیام شما به‌صورت یک تیکت پشتیبانی ثبت می‌شود.</p>
        <form method="post" action="{{ url('/app/support') }}" enctype="multipart/form-data">
            @csrf
            <label>موضوع</label>
            <input name="subject" required style="margin-bottom:12px">
            <label>اولویت</label>
            <select name="priority" style="margin-bottom:12px">
                <option value="low">کم</option>
                <option value="normal" selected>عادی</option>
                <option value="high">زیاد</option>
                <option value="urgent">فوری</option>
            </select>
            <label>متن پیام</label>
            <textarea name="message" rows="5" required style="margin-bottom:12px"></textarea>
            <label>پیوست فایل (اختیاری — حداکثر ۵ مگابایت)</label>
            <input type="file" name="attachment" style="margin-bottom:14px;padding:7px" data-hint="پیوست تیکت؛ تصویر، PDF، Word، Excel، ZIP یا متن؛ حداکثر ۵ مگابایت.">
            <button class="btn">ارسال پیام</button>
        </form>
    </div>
</div>
@endsection
