@extends('layouts.app')
@section('title', 'فاکتورهای رسمی')
@section('heading', 'فاکتورهای رسمی')
@section('subtitle', 'سامانه مودیان')

@section('content')
<div class="card">
    <h3>فاکتورهای رسمی</h3>
    <p>در حال حاضر در حالت ساده اجرا می‌شود.</p>
    <a href="{{ url('/app/orders') }}" class="btn btn-ghost">بازگشت به سفارش‌ها</a>
</div>
@endsection