@extends('layouts.customer_portal')
@section('title','راهنما و سوالات پرتکرار')
@section('content')
<div class="card hero"><h1 style="margin-top:0">راهنما و سوالات پرتکرار 📚</h1><p class="muted">قبل از ثبت تیکت، پاسخ سوال خود را در پایگاه دانش جستجو کنید.</p><form method="get"><input name="search" value="{{ request('search') }}" placeholder="جستجو در راهنما، کوپن، امتیاز، سفارش..."></form></div>
@if(request('search'))
<div class="card"><h3 style="margin-top:0">نتایج جستجو</h3>@forelse($articles as $a)<a class="card" style="display:block;margin-bottom:10px" href="{{ route('club.kb.show',$a) }}"><b>{{ $a->title }}</b><div class="muted">{{ \Illuminate\Support\Str::limit(strip_tags($a->answer),120) }}</div></a>@empty<div class="muted">نتیجه‌ای یافت نشد.</div>@endforelse</div>
@endif
@foreach($categories as $cat)
<div class="card"><h3 style="margin-top:0">{{ $cat->title }}</h3><p class="muted">{{ $cat->description }}</p>@forelse($cat->articles as $a)<a href="{{ route('club.kb.show',$a) }}" style="display:block;padding:10px 0;border-bottom:1px solid var(--line)">❔ {{ $a->title }}</a>@empty<div class="muted">موردی ثبت نشده.</div>@endforelse</div>
@endforeach
@endsection
