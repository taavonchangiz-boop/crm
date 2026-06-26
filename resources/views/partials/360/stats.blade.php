{{-- partial: 360/stats --}}
<div class="grid grid-4 mb-6">
    <div class="card stat" style="text-align:center;">
        <div class="num" style="font-size:22px; font-weight:700;">@money($stats['lifetime_value'] ?? 0)</div>
        <div class="lbl" style="margin-top:4px;">ارزش طول عمر</div>
    </div>
    <div class="card stat" style="text-align:center;">
        <div class="num" style="font-size:22px; font-weight:700;">@fa($stats['completed_orders'] ?? 0)</div>
        <div class="lbl" style="margin-top:4px;">سفارش موفق</div>
    </div>
    <div class="card stat" style="text-align:center;">
        @php $aov = max(0, (int)($stats['aov'] ?? 0)); @endphp
        <div class="num" style="font-size:22px; font-weight:700;">@money($aov)</div>
        <div class="lbl" style="margin-top:4px;">میانگین ارزش هر سفارش</div>
        <div style="font-size:10px; color:#64748b; margin-top:1px;">(ارزش متوسط هر سفارش موفق)</div>
    </div>
    <div class="card stat" style="text-align:center;">
        @php 
            $rawDays = $stats['days_since_purchase'] ?? 999;
            $days = max(0, (int) round(abs($rawDays)));
        @endphp
        <div class="num" style="font-size:22px; font-weight:700;">@fa($days)</div>
        <div class="lbl" style="margin-top:4px; font-weight:600;">روزهای گذشته از آخرین خرید موفق</div>
        <div style="font-size:11px; color:#64748b; margin-top:6px; line-height:1.45;">
            این مقدار نشان می‌دهد چند روز از آخرین خرید موفق این مشتری گذشته است.<br>
            این مشتری آخرین خرید موفق خود را <strong>@fa($days) روز پیش</strong> انجام داده است.<br>
            (تعداد روز سپری‌شده از تاریخ آخرین خرید موفق تا امروز)
            @if($days == 0)
                <br><span style="color:#22c55e;">(امروز خرید کرده است)</span>
            @elseif($days <= 30)
                <br><span style="color:#10b981;">(مشتری فعال)</span>
            @elseif($days > 90)
                <br><span style="color:#f59e0b;">(نیاز به پیگیری)</span>
            @endif
        </div>
    </div>
</div>