{{-- partial: 360/quick-actions --}}
<div class="card mb-6" style="background:#1e2937;">
    <h3 style="margin:0 0 12px; font-size:15px;">⚡ اقدامات سریع</h3>
    <div style="display:flex; flex-wrap:wrap; gap:8px;">
        @foreach($quick_actions ?? [] as $action)
            @if(!empty($action['onclick']))
                <a href="javascript:void(0)" onclick="{{ $action['onclick'] }}" class="btn btn-ghost" style="font-size:13px;">
                    {{ $action['icon'] ?? '' }} {{ $action['label'] }}
                </a>
            @else
                <a href="{{ $action['url'] }}" class="btn btn-ghost" style="font-size:13px;">
                    {{ $action['icon'] ?? '' }} {{ $action['label'] }}
                </a>
            @endif
        @endforeach
    </div>
</div>

<script>
function showActivityModal(customerId) {
    // simple modal for activity (can be enhanced later)
    const note = prompt('یادداشت فعالیت جدید:');
    if (!note) return;
    
    fetch('/app/activities', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            subject_type: 'customer',
            subject_id: customerId,
            type: 'note',
            body: note
        })
    }).then(r => {
        if (r.ok) location.reload();
        else alert('خطا در ثبت فعالیت');
    }).catch(() => alert('خطا'));
}

function awardPoints(customerId) {
    const pts = prompt('تعداد امتیاز:', '50');
    if (!pts) return;
    alert('امتیازدهی به زودی در فاز بعدی فعال می‌شود (در حال حاضر فقط نمایش)');
    // TODO: connect to Loyalty service
}
</script>
