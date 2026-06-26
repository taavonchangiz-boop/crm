<?php

namespace Modules\Loyalty\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Modules\Core\Entities\Customer;
use Modules\Core\Entities\Setting;
use Modules\Core\Entities\Ticket;
use Modules\Core\Entities\TicketReply;
use Modules\IranPack\Managers\SmsManager;
use Modules\IranPack\Messaging\MessagingChannels;
use Modules\Loyalty\Entities\CustomerPortalLoginCode;
use Modules\Loyalty\Entities\CustomerPortalNotification;
use Modules\Loyalty\Entities\LoyaltyBadge;
use Modules\Loyalty\Entities\LoyaltyCampaign;
use Modules\Loyalty\Entities\LoyaltyCampaignClick;
use Modules\Loyalty\Entities\LoyaltyCoupon;
use Modules\Loyalty\Entities\LoyaltyMember;
use Modules\Loyalty\Entities\LoyaltyMission;
use Modules\Loyalty\Entities\LoyaltyRedemptionRule;
use Modules\Loyalty\Services\LoyaltyService;

class CustomerPortalController extends Controller
{
    public function __construct(private LoyaltyService $loyalty)
    {
    }

    public function loginForm(Request $request)
    {
        $this->ensurePortalEnabled();
        if ($request->query('ref')) session(['club_ref' => strtoupper(trim($request->query('ref')))]);
        return view('loyalty::portal.login');
    }

    public function sendCode(Request $request)
    {
        $this->ensurePortalEnabled();
        $data = $request->validate(['phone' => 'required|string|max:32']);
        $phone = $this->normalizePhone($data['phone']);

        $throttleKey = 'club_otp_send:' . $phone;
        $cooldown = (int) Setting::get('portal_otp_resend_seconds', 60);
        if (Cache::has($throttleKey)) {
            return back()->withErrors(['phone' => 'برای امنیت، کمی صبر کنید و دوباره درخواست کد بدهید.']);
        }

        $customer = Customer::where('phone', $phone)->first();
        if (! $customer) {
            return redirect()->route('club.register', ['phone' => $phone])->with('status', 'این شماره هنوز عضو نیست. لطفاً ثبت‌نام را تکمیل کنید.');
        }

        $code = (string) random_int(100000, 999999);
        $ttl = (int) Setting::get('portal_otp_ttl_minutes', 5);
        CustomerPortalLoginCode::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes($ttl),
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);
        Cache::put($throttleKey, true, now()->addSeconds($cooldown));

        $message = str_replace(['{code}', '{minutes}'], [$code, $ttl], (string) Setting::get('portal_otp_message', 'کد ورود شما به باشگاه مشتریان: {code}\nاین کد تا {minutes} دقیقه معتبر است.'));
        $sent = false;
        $channel = Setting::get('portal_otp_channel', 'sms');

        try {
            if (in_array($channel, ['sms', 'both'], true)) $sent = app(SmsManager::class)->send($phone, $message) || $sent;
            if (in_array($channel, ['whatsapp', 'both'], true) && MessagingChannels::isEnabled('whatsapp')) $sent = MessagingChannels::sendVia('whatsapp', $phone, $message) || $sent;
        } catch (\Throwable $e) { report($e); }

        session(['club_login_phone' => $phone]);
        $status = $sent ? 'کد ورود ارسال شد.' : 'کد ساخته شد، اما ارسال پیام ناموفق بود. تنظیمات پیامک/پیام‌رسان را بررسی کنید.';
        if (config('app.debug')) {
            $status .= ' کد حالت توسعه: ' . $code;
            session(['club_demo_code' => $code]);
        }
        return redirect()->route('club.verify.form')->with('status', $status);
    }

    public function passwordLogin(Request $request)
    {
        $this->ensurePortalEnabled();
        $data = $request->validate([
            'login' => 'required|string|max:191',
            'password' => 'required|string',
        ]);
        $login = trim($data['login']);
        $normalized = $this->normalizePhone($login);
        $customer = Customer::where('email', $login)->orWhere('phone', $normalized)->first();
        if (! $customer || ! $customer->portal_password || ! Hash::check($data['password'], $customer->portal_password)) {
            return back()->withErrors(['login' => 'موبایل/ایمیل یا رمز عبور نادرست است.'])->onlyInput('login');
        }
        $member = $this->loyalty->ensureMember($customer);
        session(['club_customer_id' => $customer->id, 'club_member_id' => $member->id]);
        $request->session()->regenerate();
        return redirect()->route('club.dashboard');
    }

    public function verifyForm()
    {
        $this->ensurePortalEnabled();
        abort_unless(session('club_login_phone'), 404);
        return view('loyalty::portal.verify', ['phone' => session('club_login_phone')]);
    }

    public function verify(Request $request)
    {
        $this->ensurePortalEnabled();
        $data = $request->validate(['phone' => 'required|string|max:32', 'code' => 'required|string|size:6']);
        $phone = $this->normalizePhone($data['phone']);

        $row = CustomerPortalLoginCode::where('phone', $phone)->whereNull('used_at')->where('expires_at', '>=', now())->latest('id')->first();
        if (! $row) return back()->withErrors(['code' => 'کد ورود منقضی شده است.']);

        $maxAttempts = (int) Setting::get('portal_otp_max_attempts', 5);
        if ($row->attempts >= $maxAttempts) return back()->withErrors(['code' => 'تعداد تلاش‌های ناموفق زیاد است. دوباره کد بگیرید.']);

        if (! Hash::check($data['code'], $row->code_hash)) {
            $row->increment('attempts');
            return back()->withErrors(['code' => 'کد ورود نادرست است.']);
        }

        $customer = Customer::where('phone', $phone)->firstOrFail();
        $member = $this->loyalty->ensureMember($customer);
        $row->update(['used_at' => now()]);
        session()->forget(['club_login_phone', 'club_demo_code']);
        session(['club_customer_id' => $customer->id, 'club_member_id' => $member->id]);
        $request->session()->regenerate();
        return redirect()->route('club.dashboard');
    }

    public function campaignReferral(Request $request, string $campaign, string $channel, string $code)
    {
        $this->ensurePortalEnabled();
        $camp = LoyaltyCampaign::where('slug', $campaign)->orWhere('id', $campaign)->firstOrFail();
        $member = LoyaltyMember::where('referral_code', strtoupper($code))->first();
        LoyaltyCampaignClick::create([
            'campaign_id' => $camp->id,
            'channel' => $channel,
            'referrer_member_id' => $member?->id,
            'referral_code' => strtoupper($code),
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);
        session([
            'club_ref' => strtoupper($code),
            'club_campaign_id' => $camp->id,
            'club_campaign_channel' => $channel,
        ]);
        return redirect()->route('club.register', ['ref' => strtoupper($code)]);
    }

    public function registerForm(Request $request)
    {
        $this->ensurePortalEnabled();
        if ($request->query('ref')) session(['club_ref' => strtoupper(trim($request->query('ref')))]);
        return view('loyalty::portal.register', ['phone' => $request->query('phone'), 'ref' => session('club_ref')]);
    }

    public function register(Request $request)
    {
        $this->ensurePortalEnabled();
        $data = $request->validate([
            'full_name' => 'required|string|max:255', 'phone' => 'required|string|max:32',
            'email' => 'required|email:rfc,dns|max:255', 'birthday' => 'nullable|string|max:20',
            'password' => 'required|string|min:6|confirmed', 'referral_code' => 'nullable|string|max:20',
        ]);
        $phone = $this->normalizePhone($data['phone']);
        $customer = Customer::firstOrCreate(['phone' => $phone], ['type'=>'individual','full_name'=>$data['full_name'],'email'=>$data['email'],'portal_password'=>Hash::make($data['password']),'source'=>'club_portal','meta'=>['birthday'=>$data['birthday'] ?? null]]);
        if (! $customer->wasRecentlyCreated) {
            $meta = array_merge($customer->meta ?: [], ['birthday'=>$data['birthday'] ?? ($customer->meta['birthday'] ?? null)]);
            $customer->update(['full_name'=>$data['full_name'],'email'=>$data['email'],'portal_password'=>Hash::make($data['password']),'meta'=>$meta]);
        }

        $member = $this->loyalty->ensureMember($customer);
        try {
            app(\Modules\Automation\Services\WorkflowEngine::class)->onCustomerRegistered($customer);
        } catch (\Throwable $e) {
            report($e);
        }
        $ref = strtoupper(trim($data['referral_code'] ?? session('club_ref', '')));
        if ($ref && (bool) Setting::get('portal_referral_enabled', true)) {
            $referral = $this->loyalty->applyReferral($member, $ref);
            if ($referral && session('club_campaign_id')) {
                $referral->update([
                    'campaign_id' => session('club_campaign_id'),
                    'campaign_channel' => session('club_campaign_channel'),
                ]);
                $this->loyalty->createCampaignRewardsForReferral($referral->fresh(), 'referral_registered');
            }
        }
        session()->forget(['club_ref','club_campaign_id','club_campaign_channel']);
        session(['club_customer_id' => $customer->id, 'club_member_id' => $member->id]);
        $request->session()->regenerate();
        return redirect()->route('club.profile')->with('status', 'ثبت‌نام شما انجام شد؛ برای دریافت امتیاز وفاداری، پروفایل خود را کامل کنید.');
    }

    public function dashboard()
    {
        $member = $this->currentMember();
        $member->load(['customer','tier']);
        $transactions = $member->transactions()->limit(10)->get();
        $referralsCount = $member->referralsMade()->where('level', 1)->count();
        $unreadCount = CustomerPortalNotification::where('customer_id', $member->customer_id)->whereNull('read_at')->count();
        $referralLink = route('club.referral', ['code' => $member->referral_code]);
        return view('loyalty::portal.dashboard', compact('member','transactions','referralsCount','referralLink','unreadCount'));
    }

    public function referrals()
    {
        $member = $this->currentMember();
        $referrals = $member->referralsMade()->with(['referredCustomer','referredMember.tier','campaign'])->latest('id')->paginate(20);
        $referralLink = route('club.referral', ['code' => $member->referral_code]);
        $campaigns = LoyaltyCampaign::with('channels')->where('status','active')
            ->where(function($q){ $q->whereNull('starts_at')->orWhere('starts_at','<=',now()); })
            ->where(function($q){ $q->whereNull('ends_at')->orWhere('ends_at','>=',now()); })
            ->latest('id')->get();
        return view('loyalty::portal.referrals', compact('member','referrals','referralLink','campaigns'));
    }

    public function search(Request $request)
    {
        $member = $this->currentMember();
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) return response()->json(['items'=>[]]);
        $items = [];
        foreach ($member->transactions()->where('reason','like',"%{$q}%")->limit(6)->get() as $t) {
            $items[] = ['type'=>'تراکنش','title'=>$t->reason,'desc'=>\Modules\Core\Support\Num::fa(number_format($t->amount)),'url'=>route('club.transactions')];
        }
        foreach (Ticket::where('customer_id',$member->customer_id)->where('subject','like',"%{$q}%")->limit(6)->get() as $t) {
            $items[] = ['type'=>'درخواست پشتیبانی','title'=>$t->subject,'desc'=>$this->customerTicketStatusLabel($t->status),'url'=>route('club.tickets.show',$t)];
        }
        foreach (CustomerPortalNotification::where('customer_id',$member->customer_id)->where('title','like',"%{$q}%")->limit(6)->get() as $n) {
            $items[] = ['type'=>'اعلان','title'=>$n->title,'desc'=>$n->body,'url'=>route('club.notifications')];
        }
        return response()->json(['items'=>$items]);
    }

    public function transactions()
    {
        $member = $this->currentMember();
        $transactions = $member->transactions()->paginate(25);
        return view('loyalty::portal.transactions', compact('member','transactions'));
    }

    public function profile()
    {
        $member = $this->currentMember();
        $member->load('customer');
        return view('loyalty::portal.profile', compact('member'));
    }

    public function updateProfile(Request $request)
    {
        $member = $this->currentMember();
        $data = $request->validate([
            'full_name'=>'required|string|max:255','phone'=>'required|string|max:32','email'=>'required|email:rfc,dns|max:255','birthday'=>'required|string|max:20',
            'province'=>'nullable|string|max:80','city'=>'nullable|string|max:80','address'=>'nullable|string|max:1000','gender'=>'nullable|in:male,female',
            'password'=>'nullable|string|min:6|confirmed',
        ]);
        $meta = array_merge($member->customer->meta ?: [], [
            'birthday'=>$data['birthday'] ?? null,'province'=>$data['province'] ?? null,'city'=>$data['city'] ?? null,'address'=>$data['address'] ?? null,'gender'=>$data['gender'] ?? null,
        ]);
        $update = ['full_name'=>$data['full_name'], 'phone'=>$this->normalizePhone($data['phone']), 'email'=>$data['email'], 'meta'=>$meta];
        if (! empty($data['password'])) $update['portal_password'] = Hash::make($data['password']);
        $member->customer->update($update);
        $complete = filled($data['full_name']) && filled($data['phone']) && filled($data['email']) && filled($data['birthday']);
        if ($complete && ! $member->profile_completed) {
            $member->update(['profile_completed'=>true]);
            $this->loyalty->runRules('profile_complete', $member);
            $this->loyalty->checkMissions($member, 'profile_complete');
            CustomerPortalNotification::create([
                'customer_id' => $member->customer_id,
                'title' => 'پروفایل شما کامل شد',
                'body' => 'پروفایل شما با موفقیت کامل شد و پاداش‌های مربوطه اعمال شد.',
                'type' => 'profile',
                'url' => route('club.profile'),
            ]);
        }
        return back()->with('status', 'پروفایل ذخیره شد.');
    }

    public function notifications()
    {
        $member = $this->currentMember();
        $items = CustomerPortalNotification::where('customer_id', $member->customer_id)->latest('id')->paginate(20);
        CustomerPortalNotification::where('customer_id', $member->customer_id)->whereNull('read_at')->update(['read_at'=>now()]);
        return view('loyalty::portal.notifications', compact('member','items'));
    }

    public function missions()
    {
        $member = $this->currentMember();
        $missions = LoyaltyMission::where('is_active', true)->latest('id')->get();
        $done = $member->missionCompletions()->pluck('mission_id')->all();
        return view('loyalty::portal.missions', compact('member','missions','done'));
    }

    public function campaignLeague()
    {
        $member = $this->currentMember();
        $campaigns = LoyaltyCampaign::where('status','active')
            ->where(function($q){ $q->whereNull('starts_at')->orWhere('starts_at','<=',now()); })
            ->where(function($q){ $q->whereNull('ends_at')->orWhere('ends_at','>=',now()); })
            ->latest('id')->get();

        $selected = LoyaltyCampaign::where('slug', request('campaign'))->first() ?: $campaigns->first();
        $leaders = collect(); $myRank = null; $myCount = 0;
        if ($selected) {
            $leaders = LoyaltyMember::with('customer')
                ->select('loyalty_members.*')
                ->selectSub(function($q) use ($selected){
                    $q->from('loyalty_referrals')->selectRaw('count(*)')->whereColumn('loyalty_referrals.referrer_member_id','loyalty_members.id')->where('campaign_id',$selected->id)->where('level',1);
                }, 'campaign_referrals_count')
                ->orderByDesc('campaign_referrals_count')->limit(50)->get();
            foreach ($leaders as $i => $l) {
                if ($l->id === $member->id) { $myRank = $i + 1; $myCount = (int) $l->campaign_referrals_count; break; }
            }
        }
        return view('loyalty::portal.campaign_league', compact('member','campaigns','selected','leaders','myRank','myCount'));
    }

    public function tickets()
    {
        $member = $this->currentMember();
        $tickets = Ticket::where('customer_id', $member->customer_id)->latest('id')->paginate(20);
        return view('loyalty::portal.tickets', compact('tickets'));
    }

    public function storeTicket(Request $request)
    {
        $member = $this->currentMember();
        $data = $request->validate([
            'subject'=>'required|string|max:255',
            'priority'=>'required|in:low,normal,high,urgent',
            'department'=>'required|string|max:60',
            'message'=>'required|string|max:5000',
            'attachment'=>'nullable|file|max:5120|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,zip,txt',
        ]);
        $ticket = Ticket::create([
            'customer_id'=>$member->customer_id,
            'subject'=>$data['subject'],
            'priority'=>$data['priority'],
            'department'=>$data['department'],
            'status'=>'open',
            'staff_unread'=>true,
            'customer_unread'=>false,
            'last_reply_at'=>now(),
        ]);
        TicketReply::create(array_merge([
            'ticket_id'=>$ticket->id,
            'author'=>'customer',
            'author_name'=>$member->customer->full_name,
            'message'=>$data['message'],
        ], $this->storeTicketFile($request)));
        CustomerPortalNotification::create([
            'customer_id'=>$member->customer_id,
            'title'=>'درخواست پشتیبانی شما ثبت شد',
            'body'=>'درخواست «'.$ticket->subject.'» با موفقیت ثبت شد.',
            'type'=>'ticket',
            'url'=>route('club.tickets.show',$ticket),
        ]);
        return redirect()->route('club.tickets')->with('status', 'درخواست پشتیبانی ثبت شد.');
    }

    public function showTicket(Ticket $ticket)
    {
        [$ticket, $priorities, $departments] = $this->prepareCustomerTicket($ticket);
        return view('loyalty::portal.ticket_show', compact('ticket', 'priorities', 'departments'));
    }

    public function showTicketModal(Ticket $ticket)
    {
        [$ticket, $priorities, $departments] = $this->prepareCustomerTicket($ticket);
        return view('loyalty::portal.ticket_modal', compact('ticket', 'priorities', 'departments'));
    }

    private function prepareCustomerTicket(Ticket $ticket): array
    {
        $member = $this->currentMember();
        abort_unless($ticket->customer_id === $member->customer_id, 403);
        $ticket->load(['replies' => fn($q) => $q->where('is_internal', false)]);
        $ticket->update(['customer_unread' => false]);
        $priorities = ['low' => 'کم', 'normal' => 'عادی', 'high' => 'زیاد', 'urgent' => 'فوری'];
        $departments = ['پشتیبانی', 'فروش', 'مالی', 'فنی'];
        return [$ticket, $priorities, $departments];
    }

    private function customerTicketStatusLabel(string $status): string
    {
        return [
            'open' => 'باز',
            'pending' => 'در انتظار بررسی',
            'answered' => 'پاسخ داده شده',
            'closed' => 'بسته شده',
        ][$status] ?? $status;
    }

    public function replyTicket(Request $request, Ticket $ticket)
    {
        $member = $this->currentMember();
        abort_unless($ticket->customer_id === $member->customer_id, 403);
        $data = $request->validate(['message'=>'required|string|max:5000','attachment'=>'nullable|file|max:5120|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,zip,txt']);
        TicketReply::create(array_merge([
            'ticket_id'=>$ticket->id,
            'author'=>'customer',
            'author_name'=>$member->customer->full_name,
            'message'=>$data['message'],
        ], $this->storeTicketFile($request)));
        $ticket->update(['status'=>'open','staff_unread'=>true,'customer_unread'=>false,'last_reply_at'=>now()]);
        return back()->with('status', 'پاسخ ثبت شد.');
    }

    public function leaderboard()
    {
        $members = LoyaltyMember::with(['customer','tier'])->orderByDesc('points_lifetime')->limit(50)->get();
        return view('loyalty::portal.leaderboard', compact('members'));
    }

    public function badges()
    {
        $member = $this->currentMember();
        $badges = LoyaltyBadge::where('is_active', true)->get();
        $owned = $member->badges()->pluck('badge_id')->all();
        return view('loyalty::portal.badges', compact('member','badges','owned'));
    }

    public function coupons()
    {
        $member = $this->currentMember();
        $coupons = LoyaltyCoupon::where(function($q) use ($member) { $q->whereNull('member_id')->orWhere('member_id', $member->id); })->latest('id')->paginate(20);
        $rules = LoyaltyRedemptionRule::where('is_active', true)
            ->where(function($q){ $q->whereNull('starts_at')->orWhere('starts_at','<=',now()); })
            ->where(function($q){ $q->whereNull('ends_at')->orWhere('ends_at','>=',now()); })
            ->orderBy('points_required')->get();
        return view('loyalty::portal.coupons', compact('coupons','rules','member'));
    }

    public function redeemCoupon(LoyaltyRedemptionRule $rule)
    {
        $member = $this->currentMember();
        $result = $this->loyalty->redeemPointsForCoupon($member, $rule);
        return back()->with('status', $result['message']);
    }

    public function downloadAttachment(\Modules\Core\Entities\TicketReply $reply)
    {
        $member = $this->currentMember();
        abort_unless($reply->ticket && $reply->ticket->customer_id === $member->customer_id, 403);
        abort_unless($reply->attachment && \Illuminate\Support\Facades\Storage::disk('public')->exists($reply->attachment), 404);
        return \Illuminate\Support\Facades\Storage::disk('public')->download($reply->attachment, $reply->attachment_name ?: basename($reply->attachment));
    }

    private function storeTicketFile(Request $request): array
    {
        if (! $request->hasFile('attachment')) return [];
        $file = $request->file('attachment');
        return [
            'attachment' => $file->store('tickets', 'public'),
            'attachment_name' => $file->getClientOriginalName(),
            'attachment_mime' => $file->getClientMimeType(),
            'attachment_size' => $file->getSize(),
        ];
    }

    public function logout(Request $request)
    {
        session()->forget(['club_customer_id', 'club_member_id']);
        $request->session()->regenerateToken();
        return redirect()->route('club.login')->with('status', 'از پنل مشتری خارج شدید.');
    }

    private function currentMember(): LoyaltyMember
    {
        $this->ensurePortalEnabled();
        abort_unless(session('club_member_id'), 403);
        return LoyaltyMember::with('customer')->findOrFail(session('club_member_id'));
    }

    private function ensurePortalEnabled(): void
    {
        abort_if(! (bool) Setting::get('portal_enabled', true), 403, 'پنل مشتریان غیرفعال است.');
    }

    private function normalizePhone(string $phone): string
    {
        $phone = trim($phone);
        $map = ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9'];
        return strtr($phone, $map);
    }
}
