@extends('layouts.customer_portal')
@section('title','نشان‌ها')
@section('content')
<div class="card"><h2 style="margin-top:0">نشان‌های افتخار</h2></div><div class="grid grid-4">@forelse($badges as $b)<div class="card stat" style="opacity:{{ in_array($b->id,$owned)?'1':'.45' }}"><div style="font-size:2.2rem">{{ $b->icon }}</div><div style="color:{{ $b->color }};font-weight:800">{{ $b->title }}</div><div class="muted">{{ $b->description }}</div>@if(in_array($b->id,$owned))<span class="badge b-ok">دریافت شده</span>@endif</div>@empty<div class="card muted">نشانی تعریف نشده است.</div>@endforelse</div>
@endsection
