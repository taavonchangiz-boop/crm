@extends('layouts.app')
@section('title','دستیار مدیریت')
@section('heading','دستیار مدیریت مشتری‌یار')
@section('subtitle','پاسخ سریع از داده‌های زنده سامانه')
@section('content')
<div class="card assistant-intro">
    <h3 style="margin-top:0">دستیار عملیاتی مدیریت 🤖</h3>
    <p class="muted">از وضعیت فروش، سفارش‌ها، تیکت‌ها، مشتریان، باشگاه، کمپین‌ها و موجودی سوال بپرسید.</p>
    <div class="card quick-card"><div class="quick-chips">
        <button class="quick-chip" type="button" onclick="quickAsk('فروش امروز چقدر است؟')">فروش امروز</button>
        <button class="quick-chip" type="button" onclick="quickAsk('آخرین سفارش‌ها را نشان بده')">آخرین سفارش‌ها</button>
        <button class="quick-chip" type="button" onclick="quickAsk('تیکت‌های باز چیست؟')">تیکت‌های باز</button>
        <button class="quick-chip" type="button" onclick="quickAsk('مشتریان جدید را نشان بده')">مشتریان جدید</button>
        <button class="quick-chip" type="button" onclick="quickAsk('گزارش باشگاه مشتریان')">گزارش باشگاه</button>
        <button class="quick-chip" type="button" onclick="quickAsk('تحلیل رفتار مشتریان')">تحلیل مشتریان</button>
        <button class="quick-chip" type="button" onclick="quickAsk('کمپین‌های فعال')">کمپین‌های فعال</button>
        <button class="quick-chip" type="button" onclick="quickAsk('محصولاتی که موجودی کمی دارند')">موجودی کم است</button>
    </div></div>
</div>
<div class="card">
    <div id="adminChatBox" style="display:flex;flex-direction:column;gap:12px;min-height:360px;max-height:560px;overflow:auto;padding:8px">
        <div class="bot-msg">سلام! من دستیار مدیریت مشتری‌یار هستم. چه گزارشی نیاز دارید؟</div>
    </div>
    <form id="adminChatForm" class="chat-form">
        @csrf
        <input id="adminChatInput" class="chat-text" placeholder="مثلاً: فروش امروز چقدر است؟" autocomplete="off" required>
        <input id="adminChatFile" class="chat-file" type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.zip,.txt" data-hint="پیوست گفتگو؛ تصویر، سند، فایل فشرده یا متن؛ حداکثر ۵ مگابایت.">
        <button class="btn">ارسال</button>
    </form>
</div>
<style>
.assistant-intro{padding:12px!important;margin-bottom:8px!important}.quick-card{padding:8px!important;margin-bottom:8px!important}.assistant-intro h3,.assistant-intro h1{font-size:1rem;margin-bottom:4px!important}.assistant-intro p{font-size:.82rem;margin:0}.quick-chips{display:flex;gap:6px;overflow-x:auto;padding:2px 0 8px;scrollbar-width:thin}.quick-chip{flex:0 0 auto;background:var(--panel2);border:1px solid var(--line);color:var(--txt);border-radius:999px;padding:7px 10px;font-family:inherit;font-size:.78rem;cursor:pointer;white-space:nowrap}.quick-chip:hover{border-color:var(--acc);color:var(--acc)}
.user-msg,.bot-msg{padding:10px 12px;border-radius:16px;white-space:pre-wrap;font-size:.9rem}.user-msg{background:linear-gradient(135deg,var(--acc2),var(--acc));color:#001018;align-self:flex-start;max-width:82%}.bot-msg{background:var(--panel2);border:1px solid var(--line);align-self:flex-end;max-width:86%}.article-card{display:block;background:rgba(255,255,255,.04);border:1px solid var(--line);border-radius:14px;padding:10px;margin-top:8px;color:var(--txt)}
.chat-form{display:grid;grid-template-columns:1fr auto auto;gap:8px;align-items:center;margin-top:12px}.chat-text{min-width:0;height:46px}.chat-form .btn{height:46px;min-width:74px;padding:0 14px}.chat-form .file-picker{margin:0!important;padding:0!important;border:0!important;background:transparent!important;width:auto!important;min-width:0!important;display:block!important}.chat-form .file-picker-btn{height:46px;width:48px;padding:0!important;display:grid!important;place-items:center;border-radius:14px;font-size:0}.chat-form .file-picker-btn:before{content:'📎';font-size:19px}.chat-form .file-picker-name{display:none!important}.chat-form .file-picker-hint{display:none!important}
@media(max-width:640px){.assistant-intro{display:none}.quick-card{padding:6px!important}.quick-chip{font-size:.72rem;padding:6px 9px}.user-msg,.bot-msg{max-width:94%;font-size:.86rem}#chatBox,#adminChatBox{min-height:calc(100vh - 170px)!important;max-height:calc(100vh - 170px)!important}.card{margin-bottom:8px!important}.chat-form{grid-template-columns:1fr 46px 62px;gap:6px}.chat-form .btn{min-width:62px;padding:0 8px}.chat-text{height:44px}.chat-form .file-picker-btn{height:44px;width:46px}}
</style>
<script>
const form=document.getElementById('adminChatForm'), input=document.getElementById('adminChatInput'), box=document.getElementById('adminChatBox');
function add(cls, html){const d=document.createElement('div'); d.className=cls; d.innerHTML=html; box.appendChild(d); box.scrollTop=box.scrollHeight; return d;}
function esc(s){return String(s).replace(/[<>&]/g,x=>({'<':'&lt;','>':'&gt;','&':'&amp;'}[x]));}
function quickAsk(text){ input.value=text; form.dispatchEvent(new Event('submit',{cancelable:true})); }
form.addEventListener('submit', async e=>{e.preventDefault(); const msg=input.value.trim(); const file=document.getElementById('adminChatFile'); if(!msg)return; input.value=''; add('user-msg', esc(msg)+(file&&file.files[0]?'<br><small>📎 فایل پیوست شد</small>':'')); const loading=add('bot-msg','در حال بررسی...'); try{const fd=new FormData(); fd.append('message',msg); if(file&&file.files[0]) fd.append('attachment',file.files[0]); if(file) file.value=''; const r=await fetch('{{ url('/app/assistant/ask') }}',{method:'POST',headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'},body:fd}); const d=await r.json(); let html=esc(d.answer||''); if(d.url){html+=`<br><a class="btn" style="display:inline-block;margin-top:10px" href="${d.url}">مشاهده بخش مرتبط</a>`;} if(d.articles&&d.articles.length){html+='<br><br><b>مقالات مرتبط:</b>'; d.articles.forEach(a=>{html+=`<br><a href="${a.url}">${a.title}</a>`});} loading.innerHTML=html;}catch(err){loading.innerHTML='خطا در ارتباط با دستیار.';}});
</script>
@endsection
