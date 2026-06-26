@extends('layouts.customer_portal')
@section('title','مأموریت‌ها')
@section('content')
<div class="card"><h2 style="margin-top:0">مأموریت‌ها</h2><p class="muted">با انجام مأموریت‌ها پاداش بگیرید.</p></div>
<div class="grid grid-2">
@forelse($missions as $m)
<div class="card"><h3 style="margin-top:0">{{ $m->title }}</h3><p class="muted">{{ $m->description }}</p><div>هدف: {{ $m->target }}</div><div>پاداش: {{ number_format($m->reward_value) }} {{ $m->reward_type==='points_fixed'?'امتیاز':'ریال کیف پول' }}</div><div style="margin-top:10px">@if(in_array($m->id,$done))<span class="badge b-ok">انجام شده</span>@else<span class="badge b-mut">در انتظار انجام</span>@endif</div></div>
@empty<div class="card muted">مأموریتی تعریف نشده است.</div>@endforelse
</div>
@endsection
