<?php

namespace Modules\Loyalty\Services;

use Modules\Loyalty\Entities\LoyaltyMember;
use Modules\Loyalty\Entities\WheelPrize;
use Modules\Loyalty\Entities\WheelSpin;

/**
 * گردونهٔ شانس: انتخاب جایزه به‌صورت تصادفی وزن‌دار و اعطای پاداش.
 */
class WheelService
{
    public function __construct(private LoyaltyService $loyalty)
    {
    }

    /** چرخاندن گردونه برای یک عضو */
    public function spin(LoyaltyMember $member): array
    {
        $prizes = WheelPrize::where('is_active', true)->get();
        if ($prizes->isEmpty()) {
            return ['ok' => false, 'message' => 'هیچ جایزه‌ای برای گردونه تعریف نشده است.'];
        }

        $prize = $this->pickWeighted($prizes);

        // اعطای جایزه
        if ($prize->prize_type === 'point' && $prize->amount > 0) {
            $this->loyalty->addPoints($member, $prize->amount, 'برندهٔ گردونهٔ شانس', 'wheel', $prize->id);
        } elseif ($prize->prize_type === 'wallet' && $prize->amount > 0) {
            $this->loyalty->adjustWallet($member, $prize->amount, 'برندهٔ گردونهٔ شانس', 'wheel', $prize->id);
        }

        WheelSpin::create([
            'member_id'   => $member->id,
            'prize_id'    => $prize->id,
            'prize_title' => $prize->title,
        ]);

        return [
            'ok'     => true,
            'prize'  => $prize->title,
            'type'   => $prize->prize_type,
            'amount' => $prize->amount,
        ];
    }

    /** انتخاب تصادفی وزن‌دار بر اساس شانس هر جایزه */
    private function pickWeighted($prizes): WheelPrize
    {
        $total = $prizes->sum('chance');
        $rand = random_int(1, max(1, $total));
        $acc = 0;
        foreach ($prizes as $p) {
            $acc += $p->chance;
            if ($rand <= $acc) {
                return $p;
            }
        }
        return $prizes->first();
    }
}
