@extends('layouts.app')
@section('title','درخواست پشتیبانی جدید')
@section('heading','درخواست پشتیبانی جدید')

@section('content')
<div class="card" style="max-width:680px">
    <form method="post" action="{{ url('/app/tickets') }}" enctype="multipart/form-data">
        @csrf
        <label>مشتری (اختیاری)</label>
        <select name="customer_id" style="margin-bottom:12px">
            <option value="">— بدون مشتری —</option>
            @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->full_name }}</option>@endforeach
        </select>
        <label>موضوع</label>
        <input name="subject" required style="margin-bottom:12px">
        <div class="grid grid-2">
            <div><label>اولویت</label>
                <select name="priority" style="margin-bottom:12px">
                    @foreach($priorities as $k=>$v)<option value="{{ $k }}" @selected($k==='normal')>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div><label>دپارتمان</label>
                <select name="department" style="margin-bottom:12px">
                    @foreach($departments as $d)<option value="{{ $d }}">{{ $d }}</option>@endforeach
                </select>
            </div>
        </div>
        <label>متن پیام</label>
        <textarea name="message" rows="5" required style="margin-bottom:12px"></textarea>
        <label>پیوست فایل (اختیاری — حداکثر ۵ مگابایت)</label>
        <input type="file" name="attachment" style="margin-bottom:14px;padding:7px" data-hint="پیوست درخواست پشتیبانی؛ تصویر، پرونده، فایل فشرده یا متن؛ حداکثر ۵ مگابایت.">
        <button class="btn">ثبت درخواست پشتیبانی</button>
    </form>
</div>
@endsection
