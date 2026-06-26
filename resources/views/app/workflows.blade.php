@extends('layouts.app')
@section('title','اتوماسیون')
@section('heading','قوانین اتوماسیون')
@section('subtitle','وقتی رویدادی رخ داد، خودکار اقدام کن')

@section('content')
<div class="card">
    <h3 style="margin-top:0">ساخت قانون جدید</h3>
    <form method="post" action="{{ url('/app/workflows') }}">
        @csrf
        <div class="grid grid-2">
            <div><label>نام قانون</label><input name="name" required placeholder="پیامک تشکر پس از تکمیل سفارش"></div>
            <div><label>توضیح کوتاه، اختیاری</label><input name="description" placeholder="برای یادآوری هدف این قانون"></div>
            <div><label>وقتی این رویداد رخ داد</label>
                <select name="event">@foreach($events as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            </div>
            <div><label>این کار را انجام بده</label>
                <select name="action" id="wfAction">@foreach($actions as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            </div>
            <div id="wfChannelBox"><label>از طریق کدام پیام‌رسان</label>
                <select name="channel">@foreach($channels as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
            </div>
            <div><label>با چه تأخیری (دقیقه)</label><input name="delay_min" value="0" class="ltr"></div>
        </div>
        <label>متن پیام</label>
        <textarea name="template" rows="3" placeholder="سلام {نام}، سفارش {سفارش} به مبلغ {مبلغ} ثبت شد. {برند}"></textarea>
        <p class="muted" style="font-size:.78rem;margin:6px 0 12px">جای خالی‌های قابل استفاده: <code class="ltr">{نام}</code> نام مشتری، <code class="ltr">{سفارش}</code> شماره سفارش، <code class="ltr">{مبلغ}</code> مبلغ، <code class="ltr">{وضعیت}</code> وضعیت، <code class="ltr">{برند}</code> نام برند، <code class="ltr">{امتیاز}</code> امتیاز، <code class="ltr">{کیف_پول}</code> کیف پول، <code class="ltr">{لینک_دعوت}</code> لینک معرفی</p>
        <button class="btn">ساخت قانون</button>
    </form>
</div>

<div class="card">
    <h3 style="margin-top:0">قوانین تعریف‌شده (@fa($workflows->count()))</h3>
    <p class="muted" style="margin-top:0">می‌توانید هر تعداد قانون متفاوت بسازید. اگر هیچ قانونی برای «تکمیل سفارش» نباشد، یک پیامک تشکر پیش‌فرض ارسال می‌شود.</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th>نام</th><th>رویداد</th><th>اقدام</th><th>راه ارتباطی</th><th>تأخیر</th><th>وضعیت</th><th>عملیات</th></tr></thead>
        <tbody>
        @forelse($workflows as $wf)
            <tr>
                <td><b>{{ $wf->name }}</b>@if($wf->description)<div class="muted" style="font-size:.76rem">{{ $wf->description }}</div>@endif</td>
                <td>{{ $events[$wf->event] ?? $wf->event }}</td>
                <td>{{ $actions[$wf->action] ?? $wf->action }}</td>
                <td class="muted">{{ $wf->action==='messenger' ? ($channels[$wf->channel] ?? '—') : '—' }}</td>
                <td class="muted ltr">@fa($wf->delay_min) دقیقه</td>
                <td>@if($wf->is_active)<span class="badge b-ok">فعال</span>@else<span class="badge b-mut">غیرفعال</span>@endif</td>
                <td style="display:flex;gap:6px">
                    <form method="post" action="{{ url('/app/workflows/'.$wf->id.'/toggle') }}">@csrf<button class="btn btn-ghost" style="padding:5px 10px">{{ $wf->is_active?'غیرفعال':'فعال' }}</button></form>
                    <form method="post" action="{{ url('/app/workflows/'.$wf->id) }}" onsubmit="return confirm('این قانون حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost" style="padding:5px 10px;color:var(--bad)">حذف</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">هنوز قانونی نساخته‌اید.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

<script>
(function(){
    var act=document.getElementById('wfAction'), box=document.getElementById('wfChannelBox');
    function upd(){ box.style.display = (act.value==='messenger') ? 'block' : 'none'; }
    act.addEventListener('change',upd); upd();
})();
</script>
@endsection
