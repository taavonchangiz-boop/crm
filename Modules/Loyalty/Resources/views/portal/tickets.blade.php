@extends('layouts.customer_portal')
@section('title','درخواست‌های پشتیبانی')
@section('content')
@php
$st = ['open'=>['باز','b-warn'],'pending'=>['در انتظار','b-mut'],'answered'=>['پاسخ‌داده','b-ok'],'closed'=>['بسته','b-mut']];
$pr = ['low'=>'کم','normal'=>'عادی','high'=>'زیاد','urgent'=>'فوری'];
$departments = ['پشتیبانی','فروش','مالی','فنی'];
@endphp
<div class="card hero">
    <h1 style="margin-top:0">مرکز پشتیبانی 🎫</h1>
    <p class="muted">درخواست‌های پشتیبانی خود را بدون خروج از صفحه باز کنید، پاسخ دهید و فایل پیوست بفرستید.</p>
</div>
<div class="grid grid-2">
    <div class="card">
        <h2 style="margin-top:0">درخواست‌های من</h2>
        <div class="table-wrap"><table><thead><tr><th>موضوع</th><th>دپارتمان</th><th>اولویت</th><th>وضعیت</th><th>آخرین بروزرسانی</th><th></th></tr></thead><tbody>
            @forelse($tickets as $t)
                @php [$sl,$sc] = $st[$t->status] ?? [$t->status,'b-mut']; @endphp
                <tr>
                    <td>{{ $t->subject }}</td>
                    <td>{{ $t->department }}</td>
                    <td>{{ $pr[$t->priority] ?? $t->priority }}</td>
                    <td><span class="badge {{ $sc }}">{{ $sl }}</span></td>
                    <td>@jdatetime($t->updated_at)</td>
                    <td><button type="button" class="btn btn-ghost" onclick="openTicketFrame('{{ route('club.tickets.modal',$t) }}')">مشاهده</button></td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">درخواستی ندارید.</td></tr>
            @endforelse
        </tbody></table></div>
        {{ $tickets->links() }}
    </div>
    <div class="card">
        <h2 style="margin-top:0">ثبت درخواست پشتیبانی جدید</h2>
        <form method="post" action="{{ route('club.tickets.store') }}" enctype="multipart/form-data">
            @csrf
            <label>موضوع</label><input name="subject" required placeholder="مثلاً مشکل در پرداخت">
            <div class="grid grid-2">
                <div><label>دپارتمان</label><select name="department" required>@foreach($departments as $d)<option value="{{ $d }}">{{ $d }}</option>@endforeach</select></div>
                <div><label>اولویت</label><select name="priority"><option value="normal">عادی</option><option value="low">کم</option><option value="high">زیاد</option><option value="urgent">فوری</option></select></div>
            </div>
            <label>پیام</label><textarea name="message" required style="min-height:140px"></textarea>
            <label>پیوست فایل، اختیاری - حداکثر ۵ مگابایت</label><input type="file" name="attachment" data-hint="پیوست درخواست پشتیبانی؛ تصویر، پرونده، فایل فشرده یا متن؛ حداکثر ۵ مگابایت.">
            <button class="btn" style="margin-top:12px;width:100%">ارسال درخواست پشتیبانی</button>
        </form>
    </div>
</div>
<div class="modal" id="ticketFrameModal"><div class="modal-box" style="max-width:900px;padding:0;overflow:hidden;position:relative"><button class="btn btn-ghost" onclick="closeTicketFrame()" style="position:absolute;left:10px;top:10px;z-index:2;padding:6px 10px">بستن</button><iframe id="ticketFrame" src="about:blank" style="width:100%;height:82vh;border:0;background:var(--panel)"></iframe></div></div>
<script>
function openTicketFrame(url){document.getElementById('ticketFrame').src=url;document.getElementById('ticketFrameModal').classList.add('show')}
function closeTicketFrame(){document.getElementById('ticketFrameModal').classList.remove('show');document.getElementById('ticketFrame').src='about:blank'}
</script>
@endsection
