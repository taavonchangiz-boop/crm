@extends('layouts.customer_portal')
@section('title','کوپن‌ها و تبدیل امتیاز')
@section('content')
<div class="card hero"><h1 style="margin-top:0">کوپن‌ها و تبدیل امتیاز 🎟️</h1><p class="muted">امتیازهای خود را به کوپن تخفیف تبدیل کنید و در خریدهای بعدی استفاده کنید.</p><div class="badge b-ok">امتیاز فعلی: @fa(number_format($member->points))</div></div>
@if($rules->count())
<div class="card"><h3 style="margin-top:0">تبدیل امتیاز به کوپن</h3><div class="grid grid-2">
@foreach($rules as $r)
    <div class="card" style="margin:0;background:rgba(255,255,255,.04)">
        <h3 style="margin-top:0">{{ $r->title }}</h3>
        <p class="muted">{{ $r->description }}</p>
        <div>امتیاز لازم: <b>@fa(number_format($r->points_required))</b></div>
        <div>تخفیف: <b>{{ $r->discount_type==='percent' ? \Modules\Core\Support\Num::fa($r->discount_value).'٪' : \Modules\Core\Support\Money::show($r->discount_value).' '.\Modules\Core\Support\Money::unitLabel() }}</b></div>
        <div class="muted">اعتبار: @fa($r->expires_days) روز</div>
        <form method="post" action="{{ route('club.coupons.redeem',$r) }}" onsubmit="return confirm('امتیاز شما کسر و کوپن ساخته شود؟')">@csrf<button class="btn" style="margin-top:12px" @disabled($member->points < $r->points_required)>تبدیل به کوپن</button></form>
    </div>
@endforeach
</div></div>
@endif
<div class="card"><h3 style="margin-top:0">کوپن‌های من</h3><div class="table-wrap"><table><thead><tr><th>کد</th><th>عنوان</th><th>تخفیف</th><th>امتیاز مصرفی</th><th>انقضا</th><th>وضعیت</th></tr></thead><tbody>@forelse($coupons as $c)<tr><td class="ltr"><b>{{ $c->code }}</b></td><td>{{ $c->title }}</td><td>{{ $c->discount_type==='percent' ? \Modules\Core\Support\Num::fa($c->discount_value).'٪' : \Modules\Core\Support\Money::show($c->discount_value) }}</td><td>@fa(number_format($c->points_spent ?? 0))</td><td>{{ $c->expires_at ? \Modules\Core\Support\Jalali::date($c->expires_at) : '-' }}</td><td>{{ $c->used_at?'استفاده‌شده':'فعال' }}</td></tr>@empty<tr><td colspan="6" class="muted">کوپنی ندارید.</td></tr>@endforelse</tbody></table></div>{{ $coupons->links() }}</div>
@endsection
