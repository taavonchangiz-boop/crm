@extends('layouts.app')
@section('title','پرداخت‌ها')
@section('heading','تراکنش‌های پرداخت')
@section('subtitle','زرین‌پال و زیبال')

@section('content')
@php
  $st=['pending'=>['در انتظار','b-warn'],'paid'=>['موفق','b-ok'],'failed'=>['ناموفق','b-bad'],'canceled'=>['لغو','b-mut']];
  $gw=['zarinpal'=>'زرین‌پال','zibal'=>'زیبال'];
@endphp
<div class="card">
    <div class="table-wrap">
    <table>
        <thead><tr><th>ردیف</th><th>سفارش</th><th>درگاه</th><th>مبلغ </th><th>وضعیت</th><th>کد رهگیری</th><th>تاریخ</th></tr></thead>
        <tbody>
        @forelse($payments as $p)
            <tr>
                <td>@fa($p->id)</td>
                <td>#@fa($p->order->number ?? '—')</td>
                <td>{{ $gw[$p->gateway] ?? $p->gateway }}</td>
                <td>@money($p->amount)</td>
                <td>@php [$l,$c]=$st[$p->status]??[$p->status,'b-mut']; @endphp<span class="badge {{ $c }}">{{ $l }}</span></td>
                <td class="ltr">@fa($p->ref_id ?? '—')</td>
                <td class="muted ltr">@jdatetime($p->paid_at ?? $p->created_at)</td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">تراکنشی ثبت نشده است.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div style="margin-top:14px">{{ $payments->links() }}</div>
</div>
@endsection
