@extends('layouts.customer_portal')
@section('title',$article->title)
@section('content')
<div class="card hero"><h1 style="margin-top:0">{{ $article->title }}</h1><div class="muted">{{ $article->category?->title }} · بازدید: @fa($article->views)</div></div>
@if($article->question)<div class="card"><b>سوال:</b><p>{{ $article->question }}</p></div>@endif
<div class="card"><div style="white-space:pre-wrap">{{ $article->answer }}</div></div>
<div class="card"><a class="btn btn-ghost" href="{{ route('club.kb') }}">بازگشت به راهنما</a> <a class="btn" href="{{ route('club.tickets') }}">هنوز نیاز به کمک دارم</a></div>
@endsection
