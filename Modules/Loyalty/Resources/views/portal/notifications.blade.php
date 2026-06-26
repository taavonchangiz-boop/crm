@extends('layouts.customer_portal')
@section('title','اعلان‌ها')
@section('content')
<div class="card"><h2 style="margin-top:0">اعلان‌های من</h2></div>
@forelse($items as $n)
<div class="card" style="border-color:{{ $n->read_at ? 'var(--line)' : 'var(--acc)' }}"><b>{{ $n->title }}</b><div class="muted">{{ $n->body }}</div>@if($n->url)<a href="{{ $n->url }}">مشاهده</a>@endif<div class="muted ltr">@jdatetime($n->created_at)</div></div>
@empty<div class="card muted">اعلانی وجود ندارد.</div>@endforelse
{{ $items->links() }}
@endsection
