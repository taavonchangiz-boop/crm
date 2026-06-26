@extends('layouts.customer_portal')
@section('title','برترین‌ها')
@section('content')
<div class="card"><h2 style="margin-top:0">جدول برترین مشتریان</h2></div>
<div class="card table-wrap"><table><thead><tr><th>رتبه</th><th>مشتری</th><th>سطح</th><th>امتیاز کل</th></tr></thead><tbody>@foreach($members as $i=>$m)<tr><td>@fa($i+1)</td><td>{{ $m->customer?->full_name }}</td><td>{{ $m->tier?->name ?? '-' }}</td><td>@fa(number_format($m->points_lifetime))</td></tr>@endforeach</tbody></table></div>
@endsection
