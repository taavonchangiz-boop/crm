@extends('layouts.app')
@section('title','گزارش زمان پاسخ‌گویی تیکت‌ها')
@section('heading','گزارش زمان پاسخ‌گویی تیکت‌ها')
@section('subtitle','کنترل تیکت‌های نیازمند پاسخ فوری و عملکرد پشتیبانی')
@section('content')
<div class="grid grid-4">
    <div class="card stat"><div class="num">@fa(number_format($open))</div><div class="lbl">تیکت‌های باز</div></div>
    <div class="card stat"><div class="num">@fa(number_format($overdue))</div><div class="lbl">نیازمند پاسخ فوری</div></div>
    <div class="card stat"><div class="num">@fa(number_format($answered))</div><div class="lbl">پاسخ‌داده‌شده</div></div>
    <div class="card stat"><div class="num">@fa($avgFirstMinutes ? round($avgFirstMinutes) : 0)</div><div class="lbl">میانگین اولین پاسخ، دقیقه</div></div>
</div>
<div class="grid grid-2">
    <div class="card"><h3 style="margin-top:0">بر اساس اولویت</h3><div class="table-wrap"><table><thead><tr><th>اولویت</th><th>کل</th><th>نیازمند پاسخ فوری</th></tr></thead><tbody>@foreach($byPriority as $r)<tr><td>{{ \Modules\Core\Http\Controllers\TicketController::PRIORITIES[$r->priority] ?? $r->priority }}</td><td>@fa($r->total)</td><td>@fa($r->overdue)</td></tr>@endforeach</tbody></table></div></div>
    <div class="card"><h3 style="margin-top:0">قانون زمان پاسخ</h3><p class="muted">فوری: ۲ ساعت، زیاد: ۶ ساعت، عادی: ۲۴ ساعت، کم: ۴۸ ساعت. اگر تا زمان مشخص‌شده پاسخ ثبت نشود، تیکت در وضعیت «نیازمند پاسخ فوری» قرار می‌گیرد.</p><a class="btn" href="{{ url('/app/tickets?overdue=1') }}">مشاهده تیکت‌های نیازمند پاسخ فوری</a></div>
</div>
<div class="card"><h3 style="margin-top:0">تیکت‌های نیازمند پاسخ فوری</h3><div class="table-wrap"><table><thead><tr><th>موضوع</th><th>مشتری</th><th>مسئول</th><th>اولویت</th><th>مهلت پاسخ</th></tr></thead><tbody>@forelse($lateTickets as $t)<tr><td><a href="{{ url('/app/tickets/'.$t->id) }}">{{ $t->subject }}</a></td><td>{{ $t->customer?->full_name ?? '—' }}</td><td>{{ $t->assignee?->name ?? 'تعیین نشده' }}</td><td>{{ \Modules\Core\Http\Controllers\TicketController::PRIORITIES[$t->priority] ?? $t->priority }}</td><td>@jdatetime($t->sla_due_at)</td></tr>@empty<tr><td colspan="5" class="empty">تیکت نیازمند پاسخ فوری ندارید. عالی است!</td></tr>@endforelse</tbody></table></div></div>
@endsection
