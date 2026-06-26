@extends('layouts.customer_portal')
@section('title','تأیید ورود')
@section('content')
<div class="card" style="max-width:520px;margin:40px auto">
    <h2 style="margin-top:0">تأیید کد ورود</h2>
    <form method="post" action="{{ route('club.verify') }}">
        @csrf
        <input type="hidden" name="phone" value="{{ $phone }}">
        <label>کد ۶ رقمی</label>
        <input name="code" class="ltr" maxlength="6" required autofocus>
        <button class="btn" style="margin-top:14px;width:100%">ورود</button>
    </form>
</div>
@endsection
