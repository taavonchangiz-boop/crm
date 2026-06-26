@php
$isModal = request()->boolean('modal');
$st = ['open'=>['باز','b-warn'],'pending'=>['در انتظار','b-mut'],'answered'=>['پاسخ‌داده','b-ok'],'closed'=>['بسته','b-mut']];
$prColor = ['low'=>'b-mut','normal'=>'b-ok','high'=>'b-warn','urgent'=>'b-bad'];
[$sl,$sc] = $st[$ticket->status] ?? [$ticket->status,'b-mut'];
@endphp
@if(!$isModal)
@extends('layouts.customer_portal')
@section('title',$ticket->subject)
@section('content')
@endif
@if($isModal)
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><link rel="stylesheet" href="{{ asset('css/fonts.css') }}"><style>:root{--panel:#101c2e;--panel2:#0d1728;--line:#2b3b52;--txt:#e8eef7;--mut:#9fb0c7;--acc:#38bdf8;--ok:#10b981;--warn:#f59e0b;--bad:#ef4444}*{box-sizing:border-box}body{margin:0;background:var(--panel2);color:var(--txt);font-family:var(--font-fa,Tahoma,sans-serif);padding:16px;line-height:1.8}.card{background:var(--panel);border:1px solid var(--line);border-radius:18px;padding:16px;margin-bottom:12px}.muted{color:var(--mut)}.badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.78rem}.b-ok{background:rgba(16,185,129,.15);color:var(--ok)}.b-warn{background:rgba(245,158,11,.15);color:var(--warn)}.b-bad{background:rgba(239,68,68,.15);color:var(--bad)}.b-mut{background:rgba(148,163,184,.15);color:var(--mut)}textarea,input{background:var(--panel2);border:1px solid var(--line);color:var(--txt);border-radius:12px;padding:10px;width:100%;font-family:inherit}.btn{background:#0ea5e9;color:#001018;border:0;border-radius:12px;padding:10px 16px;font-family:inherit;font-weight:900;cursor:pointer}input[type=file]::file-selector-button{font-family:inherit;background:#0ea5e9;color:#001018;border:0;border-radius:10px;padding:8px 12px;margin-left:10px;cursor:pointer}</style></head><body>
@endif
<div class="card">
    <h2 style="margin-top:0">{{ $ticket->subject }}</h2>
    <div class="muted">دپارتمان: {{ $ticket->department }} · ایجاد: @jdatetime($ticket->created_at)</div>
    <div style="margin-top:10px"><span class="badge {{ $prColor[$ticket->priority] ?? 'b-mut' }}">{{ $priorities[$ticket->priority] ?? $ticket->priority }}</span> <span class="badge {{ $sc }}">{{ $sl }}</span></div>
</div>
@foreach($ticket->replies as $r)
<div class="card" style="border-right:4px solid {{ $r->author==='customer'?'var(--acc)':'var(--ok)' }}">
    <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap"><b>{{ $r->author==='customer'?'شما':($r->author_name ?? 'پشتیبانی') }}</b><span class="muted">@jdatetime($r->created_at)</span></div>
    <div style="white-space:pre-wrap;margin-top:8px">{{ $r->message }}</div>
    @if($r->attachment)<div style="margin-top:10px"><a class="badge b-mut" href="{{ route('club.tickets.attachment',$r) }}">📎 {{ $r->attachment_name ?: 'دریافت فایل پیوست' }}</a></div>@endif
</div>
@endforeach
@if($ticket->status !== 'closed')
<div class="card">
    <h3 style="margin-top:0">ارسال پاسخ</h3>
    <form method="post" action="{{ route('club.tickets.reply',$ticket) }}" enctype="multipart/form-data">
        @csrf
        <textarea name="message" required rows="4" placeholder="پاسخ خود را بنویسید..."></textarea>
        <label class="muted">پیوست فایل، اختیاری - حداکثر ۵ مگابایت</label>
        <input type="file" name="attachment" data-hint="پیوست پاسخ تیکت؛ تصویر، PDF، Word، Excel، ZIP یا متن؛ حداکثر ۵ مگابایت.">
        <button class="btn" style="margin-top:10px">ارسال پاسخ</button>
    </form>
</div>
@else
<div class="card muted">این تیکت بسته شده است.</div>
@endif
@if($isModal)</body></html>@else @endsection @endif
