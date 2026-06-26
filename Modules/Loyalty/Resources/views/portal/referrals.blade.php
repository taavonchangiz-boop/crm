@extends('layouts.customer_portal')
@section('title','معرفی دوستان')
@section('content')
<div class="card hero">
    <h1 style="margin-top:0">معرفی دوستان و دریافت پاداش 🤝</h1>
    <p class="muted">لینک عمومی شما همیشه فعال است. اگر کمپین فعالی وجود داشته باشد، لینک اختصاصی همان کمپین و کانال هم برای شما ساخته می‌شود.</p>
    <label>لینک عمومی معرفی</label>
    <input class="ltr" value="{{ $referralLink }}" readonly onclick="this.select()">
</div>
@if(($campaigns ?? collect())->count())
<div class="card">
    <h3 style="margin-top:0">لینک‌های کمپینی آماده اشتراک‌گذاری</h3>
    <div class="grid grid-2">
        @foreach($campaigns as $camp)
            <div class="card" style="margin:0;background:rgba(255,255,255,.04)">
                <h3 style="margin-top:0">{{ $camp->title }}</h3>
                <p class="muted">{{ $camp->description }}</p>
                @foreach($camp->channels->where('is_active', true) as $ch)
                    @php $link = route('club.campaign.referral', ['campaign'=>$camp->slug, 'channel'=>$ch->channel, 'code'=>$member->referral_code]); @endphp
                    <label>{{ $ch->label }}</label>
                    <div style="display:flex;gap:8px;align-items:center"><input class="ltr" value="{{ $link }}" readonly onclick="this.select()"><a class="btn btn-ghost" target="_blank" href="{{ $link }}">بازکردن</a></div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
@endif
<div class="card">
    <h3 style="margin-top:0">افراد معرفی‌شده</h3>
    <div class="table-wrap"><table><thead><tr><th>نام</th><th>موبایل</th><th>کمپین</th><th>کانال</th><th>وضعیت</th><th>پاداش امتیاز</th><th>پاداش کیف پول</th><th>تاریخ</th></tr></thead><tbody>
        @forelse($referrals as $r)
            <tr>
                <td>{{ $r->referredCustomer?->full_name ?? '-' }}</td>
                <td class="ltr">{{ $r->referredCustomer?->phone ?? '-' }}</td>
                <td>{{ $r->campaign?->title ?? 'عمومی' }}</td>
                <td>{{ $r->campaign_channel ?? '—' }}</td>
                <td>{{ ['registered'=>'ثبت‌نام‌شده','qualified'=>'دارای خرید','rewarded'=>'پاداش‌داده‌شده','cancelled'=>'لغوشده'][$r->status] ?? $r->status }}</td>
                <td>@fa(number_format($r->reward_points))</td>
                <td>@fa(number_format($r->reward_wallet))</td>
                <td>@jdate($r->created_at)</td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">هنوز زیرمجموعه‌ای ثبت نشده است.</td></tr>
        @endforelse
    </tbody></table></div>
    {{ $referrals->links() }}
</div>
@endsection
