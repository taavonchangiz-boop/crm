@extends('layouts.app')

@section('title', 'نمای ۳۶۰')
@section('heading', $customer->full_name ?? 'مشتری')
@section('subtitle', 'پروفایل کامل مشتری')

@section('content')
<div class="max-w-7xl mx-auto" dir="rtl">

    {{-- هدر حرفه‌ای --}}
    @include('partials.360.header', ['customer' => $customer, 'rfm' => $rfm ?? []])

    {{-- آمار کلیدی --}}
    @include('partials.360.stats', ['stats' => $stats ?? []])

    <div class="grid grid-2" style="gap:18px; margin-bottom:18px;">
        {{-- RFM --}}
        <div class="card">
            <h3 style="margin:0 0 12px;">🎯 گروه رفتاری (RFM)</h3>
            <div style="display:flex; align-items:center; gap:12px;">
                <div>
                    <div style="font-size:24px; font-weight:800; color:{{ $rfm['color'] ?? '#64748b' }};">
                        {{ $rfm['segment'] ?? 'نامشخص' }}
                    </div>
                    <div class="muted" style="font-size:13px;">امتیاز: @fa($rfm['score'] ?? 0)</div>
                </div>
                <div style="margin-right:auto; text-align:left;">
                    <div class="muted" style="font-size:12px;">ریسک ریزش</div>
                    <div style="font-size:22px; font-weight:700; color:#f59e0b;">@fa($churn_risk ?? 0)٪</div>
                </div>
            </div>
        </div>

        {{-- باشگاه مشتریان --}}
        @include('partials.360.loyalty', ['loyalty' => $loyalty ?? []])
    </div>

    <div class="grid grid-2" style="gap:18px; margin-bottom:18px;">
        @include('partials.360.journeys', ['journeys' => $journeys ?? collect()])
        @include('partials.360.timeline', ['timeline' => $timeline ?? collect()])
    </div>

    @include('partials.360.quick-actions', ['customer' => $customer, 'quick_actions' => $quick_actions ?? []])

    <div style="margin-top:20px; text-align:center;">
        <a href="{{ url('/app/customers') }}" class="btn btn-ghost">بازگشت به لیست مشتریان</a>
    </div>

</div>
@endsection