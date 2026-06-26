@extends('layouts.app')
@section('title','جزئیات گفتگو')
@section('heading','جزئیات گفتگوی دستیار')
@section('content')
<div class="card"><p class="muted">جلسه #@fa($session->id) · کانال: {{ $session->channel }} · آخرین پیام: @jdatetime($session->last_message_at)</p></div>
@foreach($session->messages as $m)
<div class="card" style="border-right:4px solid {{ $m->sender==='user'?'var(--acc)':'var(--ok)' }}"><div style="display:flex;justify-content:space-between"><b>{{ $m->sender==='user'?'کاربر':'دستیار' }}</b><span class="muted">@jdatetime($m->created_at)</span></div><div style="white-space:pre-wrap;margin-top:8px">{{ $m->message }}</div>@if($m->needs_ticket)<span class="badge b-warn">نیازمند تیکت</span>@endif</div>
@endforeach
@endsection
