@extends('layouts.app')
@section('title','باشگاه مشتریان')
@section('heading','باشگاه مشتریان')
@section('subtitle','اعضا، امتیازها و کیف پول')

@section('content')
<div class="grid grid-4">
    <div class="card stat" style="padding:14px;min-height:auto;background:linear-gradient(135deg,rgba(56,189,248,.16),var(--panel))"><div class="lbl">اعضای باشگاه</div><div class="num">@fa(number_format($stats['members']))</div></div>
    <div class="card stat" style="padding:14px;min-height:auto;background:linear-gradient(135deg,rgba(16,185,129,.14),var(--panel))"><div class="lbl">مجموع امتیازها</div><div class="num">@fa(number_format($stats['points']))</div></div>
    <div class="card stat" style="padding:14px;min-height:auto;background:linear-gradient(135deg,rgba(245,158,11,.14),var(--panel))"><div class="lbl">مجموع کیف پول (@unit)</div><div class="num">@money($stats['wallet'])</div></div>
    <div class="card" style="padding:14px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;justify-content:center">
        <a class="btn btn-ghost" href="{{ url('/app/loyalty/reports') }}">📊 گزارش</a>
        <a class="btn btn-ghost" href="{{ url('/app/loyalty/campaigns') }}">📣 کمپین</a>
        <a class="btn btn-ghost" href="{{ url('/app/loyalty/settings') }}">قوانین</a>
        <a class="btn btn-ghost" href="{{ url('/app/loyalty/wheel') }}">🎡 گردونه</a>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
    <table>
        <thead><tr><th>مشتری</th><th>سطح</th><th>امتیاز</th><th>کیف پول</th><th>کد معرف</th><th></th></tr></thead>
        <tbody>
        @forelse($members as $m)
            <tr>
                <td>{{ $m->customer->full_name ?? '—' }}</td>
                <td>@if($m->tier)<span class="badge" style="background:{{ $m->tier->color }}22;color:{{ $m->tier->color }}">{{ $m->tier->name }}</span>@else<span class="muted">—</span>@endif</td>
                <td>@fa(number_format($m->points))</td>
                <td>@money($m->wallet_balance)</td>
                <td class="ltr muted">{{ $m->referral_code }}</td>
                <td><a href="{{ url('/app/loyalty/'.$m->id) }}">پرونده ←</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">هنوز عضوی در باشگاه نیست. با اولین خرید مشتریان، خودکار عضو می‌شوند.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div style="margin-top:14px">{{ $members->links() }}</div>
</div>
@endsection
