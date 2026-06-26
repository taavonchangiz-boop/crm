@extends('layouts.app')
@section('title',$article->exists?'ویرایش دانش':'افزودن دانش')
@section('heading',$article->exists?'ویرایش مقاله و پرسش‌های رایج':'افزودن مقاله و پرسش‌های رایج')
@section('content')
<div class="card" style="max-width:920px"><form method="post" action="{{ $article->exists ? url('/app/kb/'.$article->id) : url('/app/kb') }}">@csrf @if($article->exists) @method('PUT') @endif
<div class="grid grid-2"><div><label>عنوان</label><input name="title" value="{{ old('title',$article->title) }}" required></div><div><label>نام کوتاه در نشانی</label><input name="slug" class="ltr" value="{{ old('slug',$article->slug) }}" placeholder="مثال: راهنمای-خرید"></div><div><label>دسته</label><select name="category_id"><option value="">بدون دسته</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id',$article->category_id)==$c->id)>{{ $c->title }}</option>@endforeach</select></div><div><label>نمایش</label><select name="visibility"><option value="public" @selected(old('visibility',$article->visibility ?: 'public')==='public')>عمومی برای مشتری</option><option value="staff" @selected(old('visibility',$article->visibility)==='staff')>داخلی برای همکاران</option></select></div></div>
<label>پرسش، اختیاری</label><input name="question" value="{{ old('question',$article->question) }}">
<label>پاسخ یا متن دانش</label><textarea name="answer" rows="10" required>{{ old('answer',$article->answer) }}</textarea>
<label>برچسب‌ها، با ویرگول جدا کنید</label><input name="tags_text" value="{{ old('tags_text', implode(',', $article->tags ?? [])) }}">
<label style="display:flex;gap:8px;align-items:center;color:var(--txt)"><input type="checkbox" name="is_active" value="1" style="width:auto" @checked(old('is_active',$article->is_active ?? true))> فعال باشد</label>
<button class="btn" style="margin-top:12px">ذخیره</button>
</form></div>
@endsection
