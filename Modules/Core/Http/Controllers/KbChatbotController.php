<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Modules\Core\Entities\Customer;
use Modules\Core\Entities\KbArticle;
use Modules\Core\Entities\KbChatMessage;
use Modules\Core\Entities\KbChatSession;
use Modules\Core\Entities\Order;
use Modules\Core\Entities\Product;
use Modules\Core\Entities\Ticket;
use Modules\Core\Entities\TicketReply;
use Modules\Core\Support\Jalali;
use Modules\Core\Support\Money;
use Modules\Core\Entities\Setting;
use Modules\Core\Support\Num;
use Modules\Loyalty\Entities\LoyaltyCampaign;
use Modules\Loyalty\Entities\LoyaltyReferral;
use Modules\Loyalty\Entities\LoyaltyCoupon;
use Modules\Loyalty\Entities\LoyaltyMember;
use Modules\Automation\Entities\Campaign;
use Modules\Automation\Entities\Workflow;

class KbChatbotController extends Controller
{
    private const ORDER_STATUS = [
        'pending'    => 'در انتظار پرداخت',
        'processing' => 'در حال پردازش',
        'on_hold'    => 'در انتظار بررسی',
        'on-hold'    => 'در انتظار بررسی',
        'completed'  => 'تکمیل‌شده',
        'cancelled'  => 'لغوشده',
        'refunded'   => 'مرجوعی',
        'failed'     => 'ناموفق',
    ];

    public function widgetScript(Request $request)
    {
        $base = url('/');
        $api = url('/api/v1/assistant/ask');
        $brand = Setting::get('assistant_widget_title', config('brand.name', 'سامانه هوشمند مدیریت'));
        $welcome = Setting::get('assistant_widget_welcome', 'سلام! من دستیار هوشمند و مشاور آنلاین شما هستم. چطور می‌توانم راهنمایی‌تان کنم؟');
        $color = Setting::get('assistant_widget_color', '#0ea5e9');
        $logo = Setting::get('assistant_widget_logo', '');
        $label = Setting::get('assistant_widget_label', 'مشاور آنلاین');
        $labelEnabled = (string) Setting::get('assistant_widget_label_enabled', '1') === '1';
        $cfg = json_encode(compact('base','api','brand','welcome','color','logo','label','labelEnabled'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        
        $js = <<<JS
(function(){
 if(window.MoshtariYarWidgetLoaded)return; window.MoshtariYarWidgetLoaded=true;
 var cfg={$cfg}; var base=cfg.base, api=cfg.api, brand=cfg.brand;
 var css='position:fixed;z-index:2147483647;font-family:Tahoma,Arial,sans-serif;direction:rtl';
 var wrap=document.createElement('div'); wrap.style.cssText=css+';left:22px;bottom:22px;display:flex;align-items:center;gap:8px';
 var label=document.createElement('div'); label.textContent=cfg.label||''; label.style.cssText='display:'+(cfg.labelEnabled?'block':'none')+';background:#0f172a;color:#fff;border:1px solid #334155;border-radius:14px;padding:8px 11px;box-shadow:0 10px 25px rgba(0,0,0,.22);font-size:13px;font-weight:bold';
 var btn=document.createElement('button'); btn.innerHTML=cfg.logo?'<img src="'+cfg.logo+'" style="width:28px;height:28px;object-fit:contain">':'🤖'; btn.title=brand; btn.style.cssText='width:60px;height:60px;border-radius:22px;border:0;background:linear-gradient(135deg,'+cfg.color+',#10b981);box-shadow:0 0 0 0 rgba(14,165,233,.55),0 12px 35px rgba(0,0,0,.32);cursor:pointer;font-size:26px;animation:myPulse 2.2s infinite';
 var style=document.createElement('style'); style.textContent='@keyframes myPulse{0%{box-shadow:0 0 0 0 rgba(14,165,233,.55),0 12px 35px rgba(0,0,0,.32)}70%{box-shadow:0 0 0 16px rgba(14,165,233,0),0 12px 35px rgba(0,0,0,.32)}100%{box-shadow:0 0 0 0 rgba(14,165,233,0),0 12px 35px rgba(0,0,0,.32)}}'; document.head.appendChild(style);
 wrap.appendChild(label); wrap.appendChild(btn);
 var box=document.createElement('div'); box.style.cssText=css+';left:22px;bottom:92px;width:min(370px,calc(100vw - 28px));height:520px;display:none;background:#0f172a;color:#e2e8f0;border:1px solid #334155;border-radius:22px;box-shadow:0 24px 70px rgba(0,0,0,.38);overflow:hidden';
 box.innerHTML='<div style="display:flex;justify-content:space-between;align-items:center;padding:12px 14px;background:#111827;border-bottom:1px solid #334155"><b>'+brand+'</b><button data-close style="background:transparent;border:0;color:#fff;font-size:20px;cursor:pointer">×</button></div><div data-msgs style="height:390px;overflow:auto;padding:12px;display:flex;flex-direction:column;gap:10px"><div style="background:#1e293b;border:1px solid #334155;border-radius:14px;padding:10px">'+cfg.welcome+'</div></div><form data-form style="display:flex;gap:6px;padding:10px;border-top:1px solid #334155"><input data-input style="flex:1;background:#111827;border:1px solid #334155;color:#fff;border-radius:12px;padding:10px" placeholder="سؤال شما..."><button style="background:'+cfg.color+';color:#001018;border:0;border-radius:12px;padding:10px 14px;font-weight:bold">ارسال</button></form>';
 document.body.appendChild(wrap); document.body.appendChild(box);
 var msgs=box.querySelector('[data-msgs]'), form=box.querySelector('[data-form]'), input=box.querySelector('[data-input]');
 function esc(s){return String(s||'').replace(/[<>&]/g,function(x){return {'<':'&lt;','>':'&gt;','&':'&amp;'}[x]})}
 function add(html,me){var d=document.createElement('div');d.style.cssText='border-radius:14px;padding:10px;white-space:pre-wrap;max-width:86%;'+(me?'align-self:flex-start;background:#0ea5e9;color:#001018':'align-self:flex-end;background:#1e293b;border:1px solid #334155');d.innerHTML=html;msgs.appendChild(d);msgs.scrollTop=msgs.scrollHeight;return d;}
 btn.onclick=function(){box.style.display=box.style.display==='none'?'block':'none'}; box.querySelector('[data-close]').onclick=function(){box.style.display='none'};
 var visitor=localStorage.getItem('my_widget_visitor'); if(!visitor){visitor=(crypto.randomUUID?crypto.randomUUID():String(Date.now())+Math.random());localStorage.setItem('my_widget_visitor',visitor)}
 form.onsubmit=function(e){e.preventDefault();var q=input.value.trim();if(!q)return;input.value='';add(esc(q),true);var l=add('در حال بررسی...',false);fetch(api,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({message:q,visitor_key:visitor,url:location.href,title:document.title})}).then(r=>r.json()).then(d=>{var html=esc(d.answer||'');if(d.articles&&d.articles.length){html+='<br><br><b>مقاله‌های آموزشی مرتبط:</b>';d.articles.forEach(function(a){html+='<br><a style="color:#7dd3fc" target="_blank" href="'+a.url+'">'+esc(a.title)+'</a>'})}if(d.needs_ticket){html+='<br><br><small>در صورتی که پاسخ کامل نبود، لطفاً درخواست پشتیبانی جدید ثبت کنید.</small>'}l.innerHTML=html}).catch(()=>{l.innerHTML='خطا در ارتباط با مشاور آنلاین.'});}
})();
JS;
        return response($js, 200, ['Content-Type' => 'application/javascript; charset=UTF-8']);
    }

    public function page()
    {
        return view('loyalty::portal.assistant');
    }

    public function ask(Request $request)
    {
        $data = $request->validate(['message' => 'required|string|max:1000', 'attachment' => 'nullable|file|max:5120|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,zip,txt']);
        $message = trim($data['message']);
        $session = $this->session($request);
        $member = $this->currentMember();

        KbChatMessage::create(array_merge([
            'session_id' => $session->id,
            'sender'     => 'user',
            'message'    => $message,
        ], $this->storeChatFile($request)));

        $action = $this->handleAction($message, $member);
        if ($action) {
            $answer = $action['answer'];
            $articles = collect();
            $needsTicket = (bool) ($action['needs_ticket'] ?? false);
            $extra = $action;
        } else {
            $articles = $this->searchKnowledge($message);
            $needsTicket = $articles->isEmpty();
            $answer = $this->buildAnswer($message, $articles);
            $extra = [];
        }

        KbChatMessage::create([
            'session_id'       => $session->id,
            'sender'           => 'bot',
            'message'          => $answer,
            'matched_articles' => $articles->map(fn($a) => ['id'=>$a->id,'title'=>$a->title,'url'=>route('club.kb.show',$a)])->values()->all(),
            'needs_ticket'     => $needsTicket,
        ]);
        $session->update(['last_message_at' => now(), 'customer_id' => $member?->customer_id ?: $session->customer_id]);

        return response()->json(array_merge([
            'ok'           => true,
            'answer'       => $answer,
            'needs_ticket' => $needsTicket,
            'articles'     => $articles->map(fn($a) => [
                'id'      => $a->id,
                'title'   => $a->title,
                'summary' => Str::limit(strip_tags($a->answer), 160),
                'url'     => route('club.kb.show', $a),
            ])->values(),
            'ticket_url'   => route('club.tickets'),
        ], $extra));
    }

    public function adminPage()
    {
        return view('app.admin_assistant');
    }

    public function adminAsk(Request $request)
    {
        $data = $request->validate(['message' => 'required|string|max:1000', 'attachment' => 'nullable|file|max:5120|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,zip,txt']);
        $message = trim($data['message']);
        $session = KbChatSession::firstOrCreate(
            ['visitor_key' => 'admin:' . optional($request->user())->id, 'channel' => 'admin'],
            ['ip' => $request->ip(), 'user_agent' => substr((string)$request->userAgent(), 0, 255), 'last_message_at' => now()]
        );

        KbChatMessage::create(array_merge(['session_id'=>$session->id,'sender'=>'user','message'=>$message], $this->storeChatFile($request)));
        
        // عامل خودمختار هوش مصنوعی با معماری چندمرحله‌ای ( Multi-turn Enterprise Generative AI COO )
        $result = $this->handleAdminAction($message, $request);
        
        if (! $result) {
            $matches = $this->searchKnowledge($message);
            $answer = $this->buildAnswer($message, $matches);
            $result = ['answer'=>$answer, 'articles'=>$matches->map(fn($a)=>['title'=>$a->title,'url'=>url('/app/kb/'.$a->id.'/edit')])->values()];
        }

        KbChatMessage::create(['session_id'=>$session->id,'sender'=>'bot','message'=>$result['answer'],'matched_articles'=>$result['articles'] ?? []]);
        $session->update(['last_message_at'=>now()]);

        return response()->json(array_merge(['ok'=>true], $result));
    }

    public function publicAsk(Request $request)
    {
        $data = $request->validate([
            'message'     => 'required|string|max:1000',
            'visitor_key' => 'nullable|string|max:100',
            'url'         => 'nullable|string|max:500',
            'title'       => 'nullable|string|max:255',
        ]);
        $message = trim($data['message']);
        $visitor = $data['visitor_key'] ?? Str::uuid()->toString();
        $session = KbChatSession::firstOrCreate(
            ['visitor_key' => 'widget:' . $visitor, 'channel' => 'widget'],
            ['ip' => $request->ip(), 'user_agent' => substr((string)$request->userAgent(), 0, 255), 'last_message_at' => now()]
        );
        KbChatMessage::create(['session_id'=>$session->id,'sender'=>'user','message'=>$message]);

        $action = $this->handlePublicAction($message);
        if ($action) {
            $answer = $action['answer'];
            $articles = collect();
            $needsTicket = $action['needs_ticket'] ?? false;
        } else {
            $articles = $this->searchKnowledge($message);
            $needsTicket = $articles->isEmpty();
            $answer = $this->buildAnswer($message, $articles);
        }
        KbChatMessage::create([
            'session_id'       => $session->id,
            'sender'           => 'bot',
            'message'          => $answer,
            'matched_articles' => $articles->map(fn($a)=>['id'=>$a->id,'title'=>$a->title,'url'=>route('club.kb.show',$a)])->values()->all(),
            'needs_ticket'     => $needsTicket,
        ]);
        $session->update(['last_message_at'=>now()]);
        return response()->json([
            'ok'           => true,
            'answer'       => $answer,
            'needs_ticket' => $needsTicket,
            'articles'     => $articles->map(fn($a)=>['title'=>$a->title,'url'=>route('club.kb.show',$a),'summary'=>Str::limit(strip_tags($a->answer),140)])->values(),
        ]);
    }

    private function handlePublicAction(string $message): ?array
    {
        $n = $this->normalize($message);
        if ($this->hasAny($n, ['کالا','محصول','قیمت','موجودی'])) {
            $term = trim(str_replace(['کالا','محصول','قیمت','موجودی','چنده','چقدر','؟','?'], ' ', $message));
            $products = Product::query()->when($term, fn($q)=>$q->where('name','like',"%{$term}%")->orWhere('sku','like',"%{$term}%"))->orderBy('name')->limit(5)->get();
            if ($products->isEmpty()) return ['answer'=>'کالایی با این عنوان در فروشگاه پیدا نشد. می‌توانید از بخش پشتیبانی درخواست راهنمایی کنید.', 'needs_ticket'=>true];
            return ['answer'=>"کالاهای موجود و مشخصات آن‌ها:\n".$products->map(fn($p)=>'• '.$p->name.' - قیمت: '.Money::show($p->price).' '.Money::unitLabel().' - موجودی: '.Num::fa($p->stock ?? '—'))->implode("\n")];
        }
        return null;
    }

    private function storeChatFile(Request $request): array
    {
        if (! $request->hasFile('attachment')) return [];
        $file = $request->file('attachment');
        return [
            'attachment'      => $file->store('chat', 'public'),
            'attachment_name' => $file->getClientOriginalName(),
            'attachment_mime' => $file->getClientMimeType(),
            'attachment_size' => $file->getSize(),
        ];
    }

    public function logs()
    {
        $sessions = KbChatSession::withCount('messages')->latest('last_message_at')->paginate(30);
        return view('app.kb.chat_logs', compact('sessions'));
    }

    public function showLog(KbChatSession $session)
    {
        $session->load('messages');
        return view('app.kb.chat_log_show', compact('session'));
    }

    /**
     * هستهٔ هوش مصنوعی محاوره‌ای مدیریت ( Conversational Enterprise AI COO )
     * مجهز به موتور چندمرحله‌ای (Multi-turn Agent) جهت گرفتن تأییدیه قبل از ثبت نهایی در پایگاه داده.
     */
    private function handleAdminAction(string $message, Request $request): ?array
    {
        $n = mb_strtolower($message);
        $nStandard = $this->normalize($message);
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        // 🌟 بخش اول: بررسی وضعیت دستوراتِ در انتظار تأیید ( Multi-turn Confirmation )
        $pending = $request->session()->get('admin_pending_action');

        if ($pending) {
            $isYes = preg_match('/(بله|تایید|تأیید|آره|انجام بده|بساز|ثبت کن|اوکی|ok|yes)/u', $n);
            $isNo  = preg_match('/(خیر|لغو|کنسل|نمیخوام|نه|توقف|پاک کن|cancel|no)/u', $n);

            if ($isYes && !$isNo) {
                $type = $pending['type'];
                $p = $pending['params'];
                $request->session()->forget('admin_pending_action');

                if ($type === 'campaign') {
                    $camp = Campaign::create([
                        'name'          => $p['name'],
                        'referral_slug' => $p['referral_slug'],
                        'channel'       => $p['channel'],
                        'segment'       => $p['segment'],
                        'rfm_group'     => $p['rfm_group'],
                        'message'       => $p['message'],
                        'status'        => 'draft',
                        'total'         => 0,
                        'sent'          => 0,
                    ]);

                    return [
                        'answer' => "✨ **تأییدیه دریافت شد؛ کمپین با موفقیت در سامانه ثبت شد!**\n\n• نام کمپین: {$camp->name}\n• راه ارسال: " . (Campaign::CHANNELS[$camp->channel] ?? $camp->channel) . "\n• گروه هدف: " . (Campaign::RFM_GROUPS[$camp->rfm_group] ?? 'همه') . "\n• لینک دعوت پایه هم برای این کمپین ساخته شد.\n\nبرای دیدن، ویرایش نهایی متن یا شروع ارسال، روی دکمهٔ زیر کلیک کنید:",
                        'url'    => url('/app/campaigns'),
                    ];
                } elseif ($type === 'mission') {
                    $missionId = DB::table('loyalty_missions')->insertGetId([
                        'title'        => $p['title'],
                        'description'  => $p['description'],
                        'event'        => $p['event'],
                        'target'       => $p['target'],
                        'reward_type'  => $p['reward_type'],
                        'reward_value' => $p['reward_value'],
                        'is_active'    => true,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);

                    return [
                        'answer' => "🎮 **تأییدیه دریافت شد؛ مأموریت جدید با موفقیت فعال گردید!**\n\n• عنوان: {$p['title']}\n• پاداش: {$p['reward_value']} امتیاز\n• وضعیت: فعال 🟢\n\nبرای مشاهده و مدیریت مأموریت‌ها وارد بخش قوانین شوید.",
                        'url'    => url('/app/loyalty/settings'),
                    ];
                } elseif ($type === 'coupon') {
                    DB::table('loyalty_coupons')->insert([
                        'code'            => $p['code'],
                        'title'           => $p['title'],
                        'discount_type'   => $p['discount_type'],
                        'discount_value'  => $p['discount_value'],
                        'min_order_total' => 0,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);

                    return [
                        'answer' => "🎁 **تأییدیه دریافت شد؛ کد تخفیف اختصاصی تولید گردید!**\n\n• عنوان تخفیف: {$p['title']}\n• کد نهایی: `{$p['code']}`\n• میزان تخفیف: " . ($p['discount_type']==='percent' ? "{$p['discount_value']}٪" : Money::show($p['discount_value']) . " تومان") . "\n\nاین کد هم‌اکنون برای خریداران قابل استفاده است.",
                        'url'    => route('club.coupons'),
                    ];
                } elseif ($type === 'workflow') {
                    $wf = Workflow::create($p);
                    return [
                        'answer' => "⚙️ **تأییدیه دریافت شد؛ قانون خودکار با موفقیت فعال شد!**\n\n• عنوان دستور: {$wf->name}\n• رویداد شروع: " . (Workflow::EVENTS[$wf->event] ?? $wf->event) . "\n• کاری که انجام می‌شود: " . (Workflow::ACTIONS[$wf->action] ?? $wf->action) . "\n• وضعیت: فعال 🟢\n\nبرای دیدن یا متوقف کردن این کارها، روی دکمه زیر کلیک کنید.",
                        'url'    => url('/app/workflows'),
                    ];
                }
            } elseif ($isNo) {
                $request->session()->forget('admin_pending_action');
                return [
                    'answer' => "🛑 **دستور ساخت با موفقیت لغو شد.**\nطبق نظر شما، هیچ تغییری در سامانه ثبت نشد.",
                ];
            }
        }

        // 🌟 بخش دوم: تفکیک هوشمندانهٔ «پرسش و راهنمایی» از «فرمان ساخت و اجرا»
        
        // الف) اگر مدیر صرفاً می‌پرسد که برای ساخت کمپین یا مأموریت چه چیزهایی نیاز است:
        if (preg_match('/(چه|چیا|چطور|چگونه|راهنما).*?(چیز|اطلاعات|دریافت|بپرسی|نیاز|بگم).*?(کمپین|جشنواره|ماموریت|مأموریت|کوپن|کد تخفیف|کار|اتوماسیون)/u', $n) ||
            (str_contains($nStandard, 'کمپین') && str_contains($nStandard, 'چه چیزهایی')) ||
            (str_contains($nStandard, 'کمپین') && str_contains($nStandard, 'باید دریافت کنی'))) {
            
            $guideAnswer = "سلام جناب مدیر! برای اینکه بتوانم خواسته شما را دقیق و درست در سامانه ثبت کنم، بسته به نوع درخواست این اطلاعات را از شما می‌پرسم:\n\n" .
                           "📣 **برای ساخت یک کمپین یا جشنوارهٔ جدید:**\n" .
                           "۱. **نام کمپین:** (مثال: جشنواره بهاره خریداران)\n" .
                           "۲. **راه ارسال پیام:** (واتس‌اپ، بله، ایتا، تلگرام، پیامک یا ایمیل)\n" .
                           "۳. **گروه خریداران هدف:** (همه، قهرمانان، وفاداران، یا در آستانه ریزش)\n" .
                           "۴. **متن پیام:** (اگر نگویید، من یک متن آماده همراه با جای خالیِ لینک دعوت **{لینک_دعوت}** برایتان می‌نویسم).\n\n" .
                           "🎮 **برای ساخت مأموریت در باشگاه:**\n" .
                           "• عنوان مأموریت و مقدار امتیاز پاداش (مثال: *" . '«یک مأموریت بساز به نام تکمیل اطلاعات با ۵۰ امتیاز پاداش»' . "*)\n\n" .
                           "🎁 **برای ساخت کد تخفیف:**\n" .
                           "• نام کوپن، درصد یا مبلغ تخفیف، و کد دلخواه (مثال: *" . '«کوپن ۲۰ درصدی بساز با کد بهار۲۰»' . "*)\n\n" .
                           "⚙️ **برای تعریف کار خودکار:**\n" .
                           "• تعیین رویداد (مثل سبد رهاشده یا ثبت سفارش) و کاری که سامانه باید انجام دهد.\n\n" .
                           "🔒 **تضمین امنیت و کنترل نهایی:**\n" .
                           "من به هیچ عنوان خودسرانه چیزی را در سامانه ثبت نمی‌کنم. اول یک **پیش‌نمایش تأیید** به شما نشان می‌دهم و فقط اگر شما تأیید کنید، آن را نهایی می‌کنم.";

            return [
                'answer' => $guideAnswer,
            ];
        }

        // 🌟 سیستم طبقه‌بندی معناییِ هویت، دسترسی‌ها، قابلیت‌ها، توانایی‌ها و وظایف دستیار
        $isIdentityOrCapability = preg_match('/(چه|چکار|چکاری|چه‌کار|کدوم|چطور|چی|کی).*?(قابلیت|توانایی|دسترسی|امکان|کمک|وظیفه|وظایف|کارهایی|کارایی|حجم کار|کار من|انجام)/u', $n) ||
                                  preg_match('/(قابلیت ها|قابلیت‌ها|توانایی ها|توانایی‌ها|دسترسی ها|دسترسی‌ها|امکانات|کارایی|وظایف|کی هستی|معرفی خودت|خودت رو معرفی کن)/u', $n) ||
                                  preg_match('/^(قابلیت|توانایی|دسترسی|امکانات|وظیفه|چکار|کمک)/u', $nStandard) ||
                                  str_contains($nStandard, 'قابلیت داری') || str_contains($nStandard, 'توانایی داری') || 
                                  str_contains($nStandard, 'دسترسی داری') || str_contains($nStandard, 'میتونی انجام بدی');

        if ($isIdentityOrCapability && !str_contains($nStandard, 'محصول') && !str_contains($nStandard, 'کالا') && !str_contains($nStandard, 'مقاله')) {
            $pendingTickets = Ticket::whereIn('status', ['open', 'pending'])->count();
            $todayOrders = Order::whereBetween('placed_at', [$todayStart, $todayEnd])->count();
            $todayRevenue = Order::whereBetween('placed_at', [$todayStart, $todayEnd])->where('status','completed')->sum('total');
            $activeWorkflows = Workflow::where('is_active', true)->count();
            $activeCampaigns = Campaign::whereIn('status', ['queued', 'sending'])->count();

            $intro = "سلام جناب مدیر! باعث افتخار است. من به‌عنوان **دستیار ارشد عملیاتی و دستیار هوشمند خودکار** در این سامانه کنار شما هستم.\n\n";
            
            if (str_contains($n, 'دسترسی')) {
                $intro .= "🔒 **دسترسی‌های من در سامانه:**\nمن به بخش‌های اصلی سامانه، اطلاعات خریداران، فروشگاه آنلاین، کارهای خودکار، سوابق مالی و درخواست‌های پشتیبانی دسترسی مدیریتی دارم تا بتوانم کارها را راحت‌تر برای شما پیش ببرم.\n\n";
            }

            $answer = $intro .
                      "🛠️ **کارهایی که می‌توانم برای کم شدن حجم کار شما انجام دهم:**\n" .
                      "۱. ⏰ **تعریف کارهای خودکار:** می‌توانید با یک جمله به من دستور دهید تا کارهای تکراری مثل پیام به سبد رهاشده را خودکار انجام دهم.\n" .
                      "۲. 🛑 **مدیریت، لغو و توقف دستورها:** با گفتن *" . '«کارهای تعریف شده را نشان بده»' . "* همه کارهای فعال را می‌بینید و هرکدام را خواستید متوقف می‌کنید.\n" .
                      "۳. 📊 **رصد و گزارش‌دهی لحظه‌ای:** ارائه آمار فروش، درآمد، سودآوری کمپین‌ها و بررسی سوابق خریداران در هر لحظه.\n" .
                      "۴. ⚡ **ساخت چندمرحله‌ای کمپین و جشنواره:** ساخت کمپین‌های پیام‌رسانی همراه با گرفتن **تأیید مستقیم از شما** قبل از اجرا.\n" .
                      "۵. 🎁 **تولید کدهای تخفیف و مأموریت‌ها:** ساخت فوری کوپن‌های تخفیف و مأموریت‌های وفاداری پس از دریافت تأیید.\n\n" .
                      "📌 **رصد زنده از وضعیت کنونی کسب‌وکار شما در این لحظه:**\n" .
                      "• درخواست‌های پشتیبانی نیازمند پاسخ: " . Num::fa($pendingTickets) . " درخواست\n" .
                      "• سفارش‌های موفق امروز: " . Num::fa($todayOrders) . " سفارش (" . Money::show($todayRevenue) . " تومان)\n" .
                      "• کارهای خودکارِ فعال: " . Num::fa($activeWorkflows) . " دستور\n" .
                      "• کمپین‌های در حال توزیع: " . Num::fa($activeCampaigns) . " کمپین\n\n" .
                      "برای شروع، کافیست بپرسید: *" . '«برای ساخت کمپین چه چیزهایی نیاز داری؟»' . "*";

            return [
                'answer' => $answer,
                'url'    => url('/app/workflows'),
            ];
        }

        // 🌟 بخش سوم: فرامین ساخت ( ذی‌نفع از سیستم تأییدیه چندمرحله‌ای )

        // ۱. فرمان ساخت کمپین (رفتن به حالت Pending)
        if (preg_match('/(کمپین|جشنواره).*?(بساز|ایجاد|تولید|بزن|راه|بذار)|(بساز|ایجاد|تولید).*?(کمپین|جشنواره)/u', $n)) {
            $name = "جشنواره ویژه " . Jalali::date(now());
            $channel = 'whatsapp';
            $segment = 'all';
            $rfmGroup = 'all';

            if (preg_match('/(پیامک|sms)/u', $n)) $channel = 'sms';
            elseif (preg_match('/(ایمیل|email)/u', $n)) $channel = 'email';
            elseif (preg_match('/(تلگرام|telegram)/u', $n)) $channel = 'telegram';
            elseif (preg_match('/(بله|bale)/u', $n)) $channel = 'bale';
            elseif (preg_match('/(ایتا|eitaa)/u', $n)) $channel = 'eitaa';
            elseif (preg_match('/(واتس)/u', $n)) $channel = 'whatsapp';

            if (preg_match('/(قهرمان|champions)/u', $n)) $rfmGroup = 'champions';
            elseif (preg_match('/(وفادار|loyal)/u', $n)) $rfmGroup = 'loyal';
            elseif (preg_match('/(خطر|ریزش|at_risk)/u', $n)) $rfmGroup = 'at_risk';

            if (preg_match('/به نام\s*([^\sبا ویژه برای در]+)/u', $message, $m)) {
                $name = str_replace(['«','»','"','\''], '', trim($m[1]));
            } elseif (preg_match('/کمپین\s+([^\sبا ویژه برای بساز ایجاد]+)/u', $message, $m)) {
                $name = str_replace(['«','»','"','\''], '', trim($m[1]));
            }

            $referralSlug = Str::slug($name) ?: Str::random(8);
            $msg = "سلام {نام} عزیز!\nجشنواره تخفیف و جوایز آغاز شد.\nبا دعوت از دوستانتان با لینک زیر هدیه بگیرید:\n{لینک_دعوت}";

            $params = [
                'name'          => $name,
                'referral_slug' => $referralSlug,
                'channel'       => $channel,
                'segment'       => $segment,
                'rfm_group'     => $rfmGroup,
                'message'       => $msg,
            ];

            $request->session()->put('admin_pending_action', [
                'type'   => 'campaign',
                'params' => $params,
            ]);

            return [
                'answer' => "📝 **پیش‌نمایش ساخت کمپین (نیازمند تأیید مدیر):**\n\n" .
                            "من آماده‌ام تا کمپین زیر را در سامانه ثبت کنم:\n" .
                            "• **نام کمپین:** {$name}\n" .
                            "• **بستر ارسال:** " . (Campaign::CHANNELS[$channel] ?? $channel) . "\n" .
                            "• **گروه هدف:** " . (Campaign::RFM_GROUPS[$rfmGroup] ?? 'همه') . "\n" .
                            "• **لینک دعوت اختصاصی:** بعد از ثبت نهایی ساخته می‌شود و از داخل صفحه کمپین در دسترس خواهد بود.\n\n" .
                            "⚠️ **آیا این موارد را تأیید می‌کنید تا ثبت نهایی شود؟**\n" .
                            "(لطفاً بگویید **«بله تأیید است»** تا ساخته شود یا **«خیر لغو کن»** تا متوقف گردد).",
            ];
        }

        // ۲. فرمان ساخت مأموریت (رفتن به حالت Pending)
        if (preg_match('/(ماموریت|مأموریت).*?(بساز|ایجاد|تولید|بزن|بذار)|(بساز|ایجاد|تولید).*?(ماموریت|مأموریت)/u', $n)) {
            $title = "مأموریت ویژه اعضا";
            $event = 'orders_count';
            $target = 1;
            $reward = 50;

            if (preg_match('/به نام\s*([^\sبا ویژه برای در]+)/u', $message, $m)) $title = str_replace(['«','»','"','\''], '', trim($m[1]));
            if (preg_match('/(\d+)\s*امتیاز/u', $n, $m)) $reward = (int) $m[1];
            if (str_contains($n, 'پروفایل')) $event = 'profile_complete';
            if (str_contains($n, 'دعوت') || str_contains($n, 'معرفی')) { $event = 'referrals_count'; $target = 3; }

            $params = [
                'title'        => $title,
                'description'  => 'این مأموریت به‌صورت خودکار توسط دستیار هوشمند مدیریت ساخته شد.',
                'event'        => $event,
                'target'       => $target,
                'reward_type'  => 'points_fixed',
                'reward_value' => $reward,
            ];

            $request->session()->put('admin_pending_action', [
                'type'   => 'mission',
                'params' => $params,
            ]);

            return [
                'answer' => "🎮 **پیش‌نمایش ساخت مأموریت (نیازمند تأیید مدیر):**\n\n" .
                            "• **عنوان مأموریت:** {$title}\n" .
                            "• **پاداش تکمیل:** {$reward} امتیاز وفاداری\n" .
                            "• **شرط موفقیت:** " . ($event==='profile_complete' ? 'تکمیل اطلاعات پرونده' : 'ثبت سفارش موفق') . "\n\n" .
                            "⚠️ **آیا فعال‌سازی این مأموریت را تأیید می‌کنید؟**\n" .
                            "(بگویید **«بله فعال کن»** یا **«خیر لغو کن»**).",
            ];
        }

        // ۳. فرمان ساخت کوپن (رفتن به حالت Pending)
        if (preg_match('/(کوپن|کد تخفیف|تخفیف).*?(بساز|ایجاد|تولید|بزن|بذار)|(بساز|ایجاد|تولید).*?(کوپن|کد تخفیف|تخفیف)/u', $n)) {
            $title = "تخفیف شگفت‌انگیز";
            $code = '1' . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
            $val = 20;
            $type = 'percent';

            if (preg_match('/به نام\s*([^\sبا ویژه برای در]+)/u', $message, $m)) $title = str_replace(['«','»','"','\''], '', trim($m[1]));
            if (preg_match('/با کد\s*([a-zA-Z0-9_-]+)/u', $message, $m)) $code = strtoupper(trim($m[1]));
            if (preg_match('/(\d+)\s*(درصد|٪)/u', $n, $m)) $val = (int) $m[1];
            elseif (preg_match('/(\d+)\s*تومان/u', $n, $m)) { $val = (int) $m[1]; $type = 'fixed'; }

            $params = [
                'code'            => $code,
                'title'           => $title,
                'discount_type'   => $type,
                'discount_value'  => $val,
            ];

            $request->session()->put('admin_pending_action', [
                'type'   => 'coupon',
                'params' => $params,
            ]);

            return [
                'answer' => "🎁 **پیش‌نمایش تولید کد تخفیف (نیازمند تأیید مدیر):**\n\n" .
                            "• **عنوان تخفیف:** {$title}\n" .
                            "• **کد نهایی:** `{$code}`\n" .
                            "• **میزان تخفیف:** " . ($type==='percent' ? "{$val}٪" : Money::show($val) . " تومان") . "\n\n" .
                            "⚠️ **آیا صدور این کوپن تخفیف را تأیید می‌کنید؟**\n" .
                            "(بگویید **«بله تأیید است»** یا **«خیر لغو کن»**).",
            ];
        }

        // ۴. فرمان تعریف کار اتوماسیون (رفتن به حالت Pending)
        if (preg_match('/(کار|وظیفه|دستور|قانون|اتوماسیون|سیکل).*?(تعریف|تنظیم)/u', $n)) {
            $name = "دستور خودکار " . Jalali::date(now());
            $event = 'order.completed';
            $action = 'sms';
            $channel = 'all';
            $delay = 0;
            $template = "سلام {نام} عزیز!\nاز خرید موفقیت‌آمیز شما در فروشگاه سپاسگزاریم.\nکد رهگیری سفارش: {سفارش}";

            if (str_contains($n, 'سبد') || str_contains($n, 'رها')) {
                $event = 'cart.abandoned';
                $delay = 60;
                $name = "یادآوری سبد خرید رهاشده";
                $template = "سلام {نام} عزیز!\nسفارش شما در فروشگاه نیمه‌کاره مانده است. اگر نیاز به راهنمایی داشتید، در خدمت شما هستیم.";
            }

            if (str_contains($n, 'ایمیل')) $action = 'email';
            elseif (str_contains($n, 'پیام‌رسان') || str_contains($n, 'واتس') || str_contains($n, 'بله') || str_contains($n, 'ایتا')) $action = 'messenger';

            if (preg_match('/به نام\s*([^\sبا ویژه برای در]+)/u', $message, $m)) $name = str_replace(['«','»','"','\''], '', trim($m[1]));

            $params = [
                'name'          => $name,
                'description'   => 'این کارِ خودکار توسط دستیار هوشمند مدیریت تعریف شد.',
                'event'         => $event,
                'action'        => $action,
                'channel'       => $channel,
                'delay_min'     => $delay,
                'template'      => $template,
                'is_active'     => true,
            ];

            $request->session()->put('admin_pending_action', [
                'type'   => 'workflow',
                'params' => $params,
            ]);

            return [
                'answer' => "⚙️ **پیش‌نمایش تعریف کارِ خودکار (نیازمند تأیید مدیر):**\n\n" .
                            "• **عنوان دستور:** {$name}\n" .
                            "• **رویداد فعال‌ساز:** " . (Workflow::EVENTS[$event] ?? $event) . "\n" .
                            "• **اقدام سیستم:** " . (Workflow::ACTIONS[$action] ?? $action) . "\n" .
                            "• **تأخیر زمانی:** " . ($delay > 0 ? Num::fa($delay) . " دقیقه" : "در لحظه") . "\n\n" .
                            "⚠️ **آیا فعال‌سازی این اتوماسیون را تأیید می‌کنید؟**\n" .
                            "(بگویید **«بله فعال کن»** یا **«خیر لغو کن»**).",
            ];
        }

        // 🌟 مشاهده روند کارها و بررسی کارهای تعریف‌شده
        if (preg_match('/(کارها|دستورات|وظایف|قوانین|اتوماسیون).*?(وضعیت|لیست|فهرست|نشان|بگو|گزارش|بررسی)/u', $n)) {
            $wfs = Workflow::latest('id')->limit(8)->get();
            if ($wfs->isEmpty()) {
                return ['answer'=>'در حال حاضر هیچ کار یا دستور خودکاری در سامانه ثبت نشده است.', 'url'=>url('/app/workflows')];
            }

            $lines = $wfs->map(function($w) {
                $status = $w->is_active ? 'فعال 🟢' : 'غیرفعال 🔴';
                $ev = Workflow::EVENTS[$w->event] ?? $w->event;
                $act = Workflow::ACTIONS[$w->action] ?? $w->action;
                return "• دستور شناسه [#".Num::fa($w->id)."] - عنوان: **{$w->name}**\n   زمان: {$ev} ← اقدام: {$act} · وضعیت: {$status}";
            })->implode("\n\n");

            return [
                'answer' => "📋 **فهرست کارهای تعریف‌شده و روند فعلی آن‌ها:**\n\n" . $lines . "\n\nبرای توقف هرکدام، می‌توانید بگویید (مثلاً *" . '«دستور شماره ۲ را غیرفعال کن»' . "*) یا روی دکمهٔ زیر کلیک کنید:",
                'url'    => url('/app/workflows'),
            ];
        }

        // 🌟 لغو، توقف یا حذف دستورات و کارهای تعریف‌شده با زبان طبیعی
        if (preg_match('/(کار|دستور|وظیفه|قانون|اتوماسیون).*?(لغو|توقف|حذف|ببند|پاک|غیرفعال)/u', $n)) {
            if (preg_match('/(شماره|شناسه|کد|\#)\s*(\d+)/u', $nStandard, $m)) {
                $id = (int) $m[2];
                $wf = Workflow::find($id);
                if (!$wf) return ['answer'=>"دستوری با شناسه شماره " . Num::fa($id) . " در سیستم پیدا نشد."];
                
                $wf->update(['is_active' => false]);
                return ['answer'=>"🛑 **عملکرد دستور با موفقیت متوقف شد!**\n\nدستور شناسه [#".Num::fa($wf->id)."] با عنوان «{$wf->name}» غیرفعال شد و دیگر اجرا نخواهد شد.", 'url'=>url('/app/workflows')];
            }

            $lastWf = Workflow::latest('id')->first();
            if ($lastWf) {
                $lastWf->update(['is_active' => false]);
                return ['answer'=>"🛑 **عملکرد آخرین کار تعریف‌شده با موفقیت متوقف شد!**\n\nدستور شناسه [#".Num::fa($lastWf->id)."] با عنوان «{$lastWf->name}» غیرفعال شد.", 'url'=>url('/app/workflows')];
            }
        }

        // ۴. گزارش‌های تحلیلی و مدیریتی بومی
        if ($this->hasAny($nStandard, ['فروش امروز', 'درآمد امروز', 'امروز چقدر فروختیم'])) {
            $orders = Order::whereBetween('placed_at', [$todayStart, $todayEnd]);
            $count = (clone $orders)->count();
            $sum = (clone $orders)->where('status','completed')->sum('total');
            return ['answer'=>'میزان فروش موفق امروز: '.Money::show($sum).' '.Money::unitLabel()."\nتعداد سفارش‌های ثبت‌شده امروز: ".Num::fa($count), 'url'=>url('/app/orders')];
        }

        if ($this->hasAny($nStandard, ['سفارش جدید', 'سفارش های جدید', 'آخرین سفارش'])) {
            $orders = Order::with('customer')->latest('placed_at')->limit(5)->get();
            if ($orders->isEmpty()) return ['answer'=>'هنوز هیچ سفارشی ثبت نشده است.'];
            $lines = $orders->map(fn($o)=>'• سفارش '.($o->number ?: '#'.$o->id).' - خریدار: '.($o->customer?->full_name ?? 'بدون نام').' - وضعیت: '.(self::ORDER_STATUS[$o->status] ?? $o->status).' - مبلغ: '.Money::show($o->total))->implode("\n");
            return ['answer'=>"آخرین سفارش‌های دریافت‌شده:\n".$lines, 'url'=>url('/app/orders')];
        }

        if ($this->hasAny($nStandard, ['درخواست باز', 'تیکت باز', 'پشتیبانی', 'درخواست های باز'])) {
            $tickets = Ticket::whereIn('status',['open','pending'])->latest('updated_at')->limit(8)->get();
            if ($tickets->isEmpty()) return ['answer'=>'هیچ درخواست یا تیکتِ باز و پاسخ‌داده‌نشده‌ای ندارید. همه موارد رسیدگی شده‌اند.', 'url'=>url('/app/tickets')];
            $lines = $tickets->map(fn($t)=>'• شماره #'.$t->id.' - موضوع: '.$t->subject.' - وضعیت: '.$this->ticketStatus($t->status))->implode("\n");
            return ['answer'=>"درخواست‌های نیازمند پاسخ‌گویی:\n".$lines, 'url'=>url('/app/tickets')];
        }

        if ($this->hasAny($nStandard, ['خریدار جدید', 'مشتری جدید', 'کاربر جدید', 'ثبت نام جدید'])) {
            $customers = Customer::latest('id')->limit(8)->get();
            $lines = $customers->map(fn($c)=>'• '.$c->full_name.' - شماره ارتباطی: '.($c->phone ?: $c->email ?: '—'))->implode("\n");
            return ['answer'=>"فهرست جدیدترین خریداران:\n".$lines, 'url'=>url('/app/customers')];
        }

        if ($this->hasAny($nStandard, ['رفتار خریداران', 'سوابق خرید', 'مشتریان طلایی', 'مشتریان در خطر', 'مشتریان غیرفعال'])) {
            $rfm = app(\Modules\Core\Http\Controllers\RfmController::class)->analyze();
            $segments = collect($rfm['segments'])->take(5)->map(fn($s)=>'• گروه '.$s['label'].': '.Num::fa($s['count']).' نفر')->implode("\n");
            return ['answer'=>"خلاصه وضعیت خریداران بر اساس سوابق مراجعه:\n".$segments."\n\nبرای مشاهده نمودارها و جزئیات کامل، روی دکمه زیر کلیک کنید.", 'url'=>url('/app/reports/rfm')];
        }

        if ($this->hasAny($nStandard, ['باشگاه', 'امتیاز کل', 'کیف پول کل', 'گزارش باشگاه'])) {
            $members = LoyaltyMember::count();
            $points = LoyaltyMember::sum('points');
            $wallet = LoyaltyMember::sum('wallet_balance');
            $refs = LoyaltyReferral::count();
            return ['answer'=>'آمار کلیدی باشگاه مشتریان:' . "\nتعداد کل اعضا: ".Num::fa($members)." نفر\nمجموع امتیازات فعال: ".Num::fa(number_format($points))."\nمجموع اعتبار کیف پول‌ها: ".Money::show($wallet).' '.Money::unitLabel()."\nتعداد دعوت از دوستان: ".Num::fa($refs)." مورد", 'url'=>url('/app/loyalty/reports')];
        }

        if ($this->hasAny($nStandard, ['کمپین فعال', 'کمپین ها', 'جشنواره'])) {
            $campaigns = Campaign::where('status','queued')->orWhere('status','sending')->latest('id')->limit(8)->get();
            if ($campaigns->isEmpty()) return ['answer'=>'در حال حاضر هیچ کمپینی در حال ارسال نیست. می‌توانید کمپین جدید بسازید.', 'url'=>url('/app/campaigns')];
            $lines = $campaigns->map(fn($c)=>'• '.$c->name.' - راه ارسال: '.(Campaign::CHANNELS[$c->channel] ?? $c->channel).' - گیرندگان: '.Num::fa($c->sent).' از '.Num::fa($c->total))->implode("\n");
            return ['answer'=>"کمپین‌های فعال در حال ارسال:\n".$lines, 'url'=>url('/app/campaigns')];
        }

        if ($this->hasAny($nStandard, ['کالا با موجودی کم', 'محصول با موجودی کم', 'موجودی کم است', 'اتمام موجودی'])) {
            $products = Product::whereColumn('stock','<=','min_stock')->orderBy('stock')->limit(8)->get();
            if ($products->isEmpty()) return ['answer'=>'هیچ کالایی با وضعیت کمبود موجودی ندارید. انبار کاملاً شارژ است.', 'url'=>url('/app/products')];
            $lines = $products->map(fn($p)=>'• '.$p->name.' - موجودی فعلی: '.Num::fa($p->stock ?? 0))->implode("\n");
            return ['answer'=>"کالاهایی که موجودی رو به اتمام دارند:\n".$lines, 'url'=>url('/app/products?low=1')];
        }

        if ($this->hasAny($nStandard, ['جستجوی مشتری', 'پیدا کن مشتری', 'خریدار '])) {
            $term = trim(str_replace(['جستجوی مشتری','پیدا کن مشتری','خریدار'], '', $message));
            if (mb_strlen($term) >= 2) {
                $customers = Customer::where('full_name','like',"%{$term}%")->orWhere('phone','like',"%{$term}%")->orWhere('email','like',"%{$term}%")->limit(6)->get();
                if ($customers->isNotEmpty()) return ['answer'=>"نتایج جستجوی خریداران:\n".$customers->map(fn($c)=>'• '.$c->full_name.' - '.($c->phone ?: $c->email))->implode("\n"), 'url'=>url('/app/customers')];
            }
        }

        return null;
    }

    private function handleAction(string $message, ?LoyaltyMember $member): ?array
    {
        $n = $this->normalize($message);

        if ($this->hasAny($n, ['امتیاز', 'پوینت', 'هدیه'])) {
            if (! $member) return $this->loginRequired('برای مشاهده امتیازها لطفاً ابتدا وارد حساب کاربری خود در باشگاه شوید.');
            return ['answer' => 'امتیاز فعال فعلی شما: ' . Num::fa(number_format($member->points)) . "\nمجموع کل امتیازات کسب‌شده تا امروز: " . Num::fa(number_format($member->points_lifetime)), 'intent'=>'points'];
        }

        if ($this->hasAny($n, ['کیف پول', 'موجودی کیف', 'اعتبار'])) {
            if (! $member) return $this->loginRequired('برای مشاهده موجودی کیف پول لطفاً وارد حساب کاربری خود شوید.');
            return ['answer' => 'موجودی فعال کیف پول شما: ' . Money::show($member->wallet_balance) . ' ' . Money::unitLabel(), 'intent'=>'wallet'];
        }

        if ($this->hasAny($n, ['لینک دعوت', 'کد معرف', 'دعوت از دوستان', 'معرفی'])) {
            if (! $member) return $this->loginRequired('برای دریافت لینک انحصاری دعوت از دوستان لطفاً وارد باشگاه شوید.');
            return ['answer' => "کد معرفی شما: {$member->referral_code}\nلینک دعوت اختصاصی شما آماده است. برای باز کردن آن، روی دکمه پایین بزنید.", 'url'=>route('club.referral', ['code'=>$member->referral_code]), 'intent'=>'referral'];
        }

        if ($this->hasAny($n, ['کد تخفیف', 'تخفیف ها', 'کوپن'])) {
            if (! $member) return $this->loginRequired('برای مشاهده کدهای تخفیف لطفاً وارد حساب خود شوید.');
            $coupons = LoyaltyCoupon::where(function($q) use ($member){ $q->whereNull('member_id')->orWhere('member_id',$member->id); })
                ->whereNull('used_at')->where(function($q){ $q->whereNull('expires_at')->orWhere('expires_at','>=',now()); })->latest('id')->limit(5)->get();
            if ($coupons->isEmpty()) return ['answer'=>'در حال حاضر کد تخفیف استفاده‌نشده‌ای ندارید. با انجام مأموریت‌ها و کسب امتیاز می‌توانید کد تخفیف هدیه بگیرید.', 'url'=>route('club.coupons'), 'intent'=>'coupons'];
            $lines = $coupons->map(fn($c) => '• کد: '.$c->code.' - عنوان: '.$c->title.' - تخفیف: '.($c->discount_type==='percent' ? Num::fa($c->discount_value).'٪' : Money::show($c->discount_value).' '.Money::unitLabel()))->implode("\n");
            return ['answer' => "تخفیف‌های شگفت‌انگیزِ فعال برای شما:\n".$lines, 'url'=>route('club.coupons'), 'intent'=>'coupons'];
        }

        if ($this->hasAny($n, ['سفارش', 'خرید', 'پیگیری سفارش', 'وضعیت سفارش'])) {
            if (! $member) return $this->loginRequired('برای مشاهده وضعیت سفارش‌های خود لطفاً وارد حساب کاربری شوید.');
            $orders = Order::where('customer_id',$member->customer_id)->latest('placed_at')->limit(3)->get();
            if ($orders->isEmpty()) return ['answer'=>'هنوز هیچ سابقهٔ خریدی برای شما ثبت نشده است.', 'intent'=>'orders'];
            $lines = $orders->map(fn($o) => '• سفارش '.($o->number ?: '#'.$o->id).' - وضعیت: '.(self::ORDER_STATUS[$o->status] ?? $o->status).' - مبلغ نهایی: '.Money::show($o->total).' '.Money::unitLabel.' - تاریخ: '.Jalali::date($o->placed_at))->implode("\n");
            return ['answer' => "آخرین سفارش‌های ثبت‌شدهٔ شما:\n".$lines, 'intent'=>'orders'];
        }

        if ($this->hasAny($n, ['درخواست های من', 'تیکت های من', 'وضعیت درخواست', 'پیگیری درخواست'])) {
            if (! $member) return $this->loginRequired('برای مشاهده وضعیت درخواست‌های پشتیبانی لطفاً وارد حساب خود شوید.');
            $tickets = Ticket::where('customer_id',$member->customer_id)->latest('updated_at')->limit(5)->get();
            if ($tickets->isEmpty()) return ['answer'=>'هیچ درخواست پشتیبانیِ ثبت‌شده‌ای ندارید.', 'url'=>route('club.tickets'), 'intent'=>'tickets'];
            $lines = $tickets->map(fn($t)=>'• موضوع: '.$t->subject.' - وضعیت رسیدگی: '.$this->ticketStatus($t->status).' - آخرین به‌روزرسانی: '.Jalali::datetime($t->updated_at))->implode("\n");
            return ['answer'=>"آخرین درخواست‌های پشتیبانی شما:\n".$lines, 'url'=>route('club.tickets'), 'intent'=>'tickets'];
        }

        if ($this->hasAny($n, ['ثبت درخواست', 'درخواست پشتیبانی', 'ارسال تیکت', 'سوال دارم'])) {
            if (! $member) return $this->loginRequired('برای ثبت درخواست پشتیبانی لطفاً وارد باشگاه مشتریان شوید.');
            $body = trim(preg_replace('/(ثبت|ارسال)?\s*درخواست|پشتیبانی|سوال دارم/u', '', $message));
            $body = $body ?: $message;
            $ticket = Ticket::create(['customer_id'=>$member->customer_id,'subject'=>'درخواست ثبت‌شده از طریق دستیار هوشمند','priority'=>'normal','department'=>'پشتیبانی','status'=>'open','last_reply_at'=>now()]);
            TicketReply::create(['ticket_id'=>$ticket->id,'author'=>'customer','author_name'=>$member->customer?->full_name,'message'=>$body]);
            return ['answer'=>'درخواست شما با موفقیت ثبت شد و به تیم پشتیبانی ارجاع داده شد. شماره پیگیری: '.Num::fa($ticket->id), 'url'=>route('club.tickets.show',$ticket), 'intent'=>'create_ticket'];
        }

        if ($this->hasAny($n, ['کالا', 'محصول', 'قیمت', 'موجودی'])) {
            $term = trim(str_replace(['کالا','محصول','قیمت','موجودی','چنده','چقدر','؟','?'], ' ', $message));
            $products = Product::query()
                ->when($term, fn($q)=>$q->where('name','like',"%{$term}%")->orWhere('sku','like',"%{$term}%"))
                ->orderBy('name')->limit(5)->get();
            if ($products->isEmpty()) return ['answer'=>'کالایی با این عنوان در فروشگاه پیدا نشد. می‌توانید از بخش پشتیبانی درخواست راهنمایی کنید.', 'needs_ticket'=>true, 'intent'=>'product_search'];
            $lines = $products->map(fn($p)=>'• '.$p->name.' - قیمت: '.Money::show($p->price).' '.Money::unitLabel().' - موجودی: '.Num::fa($p->stock ?? '—'))->implode("\n");
            return ['answer'=>"کالاهای مرتبط موجود:\n".$lines, 'intent'=>'product_search'];
        }

        return null;
    }

    private function loginRequired(string $message): array
    {
        return ['answer'=>$message, 'needs_ticket'=>false, 'login_required'=>true, 'url'=>route('club.login')];
    }

    private function currentMember(): ?LoyaltyMember
    {
        return session('club_member_id') ? LoyaltyMember::with('customer')->find(session('club_member_id')) : null;
    }

    private function session(Request $request): KbChatSession
    {
        $customerId = $this->currentMember()?->customer_id;
        $visitor = $request->session()->get('kb_visitor_key');
        if (! $visitor) {
            $visitor = Str::uuid()->toString();
            $request->session()->put('kb_visitor_key', $visitor);
        }

        return KbChatSession::firstOrCreate(
            ['visitor_key' => $visitor, 'channel' => 'club'],
            ['customer_id' => $customerId, 'ip' => $request->ip(), 'user_agent' => substr((string)$request->userAgent(), 0, 255), 'last_message_at' => now()]
        );
    }

    private function searchKnowledge(string $message)
    {
        $normalized = $this->normalize($message);
        $terms = collect(preg_split('/\s+/u', $normalized))->filter(fn($t) => mb_strlen($t) >= 2)->unique()->take(8)->values();
        $query = KbArticle::where('is_active', true)->where('visibility', 'public');
        $query->where(function ($q) use ($message, $terms) {
            $q->where('title', 'like', "%{$message}%")->orWhere('question', 'like', "%{$message}%")->orWhere('answer', 'like', "%{$message}%");
            foreach ($terms as $term) $q->orWhere('title', 'like', "%{$term}%")->orWhere('question', 'like', "%{$term}%")->orWhere('answer', 'like', "%{$term}%");
        });
        return $query->limit(6)->get()->map(function ($a) use ($terms, $normalized) {
            $hay = $this->normalize($a->title.' '.$a->question.' '.$a->answer); $score = 0;
            foreach ($terms as $term) if (str_contains($hay, $term)) $score += 10;
            if ($normalized && str_contains($hay, $normalized)) $score += 50;
            $a->score = $score; return $a;
        })->filter(fn($a) => $a->score > 0)->sortByDesc('score')->take(3)->values();
    }

    private function buildAnswer(string $message, $matches): string
    {
        if ($matches->isEmpty()) return "برای این پرسش راهنمایی دقیقی در پایگاه آموزش پیدا نکردم. لطفاً درخواست پشتیبانی ثبت کنید تا کارشناسان ما پاسخ دهند.";
        $first = $matches->first();
        return "این راهنمایی را در پایگاه مقالات آموزشی پیدا کردم:\n\n" . $first->title . "\n" . Str::limit(strip_tags($first->answer), 450) . "\n\nدر صورتی که راهنمایی کامل نبود، می‌توانید درخواست پشتیبانی جدید ثبت کنید.";
    }

    private function ticketStatus(string $status): string
    {
        return ['open'=>'نیازمند پاسخ','pending'=>'در انتظار بررسی','answered'=>'پاسخ‌داده‌شده','closed'=>'پایان‌یافته'][$status] ?? $status;
    }

    private function hasAny(string $text, array $words): bool
    {
        foreach ($words as $w) if (str_contains($text, $this->normalize($w))) return true;
        return false;
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = strtr($text, ['ي'=>'ی','ك'=>'ک','ۀ'=>'ه','ة'=>'ه','ؤ'=>'و','إ'=>'ا','أ'=>'ا','آ'=>'ا','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
        return trim(preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text));
    }
}
