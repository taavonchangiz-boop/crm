@extends('layouts.customer_portal')
@section('title','دستیار مشتری‌یار')
@section('content')
<div class="card hero assistant-intro"><h1 style="margin-top:0">دستیار مشتری‌یار 🤖</h1><p class="muted">سوال خود را بپرسید. دستیار می‌تواند به داده‌های زنده شما پاسخ دهد: امتیاز، کیف پول، کوپن، سفارش، تیکت، لینک معرف و محصولات.</p></div>
<div class="card quick-card"><div class="quick-chips">
    <button class="quick-chip" type="button" onclick="quickAsk('امتیاز من چقدر است؟')">امتیاز من</button>
    <button class="quick-chip" type="button" onclick="quickAsk('کیف پول من چقدر است؟')">کیف پول من</button>
    <button class="quick-chip" type="button" onclick="quickAsk('کوپن‌های من را نشان بده')">کوپن‌های من</button>
    <button class="quick-chip" type="button" onclick="quickAsk('لینک معرف من را بده')">لینک معرف</button>
    <button class="quick-chip" type="button" onclick="quickAsk('آخرین سفارش‌های من چیست؟')">سفارش‌های من</button>
    <button class="quick-chip" type="button" onclick="quickAsk('وضعیت تیکت‌های من چیست؟')">تیکت‌های من</button>
</div></div>
<div class="card">
    <div id="chatBox" style="display:flex;flex-direction:column;gap:12px;min-height:360px;max-height:520px;overflow:auto;padding:8px">
        <div class="bot-msg">سلام! من دستیار مشتری‌یار هستم. درباره امتیاز، کوپن، سفارش، باشگاه یا اتصال فروشگاه سوال دارید؟</div>
    </div>
    <form id="chatForm" class="chat-form">
        @csrf
        <input id="chatInput" class="chat-text" placeholder="سوال خود را بنویسید..." autocomplete="off" required>
        <input id="chatFile" class="chat-file" type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.zip,.txt" data-hint="پیوست گفتگو؛ تصویر، سند، فایل فشرده یا متن؛ حداکثر ۵ مگابایت.">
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
const form=document.getElementById('chatForm'), input=document.getElementById('chatInput'), box=document.getElementById('chatBox');
function add(cls, html){const d=document.createElement('div'); d.className=cls; d.innerHTML=html; box.appendChild(d); box.scrollTop=box.scrollHeight; return d;}
function quickAsk(text){ input.value=text; form.dispatchEvent(new Event('submit',{cancelable:true})); }
form.addEventListener('submit', async e=>{e.preventDefault(); const msg=input.value.trim(); const file=document.getElementById('chatFile'); if(!msg)return; input.value=''; add('user-msg', msg.replace(/[<>&]/g,s=>({'<':'&lt;','>':'&gt;','&':'&amp;'}[s]))+(file&&file.files[0]?'<br><small>📎 فایل پیوست شد</small>':'')); const loading=add('bot-msg','در حال بررسی...'); try{const fd=new FormData(); fd.append('message',msg); if(file&&file.files[0]) fd.append('attachment',file.files[0]); if(file) file.value=''; const r=await fetch('{{ route('club.assistant.ask') }}',{method:'POST',headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'},body:fd}); const d=await r.json(); let html=(d.answer||'').replace(/[<>&]/g,s=>({'<':'&lt;','>':'&gt;','&':'&amp;'}[s])); if(d.articles&&d.articles.length){html+='<br><br><b>مقاله‌های پیشنهادی:</b>'; d.articles.forEach(a=>{html+=`<a class="article-card" href="${a.url}"><b>${a.title}</b><div class="muted">${a.summary||''}</div></a>`});} if(d.url){html+=`<br><a class="btn" style="display:inline-block;margin-top:10px" href="${d.url}">مشاهده جزئیات</a>`;} if(d.needs_ticket){html+=`<br><a class="btn" style="display:inline-block;margin-top:10px" href="${d.ticket_url}">ثبت تیکت پشتیبانی</a>`;} loading.innerHTML=html;}catch(err){loading.innerHTML='خطا در ارتباط با دستیار. لطفاً دوباره تلاش کنید.';}});
</script>
@endsection
