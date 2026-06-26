@extends('layouts.app')
@section('title','یادآوری‌ها')
@section('heading','یادآوری‌های سررسیدشده')
@section('subtitle','پیگیری‌های امروز و گذشته')

@section('content')
<div class="grid grid-2">
    <div class="card">
        <h3 style="margin-top:0">➕ ثبت یادآوری جدید</h3>
        <p class="muted">برای مشتری یا سرنخ، یک پیگیری زمان‌دار ثبت کنید.</p>
        <form method="post" action="{{ url('/app/activities') }}">
            @csrf
            <div class="grid grid-2">
                <div>
                    <label>نوع مخاطب</label>
                    <select name="subject_type" id="subjectType" onchange="toggleSubjectList()">
                        <option value="customer">مشتری</option>
                        <option value="lead">مخاطب بالقوه</option>
                    </select>
                </div>
                <div>
                    <label>مخاطب</label>
                    <select name="subject_id" id="customerList">
                        @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->full_name }} @if($c->phone) - {{ $c->phone }} @endif</option>@endforeach
                    </select>
                    <select name="subject_id" id="leadList" disabled style="display:none">
                        @foreach($leads as $l)<option value="{{ $l->id }}">{{ $l->name ?: 'سرنخ #'.$l->id }} @if($l->phone) - {{ $l->phone }} @endif</option>@endforeach
                    </select>
                </div>
                <div>
                    <label>نوع فعالیت</label>
                    <select name="type">
                        @foreach(\Modules\Core\Entities\Activity::TYPES as $k=>$v)<option value="{{ $k }}" @selected($k==='task')>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label>تاریخ سررسید</label>
                    <input name="due" class="jdate" placeholder="۱۴۰۵/۰۳/۲۶" required>
                </div>
            </div>
            <label>توضیح یادآوری</label>
            <textarea name="body" rows="3" required placeholder="مثلاً تماس برای پیگیری سفارش"></textarea>
            <button class="btn" style="margin-top:12px">ثبت یادآوری</button>
        </form>
    </div>
    <div class="card">
        <h3 style="margin-top:0">⏰ یادآوری‌های سررسیدشده</h3>
        @forelse($items as $a)
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid var(--line)">
                <div>
                    <span class="badge b-warn">{{ \Modules\Core\Entities\Activity::TYPES[$a->type] ?? $a->type }}</span>
                    <span style="margin-right:8px">{{ $a->body }}</span>
                    <div class="muted" style="font-size:.78rem;margin-top:4px">
                        @if($a->subject_type==='lead')سرنخ #@fa($a->subject_id)@else مشتری #@fa($a->subject_id)@endif
                        · سررسید: @jdatetime($a->due_at)
                    </div>
                </div>
                <form method="post" action="{{ url('/app/activities/'.$a->id.'/toggle') }}">@csrf
                    <button class="btn btn-ghost" style="padding:6px 12px;white-space:nowrap">انجام شد ✓</button>
                </form>
            </div>
        @empty
            <div class="empty">یادآوری سررسیدشده‌ای ندارید. 🎉</div>
        @endforelse
    </div>
</div>
<script>
function toggleSubjectList(){const t=document.getElementById('subjectType').value,c=document.getElementById('customerList'),l=document.getElementById('leadList'); if(t==='customer'){c.disabled=false;c.style.display='block';l.disabled=true;l.style.display='none'}else{c.disabled=true;c.style.display='none';l.disabled=false;l.style.display='block'}}
</script>
@endsection
