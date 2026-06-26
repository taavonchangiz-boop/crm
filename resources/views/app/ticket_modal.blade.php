@php
    $st = ['open'=>['باز','b-warn'],'pending'=>['در انتظار','b-mut'],'answered'=>['پاسخ‌داده','b-ok'],'closed'=>['بسته','b-mut']];
    $prColor = ['low'=>'b-mut','normal'=>'b-ok','high'=>'b-warn','urgent'=>'b-bad'];
    [$sl,$sc] = $st[$ticket->status] ?? [$ticket->status,'b-mut'];
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
<style>
:root{--bg:#0d1728;--panel:#101c2e;--panel2:#0b1322;--line:#2b3b52;--txt:#e8eef7;--mut:#9fb0c7;--acc:#38bdf8;--acc2:#0ea5e9;--ok:#10b981;--warn:#f59e0b;--bad:#ef4444}
*{box-sizing:border-box}body{margin:0;background:linear-gradient(180deg,#101c2e,#0b1322);color:var(--txt);font-family:var(--font-fa,Tahoma,sans-serif);padding:14px;line-height:1.8;font-size:14px}.ticket-shell{max-width:900px;margin:0 auto}.ticket-head{background:linear-gradient(135deg,rgba(14,165,233,.18),rgba(16,185,129,.10));border:1px solid rgba(56,189,248,.25);border-radius:20px;padding:16px;margin-bottom:12px}.ticket-head h2{margin:0 0 6px;font-size:1.1rem}.card{background:rgba(16,28,46,.95);border:1px solid var(--line);border-radius:18px;padding:15px;margin-bottom:12px}.muted{color:var(--mut)}.badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.78rem}.b-ok{background:rgba(16,185,129,.15);color:var(--ok)}.b-warn{background:rgba(245,158,11,.15);color:var(--warn)}.b-bad{background:rgba(239,68,68,.15);color:var(--bad)}.b-mut{background:rgba(148,163,184,.15);color:var(--mut)}textarea,input,select{background:var(--panel2);border:1px solid var(--line);color:var(--txt);border-radius:12px;padding:10px;width:100%;font-family:inherit}.btn{background:linear-gradient(135deg,var(--acc2),var(--acc));color:#001018;border:0;border-radius:12px;padding:10px 16px;font-family:inherit;font-weight:900;cursor:pointer}.btn-ghost{background:transparent;border:1px solid var(--line);color:var(--txt)}.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}.reply{border-right:4px solid var(--acc)}.reply.customer{border-right-color:var(--mut)}.reply.internal{border-right-color:var(--warn);background:rgba(245,158,11,.08)}.reply-top{display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:8px}.file-row{margin-top:10px}.file-row a{color:var(--acc);text-decoration:none}label{display:block;color:var(--mut);font-size:.85rem;margin-bottom:6px;margin-top:8px}.file-mini{display:flex;align-items:center;gap:8px;flex-wrap:wrap;background:var(--panel2);border:1px dashed var(--line);border-radius:14px;padding:8px;margin:8px 0}.file-mini input[type=file]{position:absolute;opacity:0;width:1px;height:1px}.file-mini label{background:linear-gradient(135deg,var(--acc2),var(--acc));color:#001018;border-radius:12px;padding:9px 13px;font-weight:900;cursor:pointer;margin:0}.file-mini span{color:var(--mut);font-size:.84rem}@media(max-width:720px){body{padding:10px;font-size:13px}.ticket-head,.card{border-radius:14px;padding:12px}.ticket-head h2{font-size:1rem}.reply-top{display:block}.grid{grid-template-columns:1fr}.btn{width:100%;margin-top:8px}}
</style>
</head>
<body>
<div class="ticket-shell">
    <div class="ticket-head">
        <h2>{{ $ticket->subject }}</h2>
        <div class="muted">مشتری: {{ $ticket->customer->full_name ?? '—' }} · دپارتمان: {{ $ticket->department }} · ایجاد: @jdatetime($ticket->created_at)</div>
        <div style="margin-top:10px"><span class="badge {{ $prColor[$ticket->priority] ?? 'b-mut' }}">{{ $priorities[$ticket->priority] ?? $ticket->priority }}</span> <span class="badge {{ $sc }}">{{ $sl }}</span></div>
    </div>

    <div class="card">
        <form method="post" action="{{ url('/app/tickets/'.$ticket->id.'/status') }}">
            @csrf
            <div class="grid">
                <div><label>وضعیت</label><select name="status"><option value="open" @selected($ticket->status==='open')>باز</option><option value="pending" @selected($ticket->status==='pending')>در انتظار</option><option value="answered" @selected($ticket->status==='answered')>پاسخ‌داده</option><option value="closed" @selected($ticket->status==='closed')>بسته</option></select></div>
                <div><label>اولویت</label><select name="priority">@foreach($priorities as $k=>$v)<option value="{{ $k }}" @selected($ticket->priority===$k)>{{ $v }}</option>@endforeach</select></div>
                <div><label>دپارتمان</label><select name="department">@foreach(['پشتیبانی','فروش','مالی','فنی'] as $d)<option value="{{ $d }}" @selected($ticket->department===$d)>{{ $d }}</option>@endforeach</select></div>
                <div><label>مسئول</label><select name="assigned_to"><option value="">تعیین نشده</option>@foreach(($staff ?? collect()) as $s)<option value="{{ $s->id }}" @selected($ticket->assigned_to===$s->id)>{{ $s->name }}</option>@endforeach</select></div>
            </div>
            <button class="btn btn-ghost" style="margin-top:10px">ذخیره تنظیمات</button>
        </form>
    </div>

    @foreach($ticket->replies as $r)
    <div class="card reply {{ $r->is_internal ? 'internal' : ($r->author==='customer'?'customer':'') }}">
        <div class="reply-top"><b>{{ $r->is_internal ? 'یادداشت داخلی' : ($r->author==='staff' ? ($r->author_name ?? 'کارشناس') : ($r->author_name ?? 'مشتری')) }}</b><span class="muted">@jdatetime($r->created_at)</span></div>
        <div style="white-space:pre-wrap">{{ $r->message }}</div>
        @if($r->attachment)<div class="file-row"><a class="badge b-mut" href="{{ url('/app/tickets/replies/'.$r->id.'/attachment') }}">📎 {{ $r->attachment_name ?: 'دریافت فایل پیوست' }}</a></div>@endif
    </div>
    @endforeach

    <div class="card">
        <h3 style="margin-top:0">ارسال پاسخ</h3>
        <form method="post" action="{{ url('/app/tickets/'.$ticket->id.'/reply') }}" enctype="multipart/form-data">
            @csrf
            @if(($cannedResponses ?? collect())->count())
            <label>پاسخ آماده</label><select id="cannedResponse" onchange="insertCannedResponse()"><option value="">انتخاب پاسخ آماده...</option>@foreach($cannedResponses as $cr)<option value="{{ e($cr->body) }}">{{ $cr->department ?: 'عمومی' }} - {{ $cr->title }}</option>@endforeach</select>
            @endif
            <textarea id="replyMessage" name="message" rows="4" required placeholder="پاسخ خود را بنویسید..."></textarea>
            <label style="display:flex;gap:8px;align-items:center;color:var(--txt);margin:10px 0"><input type="checkbox" name="is_internal" value="1" style="width:auto"> یادداشت داخلی، مشتری نمی‌بیند</label>
            <div class="file-mini"><input id="adminTicketModalFile" type="file" name="attachment"><label for="adminTicketModalFile">📎 انتخاب فایل</label><span id="adminTicketModalFileName">فایلی انتخاب نشده است</span></div>
            <button class="btn">ارسال پاسخ</button>
        </form>
    </div>
</div>
<script>
function insertCannedResponse(){var s=document.getElementById('cannedResponse'),t=document.getElementById('replyMessage');if(!s||!t||!s.value)return;t.value=t.value?(t.value+'\n\n'+s.value):s.value;t.focus();}
var f=document.getElementById('adminTicketModalFile'),n=document.getElementById('adminTicketModalFileName');if(f){f.onchange=function(){n.textContent=f.files&&f.files[0]?f.files[0].name:'فایلی انتخاب نشده است';}}
</script>
</body>
</html>
