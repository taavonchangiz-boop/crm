{{-- partial: 360/loyalty --}}
@if(isset($loyalty) && $loyalty['member'])
<div class="card mb-6">
    <h3 style="margin:0 0 12px; display:flex; align-items:center; gap:8px;">
        🏆 باشگاه مشتریان
    </h3>

    <div style="display:flex; gap:24px; flex-wrap:wrap; align-items:center;">
        <div>
            <div class="muted" style="font-size:12px;">امتیاز فعلی</div>
            <div style="font-size:26px; font-weight:700; color:#eab308;">@fa($loyalty['points'] ?? 0)</div>
        </div>

        @if($loyalty['tier'])
            <div>
                <div class="muted" style="font-size:12px;">سطح</div>
                <span class="badge" style="background:#854d0e22; color:#facc15; padding:4px 14px; font-size:13px;">
                    {{ $loyalty['tier'] }}
                </span>
            </div>
        @endif

        <div>
            <div class="muted" style="font-size:12px;">کیف پول</div>
            <div style="font-weight:600;">@money($loyalty['member']->wallet_balance ?? 0)</div>
        </div>

        @if($loyalty['badges'] && $loyalty['badges']->count())
            <div style="flex:1; min-width:200px;">
                <div class="muted" style="font-size:12px; margin-bottom:4px;">نشان‌های اخیر</div>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    @foreach($loyalty['badges'] as $mb)
                        <span class="badge" style="background:#334155; font-size:11px; padding:2px 8px;">
                            {{ $mb->badge->name ?? 'نشان' }}
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endif
