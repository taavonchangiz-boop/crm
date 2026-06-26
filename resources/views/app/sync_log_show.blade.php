@extends('layouts.app')
@section('title','جزئیات لاگ همگام‌سازی')
@section('heading','جزئیات لاگ همگام‌سازی')
@section('subtitle','بررسی کامل داده، خطا و پیشنهاد رفع مشکل')

@section('content')
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <div>
            <h3 style="margin:0 0 8px;">لاگ شماره @fa($log->id)</h3>
            <div class="muted">
                فروشگاه: <b>{{ $log->connection?->name ?? '—' }}</b> ·
                نوع داده: <b>{{ $log->entityLabel() }}</b> ·
                مسیر: <b>{{ $log->directionLabel() }}</b>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="btn btn-ghost" href="{{ url('/app/sync-logs') }}">بازگشت به لاگ‌ها</a>
            @if($log->status==='failed')
                <form method="post" action="{{ url('/app/sync-logs/'.$log->id.'/resend') }}">@csrf<button class="btn">ارسال دوباره</button></form>
            @endif
        </div>
    </div>
</div>

<div class="grid grid-4">
    <div class="card stat"><div class="num">{{ $log->statusLabel() }}</div><div class="lbl">وضعیت</div></div>
    <div class="card stat"><div class="num">{{ $log->entityLabel() }}</div><div class="lbl">نوع داده</div></div>
    <div class="card stat"><div class="num">{{ $log->directionLabel() }}</div><div class="lbl">مسیر</div></div>
    <div class="card stat"><div class="num ltr">@fa($log->woo_id ?? '—')</div><div class="lbl">شناسه در فروشگاه</div></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">اطلاعات اصلی</h3>
        <div style="display:grid;gap:10px;line-height:1.9;">
            <div>زمان ثبت: <b>@jdatetime($log->created_at)</b></div>
            <div>آخرین به‌روزرسانی: <b>@jdatetime($log->updated_at)</b></div>
            <div>شناسه تحویل: <b class="ltr">{{ $log->delivery_id ?: '—' }}</b></div>
            <div>خلاصه: <b>{{ \Modules\Core\Support\Num::fa($log->payloadSummary()) }}</b></div>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-top:0">پیشنهاد برای رفع مشکل</h3>
        <div class="muted" style="line-height:2;font-size:.92rem;">{{ \Modules\Core\Support\Num::fa($log->suggestedAction()) }}</div>
        <hr style="border-color:var(--line);margin:14px 0;">
        <h4 style="margin:0 0 8px;">علت خطا</h4>
        <div style="background:var(--panel2);border:1px solid var(--line);border-radius:12px;padding:12px;white-space:pre-wrap;line-height:1.9;">{{ \Modules\Core\Support\Num::fa($log->error ?: '—') }}</div>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0">داده ثبت‌شده</h3>
    <p class="muted">این همان داده‌ای است که برای این مورد ذخیره شده و در بررسی مشکل کمک می‌کند.</p>
    <pre style="background:var(--panel2);border:1px solid var(--line);border-radius:14px;padding:16px;overflow:auto;white-space:pre-wrap;direction:ltr;text-align:left;color:var(--txt);">{{ $prettyPayload }}</pre>
</div>
@endsection
