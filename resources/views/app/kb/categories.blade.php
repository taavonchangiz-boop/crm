@extends('layouts.app')
@section('title','دسته‌بندی دانش')
@section('heading','دسته‌بندی پایگاه دانش')
@section('content')
<div class="grid grid-2"><div class="card"><h3 style="margin-top:0">افزودن دسته</h3><form method="post" action="{{ url('/app/kb/categories') }}">@csrf<label>عنوان</label><input name="title" required><label>نام کوتاه در نشانی</label><input name="slug" class="ltr" placeholder="مثال: راهنمای-خرید"><label>توضیح</label><input name="description"><label>ترتیب</label><input name="order" class="ltr" value="0"><button class="btn" style="margin-top:12px">ثبت</button></form></div><div class="card"><h3 style="margin-top:0">دسته‌ها</h3><table><thead><tr><th>عنوان</th><th>تعداد</th><th>وضعیت</th></tr></thead><tbody>@foreach($categories as $c)<tr><td>{{ $c->title }}</td><td>@fa($c->articles_count)</td><td><form method="post" action="{{ url('/app/kb/categories/'.$c->id.'/toggle') }}">@csrf<button class="btn btn-ghost" style="padding:4px 8px">{{ $c->is_active?'فعال':'غیرفعال' }}</button></form></td></tr>@endforeach</tbody></table></div></div>
@endsection
