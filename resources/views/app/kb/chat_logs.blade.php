@extends('layouts.app')
@section('title','گفتگوهای دستیار')
@section('heading','گفتگوهای دستیار مشتری‌یار')
@section('subtitle','لاگ سوالات کاربران و پاسخ‌های دستیار')
@section('content')
<div class="card"><div class="table-wrap"><table><thead><tr><th>شناسه</th><th>مشتری</th><th>راه ارتباطی</th><th>تعداد پیام</th><th>آخرین پیام</th><th></th></tr></thead><tbody>@forelse($sessions as $s)<tr><td>@fa($s->id)</td><td>@fa($s->customer_id ?? '—')</td><td>{{ ['club'=>'باشگاه مشتریان','admin'=>'بخش مدیریت','widget'=>'پنجره گفت‌وگوی سایت'][$s->channel] ?? $s->channel }}</td><td>@fa($s->messages_count)</td><td>@jdatetime($s->last_message_at)</td><td><a href="{{ url('/app/kb/chat-logs/'.$s->id) }}">مشاهده</a></td></tr>@empty<tr><td colspan="6" class="empty">گفتگویی ثبت نشده.</td></tr>@endforelse</tbody></table></div>{{ $sessions->links() }}</div>
@endsection
