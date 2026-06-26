@extends('layouts.app')
@section('title','پاسخ‌های آماده')
@section('heading','پاسخ‌های آماده تیکت')
@section('subtitle','متن‌های آماده برای پاسخ سریع در بخش‌های مختلف')
@section('content')
<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">افزودن پاسخ آماده</h3>
        <form method="post" action="{{ url('/app/tickets/responses') }}">
            @csrf
            <label>عنوان کوتاه</label><input name="title" required placeholder="در حال بررسی">
            <label>دپارتمان</label><select name="department"><option value="">همه دپارتمان‌ها</option>@foreach($departments as $d)<option value="{{ $d }}">{{ $d }}</option>@endforeach</select>
            <label>متن پاسخ</label><textarea name="body" rows="6" required placeholder="متن پاسخ آماده..."></textarea>
            <button class="btn" style="margin-top:12px">ثبت پاسخ آماده</button>
        </form>
    </div>
    <div class="card">
        <h3 style="margin-top:0">راهنما</h3>
        <p class="muted">در صفحه جزئیات تیکت، کارشناس می‌تواند یکی از پاسخ‌های آماده را انتخاب کند تا متن به‌صورت خودکار داخل کادر پاسخ قرار بگیرد.</p>
        <p class="muted">پاسخ‌های مربوط به دپارتمان تیکت و پاسخ‌های عمومی نمایش داده می‌شوند.</p>
    </div>
</div>
<div class="card">
    <h3 style="margin-top:0">لیست پاسخ‌های آماده</h3>
    <div class="table-wrap"><table><thead><tr><th>عنوان</th><th>دپارتمان</th><th>متن</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>
    @forelse($responses as $r)
        <tr><td>{{ $r->title }}</td><td>{{ $r->department ?: 'عمومی' }}</td><td class="muted" style="white-space:normal;max-width:520px">{{ $r->body }}</td><td>{{ $r->is_active?'فعال':'غیرفعال' }}</td><td><form method="post" action="{{ url('/app/tickets/responses/'.$r->id.'/toggle') }}" style="display:inline">@csrf<button class="btn btn-ghost" style="padding:5px 10px">{{ $r->is_active?'غیرفعال':'فعال' }}</button></form><form method="post" action="{{ url('/app/tickets/responses/'.$r->id) }}" style="display:inline" onsubmit="return confirm('حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost" style="padding:5px 10px;color:var(--bad)">حذف</button></form></td></tr>
    @empty<tr><td colspan="5" class="empty">پاسخ آماده‌ای ثبت نشده است.</td></tr>@endforelse
    </tbody></table></div>{{ $responses->links() }}
</div>
@endsection
