<?php

namespace Modules\Core\Services;

use Illuminate\Support\Carbon;
use Modules\Core\Entities\Customer;

/**
 * هوشمندی داخلی (بدون سرویس خارجی): تحلیل RFM، ریسک ریزش، و امتیاز مشتری.
 * RFM = تازگی خرید (Recency)، تعداد خرید (Frequency)، ارزش خرید (Monetary).
 */
class Insights
{
    /** محاسبهٔ سنجه‌های RFM برای یک مشتری */
    public static function rfm(Customer $customer): array
    {
        $orders = $customer->orders()->where('status', 'completed')->get();
        $count = $orders->count();
        $monetary = (float) $orders->sum('total');
        $last = $orders->max('placed_at');
        $recencyDays = $last ? Carbon::parse($last)->diffInDays(now()) : 9999;

        // امتیازدهی ۱ تا ۵
        $r = $recencyDays <= 30 ? 5 : ($recencyDays <= 90 ? 4 : ($recencyDays <= 180 ? 3 : ($recencyDays <= 365 ? 2 : 1)));
        $f = $count >= 10 ? 5 : ($count >= 5 ? 4 : ($count >= 3 ? 3 : ($count >= 1 ? 2 : 1)));
        $m = $monetary >= 50000000 ? 5 : ($monetary >= 20000000 ? 4 : ($monetary >= 5000000 ? 3 : ($monetary > 0 ? 2 : 1)));

        return [
            'recency_days' => $recencyDays,
            'frequency'    => $count,
            'monetary'     => $monetary,
            'r' => $r, 'f' => $f, 'm' => $m,
            'score' => $r + $f + $m, // ۳ تا ۱۵
        ];
    }

    /** سگمنت مشتری بر اساس RFM */
    public static function segment(array $rfm): array
    {
        $s = $rfm['score'];
        if ($rfm['frequency'] === 0) return ['غیرفعال', '#94a3b8'];
        if ($s >= 13) return ['مشتری وفادار ویژه', '#10b981'];
        if ($s >= 10) return ['مشتری خوب', '#38bdf8'];
        if ($rfm['r'] <= 2 && $rfm['f'] >= 3) return ['در خطر ریزش', '#f59e0b'];
        if ($s >= 7) return ['عادی', '#a78bfa'];
        return ['کم‌فعال', '#ef4444'];
    }

    /** ریسک ریزش (۰ تا ۱۰۰) */
    public static function churnRisk(array $rfm): int
    {
        if ($rfm['frequency'] === 0) return 100;
        // هرچه recency بیشتر و frequency کمتر، ریسک بالاتر
        $risk = min(100, (int) round(($rfm['recency_days'] / 365 * 60) + ((5 - $rfm['f']) / 5 * 40)));
        return max(0, $risk);
    }

    /** خلاصهٔ کامل برای یک مشتری */
    public static function forCustomer(Customer $customer): array
    {
        $rfm = self::rfm($customer);
        [$segName, $segColor] = self::segment($rfm);
        return [
            'rfm'        => $rfm,
            'segment'    => $segName,
            'seg_color'  => $segColor,
            'churn_risk' => self::churnRisk($rfm),
        ];
    }

    /** آمار کلی سگمنت‌ها برای داشبورد هوشمند */
    public static function segmentDistribution(): array
    {
        $dist = [];
        Customer::with('orders')->chunk(200, function ($chunk) use (&$dist) {
            foreach ($chunk as $c) {
                $rfm = self::rfm($c);
                [$seg] = self::segment($rfm);
                $dist[$seg] = ($dist[$seg] ?? 0) + 1;
            }
        });
        return $dist;
    }
}
