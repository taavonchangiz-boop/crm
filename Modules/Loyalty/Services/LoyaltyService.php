<?php

namespace Modules\Loyalty\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Core\Entities\Customer;
use Modules\Core\Entities\Order;
use Modules\Core\Entities\Setting;
use Modules\Core\Support\Money;
use Modules\Core\Support\Num;
use Modules\Loyalty\Entities\LoyaltyMember;
use Modules\Loyalty\Entities\CustomerPortalNotification;
use Modules\Loyalty\Entities\LoyaltyBadge;
use Modules\Loyalty\Entities\LoyaltyCoupon;
use Modules\Loyalty\Entities\LoyaltyMemberBadge;
use Modules\Loyalty\Entities\LoyaltyCampaignReward;
use Modules\Loyalty\Entities\LoyaltyCampaignRewardRule;
use Modules\Loyalty\Entities\LoyaltyMission;
use Modules\Loyalty\Entities\LoyaltyMissionCompletion;
use Modules\Loyalty\Entities\LoyaltyReferral;
use Modules\Loyalty\Entities\LoyaltyTier;
use Modules\Loyalty\Entities\LoyaltyTransaction;
use Modules\Loyalty\Entities\LoyaltyRule;
use Modules\Loyalty\Entities\LoyaltyRedemptionRule;

/**
 * موتور باشگاه مشتریان: عضویت خودکار، کسب امتیاز/کش‌بک طبق قوانین،
 * کیف پول، ارتقای سطح، معرفی دوستان و واکنش به خرید و لغو سفارش.
 */
class LoyaltyService
{
    private const ORDER_REWARD_REF = 'order_reward';
    private const ORDER_TIER_REF = 'order_tier';
    private const ROLLBACK_REF = 'rollback';
    /** عضویت خودکار مشتری در باشگاه (در صورت نبود) */
    public function ensureMember(Customer $customer): LoyaltyMember
    {
        $member = LoyaltyMember::firstOrCreate(
            ['customer_id' => $customer->id],
            [
                'referral_code' => $this->makeUniqueReferralCode(),
                'joined_at'     => now(),
                'tier_id'       => optional(LoyaltyTier::orderBy('min_points')->first())->id,
            ]
        );

        if (! $member->referral_code) {
            $member->referral_code = $this->makeUniqueReferralCode();
            $member->save();
        }

        if ($member->wasRecentlyCreated) {
            $this->runRules('signup', $member);
        }

        return $member;
    }

    /** ساخت کد معرف یکتا */
    public function makeUniqueReferralCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (LoyaltyMember::where('referral_code', $code)->exists());

        return $code;
    }

    /** ثبت ارتباط معرف و زیرمجموعه */
    public function applyReferral(LoyaltyMember $newMember, string $referralCode): ?LoyaltyReferral
    {
        $referralCode = strtoupper(trim($referralCode));
        if ($referralCode === '' || $newMember->referral_code === $referralCode) {
            return null;
        }

        $referrer = LoyaltyMember::where('referral_code', $referralCode)->first();
        if (! $referrer || $referrer->id === $newMember->id) {
            return null;
        }

        return DB::transaction(function () use ($referrer, $newMember, $referralCode) {
            $existing = LoyaltyReferral::where('referred_member_id', $newMember->id)->where('level', 1)->first();
            if ($existing) {
                return $existing;
            }

            $root = $referrer->referralReceived?->root_referrer_member_id ?: $referrer->id;
            $row = $this->createReferralRewardRow($referrer, $newMember, $referralCode, 1, $root);

            // زیرمجموعه‌گیری چندسطحی: اگر فعال باشد، معرف‌های بالادستی هم رکورد سطح ۲/۳ می‌گیرند.
            $maxDepth = max(1, min(5, (int) Setting::get('portal_referral_depth', 1)));
            $parent = $referrer;
            for ($level = 2; $level <= $maxDepth; $level++) {
                $parentReferral = $parent->referralReceived()->first();
                if (! $parentReferral?->referrer) {
                    break;
                }
                $parent = $parentReferral->referrer;
                $this->createReferralRewardRow($parent, $newMember, $referralCode, $level, $root);
            }

            $this->notify($referrer->customer_id, 'معرفی جدید ثبت شد', 'یک مشتری جدید با لینک معرف شما عضو باشگاه شد.', 'referral', route('club.referrals'));
            $this->checkBadges($referrer);
            $this->checkMissions($referrer, 'referrals_count');

            return $row;
        });
    }

    private function createReferralRewardRow(LoyaltyMember $referrer, LoyaltyMember $newMember, string $referralCode, int $level, int $rootId): LoyaltyReferral
    {
        $row = LoyaltyReferral::create([
            'referrer_member_id' => $referrer->id,
            'root_referrer_member_id' => $rootId,
            'referred_member_id' => $newMember->id,
            'referred_customer_id' => $newMember->customer_id,
            'referral_code' => $referralCode,
            'level' => $level,
            'status' => 'registered',
        ]);

        $beforePoints = $referrer->points;
        $beforeWallet = (int) $referrer->wallet_balance;
        $this->runRules($level === 1 ? 'referral' : 'referral_level_' . $level, $referrer);
        $referrer->refresh();

        $row->update([
            'status' => 'rewarded',
            'reward_points' => max(0, $referrer->points - $beforePoints),
            'reward_wallet' => max(0, (int) $referrer->wallet_balance - $beforeWallet),
            'rewarded_at' => now(),
        ]);

        return $row;
    }

    public function notify(int $customerId, string $title, ?string $body = null, string $type = 'info', ?string $url = null): void
    {
        CustomerPortalNotification::create([
            'customer_id' => $customerId,
            'title' => $title,
            'body' => $body,
            'type' => $type,
            'url' => $url,
        ]);
    }

    public function checkMissions(LoyaltyMember $member, string $event): void
    {
        $missions = LoyaltyMission::where('event', $event)->where('is_active', true)
            ->where(function ($q) { $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()); })
            ->where(function ($q) { $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()); })
            ->get();

        foreach ($missions as $mission) {
            if (LoyaltyMissionCompletion::where('mission_id', $mission->id)->where('member_id', $member->id)->exists()) {
                continue;
            }
            if (! $this->missionReached($member, $mission)) {
                continue;
            }
            LoyaltyMissionCompletion::create([
                'mission_id' => $mission->id,
                'member_id' => $member->id,
                'completed_at' => now(),
            ]);
            $this->giveReward($member, $mission->reward_type, (float) $mission->reward_value, 'تکمیل مأموریت: ' . $mission->title, 'mission', $mission->id);
            $this->notify($member->customer_id, 'مأموریت کامل شد', 'پاداش مأموریت «' . $mission->title . '» به حساب شما اضافه شد.', 'mission', route('club.missions'));
        }
    }

    public function syncPurchaseMissions(LoyaltyMember $member): void
    {
        $events = ['first_purchase', 'orders_count'];
        $missions = LoyaltyMission::whereIn('event', $events)->where('is_active', true)->get();

        foreach ($missions as $mission) {
            $completion = LoyaltyMissionCompletion::where('mission_id', $mission->id)->where('member_id', $member->id)->first();
            $reached = $this->missionReached($member, $mission);

            if ($reached && ! $completion) {
                LoyaltyMissionCompletion::create([
                    'mission_id' => $mission->id,
                    'member_id' => $member->id,
                    'completed_at' => now(),
                ]);
                $this->giveReward($member, $mission->reward_type, (float) $mission->reward_value, 'تکمیل مأموریت: ' . $mission->title, 'mission', $mission->id);
                continue;
            }

            if (! $reached && $completion) {
                $completion->delete();
                $rewardTransactions = LoyaltyTransaction::where('member_id', $member->id)
                    ->where('ref_type', 'mission')
                    ->where('ref_id', $mission->id)
                    ->where('direction', 'credit')
                    ->get();
                foreach ($rewardTransactions as $tx) {
                    if ($this->hasRollback($tx->id)) {
                        continue;
                    }
                    if ($tx->kind === 'point') {
                        $this->applyPointChange($member, -1 * (int) $tx->amount, 'برگشت پاداش مأموریت: ' . $mission->title, self::ROLLBACK_REF, $tx->id, -1 * (int) $tx->amount);
                    } else {
                        $this->applyWalletChange($member, -1 * (int) $tx->amount, 'برگشت پاداش مأموریت: ' . $mission->title, self::ROLLBACK_REF, $tx->id);
                    }
                }
            }
        }
    }

    private function missionReached(LoyaltyMember $member, LoyaltyMission $mission): bool
    {
        $validOrdersCount = $member->customer?->orders()->whereIn('status', ['processing', 'completed'])->count() ?? 0;
        return match ($mission->event) {
            'profile_complete' => (bool) $member->profile_completed,
            'first_purchase' => $validOrdersCount >= 1,
            'orders_count' => $validOrdersCount >= $mission->target,
            'referrals_count' => $member->referralsMade()->where('level', 1)->count() >= $mission->target,
            default => false,
        };
    }

    public function giveReward(LoyaltyMember $member, string $rewardType, float $value, string $reason, ?string $refType = null, $refId = null): void
    {
        match ($rewardType) {
            'points_fixed' => $this->addPoints($member, (int) $value, $reason, $refType, $refId),
            'cashback_fixed' => $this->adjustWallet($member, (int) $value, $reason, $refType, $refId),
            default => null,
        };
    }

    public function checkBadges(LoyaltyMember $member): void
    {
        foreach (LoyaltyBadge::where('is_active', true)->get() as $badge) {
            $owned = LoyaltyMemberBadge::where('badge_id', $badge->id)->where('member_id', $member->id)->first();
            $validOrdersCount = $member->customer?->orders()->whereIn('status', ['processing', 'completed'])->count() ?? 0;
            $ok = match ($badge->condition_type) {
                'points' => $member->points_lifetime >= $badge->condition_value,
                'referrals' => $member->referralsMade()->where('level', 1)->count() >= $badge->condition_value,
                'orders' => $validOrdersCount >= $badge->condition_value,
                default => false,
            };
            if ($ok && ! $owned) {
                LoyaltyMemberBadge::create(['badge_id' => $badge->id, 'member_id' => $member->id, 'awarded_at' => now()]);
                $this->notify($member->customer_id, 'نشان جدید دریافت کردید', 'نشان «' . $badge->title . '» به شما تعلق گرفت.', 'badge', route('club.badges'));
            }
            if (! $ok && $owned && in_array($badge->condition_type, ['points', 'referrals', 'orders'], true)) {
                $owned->delete();
            }
        }
    }

    public function createCoupon(LoyaltyMember $member, string $title, string $discountType, int $discountValue, ?string $source = null): LoyaltyCoupon
    {
        return LoyaltyCoupon::create([
            'member_id' => $member->id,
            'code' => strtoupper('MY-' . Str::random(8)),
            'title' => $title,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'source' => $source,
            'expires_at' => now()->addDays((int) Setting::get('portal_coupon_days', 30)),
        ]);
    }


    public function redeemPointsForCoupon(LoyaltyMember $member, LoyaltyRedemptionRule $rule): array
    {
        if (! $rule->isAvailable()) return ['ok' => false, 'message' => 'این گزینه تبدیل فعال نیست.'];
        if ($member->points < $rule->points_required) return ['ok' => false, 'message' => 'امتیاز کافی ندارید.'];

        return DB::transaction(function () use ($member, $rule) {
            $this->addPoints($member, -1 * (int) $rule->points_required, 'تبدیل امتیاز به کوپن: '.$rule->title, 'redemption_rule', $rule->id);
            $coupon = LoyaltyCoupon::create([
                'member_id' => $member->id,
                'redemption_rule_id' => $rule->id,
                'code' => strtoupper('MY-' . Str::random(8)),
                'title' => $rule->title,
                'discount_type' => $rule->discount_type,
                'discount_value' => $rule->discount_value,
                'min_order_total' => $rule->min_order_total,
                'expires_at' => now()->addDays((int) $rule->expires_days),
                'usage_limit' => $rule->usage_limit,
                'source' => 'points_redemption',
                'points_spent' => $rule->points_required,
            ]);
            $this->notify($member->customer_id, 'کوپن جدید ساخته شد', 'کوپن «'.$coupon->title.'» با کد '.$coupon->code.' برای شما فعال شد.', 'coupon', route('club.coupons'));
            return ['ok' => true, 'message' => 'کوپن با موفقیت ساخته شد.', 'coupon' => $coupon];
        });
    }

    public function createCampaignRewardsForReferral(LoyaltyReferral $referral, string $event = 'referral_registered'): void
    {
        if (! $referral->campaign_id) return;
        $referral->loadMissing(['referrer', 'referredMember']);
        $rules = LoyaltyCampaignRewardRule::where('campaign_id', $referral->campaign_id)->where('event', $event)->where('is_active', true)->get();
        foreach ($rules as $rule) {
            $member = $rule->beneficiary === 'referred' ? $referral->referredMember : $referral->referrer;
            if (! $member) continue;
            $exists = LoyaltyCampaignReward::where('rule_id', $rule->id)
                ->where('referral_id', $referral->id)
                ->where('member_id', $member->id)
                ->where('status', '!=', 'cancelled')
                ->exists();
            if ($exists) continue;
            $releaseAt = match ($rule->release_policy) {
                'immediate' => now(),
                'after_days' => now()->addDays((int) $rule->release_days),
                default => null,
            };
            $reward = LoyaltyCampaignReward::create([
                'campaign_id' => $referral->campaign_id,
                'rule_id' => $rule->id,
                'member_id' => $member->id,
                'referral_id' => $referral->id,
                'reward_type' => $rule->reward_type,
                'amount' => (int) $rule->reward_value,
                'status' => 'pending',
                'release_at' => $releaseAt,
                'note' => 'پاداش کمپین برای رویداد ' . $event,
            ]);
            if ($rule->release_policy === 'immediate') {
                $this->releaseCampaignReward($reward);
            } else {
                $this->notify($member->customer_id, 'پاداش کمپین در انتظار آزادسازی', 'یک پاداش کمپین برای شما ثبت شد و پس از احراز شرط آزاد می‌شود.', 'campaign_reward', route('club.referrals'));
            }
        }
    }

    public function releaseDueCampaignRewards(): int
    {
        $count = 0;
        $items = LoyaltyCampaignReward::where('status', 'pending')->whereNotNull('release_at')->where('release_at', '<=', now())->limit(200)->get();
        foreach ($items as $reward) {
            if ($this->releaseCampaignReward($reward)) $count++;
        }
        return $count;
    }

    public function releaseCampaignReward(LoyaltyCampaignReward $reward): bool
    {
        if ($reward->status !== 'pending') return false;
        $member = $reward->member;
        if (! $member) return false;
        $reason = 'پاداش کمپین: ' . optional($reward->campaign)->title;
        match ($reward->reward_type) {
            'points_fixed' => $this->addPoints($member, (int) $reward->amount, $reason, 'campaign_reward', $reward->id),
            'cashback_fixed' => $this->adjustWallet($member, (int) $reward->amount, $reason, 'campaign_reward', $reward->id),
            'coupon_fixed' => $this->createCoupon($member, $reason, 'fixed', (int) $reward->amount, 'campaign_reward'),
            'coupon_percent' => $this->createCoupon($member, $reason, 'percent', (int) $reward->amount, 'campaign_reward'),
            default => null,
        };
        $reward->update(['status' => 'released', 'released_at' => now()]);
        $this->notify($member->customer_id, 'پاداش کمپین آزاد شد', 'پاداش کمپین «'.optional($reward->campaign)->title.'» به حساب شما اضافه شد.', 'campaign_reward', route('club.transactions'));
        return true;
    }

    public function freezeCampaignReward(LoyaltyCampaignReward $reward): void
    {
        if ($reward->status === 'pending') $reward->update(['status' => 'frozen']);
    }

    public function cancelCampaignReward(LoyaltyCampaignReward $reward): void
    {
        if (in_array($reward->status, ['pending','frozen'], true)) $reward->update(['status' => 'cancelled']);
    }

    /** افزودن امتیاز */
    public function addPoints(LoyaltyMember $member, int $points, string $reason, ?string $refType = null, $refId = null): void
    {
        $this->applyPointChange($member, $points, $reason, $refType, $refId, max(0, $points));
        if ($points > 0) {
            $this->notify($member->customer_id, 'امتیاز جدید دریافت کردید', Num::fa(number_format($points)) . ' امتیاز به حساب شما اضافه شد.', 'point', route('club.transactions'));
        }
        $this->checkBadges($member);
    }

    /** افزودن/کاهش اعتبار کیف پول (ریال) */
    public function adjustWallet(LoyaltyMember $member, int $amount, string $reason, ?string $refType = null, $refId = null): void
    {
        $this->applyWalletChange($member, $amount, $reason, $refType, $refId);
        if ($amount > 0) {
            $this->notify($member->customer_id, 'کیف پول شما شارژ شد', Money::show($amount) . ' ' . Money::unitLabel() . ' به کیف پول شما اضافه شد.', 'wallet', route('club.transactions'));
        }
    }

    public function useWalletForOrder(LoyaltyMember $member, Order $order, int $amount): bool
    {
        $amount = min($amount, (int) $member->wallet_balance, (int) $order->total);
        if ($amount <= 0) return false;
        $this->adjustWallet($member, -$amount, 'استفاده از کیف پول برای سفارش ' . ($order->number ?: $order->id), 'order', $order->id);
        return true;
    }

    /** تبدیل امتیاز به اعتبار کیف پول (نرخ: هر امتیاز چند ریال) */
    public function convertPointsToWallet(LoyaltyMember $member, int $points, int $rialPerPoint = 1000): bool
    {
        if ($points <= 0 || $member->points < $points) {
            return false;
        }
        $this->addPoints($member, -$points, 'تبدیل امتیاز به اعتبار کیف پول');
        $this->adjustWallet($member, $points * $rialPerPoint, 'تبدیل از امتیاز');
        return true;
    }

    /** اجرای قوانین یک رویداد */
    public function runRules(string $event, LoyaltyMember $member, ?Order $order = null): void
    {
        $rules = LoyaltyRule::where('event', $event)->where('is_active', true)->get();
        foreach ($rules as $rule) {
            $base = $order ? (float) $order->total : 0;
            $value = (float) $rule->reward_value;

            switch ($rule->reward_type) {
                case 'points_fixed':
                    $this->addPoints($member, (int) $value, "قانون: {$rule->name}", 'rule', $rule->id);
                    break;
                case 'points_percent':
                    $pts = (int) floor($base * $value / 100 / 1000); // هر ۱۰۰۰ ریال = درصدی امتیاز
                    $this->addPoints($member, $pts, "قانون: {$rule->name}", 'rule', $rule->id);
                    break;
                case 'cashback_percent':
                    $cb = (int) round($base * $value / 100);
                    if ($rule->max_reward) $cb = min($cb, (int) $rule->max_reward);
                    $this->adjustWallet($member, $cb, "کش‌بک: {$rule->name}", 'order', $order?->id);
                    break;
                case 'cashback_fixed':
                    $this->adjustWallet($member, (int) $value, "کش‌بک: {$rule->name}", 'rule', $rule->id);
                    break;
            }
        }
    }

    /** هنگام خرید: عضویت + اجرای قوانین خرید + کش‌بک سطح */
    public function onPurchase(Order $order): void
    {
        if (! $order->customer) return;
        $member = $this->ensureMember($order->customer);
        $base = (float) $order->total;
        $changed = false;

        foreach (LoyaltyRule::where('event', 'purchase')->where('is_active', true)->get() as $rule) {
            $amount = 0;
            $kind = null;
            $reason = 'پاداش خرید سفارش ' . ($order->number ?: $order->id) . ' - ' . $rule->name;

            if ($rule->reward_type === 'points_fixed') {
                $amount = (int) $rule->reward_value;
                $kind = 'point';
            } elseif ($rule->reward_type === 'points_percent') {
                $amount = (int) floor($base * (float) $rule->reward_value / 100 / 1000);
                $kind = 'point';
            } elseif ($rule->reward_type === 'cashback_percent') {
                $amount = (int) round($base * (float) $rule->reward_value / 100);
                if ($rule->max_reward) $amount = min($amount, (int) $rule->max_reward);
                $kind = 'wallet';
            } elseif ($rule->reward_type === 'cashback_fixed') {
                $amount = (int) $rule->reward_value;
                $kind = 'wallet';
            }

            if ($amount <= 0 || ! $kind) {
                continue;
            }

            if ($this->hasActiveOrderReward($member, $order->id, $reason, $kind)) {
                continue;
            }

            if ($kind === 'point') {
                $this->applyPointChange($member, $amount, $reason, self::ORDER_REWARD_REF, $order->id, $amount);
            } else {
                $this->applyWalletChange($member, $amount, $reason, self::ORDER_REWARD_REF, $order->id);
            }
            $changed = true;
        }

        $tierReason = 'هدیه سطح برای سفارش ' . ($order->number ?: $order->id);
        $rate = (float) optional($member->tier)->cashback_rate;
        if ($rate > 0 && ! $this->hasActiveOrderReward($member, $order->id, $tierReason, 'wallet', self::ORDER_TIER_REF)) {
            $cashback = (int) round($base * $rate / 100);
            if ($cashback > 0) {
                $this->applyWalletChange($member, $cashback, $tierReason, self::ORDER_TIER_REF, $order->id);
                $changed = true;
            }
        }

        $referral = LoyaltyReferral::where('referred_member_id', $member->id)->first();
        if ($referral && ! $referral->first_purchase_at) {
            $referral->update([
                'first_purchase_at' => now(),
                'status' => $referral->status === 'registered' ? 'qualified' : $referral->status,
            ]);
            $this->createCampaignRewardsForReferral($referral->fresh(), 'first_purchase');
            $changed = true;
        }

        $this->syncPurchaseMissions($member);
        $this->checkBadges($member);
        $member->refresh();
        if ($changed) {
            $this->notify($member->customer_id, 'خرید شما ثبت شد', 'مزایای باشگاه برای این خرید بررسی و اعمال شد.', 'order', route('club.transactions'));
        }
    }

    public function rollbackPurchase(Order $order): void
    {
        if (! $order->customer) return;
        $member = LoyaltyMember::where('customer_id', $order->customer_id)->first();
        if (! $member) return;
        $changed = false;

        $transactions = LoyaltyTransaction::where('member_id', $member->id)
            ->whereIn('ref_type', [self::ORDER_REWARD_REF, self::ORDER_TIER_REF])
            ->where('ref_id', $order->id)
            ->where('direction', 'credit')
            ->get();

        foreach ($transactions as $transaction) {
            if ($this->hasRollback($transaction->id)) {
                continue;
            }

            if ($transaction->kind === 'point') {
                $this->applyPointChange(
                    $member,
                    -1 * (int) $transaction->amount,
                    'برگشت امتیاز بابت لغو یا مرجوعی سفارش ' . ($order->number ?: $order->id),
                    self::ROLLBACK_REF,
                    $transaction->id,
                    -1 * (int) $transaction->amount
                );
            } else {
                $this->applyWalletChange(
                    $member,
                    -1 * (int) $transaction->amount,
                    'برگشت کیف پول بابت لغو یا مرجوعی سفارش ' . ($order->number ?: $order->id),
                    self::ROLLBACK_REF,
                    $transaction->id
                );
            }
            $changed = true;
        }

        $referral = LoyaltyReferral::where('referred_member_id', $member->id)->first();
        if ($referral && $referral->first_purchase_at) {
            $otherValidOrders = Order::where('customer_id', $order->customer_id)
                ->where('id', '!=', $order->id)
                ->whereIn('status', ['processing', 'completed'])
                ->count();

            if ($otherValidOrders === 0) {
                $referral->update([
                    'first_purchase_at' => null,
                    'status' => 'registered',
                ]);
                $this->rollbackCampaignRewardsForFirstPurchase($referral);
                $changed = true;
            }
        }

        $this->syncPurchaseMissions($member);
        $this->checkBadges($member);
        $member->refresh();
        if ($changed) {
            $this->notify($member->customer_id, 'خرید شما برگشت داده شد', 'اثرهای مربوط به باشگاه برای این سفارش دوباره حساب شد.', 'order', route('club.transactions'));
        }
    }

    private function rollbackCampaignRewardsForFirstPurchase(LoyaltyReferral $referral): void
    {
        $rewards = LoyaltyCampaignReward::where('referral_id', $referral->id)
            ->whereHas('rule', fn($q) => $q->where('event', 'first_purchase'))
            ->get();

        foreach ($rewards as $reward) {
            if (in_array($reward->status, ['pending', 'frozen'], true)) {
                $reward->update(['status' => 'cancelled', 'note' => 'به دلیل لغو یا مرجوعی اولین خرید، پاداش لغو شد.']);
                continue;
            }

            if ($reward->status === 'released') {
                $member = $reward->member;
                if (! $member) {
                    $reward->update(['status' => 'cancelled']);
                    continue;
                }

                if (in_array($reward->reward_type, ['points_fixed', 'cashback_fixed'], true)) {
                    $rewardTransactions = LoyaltyTransaction::where('member_id', $member->id)
                        ->where('ref_type', 'campaign_reward')
                        ->where('ref_id', $reward->id)
                        ->where('direction', 'credit')
                        ->get();

                    foreach ($rewardTransactions as $tx) {
                        if ($this->hasRollback($tx->id)) {
                            continue;
                        }
                        if ($tx->kind === 'point') {
                            $this->applyPointChange($member, -1 * (int) $tx->amount, 'برگشت پاداش کمپین بعد از لغو اولین خرید', self::ROLLBACK_REF, $tx->id, -1 * (int) $tx->amount);
                        } else {
                            $this->applyWalletChange($member, -1 * (int) $tx->amount, 'برگشت پاداش کمپین بعد از لغو اولین خرید', self::ROLLBACK_REF, $tx->id);
                        }
                    }
                }

                if (in_array($reward->reward_type, ['coupon_fixed', 'coupon_percent'], true)) {
                    $coupon = LoyaltyCoupon::where('member_id', $reward->member_id)
                        ->where('source', 'campaign_reward')
                        ->where('title', 'پاداش کمپین: ' . optional($reward->campaign)->title)
                        ->whereNull('used_at')
                        ->latest('id')
                        ->first();
                    if ($coupon) {
                        $coupon->delete();
                    }
                }

                $reward->update(['status' => 'cancelled', 'note' => 'به دلیل لغو یا مرجوعی اولین خرید، پاداش آزادشده برگشت داده شد.']);
            }
        }
    }

    private function hasActiveOrderReward(LoyaltyMember $member, int $orderId, string $reason, string $kind, string $refType = self::ORDER_REWARD_REF): bool
    {
        $transactions = LoyaltyTransaction::where('member_id', $member->id)
            ->where('ref_type', $refType)
            ->where('ref_id', $orderId)
            ->where('kind', $kind)
            ->where('direction', 'credit')
            ->where('reason', $reason)
            ->get();

        foreach ($transactions as $transaction) {
            if (! $this->hasRollback($transaction->id)) {
                return true;
            }
        }

        return false;
    }

    private function hasRollback(int $transactionId): bool
    {
        return LoyaltyTransaction::where('ref_type', self::ROLLBACK_REF)->where('ref_id', $transactionId)->exists();
    }

    private function applyPointChange(LoyaltyMember $member, int $points, string $reason, ?string $refType = null, $refId = null, ?int $lifetimeDelta = null): void
    {
        if ($points === 0) return;
        $member->points = max(0, (int) $member->points + $points);
        $member->points_lifetime = max(0, (int) $member->points_lifetime + ($lifetimeDelta ?? max(0, $points)));
        $member->save();

        LoyaltyTransaction::create([
            'member_id' => $member->id,
            'kind' => 'point',
            'direction' => $points >= 0 ? 'credit' : 'debit',
            'amount' => abs($points),
            'balance_after' => $member->points,
            'reason' => $reason,
            'ref_type' => $refType,
            'ref_id' => $refId,
        ]);

        $this->updateTier($member);
    }

    private function applyWalletChange(LoyaltyMember $member, int $amount, string $reason, ?string $refType = null, $refId = null): void
    {
        if ($amount === 0) return;
        $member->wallet_balance = (int) $member->wallet_balance + $amount;
        $member->save();

        LoyaltyTransaction::create([
            'member_id' => $member->id,
            'kind' => 'wallet',
            'direction' => $amount >= 0 ? 'credit' : 'debit',
            'amount' => abs($amount),
            'balance_after' => $member->wallet_balance,
            'reason' => $reason,
            'ref_type' => $refType,
            'ref_id' => $refId,
        ]);
    }

    /** به‌روزرسانی سطح بر اساس امتیاز کسب‌شده */
    public function updateTier(LoyaltyMember $member): void
    {
        $tier = LoyaltyTier::where('min_points', '<=', $member->points_lifetime)
            ->orderByDesc('min_points')->first();
        if ($tier && $member->tier_id !== $tier->id) {
            $member->tier_id = $tier->id;
            $member->save();
        }
    }
}
