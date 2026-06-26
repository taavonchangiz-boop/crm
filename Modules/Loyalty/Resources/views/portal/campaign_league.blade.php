@extends('layouts.customer_portal')
@section('title','لیگ دعوت')
@section('content')
<div class="card hero"><h1 style="margin-top:0">لیگ دعوت 🏆</h1><p class="muted">رتبه‌بندی معرف‌های برتر در کمپین‌های فعال.</p></div>
<div class="card"><form method="get"><label>انتخاب کمپین</label><select name="campaign" onchange="this.form.submit()">@foreach($campaigns as $c)<option value="{{ $c->slug }}" @selected($selected?->id===$c->id)>{{ $c->title }}</option>@endforeach</select></form></div>
@if($selected)
<div class="grid grid-2"><div class="card stat"><div class="num">{{ $myRank ? \Modules\Core\Support\Num::fa($myRank) : '—' }}</div><div class="muted">رتبه شما</div></div><div class="card stat"><div class="num">@fa($myCount)</div><div class="muted">دعوت موفق شما</div></div></div>
<div class="card"><h3 style="margin-top:0">جدول برترین‌ها - {{ $selected->title }}</h3><div class="table-wrap"><table><thead><tr><th>رتبه</th><th>مشتری</th><th>دعوت موفق</th></tr></thead><tbody>@foreach($leaders as $i=>$m)<tr @if($m->id===$member->id) style="background:rgba(56,189,248,.12)" @endif><td>@fa($i+1)</td><td>{{ $m->customer?->full_name ?? '—' }}</td><td>@fa($m->campaign_referrals_count)</td></tr>@endforeach</tbody></table></div></div>
@else
<div class="card muted">کمپین فعالی وجود ندارد.</div>
@endif
@endsection
