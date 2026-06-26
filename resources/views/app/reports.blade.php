@extends('layouts.app')
@section('title','گزارش‌ها')
@section('heading','گزارش‌ساز')
@section('subtitle','تحلیل داده‌ها')

@section('content')
@php
    $descriptions = [
        'sales_by_status' => 'در این گزارش می‌بینید هر وضعیت سفارش چه سهمی از فروش و تعداد سفارش‌ها را دارد.',
        'sales_by_source' => 'در این گزارش مشخص می‌شود فروش‌ها از چه منبعی وارد سامانه شده‌اند.',
        'top_customers' => 'این گزارش، مشتری‌هایی را نشان می‌دهد که بیشترین ارزش خرید را داشته‌اند.',
        'customers_by_src' => 'در این گزارش می‌بینید مشتری‌ها از چه راهی وارد سامانه شده‌اند.',
        'monthly_sales' => 'این گزارش روند فروش ماهانه را نشان می‌دهد.',
        'payments_by_gateway' => 'این گزارش نشان می‌دهد هر درگاه چه تعداد پرداخت و چه مبلغی داشته است.',
        'tax_invoices_status' => 'این گزارش وضعیت فاکتورهای رسمی و جمع مبلغ و مالیات آن‌ها را نشان می‌دهد.',
        'loyalty_from_sales' => 'این گزارش اثر خریدها روی امتیاز، کیف پول و برگشت‌ها را نشان می‌دهد.',
        'referral_sales' => 'این گزارش نشان می‌دهد معرفی دوستان چه مقدار فروش ایجاد کرده است.',
        'orders_loyalty_effect' => 'این گزارش سفارش‌هایی را نشان می‌دهد که بیشترین اثر را روی باشگاه مشتریان داشته‌اند.',
    ];

    $moneyKeys = ['مبلغ','ارزش','مبلغ کل','میانگین سفارش','جمع مبلغ','جمع مالیات','جمع قابل پرداخت','فروش ناشی از معرفی','کیف پول داده‌شده','کیف پول برگشتی','مقدار'];
@endphp
<div class="card">
    <form method="get" class="row">
        <div style="flex:1;min-width:220px"><label>نوع گزارش</label>
            <select name="type" onchange="this.form.submit()">
                @foreach($reports as $k=>$v)<option value="{{ $k }}" @selected($type===$k)>{{ $v }}</option>@endforeach
            </select>
        </div>
        <div><label>از تاریخ</label><input name="from" class="jdate" value="{{ $from }}" placeholder="۱۴۰۵/۰۱/۰۱"></div>
        <div><label>تا تاریخ</label><input name="to" class="jdate" value="{{ $to }}" placeholder="۱۴۰۵/۱۲/۲۹"></div>
        <button class="btn">اعمال فیلتر</button>
        <a class="btn btn-ghost" href="{{ url('/app/reports/export?type='.$type.'&from='.urlencode($from).'&to='.urlencode($to)) }}">⬇ دریافت فایل خروجی</a>
    </form>
</div>

<div class="card">
    <h3 style="margin-top:0">{{ $reports[$type] ?? '' }}</h3>
    <p class="muted">{{ $descriptions[$type] ?? 'این گزارش برای بررسی بهتر وضعیت کسب‌وکار ساخته شده است.' }}</p>
    <div class="table-wrap">
    <table>
        @if(!empty($rows))
            <thead><tr>@foreach(array_keys($rows[0]) as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach($rows as $r)
                <tr>
                    @foreach($r as $k=>$v)
                        <td>
                            @if(in_array($k, $moneyKeys, true) && is_numeric($v))
                                @money($v)
                            @elseif(is_numeric($v))
                                @fa($v)
                            @else
                                {{ \Modules\Core\Support\Num::fa($v) }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        @else
            <tbody><tr><td class="empty">داده‌ای برای نمایش نیست.</td></tr></tbody>
        @endif
    </table>
    </div>
</div>
@endsection
