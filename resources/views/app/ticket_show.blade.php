@php
    $isModal = request()->boolean('modal');
    $st = ['open'=>['باز','b-warn'],'pending'=>['در انتظار','b-mut'],'answered'=>['پاسخ‌داده','b-ok'],'closed'=>['بسته','b-mut']];
    $prColor = ['low'=>'b-mut','normal'=>'b-ok','high'=>'b-warn','urgent'=>'b-bad'];
@endphp

@if($isModal)
<!DOCTYPE html><html lang="fa" dir="rtl"><head>
<meta charset="utf-8"><meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
<style>
:root{--bg:#0f172a;--panel:#1e293b;--line:#334155;--txt:#e2e8f0;--mut:#aeb9c9;--acc:#38bdf8;--acc2:#0ea5e9;--ok:#10b981;--warn:#f59e0b;--bad:#ef4444}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--txt);font-family:var(--font-fa,Tahoma,sans-serif);padding:18px;font-size:14px;line-height:1.8}
.card{background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:16px;margin-bottom:14px}
.badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.78rem}
.b-ok{background:rgba(16,185,129,.15);color:var(--ok)}.b-warn{background:rgba(245,158,11,.15);color:var(--warn)}
.b-bad{background:rgba(239,68,68,.15);color:var(--bad)}.b-mut{background:rgba(148,163,184,.15);color:var(--mut)}
.muted{color:var(--mut)}.ltr{direction:ltr}
input,select,textarea{background:#172033;border:1px solid var(--line);color:var(--txt);border-radius:10px;padding:9px 12px;width:100%;font-family:inherit;font-size:14px}
label{display:block;color:var(--mut);margin-bottom:6px;font-size:.85rem}
.btn{background:var(--acc2);color:#001018;border:none;border-radius:10px;padding:9px 16px;cursor:pointer;font-weight:700;font-family:inherit}
.btn-ghost{background:transparent;border:1px solid var(--line);color:var(--txt)}
.grid2{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px}
@media(max-width:560px){.grid2{grid-template-columns:1fr}}
</style></head><body>
@endif

@unless($isModal)
@extends('layouts.app')
@section('title','تیکت #'.$ticket->id)
@section('heading',$ticket->subject)
@section('content')
@endunless

<div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
        <b style="font-size:1.05rem">{{ $ticket->subject }}</b>
        <div class="muted" style="margin-top:4px">مشتری: {{ $ticket->customer->full_name ?? '—' }} · دپارتمان: {{ $ticket->department }}</div>
    </div>
    @php [$l,$c]=$st[$ticket->status]??[$ticket->status,'b-mut']; @endphp
    <div>
        <span class="badge {{ $prColor[$ticket->priority] ?? 'b-mut' }}">{{ $priorities[$ticket->priority] ?? $ticket->priority }}</span>
        <span class="badge {{ $c }}">{{ $l }}</span>
    </div>
</div>

{{-- تنظیمات پیشرفته --}}
<div class="card">
    <form method="post" action="{{ url('/app/tickets/'.$ticket->id.'/status') }}">
        @csrf
        <div class="grid2">
            <div><label>وضعیت</label>
                <select name="status">
                    <option value="open" @selected($ticket->status==='open')>باز</option>
                    <option value="pending" @selected($ticket->status==='pending')>در انتظار</option>
                    <option value="answered" @selected($ticket->status==='answered')>پاسخ‌داده</option>
                    <option value="closed" @selected($ticket->status==='closed')>بسته</option>
                </select>
            </div>
            <div><label>اولویت</label>
                <select name="priority">
                    @foreach($priorities as $k=>$v)<option value="{{ $k }}" @selected($ticket->priority===$k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div><label>دپارتمان</label>
                <select name="department">
                    @foreach(['پشتیبانی','فروش','مالی','فنی'] as $d)<option value="{{ $d }}" @selected($ticket->department===$d)>{{ $d }}</option>@endforeach
                </select>
            </div>
            <div><label>مسئول تیکت</label>
                <select name="assigned_to">
                    <option value="">تعیین نشده</option>
                    @foreach(($staff ?? collect()) as $s)<option value="{{ $s->id }}" @selected($ticket->assigned_to===$s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
        </div>
        <div style="margin-top:10px"><button class="btn btn-ghost" style="padding:7px 14px">ذخیرهٔ تنظیمات</button></div>
    </form>
</div>

{{-- گفتگوها --}}
@foreach($ticket->replies as $r)
    <div class="card" style="border-right:3px solid {{ $r->is_internal ? 'var(--warn)' : ($r->author==='staff' ? 'var(--acc)' : 'var(--mut)') }};{{ $r->is_internal ? 'background:rgba(245,158,11,.08)' : '' }}">
        <div style="display:flex;justify-content:space-between;margin-bottom:6px">
            <b>{{ $r->is_internal ? 'یادداشت داخلی' : ($r->author==='staff' ? ($r->author_name ?? 'کارشناس') : ($r->author_name ?? 'مشتری')) }}</b>
            <span class="muted ltr">@jdatetime($r->created_at)</span>
        </div>
        <div style="white-space:pre-wrap">{{ $r->message }}</div>
        @if($r->attachment)
            <div style="margin-top:8px"><a class="badge b-mut" href="{{ url('/app/tickets/replies/'.$r->id.'/attachment') }}">📎 {{ $r->attachment_name ?: 'دریافت فایل پیوست' }}</a> <form method="post" action="{{ url('/app/tickets/replies/'.$r->id.'/attachment/delete') }}" style="display:inline">@csrf<button class="badge b-bad" style="border:0;cursor:pointer">حذف فایل</button></form></div>
        @endif
    </div>
@endforeach

{{-- پاسخ جدید --}}
<div class="card">
    <b>پاسخ جدید</b>
    <form method="post" action="{{ url('/app/tickets/'.$ticket->id.'/reply') }}" enctype="multipart/form-data" style="margin-top:10px">
        @csrf
        @if(($cannedResponses ?? collect())->count())
            <label>پاسخ آماده</label>
            <select id="cannedResponse" style="margin-bottom:10px" onchange="insertCannedResponse()">
                <option value="">انتخاب پاسخ آماده...</option>
                @foreach($cannedResponses as $cr)
                    <option value="{{ e($cr->body) }}">{{ $cr->department ?: 'عمومی' }} - {{ $cr->title }}</option>
                @endforeach
            </select>
        @endif
        <textarea id="replyMessage" name="message" rows="5" required style="margin-bottom:10px"></textarea>
        <label style="display:flex;gap:8px;align-items:center;color:var(--txt);margin-bottom:10px"><input type="checkbox" name="is_internal" value="1" style="width:auto"> ثبت به‌عنوان یادداشت داخلی، مشتری این پیام را نمی‌بیند</label>
        <label>پیوست فایل (اختیاری — حداکثر ۵ مگابایت)</label>
        <input type="file" name="attachment" style="margin-bottom:10px;padding:7px" data-hint="پیوست پاسخ تیکت؛ تصویر، PDF، Word، Excel، ZIP یا متن؛ حداکثر ۵ مگابایت.">
        <button class="btn">ارسال پاسخ</button>
    </form>
</div>
<script>
function insertCannedResponse(){
    var s=document.getElementById('cannedResponse'), t=document.getElementById('replyMessage');
    if(!s || !t || !s.value) return;
    t.value = t.value ? (t.value + "\n\n" + s.value) : s.value;
    t.focus();
}
</script>

@if($isModal)
</body></html>
@else
@endsection
@endif
