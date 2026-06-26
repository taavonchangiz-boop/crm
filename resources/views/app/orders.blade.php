@extends('layouts.app')
@section('title','سفارش‌ها')
@section('heading','سفارش‌ها')
@section('subtitle','همه سفارش‌ها، چه از فروشگاه و چه از ثبت دستی')

@section('content')
@php
    $statuses = [
        'pending'=>'در انتظار','processing'=>'در حال آماده‌سازی','on_hold'=>'معلق',
        'completed'=>'تکمیل‌شده','cancelled'=>'لغو شده','refunded'=>'مرجوعی','failed'=>'ناموفق',
    ];
    $sources = [
        'woocommerce' => 'ووکامرس',
        'manual_pricing' => 'ثبت سریع از روی محاسبه',
        'manual' => 'دستی',
    ];
@endphp
<div class="card">
    <div class="row" style="justify-content:space-between">
        <p class="muted" style="margin:0">در این بخش هم سفارش‌های فروشگاه را می‌بینید و هم سفارش‌هایی که از روی محاسبه مستقیم ثبت شده‌اند.</p>
        <a class="btn btn-ghost" href="{{ url('/app/orders/export') }}">⬇ دریافت فایل خروجی</a>
    </div>
</div>
<div class="card">
    <div class="table-wrap">
    <table>
        <thead><tr><th>شماره</th><th>مشتری</th><th>روش ثبت</th><th>وضعیت</th><th>مبلغ</th><th>پرداخت</th><th>فاکتور رسمی</th><th>نمایش فاکتور</th><th>جزئیات</th><th>تاریخ</th></tr></thead>
        <tbody>
        @forelse($orders as $o)
            <tr>
                <td>#@fa($o->number)</td>
                <td><a href="{{ url('/app/customers/'.$o->customer_id) }}">{{ $o->customer->full_name ?? '—' }}</a></td>
                <td>{{ $sources[$o->source] ?? $o->source }}</td>
                <td>
                    <form method="post" action="{{ url('/app/orders/'.$o->id.'/status') }}" style="display:flex;gap:6px;align-items:center">
                        @csrf
                        <select name="status" style="width:auto;padding:6px 10px">
                            @foreach($statuses as $key=>$label)
                                <option value="{{ $key }}" @selected($o->status===$key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-ghost" style="padding:6px 12px">ثبت</button>
                    </form>
                </td>
                <td>@money($o->total) @unit</td>
                <td>
                    <form method="post" action="{{ url('/app/orders/'.$o->id.'/pay') }}" style="display:flex;gap:6px;align-items:center">
                        @csrf
                        <select name="gateway" style="width:auto;padding:6px 8px">
                            <option value="zarinpal">زرین‌پال</option>
                            <option value="zibal">زیبال</option>
                        </select>
                        <button class="btn" style="padding:6px 12px">پرداخت</button>
                    </form>
                </td>
                <td>
                    <form method="post" action="{{ url('/app/orders/'.$o->id.'/tax-invoice') }}" style="display:inline">
                        @csrf
                        <button class="btn btn-ghost" style="padding:6px 12px">صدور فاکتور</button>
                    </form>
                </td>
                <td><a href="{{ url('/app/orders/'.$o->id.'/invoice') }}">فاکتور</a></td>
                <td><a href="{{ url('/app/orders/'.$o->id) }}">مشاهده</a></td>
                <td class="muted ltr">@jdate($o->placed_at)</td>
            </tr>
        @empty
            <tr><td colspan="10" class="empty">سفارشی ثبت نشده.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div style="margin-top:14px">{{ $orders->links() }}</div>
</div>
@endsection
