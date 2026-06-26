@extends('layouts.app')
@section('title','پشتیبان‌گیری')
@section('heading','پشتیبان‌گیری')
@section('subtitle','دانلود نسخه پشتیبان دیتابیس و تنظیمات')
@section('content')
<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">پشتیبان دیتابیس</h3>
        <p class="muted">از همه جدول‌های پایگاه داده یک فایل پشتیبان دریافت می‌کنید. این فایل برای برگرداندن دستی اطلاعات در بخش مدیریت پایگاه داده قابل استفاده است.</p>
        <a class="btn" href="{{ url('/app/backups/database') }}">دانلود پشتیبان پایگاه داده</a>
    </div>
    <div class="card">
        <h3 style="margin-top:0">پشتیبان تنظیمات</h3>
        <p class="muted">تنظیمات غیرمحرمانه برنامه به‌صورت فایل داده خروجی گرفته می‌شود.</p>
        <a class="btn btn-ghost" href="{{ url('/app/backups/settings') }}">دانلود فایل تنظیمات</a>
    </div>
</div>
<div class="card">
    <h3 style="margin-top:0">جدول‌های موجود در دیتابیس</h3>
    <div class="row">
        @foreach($tableNames as $t)<span class="badge b-mut">{{ $t }}</span>@endforeach
    </div>
    <p class="muted" style="margin-bottom:0;margin-top:14px">پیشنهاد: قبل از نصب هر بسته اصلاحی یا به‌روزرسانی تازه، یک پشتیبان از پایگاه داده بگیرید.</p>
</div>
@endsection
