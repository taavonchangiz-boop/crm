@extends('layouts.app')
@section('title','تیکت‌ها')
@section('heading','تیکت‌های پشتیبانی')
@section('subtitle','مدیریت درخواست‌های مشتریان')
@section('content')
@php
  $st = ['open'=>['باز','b-warn'],'pending'=>['در انتظار','b-mut'],'answered'=>['پاسخ‌داده','b-ok'],'closed'=>['بسته','b-mut']];
  $prColor = ['low'=>'b-mut','normal'=>'b-ok','high'=>'b-warn','urgent'=>'b-bad'];
@endphp
<div class="card">
    <form method="get" class="row" style="align-items:end">
        <div><label>وضعیت</label><select name="status"><option value="">همه</option>@foreach($st as $k=>$v)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $v[0] }}</option>@endforeach</select></div>
        <div><label>دپارتمان</label><select name="department"><option value="">همه</option>@foreach($departments as $d)<option value="{{ $d }}" @selected(request('department')===$d)>{{ $d }}</option>@endforeach</select></div>
        <label style="display:flex;gap:6px;align-items:center;color:var(--txt);margin:0"><input type="checkbox" name="unread" value="1" style="width:auto" @checked(request('unread'))> فقط خوانده‌نشده</label>
        <label style="display:flex;gap:6px;align-items:center;color:var(--txt);margin:0"><input type="checkbox" name="mine" value="1" style="width:auto" @checked(request('mine'))> تیکت‌های من</label>
        <label style="display:flex;gap:6px;align-items:center;color:var(--txt);margin:0"><input type="checkbox" name="overdue" value="1" style="width:auto" @checked(request('overdue'))> نیازمند پاسخ فوری</label>
        <button class="btn">فیلتر</button><a class="btn btn-ghost" href="{{ url('/app/tickets/sla') }}">گزارش زمان پاسخ‌گویی</a><a class="btn btn-ghost" href="{{ url('/app/tickets/create') }}">+ تیکت جدید</a>
    </form>
</div>
<div class="card"><div class="table-wrap"><table><thead><tr><th>ردیف</th><th>موضوع</th><th>مشتری</th><th>مسئول</th><th>دپارتمان</th><th>اولویت</th><th>وضعیت</th><th>مهلت پاسخ</th><th>آخرین پاسخ</th></tr></thead><tbody>
@forelse($tickets as $t)
<tr style="cursor:pointer;{{ $t->staff_unread ? 'background:rgba(56,189,248,.08)' : '' }}" onclick="openTicket({{ $t->id }})">
<td>@fa($t->id) @if($t->staff_unread)<span class="badge b-warn">جدید</span>@endif</td><td><b>{{ $t->subject }}</b></td><td class="muted">{{ $t->customer->full_name ?? '—' }}</td><td class="muted">{{ $t->assignee?->name ?? 'تعیین نشده' }}</td><td class="muted">{{ $t->department }}</td><td><span class="badge {{ $prColor[$t->priority] ?? 'b-mut' }}">{{ $priorities[$t->priority] ?? $t->priority }}</span></td><td>@php [$l,$c]=$st[$t->status]??[$t->status,'b-mut']; @endphp<span class="badge {{ $c }}">{{ $l }}</span></td><td>@if(!$t->first_response_at && $t->sla_due_at && now()->gt($t->sla_due_at))<span class="badge b-bad">خارج از مهلت پاسخ</span><div class="muted">@jdatetime($t->sla_due_at)</div>@elseif(!$t->first_response_at && $t->sla_due_at)<span class="badge b-ok">در مهلت</span><div class="muted">@jdatetime($t->sla_due_at)</div>@else<span class="badge b-ok">پاسخ داده‌شده</span>@endif</td><td class="muted ltr">@jdatetime($t->last_reply_at)</td>
</tr>
@empty<tr><td colspan="9" class="empty">تیکتی موجود نیست.</td></tr>@endforelse
</tbody></table></div><div style="margin-top:14px">{{ $tickets->withQueryString()->links() }}</div></div>
<div id="ticketModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:100;padding:20px;overflow:auto"><div style="max-width:820px;margin:20px auto;background:var(--panel);border:1px solid var(--line);border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.5)"><div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;border-bottom:1px solid var(--line)"><b>جزئیات تیکت</b><button onclick="closeTicket()" class="btn btn-ghost" style="padding:5px 12px">✕ بستن</button></div><iframe id="ticketFrame" src="" style="width:100%;height:76vh;border:0;background:var(--bg)"></iframe></div></div>
<script>function openTicket(id){document.getElementById('ticketFrame').src='{{ url('/app/tickets') }}/'+id+'/modal';document.getElementById('ticketModal').style.display='block';document.body.style.overflow='hidden';}function closeTicket(){document.getElementById('ticketModal').style.display='none';document.getElementById('ticketFrame').src='';document.body.style.overflow='';location.reload();}document.getElementById('ticketModal').addEventListener('click',function(e){if(e.target===this)closeTicket();});</script>
@endsection
