@extends('layouts.app')
@section('title','لاگ همگام‌سازی')
@section('heading','لاگ همگام‌سازی')
@section('subtitle','پیگیری رفت‌وآمد اطلاعات بین سامانه و ووکامرس')

@section('content')
<div class="grid grid-4">
    <div class="card stat"><div class="num">@fa($summary['total'] ?? 0)</div><div class="lbl">کل موردها</div></div>
    <div class="card stat"><div class="num">@fa($summary['success'] ?? 0)</div><div class="lbl">موفق</div></div>
    <div class="card stat"><div class="num">@fa($summary['failed'] ?? 0)</div><div class="lbl">ناموفق</div></div>
    <div class="card stat"><div class="num">@fa($summary['pending'] ?? 0)</div><div class="lbl">در صف</div></div>
</div>

<div class="card">
    <p class="muted" style="margin-top:0">در این بخش، رفت‌وآمد اطلاعات بین ووکامرس و سامانه ثبت می‌شود. اگر موردی ناموفق باشد، می‌توانید آن را دوباره برای انجام در صف بگذارید.</p>

    <form method="get" class="row" style="margin-bottom:12px;">
        <div style="min-width:180px;flex:1;"><label>فروشگاه</label>
            <select name="connection_id">
                <option value="">همه فروشگاه‌ها</option>
                @foreach($connections as $connection)
                    <option value="{{ $connection->id }}" @selected(request('connection_id') == $connection->id)>{{ $connection->name }}</option>
                @endforeach
            </select>
        </div>
        <div style="min-width:150px;"><label>نتیجه</label>
            <select name="status">
                <option value="">همه</option>
                <option value="success" @selected(request('status')==='success')>موفق</option>
                <option value="failed" @selected(request('status')==='failed')>ناموفق</option>
                <option value="pending" @selected(request('status')==='pending')>در صف</option>
            </select>
        </div>
        <div style="min-width:150px;"><label>مسیر</label>
            <select name="direction">
                <option value="">همه</option>
                <option value="in" @selected(request('direction')==='in')>از فروشگاه به سامانه</option>
                <option value="out" @selected(request('direction')==='out')>از سامانه به فروشگاه</option>
            </select>
        </div>
        <div style="min-width:150px;"><label>نوع داده</label>
            <select name="entity">
                <option value="">همه</option>
                <option value="order" @selected(request('entity')==='order')>سفارش</option>
                <option value="customer" @selected(request('entity')==='customer')>مشتری</option>
                <option value="product" @selected(request('entity')==='product')>کالا</option>
            </select>
        </div>
        <button class="btn">اعمال فیلتر</button>
        <a class="btn btn-ghost" href="{{ url('/app/sync-logs') }}">پاک کردن فیلتر</a>
        <a class="btn btn-ghost" href="{{ url('/app/sync-logs/export') }}">⬇ دریافت خروجی</a>
    </form>

    <div class="table-wrap">
    <table>
        <thead><tr>
            <th>ردیف</th>
            <th>فروشگاه</th>
            <th>نوع داده</th>
            <th>شناسه در فروشگاه</th>
            <th>مسیر</th>
            <th>نتیجه</th>
            <th>زمان</th>
            <th>خلاصه</th>
            <th>علت خطا</th>
            <th>ارسال دوباره</th>
        </tr></thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td>@fa($log->id)</td>
                <td>{{ $log->connection?->name ?? '—' }}</td>
                <td>{{ $log->entityLabel() }}</td>
                <td class="ltr">@fa($log->woo_id ?? '—')</td>
                <td class="muted">{{ $log->directionLabel() }}</td>
                <td>
                    @if($log->status==='success')<span class="badge b-ok">{{ $log->statusLabel() }}</span>
                    @elseif($log->status==='failed')<span class="badge b-bad">{{ $log->statusLabel() }}</span>
                    @else<span class="badge b-warn">{{ $log->statusLabel() }}</span>@endif
                </td>
                <td class="muted ltr">@jdatetime($log->created_at)</td>
                <td class="muted" style="white-space:normal;min-width:180px;">{{ \Modules\Core\Support\Num::fa($log->payloadSummary()) }}</td>
                <td class="muted" style="white-space:normal;min-width:220px;">{{ \Modules\Core\Support\Num::fa($log->shortError()) }}</td>
                <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <a class="btn btn-ghost" style="padding:5px 12px" href="{{ url('/app/sync-logs/'.$log->id) }}">جزئیات</a>
                        @if($log->status==='failed')
                            <form method="post" action="{{ url('/app/sync-logs/'.$log->id.'/resend') }}" style="display:inline">
                                @csrf
                                <button class="btn btn-ghost" style="padding:5px 12px" title="این مورد دوباره در صف قرار می‌گیرد">🔄 ارسال دوباره</button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="10" class="empty">موردی برای نمایش وجود ندارد. (اگر فروشگاه متصل دارید، لاگ‌ها به زودی ظاهر می‌شوند)</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div style="margin-top:14px">{{ $logs->links() }}</div>
</div>
@endsection