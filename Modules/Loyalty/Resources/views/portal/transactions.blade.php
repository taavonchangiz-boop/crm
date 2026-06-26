@extends('layouts.customer_portal')
@section('title','تراکنش‌ها')
@section('content')
<div class="card"><h2 style="margin-top:0">تاریخچه امتیاز و کیف پول</h2></div>
<div class="card table-wrap"><table><thead><tr><th>نوع</th><th>جهت</th><th>مقدار</th><th>مانده</th><th>علت</th><th>تاریخ</th></tr></thead><tbody>
@forelse($transactions as $t)
<tr><td>{{ \Modules\Loyalty\Entities\LoyaltyTransaction::KINDS[$t->kind] ?? $t->kind }}</td><td>{{ $t->direction==='credit'?'واریز':'برداشت' }}</td><td>@fa(number_format($t->amount))</td><td>@fa(number_format($t->balance_after))</td><td>{{ $t->reason }}</td><td>@jdatetime($t->created_at)</td></tr>
@empty<tr><td colspan="6" class="muted">تراکنشی وجود ندارد.</td></tr>@endforelse
</tbody></table><div>{{ $transactions->links() }}</div></div>
@endsection
