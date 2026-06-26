@extends('layouts.app')
@section('title','کمپین‌های باشگاه')
@section('heading','کمپین‌های پیشرفته باشگاه')
@section('subtitle','معرفی دوستان برای هر کمپین، راه‌های ارتباط و پاداش شرط‌دار')
@section('content')
<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">ایجاد کمپین جدید</h3>
        <form method="post" action="{{ url('/app/loyalty/campaigns') }}">
            @csrf
            <label>عنوان کمپین</label><input name="title" required placeholder="دعوت دوستان تابستانه">
            <label>نام کوتاه در نشانی، اختیاری</label><input name="slug" class="ltr" placeholder="دعوت-تابستانه">
            <label>توضیح</label><textarea name="description" rows="3"></textarea>
            <div class="grid grid-2"><div><label>نوع</label><select name="type">@foreach($types as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div><div><label>وضعیت</label><select name="status">@foreach($statuses as $k=>$v)<option value="{{ $k }}" @selected($k==='active')>{{ $v }}</option>@endforeach</select></div><div><label>شروع</label><input name="starts_at" class="jdate"></div><div><label>پایان</label><input name="ends_at" class="jdate"></div></div>
            <label>کانال‌های فعال</label><div class="row">@foreach($channels as $k=>$v)<label style="display:flex;gap:6px;align-items:center;color:var(--txt);margin:0"><input type="checkbox" name="channels[]" value="{{ $k }}" style="width:auto" @checked(in_array($k,['direct','whatsapp','telegram']))> {{ $v }}</label>@endforeach</div>
            <button class="btn" style="margin-top:14px">ساخت کمپین</button>
        </form>
    </div>
    <div class="card">
        <h3 style="margin-top:0">پاداش‌های کمپین</h3>
        <p class="muted">پاداش‌ها می‌توانند فوری، بعد از چند روز یا دستی آزاد شوند.</p>
        <div class="stat"><div class="num">@fa($pendingRewards)</div><div class="lbl">پاداش‌های در انتظار</div></div>
        <form method="post" action="{{ url('/app/loyalty/campaign-rewards/release-due') }}" style="margin-top:14px">@csrf<button class="btn">آزادسازی پاداش‌های سررسیدشده</button></form>
    </div>
</div>
<div class="card"><h3 style="margin-top:0">لیست کمپین‌ها</h3><div class="table-wrap"><table><thead><tr><th>عنوان</th><th>وضعیت</th><th>زمان</th><th>کانال‌ها</th><th>کلیک</th><th>ثبت‌نام</th><th>پاداش‌ها</th><th>عملیات</th></tr></thead><tbody>
@forelse($campaigns as $c)
<tr><td><b>{{ $c->title }}</b><div class="muted ltr">{{ $c->slug }}</div></td><td>{{ $statuses[$c->status] ?? $c->status }}</td><td class="muted">@jdate($c->starts_at) تا @jdate($c->ends_at)</td><td>@foreach($c->channels as $ch)<span class="badge b-mut">{{ $ch->label }}</span> @endforeach</td><td>@fa($c->clicks_count)</td><td>@fa($c->referrals_count)</td><td>@fa($c->rewards_count)</td><td><button type="button" class="btn btn-ghost" style="padding:5px 10px" onclick="toggleCampaignRules({{ $c->id }})">قوانین</button><a class="btn btn-ghost" style="padding:5px 10px" href="{{ url('/app/loyalty/campaigns/'.$c->id.'/report') }}">گزارش</a><form method="post" action="{{ url('/app/loyalty/campaigns/'.$c->id.'/toggle') }}" style="display:inline">@csrf<button class="btn btn-ghost" style="padding:5px 10px">{{ $c->status==='active'?'توقف':'فعال' }}</button></form><form method="post" action="{{ url('/app/loyalty/campaigns/'.$c->id) }}" style="display:inline" onsubmit="return confirm('کمپین حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost" style="padding:5px 10px;color:var(--bad)">حذف</button></form></td></tr>
<tr id="camp-rules-{{ $c->id }}" style="display:none"><td colspan="8" style="background:var(--panel2)">
    <div class="grid grid-2">
        <div><h4 style="margin:0 0 8px">تعریف قانون پاداش</h4><form method="post" action="{{ url('/app/loyalty/campaigns/'.$c->id.'/reward-rules') }}">@csrf<div class="grid grid-2"><div><label>رویداد</label><select name="event">@foreach($rewardEvents as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div><div><label>ذی‌نفع</label><select name="beneficiary">@foreach($beneficiaries as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div><div><label>نوع پاداش</label><select name="reward_type">@foreach($rewardTypes as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div><div><label>مقدار</label><input name="reward_value" class="ltr" value="0"></div><div><label>آزادسازی</label><select name="release_policy">@foreach($releasePolicies as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div><div><label>روز تأخیر</label><input name="release_days" class="ltr" value="0"></div></div><button class="btn" style="margin-top:10px">افزودن قانون</button></form></div>
        <div><h4 style="margin:0 0 8px">قوانین فعلی</h4><div class="table-wrap"><table><thead><tr><th>رویداد</th><th>پاداش</th><th>آزادسازی</th><th>وضعیت</th></tr></thead><tbody>@forelse($c->rewardRules as $r)<tr><td>{{ $rewardEvents[$r->event] ?? $r->event }}<div class="muted">{{ $beneficiaries[$r->beneficiary] ?? $r->beneficiary }}</div></td><td>{{ $rewardTypes[$r->reward_type] ?? $r->reward_type }}: @fa(number_format($r->reward_value))</td><td>{{ $releasePolicies[$r->release_policy] ?? $r->release_policy }} @if($r->release_days) - @fa($r->release_days) روز @endif</td><td><form method="post" action="{{ url('/app/loyalty/campaign-reward-rules/'.$r->id.'/toggle') }}">@csrf<button class="btn btn-ghost" style="padding:4px 8px">{{ $r->is_active?'فعال':'غیرفعال' }}</button></form></td></tr>@empty<tr><td colspan="4" class="muted">قانونی ثبت نشده.</td></tr>@endforelse</tbody></table></div></div>
    </div>
</td></tr>
@empty<tr><td colspan="8" class="empty">کمپینی ساخته نشده است.</td></tr>@endforelse
</tbody></table></div>{{ $campaigns->links() }}</div>
<script>function toggleCampaignRules(id){var r=document.getElementById('camp-rules-'+id); if(r) r.style.display=r.style.display==='none'?'table-row':'none';}</script>
@endsection
