@extends('layouts.app')
@section('title','قیف فروش')
@section('heading','قیف فروش')
@section('subtitle','مدیریت سرنخ‌ها')

@section('content')
<div class="card">
    <h3 style="margin-top:0">افزودن سرنخ</h3>
    <form method="post" action="{{ url('/app/pipeline') }}" class="row">
        @csrf
        <div style="flex:1;min-width:140px"><label>نام</label><input name="name" required></div>
        <div style="min-width:120px"><label>موبایل</label><input name="phone" class="ltr"></div>
        <div style="min-width:120px"><label>ارزش </label><input name="value" class="ltr"></div>
        <div style="min-width:130px"><label>مرحله</label>
            <select name="status_id">@foreach($statuses as $st)<option value="{{ $st->id }}">{{ $st->name }}</option>@endforeach</select>
        </div>
        <button class="btn">افزودن</button>
    </form>
</div>

<div style="display:flex;gap:14px;overflow-x:auto;padding-bottom:8px;align-items:flex-start">
    @foreach($statuses as $st)
        <div style="min-width:260px;flex:1">
            <div class="card" style="margin-bottom:10px;border-top:3px solid {{ $st->color }}">
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <b>{{ $st->name }}</b>
                    <span class="badge b-mut">@fa($totals[$st->id]['count'] ?? 0)</span>
                </div>
                <div class="muted" style="font-size:.8rem;margin-top:4px">@money($totals[$st->id]['value'] ?? 0) @unit</div>
            </div>
            @forelse($leads->get($st->id, collect()) as $lead)
                <div class="card" style="padding:12px;margin-bottom:8px">
                    <a href="{{ url('/app/pipeline/'.$lead->id) }}" style="font-weight:700;font-size:.95rem">{{ $lead->name }}</a>
                    @if($lead->phone)
                    <div style="margin-top:6px">
                        <span style="display:inline-flex;align-items:center;gap:5px;background:#172033;border:1px solid var(--line);border-radius:8px;padding:3px 10px;font-size:.8rem">
                            <span>📱</span><span class="ltr">@fa($lead->phone)</span>
                        </span>
                    </div>
                    @endif
                    <div style="font-size:.85rem;margin-top:8px;color:var(--acc)">@money($lead->value) @unit</div>
                    <form method="post" action="{{ url('/app/pipeline/'.$lead->id.'/move') }}" style="margin-top:8px;display:flex;gap:6px">
                        @csrf
                        <select name="status_id" style="padding:5px 8px;font-size:.78rem">
                            @foreach($statuses as $s)<option value="{{ $s->id }}" @selected($s->id==$lead->status_id)>{{ $s->name }}</option>@endforeach
                        </select>
                        <button class="btn btn-ghost" style="padding:5px 10px;font-size:.78rem">انتقال</button>
                    </form>
                </div>
            @empty
                <div class="muted" style="text-align:center;padding:14px;font-size:.8rem">خالی</div>
            @endforelse
        </div>
    @endforeach
</div>
@endsection
