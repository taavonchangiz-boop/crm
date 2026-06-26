@extends('layouts.app')
@section('title','مشتریان')
@section('heading','مشتریان')
@section('subtitle','مدیریت پایگاه مشتریان')

@section('content')
<div class="card">
    <form method="get" class="row">
        <div style="flex:1">
            <label>جستجو (نام، ایمیل، موبایل)</label>
            <input name="search" value="{{ request('search') }}" placeholder="مثلاً علی یا ۰۹۱۲...">
        </div>
        <button class="btn">جستجو</button>
        <a class="btn btn-ghost" href="{{ url('/app/customers/export') }}">⬇ دریافت فایل خروجی</a>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
    <table>
        <thead><tr>
            <th>نام</th>
            <th>ایمیل</th>
            <th>موبایل</th>
            <th>منبع</th>
            <th>سفارش</th>
            <th>ارزش طول عمر</th>
            <th>عملیات</th>
        </tr></thead>
        <tbody>
        @forelse($customers as $c)
            <tr>
                <td>{{ $c->full_name }}</td>
                <td><span class="email">{{ $c->email ?? '—' }}</span></td>
                <td class="ltr">@fa($c->phone ?? '—')</td>
                <td>
                    @if($c->source==='woocommerce')<span class="badge b-ok">ووکامرس</span>
                    @elseif($c->source==='manual')<span class="badge b-mut">دستی</span>
                    @elseif($c->source==='club_portal')<span class="badge b-ok">باشگاه</span>
                    @elseif($c->source==='form')<span class="badge b-warn">فرم سایت</span>
                    @else<span class="badge b-warn">{{ $c->source ?: 'نامشخص' }}</span>@endif
                </td>
                <td>@fa($c->orders_count ?? 0)</td>
                <td>@money($c->lifetime_value)</td>
                <td>
                    <a href="{{ url('/app/customers/'.$c->id) }}" class="btn" style="padding:5px 12px;font-size:13px;">نمای ۳۶۰ ←</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">مشتری‌ای یافت نشد.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div style="margin-top:14px">{{ $customers->withQueryString()->links() }}</div>
</div>
@endsection